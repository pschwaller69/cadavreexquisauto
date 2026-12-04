<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
require_admin();

$err_classique = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        switch (post('action')) {
            case 'envoyer':
                $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
                $ok = 0;
                foreach ($ids as $id) {
                    $i = q1('SELECT * FROM invitations WHERE id = ?', [$id]);
                    if (!$i || qv('SELECT COUNT(*) FROM participants WHERE mail = ?', [$i['mail']])) continue;
                    if (inviter($i)) $ok++;
                }
                flash("$ok invitation(s) mise(s) en file d'envoi : la tâche cron les envoie au fil de l'eau, fin estimée " . fin_estimee_file() . '. Suivi dans Mails.');
                break;
            case 'inviter_un':
                $mail = mb_strtolower(post('mail'));
                if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Adresse mail invalide.');
                if (qv('SELECT COUNT(*) FROM participants WHERE mail = ?', [$mail])) throw new RuntimeException("$mail est déjà inscrit(e) à l'automatique.");
                carnet_ajouter($mail, post('nom'), post('prenom'), post('club'), 'Ajout manuel');
                $i = q1('SELECT * FROM invitations WHERE mail = ?', [$mail]);
                if ($i['ne_plus_inviter']) throw new RuntimeException("$mail a demandé à ne plus être invité(e) (bouton « Réinviter » dans la liste pour lever le blocage).");
                if (!inviter($i)) throw new RuntimeException('Modèle de mail « invitation » introuvable.');
                flash("Invitation pour $mail mise en file d'envoi, départ estimé " . fin_estimee_file() . '.');
                break;
            case 'stop':
                q('UPDATE invitations SET ne_plus_inviter = 1 WHERE id = ?', [(int) post('id')]);
                q("DELETE FROM file_envoi WHERE statut = 'attente' AND code = 'invitation' AND destinataire = (SELECT mail FROM invitations WHERE id = ?)", [(int) post('id')]);
                flash('Cette personne ne sera plus invitée.');
                break;
            case 'reprendre':
                q('UPDATE invitations SET ne_plus_inviter = 0 WHERE id = ?', [(int) post('id')]);
                flash('Remise dans la liste.');
                break;
            case 'import':
                $f = $_FILES['csv']['tmp_name'] ?? '';
                if (!$f || !is_uploaded_file($f)) throw new RuntimeException('Choisissez un fichier CSV.');
                flash(import_csv_invitations($f) . ' adresse(s) ajoutée(s).');
                break;
        }
    } catch (Throwable $e) {
        flash($e->getMessage(), 'ko');
    }
    redirect('invitations.php');
}

// Récupère les nouveaux participants du cadavre classique à chaque affichage
$nouveaux = 0;
try {
    $nouveaux = synchro_classique();
} catch (Throwable $e) {
    $err_classique = $e->getMessage();
}

$joueurs = array_flip(q('SELECT mail FROM participants')->fetchAll(PDO::FETCH_COLUMN));
$en_file = array_flip(q("SELECT destinataire FROM file_envoi WHERE statut = 'attente' AND code = 'invitation'")->fetchAll(PDO::FETCH_COLUMN));
$liste = q('SELECT * FROM invitations ORDER BY nom, prenom')->fetchAll();
foreach ($liste as &$i) {
    $i['joueur'] = isset($joueurs[$i['mail']]);
    $i['etat'] = $i['ne_plus_inviter'] ? 3 : ($i['joueur'] ? 2 : ($i['date_envoi'] ? 1 : 0));
}
unset($i);
usort($liste, fn($a, $b) => [$a['etat'], $a['nom'], $a['prenom']] <=> [$b['etat'], $b['nom'], $b['prenom']]);
$nb = array_count_values(array_column($liste, 'etat')) + [0, 0, 0, 0];
$mod = q1("SELECT * FROM modeles_mail WHERE code = 'invitation'");
$exemple = ['prenom' => 'Prénom', 'nom' => '', 'club' => '', 'mail' => '', 'token' => 'xxxx'];

entete('Invitations', 'invitations');
?>
<h1>Inviter les anciens du cadavre classique</h1>
<?php if ($err_classique): ?>
  <p class="alerte ko">Lecture de la base du cadavre classique impossible : <?= h($err_classique) ?><br>
    Vérifiez le bloc <code>classique_db</code> de config.php (mêmes valeurs que le bloc <code>db</code> du config.php du classique).</p>
<?php elseif (!db_classique()): ?>
  <p class="alerte info">Base du cadavre classique non configurée : renseignez <code>classique_db</code> dans config.php
    pour récupérer automatiquement ses participants, ou importez un CSV ci-dessous.</p>
<?php elseif ($nouveaux): ?>
  <p class="alerte ok"><?= $nouveaux ?> nouvelle(s) adresse(s) récupérée(s) du cadavre classique.</p>
<?php endif ?>

<div class="stats">
  <div class="stat"><b><?= $nb[0] ?></b><span>à inviter</span></div>
  <div class="stat"><b><?= $nb[1] ?></b><span>déjà invités</span></div>
  <div class="stat"><b><?= $nb[2] ?></b><span>déjà inscrits à l'automatique</span></div>
  <div class="stat"><b><?= $nb[3] ?></b><span>ne plus inviter</span></div>
</div>

