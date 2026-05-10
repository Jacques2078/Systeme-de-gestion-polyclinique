<?php
// ============================================================
//  SGIP — Configuration de la base de données
//  À placer dans : C:/xampp/htdocs/sgip/backend/config/db.php
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'Hopital');
define('DB_USER', 'root');
define('DB_PASS', '');          // mot de passe XAMPP (vide par défaut)
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Connexion DB échouée : ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}
