<?php
require __DIR__ . '/inc/bootstrap.php';

$res = null;
$err = '';

$invit = invitation_par_token(get('i'));        // lien d'invitation : formulaire pré-rempli
$stop_inv = invitation_par_token(get('stop'));  // lien « ne plus être invité »
$stop_fait = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'stop_invitation') {
    check_csrf();
    if ($stop_inv) {
        q('UPDATE invitations SET ne_plus_inviter = 1 WHERE id = ?', [$stop_inv['id']]);
        q("DELETE FROM file_envoi WHERE statut = 'attente' AND code = 'invitation' AND destinataire = ?", [$stop_inv['mail']]);
        $stop_fait = true;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('site_web') !== '') { // pot de miel anti-robots
        $res = ['etat' => 'nouveau', 'participant' => ['prenom' => ''], 'maillon' => null];
    } elseif (!filter_var(post('mail'), FILTER_VALIDATE_EMAIL)) {
        $err = 'Adresse mail invalide.';
    } elseif (post('nom') === '' || post('prenom') === '') {
        $err = 'Nom et prénom obligatoires.';
    } elseif (!post('accord')) {
        $err = 'Merci d\'accepter le règlement.';
    } else {
        $res = inscrire(post('nom'), post('prenom'), post('mail'), post('club') === '__autre' ? post('club_autre') : post('club'));
    }
}

$st = stats_publiques();
$clubs = clubs_connus();
if ($invit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $club = club_inscription((string) $invit['club']);
    $_POST = ['prenom' => $invit['prenom'], 'nom' => $invit['nom'], 'mail' => $invit['mail'], 'club' => ''];
    if (in_array($club, $clubs, true)) $_POST['club'] = $club;
    elseif (est_independant($club)) $_POST['club'] = 'Indépendant';
    else { $_POST['club'] = '__autre'; $_POST['club_autre'] = $club; }
}
?>
<?php
// Encadré de partage (inscription et confirmation)
function bloc_partage(): string
{
    $lien = url();
    $texte = 'Rejoins le cadavre exquis photographique automatique : chacun reçoit une photo et réalise la suivante en s\'en inspirant !';
    ob_start(); ?>
  <div class="partage">
    <p><strong>📣 Fais tourner !</strong> Plus il y a de photographes, plus les cadavres avancent vite.
      Partage cette page d'inscription à tous les photographes que tu connais : amis, club, collègues…</p>
    <div class="partage-boutons">
      <button type="button" class="btn" id="btn-partage" hidden>Partager…</button>
      <a class="btn sec" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode($texte . ' ' . $lien) ?>">WhatsApp</a>
      <a class="btn sec" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($lien) ?>">Facebook</a>
      <a class="btn sec" href="mailto:?subject=<?= rawurlencode('Un cadavre exquis photographique, ça te tente ?') ?>&amp;body=<?= rawurlencode($texte . "\n\nPour s'inscrire : " . $lien) ?>">Mail</a>
      <button type="button" class="btn sec" id="btn-copie">Copier le lien</button>
    </div>
    <p class="petit lien-partage"><?= h(preg_replace('#^https?://#', '', $lien)) ?></p>
  </div>
  <script>
    (() => {
      const lien = <?= json_encode($lien) ?>, texte = <?= json_encode($texte, JSON_UNESCAPED_UNICODE) ?>;
      const bp = document.getElementById('btn-partage'), bc = document.getElementById('btn-copie');
      if (navigator.share) { bp.hidden = false; bp.onclick = () => navigator.share({title: 'Cadavre Exquis Automatique', text: texte, url: lien}).catch(() => {}); }
      bc.onclick = () => navigator.clipboard.writeText(lien).then(() => { bc.textContent = '✓ Lien copié'; setTimeout(() => bc.textContent = 'Copier le lien', 2500); });
    })();
  </script>
<?php return ob_get_clean();
}
?><!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Cadavre Exquis Photographique Automatique</title><link rel="stylesheet" href="assets/style.css?v=<?= APP_VERSION ?>">
<link rel="icon" type="image/png" href="assets/icons/favicon.png">
<body class="public"><main class="carte">
<h1>Cadavre Exquis <span>Automatique</span></h1>

<div class="stats-pub">
  <div><b><?= $st['en_cours'] ?></b><span>cadavre<?= $st['en_cours'] > 1 ? 's' : '' ?> en cours</span></div>
  <div><b><?= $st['termines'] ?></b><span>terminé<?= $st['termines'] > 1 ? 's' : '' ?></span></div>
  <div><b><?= $st['photos'] ?></b><span>photos</span></div>
  <div><b><?= $st['photographes'] ?></b><span>photographes</span></div>
</div>

