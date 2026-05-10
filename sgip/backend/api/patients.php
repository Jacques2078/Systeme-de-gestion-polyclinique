<?php
// ============================================================
//  SGIP — API Patients  (CRUD)
//  Route : /backend/api/patients.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
setCORS();

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {

    // ── GET /api/patients.php         → liste
    // ── GET /api/patients.php?id=X    → un patient
    case 'GET':
        if ($id) {
            $st = $db->prepare("
                SELECT p.*, s.nom_service
                FROM Patient p
                LEFT JOIN Service s ON s.id_service = p.id_service
                WHERE p.id_patient = ?");
            $st->execute([$id]);
            $row = $st->fetch();
            $row ? success($row) : error('Patient introuvable', 404);
        } else {
            $search = $_GET['q'] ?? '';
            $sql    = "SELECT p.id_patient, p.nom, p.prenom, p.date_naissance,
                              p.sexe, p.telephone, p.email, p.numero_secu,
                              s.nom_service
                       FROM Patient p
                       LEFT JOIN Service s ON s.id_service = p.id_service";
            $params = [];
            if ($search) {
                $sql   .= " WHERE p.nom LIKE ? OR p.prenom LIKE ? OR p.numero_secu LIKE ?";
                $like   = "%$search%";
                $params = [$like, $like, $like];
            }
            $sql .= " ORDER BY p.nom, p.prenom";
            $st  = $db->prepare($sql);
            $st->execute($params);
            success($st->fetchAll());
        }
        break;

    // ── POST /api/patients.php  → créer
    case 'POST':
        canWrite();
        $b = getBody();
        requireField($b, 'nom', 'prenom', 'date_naissance');
        $st = $db->prepare("
            INSERT INTO Patient
              (nom, prenom, date_naissance, sexe, adresse, telephone,
               email, numero_secu, mutuelle, personne_a_contacter, id_service)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $st->execute([
            $b['nom'], $b['prenom'], $b['date_naissance'],
            $b['sexe'] ?? null, $b['adresse'] ?? null,
            $b['telephone'] ?? null, $b['email'] ?? null,
            $b['numero_secu'] ?? null, $b['mutuelle'] ?? null,
            $b['personne_a_contacter'] ?? null,
            $b['id_service'] ?? null,
        ]);
        success(['id_patient' => $db->lastInsertId()], 201);
        break;

    // ── PUT /api/patients.php?id=X  → modifier
    case 'PUT':
        canWrite();
        if (!$id) error('ID requis');
        $b = getBody();
        requireField($b, 'nom', 'prenom', 'date_naissance');
        $st = $db->prepare("
            UPDATE Patient SET
              nom=?, prenom=?, date_naissance=?, sexe=?, adresse=?,
              telephone=?, email=?, numero_secu=?, mutuelle=?,
              personne_a_contacter=?, id_service=?
            WHERE id_patient=?");
        $st->execute([
            $b['nom'], $b['prenom'], $b['date_naissance'],
            $b['sexe'] ?? null, $b['adresse'] ?? null,
            $b['telephone'] ?? null, $b['email'] ?? null,
            $b['numero_secu'] ?? null, $b['mutuelle'] ?? null,
            $b['personne_a_contacter'] ?? null,
            $b['id_service'] ?? null, $id,
        ]);
        success(['updated' => $st->rowCount()]);
        break;

    // ── DELETE /api/patients.php?id=X
    case 'DELETE':
        canDelete();
        if (!$id) error('ID requis');
        $st = $db->prepare("DELETE FROM Patient WHERE id_patient=?");
        $st->execute([$id]);
        success(['deleted' => $st->rowCount()]);
        break;

    default:
        error('Méthode non supportée', 405);
}