<div class="deux-col">
  <div class="panneau">
    <h2 style="margin-top:0">Aperçu du mail</h2>
    <p><strong><?= h(remplir($mod['sujet'] ?? '', vars_invitation($exemple))) ?></strong></p>
    <pre style="white-space:pre-wrap;font:inherit;color:#cfcfdb;margin:0"><?= h(remplir($mod['corps'] ?? '', vars_invitation($exemple))) ?></pre>
    <p><a href="mails.php#invitation">Modifier ce modèle</a></p>
  </div>
  <div>
  <form method="post" class="form panneau" style="margin-bottom:1rem" onsubmit="this.querySelector('button').disabled=true"><?= csrf_field() ?><input type="hidden" name="action" value="inviter_un">
    <h2 style="margin:0">Inviter une personne</h2>
    <input type="email" name="mail" placeholder="Adresse mail" required>
    <div class="deux-col" style="gap:.5rem"><input name="prenom" placeholder="Prénom (facultatif)"><input name="nom" placeholder="Nom (facultatif)"></div>
    <input name="club" placeholder="Club (facultatif)">
    <button class="btn">✉ Inviter</button>
    <p class="petit" style="margin:0">Le mail contient le lien d'inscription pré-rempli avec ces informations.
      Si l'adresse est déjà dans la liste, ses nom, prénom et club sont conservés.</p>
  </form>
  <form method="post" enctype="multipart/form-data" class="form panneau"><?= csrf_field() ?><input type="hidden" name="action" value="import">
    <h2 style="margin:0">Ajouter des adresses (CSV)</h2>
    <p class="petit" style="margin:0">En-tête Nom ; Prenom ; Mail ; Club (par ex. l'export de l'ancien logiciel ou d'une édition du classique).
      Aucun mail n'est envoyé à l'import.</p>
    <input type="file" name="csv" accept=".csv,text/csv" required>
    <button class="btn sec">Importer</button>
    <p class="petit" style="margin:0">Chaque invitation contient un lien d'inscription pré-rempli et un lien « ne plus être invité ».
      Les personnes déjà inscrites à l'automatique (même adresse) ne sont jamais invitées.</p>
  </form>
  </div>
</div>

<h2>Destinataires (<?= count($liste) ?>)</h2>
<?php if (!$liste): ?><p class="petit">Aucune adresse pour l'instant.</p><?php else: ?>
<form method="post" onsubmit="const n=this.querySelectorAll('input[name=&quot;ids[]&quot;]:checked').length; if(!n){alert('Aucun destinataire coché.');return false;} return confirm('Envoyer l\'invitation à '+n+' personne(s) ?');">
  <?= csrf_field() ?><input type="hidden" name="action" value="envoyer">
  <div class="actions">
    <button class="btn">✉ Inviter les personnes cochées</button>
    <span class="petit">Mises en file d'envoi : <?= (int) cfg('cron_mails_par_passage', 3) ?> mails toutes les <?= (int) cfg('cron_minutes', 5) ?> min.
      Les personnes déjà invitées sont décochées (cochez-les pour les relancer).</span>
  </div>
  <table class="liste">
    <tr><th><input type="checkbox" checked onchange="document.querySelectorAll('.cb-new').forEach(c=>c.checked=this.checked)" title="Tout cocher / décocher"></th>
      <th>Nom</th><th>Prénom</th><th>Club</th><th>Mail</th><th>Origine</th><th>État</th><th></th></tr>
    <?php foreach ($liste as $i): $dispo = $i['etat'] < 2; ?>
    <tr>
      <td><input type="checkbox" class="<?= $i['etat'] === 0 ? 'cb-new' : '' ?>" name="ids[]" value="<?= $i['id'] ?>" <?= $dispo ? '' : 'disabled' ?> <?= $i['etat'] === 0 ? 'checked' : '' ?>></td>
      <td><strong><?= h($i['nom']) ?></strong></td><td><?= h($i['prenom']) ?></td><td><?= h($i['club']) ?></td><td><?= h($i['mail']) ?></td>
      <td class="petit"><?= h($i['source']) ?></td>
      <td><?= match ($i['etat']) {
          3 => badge('passe', 'ne plus inviter'),
          2 => badge('rendu', 'inscrit à l\'auto'),
          1 => badge('attente', 'invité le ' . fdate($i['date_envoi']) . ($i['nb_envois'] > 1 ? ' (' . $i['nb_envois'] . ' fois)' : '') . (isset($en_file[$i['mail']]) ? ' – en file' : '')),
          default => badge('close', 'pas encore invité'),
      } ?></td>
      <td><?php if (!$i['joueur']): ?><button class="btn petit sec" form="f<?= $i['id'] ?>"><?= $i['ne_plus_inviter'] ? 'Réinviter' : 'Ne plus inviter' ?></button><?php endif ?></td>
    </tr>
    <?php endforeach ?>
  </table>
</form>
<?php foreach ($liste as $i): if ($i['joueur']) continue; ?>
  <form method="post" id="f<?= $i['id'] ?>" hidden><?= csrf_field() ?><input type="hidden" name="action" value="<?= $i['ne_plus_inviter'] ? 'reprendre' : 'stop' ?>"><input type="hidden" name="id" value="<?= $i['id'] ?>"></form>
<?php endforeach ?>
<?php endif ?>
<?php pied();