<?php if ($stop_inv): ?>
  <?php if ($stop_fait || $stop_inv['ne_plus_inviter']): ?>
    <p class="alerte ok">C'est noté : tu ne recevras plus d'invitation au cadavre exquis automatique.
      Tu peux toujours t'inscrire quand tu veux depuis <a href="<?= h(url()) ?>">cette page</a>.</p>
  <?php else: ?>
    <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="stop_invitation">
      <p>Tu ne veux plus recevoir d'invitation au cadavre exquis automatique à l'adresse <strong><?= h($stop_inv['mail']) ?></strong> ?</p>
      <button class="btn">Ne plus m'inviter</button>
    </form>
  <?php endif ?>

<?php elseif ($res): $p = $res['participant']; ?>
  <?php if ($res['etat'] === 'deja'): ?>
    <p class="alerte ok">Tu es déjà inscrit(e) avec cette adresse<?= q1("SELECT id FROM maillons WHERE participant_id = ? AND statut = 'en_cours'", [$p['id'] ?? 0]) ? ' et une photo t\'attend' : '' ?>.
      Nous venons de te renvoyer par mail le lien de ton espace personnel.</p>
  <?php else: ?>
    <p class="alerte ok"><?= $res['etat'] === 'retour' ? 'Te revoilà' : 'Merci' ?> <?= h($p['prenom']) ?> ! Ton inscription est enregistrée.<br>
      <?php if (!empty($res['maillon'])): ?><strong>C'est déjà ton tour : regarde tes mails, ta photo de départ t'attend !</strong>
      <?php else: ?>Tous les cadavres sont occupés pour l'instant : tu recevras un mail dès que ce sera ton tour.<?php endif ?></p>
    <p class="petit">Pense à vérifier tes courriers indésirables et à ajouter <?= h(cfg('mail.from')) ?> à tes contacts.</p>
  <?php endif ?>
  <?= bloc_partage() ?>

<?php else: ?>
  <div class="regles">
    <p>Le principe : tu reçois la dernière photo d'un cadavre en cours et tu as <?= (int) cfg('delai_jours') ?> jours pour réaliser
      une photo qui s'en inspire (forme, couleur, sujet, idée…). Tu ne vois que cette photo-là.</p>
    <p>Chaque cadavre compte <strong><?= total_photos() ?> photos</strong> et démarre d'une photo tirée au sort parmi celles des autres cadavres.
      Dès que ta photo est déposée, tu reçois le lien de ton cadavre et un mail à chaque nouvelle photo ajoutée, jusqu'à la <?= total_photos() ?>e.</p>
    <p>Tout est automatique : plus il y a d'inscrits, plus il y a de cadavres en cours. Tu pourras rejouer autant que tu veux.</p>
  </div>

  <?php if ($invit && !$err): ?>
    <p class="alerte info">Bonjour <?= h($invit['prenom']) ?> ! Tes coordonnées du cadavre exquis classique sont déjà remplies : vérifie-les, puis valide.<br>
      <span class="petit">Rappel : c'est une inscription à part, le cadavre classique continue comme d'habitude.</span></p>
  <?php endif ?>
  <?php if ($err): ?><p class="alerte ko"><?= h($err) ?></p><?php endif ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <div class="ligne">
      <label>Prénom<input name="prenom" required value="<?= h(post('prenom')) ?>" autocomplete="given-name"></label>
      <label>Nom<input name="nom" required value="<?= h(post('nom')) ?>" autocomplete="family-name"></label>
    </div>
    <label>Adresse mail<input name="mail" type="email" required value="<?= h(post('mail')) ?>" autocomplete="email"></label>
    <label>Club photo
      <select name="club" id="club" required>
        <option value="">— Choisir —</option>
        <?php foreach ($clubs as $c): ?><option <?= post('club') === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach ?>
        <option value="Indépendant" <?= post('club') === 'Indépendant' ? 'selected' : '' ?>>Pas de club</option>
        <option value="__autre" <?= post('club') === '__autre' ? 'selected' : '' ?>>Autre club…</option>
      </select>
      <span class="petit">Deux photos du même club ne se suivent pas dans un cadavre.</span></label>
    <label id="club_autre_l" hidden>Nom du club (et ville)<input name="club_autre" value="<?= h(post('club_autre')) ?>" placeholder="ex. Photo Club de Neyron (Neyron)"></label>
    <script>
      (() => { const s = document.getElementById('club'), a = document.getElementById('club_autre_l');
        const maj = () => { a.hidden = s.value !== '__autre'; a.querySelector('input').required = !a.hidden; };
        s.addEventListener('change', maj); maj(); })();
    </script>
    <input name="site_web" class="pot" tabindex="-1" autocomplete="off">
    <label class="case"><input type="checkbox" name="accord" value="1" required>
      J'accepte que mes photos soient transmises au participant suivant, montrées aux participants de mon cadavre
      et utilisées comme photo de départ d'autres cadavres, avec mon nom et mon club. Mes coordonnées ne servent qu'à l'organisation du jeu.</label>
    <button class="btn">Je m'inscris</button>
  </form>
  <p class="petit">Déjà inscrit(e) ? Saisis la même adresse : tu recevras le lien de ton espace personnel.</p>
  <?= bloc_partage() ?>
<?php endif ?>
</main></body></html>
