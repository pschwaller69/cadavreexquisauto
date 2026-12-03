<?php
/*
 * Invitations des anciens participants du cadavre exquis classique.
 * Les adresses viennent de la base du cadavre classique (lecture seule, config 'classique_db')
 * et/ou d'un import CSV. Elles sont rangées dans la table invitations (carnet d'adresses).
 */

/** Connexion en lecture à la base du cadavre classique, ou null si non configurée. */
function db_classique(): ?PDO
{
    static $pdo = false;
    if ($pdo !== false) return $pdo;
    $c = cfg('classique_db');
    if (!is_array($c) || empty($c['name'])) return $pdo = null;
    $pdo = ($c['driver'] ?? 'mysql') === 'sqlite' ? new PDO('sqlite:' . $c['name']) // tests
        : new PDO("mysql:host=" . ($c['host'] ?? 'localhost') . ";dbname={$c['name']};charset=utf8mb4", $c['user'] ?? '', $c['pass'] ?? '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

/** Ajoute (ou complète) une adresse dans le carnet. Retourne true si elle est nouvelle. */
function carnet_ajouter(string $mail, string $nom, string $prenom, string $club, string $source, bool $stop = false): bool
{
    $mail = mb_strtolower(trim($mail));
    if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) return false;
    $i = q1('SELECT * FROM invitations WHERE mail = ?', [$mail]);
    if ($i) {
        if ($stop && !$i['ne_plus_inviter']) update('invitations', (int) $i['id'], ['ne_plus_inviter' => 1]);
        return false;
    }
    insert('invitations', [
        'mail' => $mail, 'nom' => nom_propre($nom), 'prenom' => prenom_propre($prenom), 'club' => club_propre($club),
        'source' => mb_substr($source, 0, 120), 'token' => token(), 'date_ajout' => now(), 'ne_plus_inviter' => $stop ? 1 : 0,
    ]);
    return true;
}

/**
 * Recopie dans le carnet les participants du cadavre classique (toutes éditions, la plus récente d'abord).
 * Ceux qui ont demandé à ne plus être invités dans le classique ne le sont pas non plus ici.
 * Retourne le nombre d'adresses nouvelles.
 */
function synchro_classique(): int
{
    $c = db_classique();
    if (!$c) return 0;
    try {
        $rows = $c->query('SELECT p.nom, p.prenom, p.mail, p.club, p.ne_plus_inviter, e.nom AS edition
                           FROM participants p JOIN editions e ON e.id = p.edition_id ORDER BY p.id DESC')->fetchAll();
    } catch (Throwable $e) { // ancienne version du classique sans la colonne ne_plus_inviter
        $rows = $c->query('SELECT p.nom, p.prenom, p.mail, p.club, 0 AS ne_plus_inviter, e.nom AS edition
                           FROM participants p JOIN editions e ON e.id = p.edition_id ORDER BY p.id DESC')->fetchAll();
    }
    $stop = [];
    foreach ($rows as $r) if ($r['ne_plus_inviter']) $stop[mb_strtolower($r['mail'])] = true;
    $n = 0;
    $vus = [];
    foreach ($rows as $r) {
        $m = mb_strtolower(trim($r['mail']));
        if (isset($vus[$m])) continue;
        $vus[$m] = true;
        if (carnet_ajouter($m, $r['nom'], $r['prenom'], (string) $r['club'], 'Classique – ' . $r['edition'], isset($stop[$m]))) $n++;
    }
    return $n;
}

/** Import CSV (en-tête Nom ; Prenom ; Mail ; Club). Retourne le nombre d'adresses nouvelles. */
function import_csv_invitations(string $fichier): int
{
    $txt = (string) file_get_contents($fichier);
    if (!mb_check_encoding($txt, 'UTF-8')) $txt = mb_convert_encoding($txt, 'UTF-8', 'Windows-1252');
    $txt = preg_replace('/^\xEF\xBB\xBF/', '', $txt);
    $lignes = preg_split('/\r\n|\r|\n/', trim($txt));
    $sep = substr_count($lignes[0], ';') >= substr_count($lignes[0], ',') ? ';' : ',';
    $tete = array_map(fn($x) => mb_strtolower(trim($x, " \"'")), str_getcsv(array_shift($lignes), $sep));
    $col = function (array $noms) use ($tete) {
        foreach ($tete as $i => $t) foreach ($noms as $n) if ($t === $n) return $i;
        foreach ($tete as $i => $t) foreach ($noms as $n) if (str_contains($t, $n)) return $i;
        return null;
    };
    $cn = $col(['nom']); $cp = $col(['prenom', 'prénom']); $cm = $col(['mail', 'email']); $cc = $col(['club']);
    if ($cn === null || $cm === null) throw new RuntimeException('Colonnes attendues : Nom, Prenom, Mail, Club (ligne d\'en-tête).');
    $n = 0;
    foreach ($lignes as $l) {
        $c = str_getcsv($l, $sep);
        if (carnet_ajouter($c[$cm] ?? '', $c[$cn] ?? '', $cp !== null ? ($c[$cp] ?? '') : '', $cc !== null ? ($c[$cc] ?? '') : '', 'Import CSV')) $n++;
    }
    return $n;
}

/** Variables du mail d'invitation. */
function vars_invitation(array $i): array
{
    return [
        'prenom' => $i['prenom'] ?: 'à toi', 'nom' => $i['nom'], 'club' => $i['club'], 'mail' => $i['mail'],
        'delai' => cfg('delai_jours', 14), 'total' => total_photos(), 'site' => url(),
        'lien' => url('?i=' . $i['token']), 'stop' => url('?stop=' . $i['token']),
    ];
}

/** Met l'invitation en file d'envoi (envoyée par la tâche cron). */
function inviter(array $i): bool
{
    if ($i['ne_plus_inviter']) return false;
    if (!mettre_en_file('invitation', $i['mail'], vars_invitation($i), trim($i['prenom'] . ' ' . $i['nom']))) return false;
    q('UPDATE invitations SET date_envoi = ?, nb_envois = nb_envois + 1 WHERE id = ?', [now(), $i['id']]);
    return true;
}

function invitation_par_token(string $t): ?array
{
    return $t === '' ? null : q1('SELECT * FROM invitations WHERE token = ?', [$t]);
}
