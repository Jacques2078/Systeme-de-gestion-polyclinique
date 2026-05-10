<?php
// ============================================================
//  SGIP — API Consultations
//  Route : /backend/api/consultations.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
setCORS();

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id'])         ? (int)$_GET['id']         : null;
$pid    = isset($_GET['id_patient']) ? (int)$_GET['id_patient'] : null;
$mid    = isset($_GET['id_medecin']) ? (int)$_GET['id_medecin'] : null;

switch ($method) {

    case 'GET':
        $sql = "SELECT c.*,
                       CONCAT(p.nom,' ',p.prenom) AS patient_nom,
                       CONCAT(e.nom,' ',e.prenom) AS medecin_nom,
                       f.statut_paiement, f.montant_total
                FROM Consultation c
                JOIN Patient  p ON p.id_patient  = c.id_patient
                JOIN Employe  e ON e.id_employe  = c.id_medecin
                LEFT JOIN Facture f ON f.id_consultation = c.id_consultation
                WHERE 1=1";
        $params = [];
        if ($id)  { $sql .= " AND c.id_consultation=?"; $params[] = $id; }
        if ($pid) { $sql .= " AND c.id_patient=?";      $params[] = $pid; }
        if ($mid) { $sql .= " AND c.id_medecin=?";      $params[] = $mid; }
        $sql .= " ORDER BY c.date_consultation DESC LIMIT 200";
        $st = $db->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();
        success($id ? ($rows[0] ?? null) : $rows);
        break;

    case 'POST':
        canWrite();
        $b = getBody();
        requireField($b, 'date_consultation', 'id_patient', 'id_medecin');
        $st = $db->prepare("
            INSERT INTO Consultation
              (date_consultation, motif, diagnostic, prescription,
               compte_rendu, id_patient, id_medecin)
            VALUES (?,?,?,?,?,?,?)");
        $st->execute([
            $b['date_consultation'], $b['motif'] ?? null,
            $b['diagnostic'] ?? null, $b['prescription'] ?? null,
            $b['compte_rendu'] ?? null,
            $b['id_patient'], $b['id_medecin'],
        ]);
        success(['id_consultation' => $db->lastInsertId()], 201);
        break;

    case 'PUT':
        canWrite();
        if (!$id) error('ID requis');
        $b = getBody();
        $st = $db->prepare("
            UPDATE Consultation SET
              date_consultation=?, motif=?, diagnostic=?,
              prescription=?, compte_rendu=?
            WHERE id_consultation=?");
        $st->execute([
            $b['date_consultation'], $b['motif'] ?? null,
            $b['diagnostic'] ?? null, $b['prescription'] ?? null,
            $b['compte_rendu'] ?? null, $id,
        ]);
        success(['updated' => $st->rowCount()]);
        break;

    case 'DELETE':
        canDelete();
        if (!$id) error('ID requis');
        $db->prepare("DELETE FROM Consultation WHERE id_consultation=?")->execute([$id]);
        success(['deleted' => true]);
        break;

    default: error('Méthode non supportée', 405);
}
