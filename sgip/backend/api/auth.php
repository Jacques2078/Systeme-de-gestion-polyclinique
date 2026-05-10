<?php
// ============================================================
//  SGIP — API Authentification
//  Route : /backend/api/auth.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
setCORS();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('POST requis', 405);

$b = getBody();
requireField($b, 'login', 'mot_de_passe');

$db = getDB();
$st = $db->prepare("
    SELECT u.*, e.nom, e.prenom, e.poste
    FROM UtilisateurBase u
    JOIN Employe e ON e.id_employe = u.id_employe
    WHERE u.login = ? AND u.actif = 1");
$st->execute([$b['login']]);
$user = $st->fetch();

// En prod : utiliser password_verify($b['mot_de_passe'], $user['mot_de_passe'])
// Pour le dev XAMPP on compare en clair ou avec md5
if (!$user) error('Identifiants invalides', 401);

$ok = ($b['mot_de_passe'] === $user['mot_de_passe'])         // clair (dev)
   || password_verify($b['mot_de_passe'], $user['mot_de_passe']); // hashé (prod)

if (!$ok) error('Identifiants invalides', 401);

// Retourner les infos sans le mot de passe
unset($user['mot_de_passe']);
success($user);
