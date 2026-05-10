<?php
// ============================================================
//  SGIP — API Factures
//  Route : /backend/api/factures.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
setCORS();

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        $statut = $_GET['statut'] ?? '';
        $sql    = "SELECT f.*, CONCAT(p.nom,' ',p.prenom) AS patient_nom
                   FROM Facture f JOIN Patient p ON p.id_patient = f.id_patient
                   WHERE 1=1";
        $params = [];
        if ($id)     { $sql .= " AND f.id_facture=?";         $params[] = $id; }
        if ($statut) { $sql .= " AND f.statut_paiement=?";    $params[] = $statut; }
        $sql .= " ORDER BY f.date_edition DESC LIMIT 300";
        $st = $db->prepare($sql); $st->execute($params);
        $rows = $st->fetchAll();
        success($id ? ($rows[0] ?? null) : $rows);
        break;

    case 'POST':
        canWrite();
        $b = getBody();
        requireField($b, 'montant_total', 'date_edition', 'id_patient');
        $st = $db->prepare("
            INSERT INTO Facture (montant_total, montant_rembourse, date_edition,
                                 statut_paiement, id_patient, id_consultation)
            VALUES (?,?,?,?,?,?)");
        $st->execute([
            $b['montant_total'], $b['montant_rembourse'] ?? 0,
            $b['date_edition'],  $b['statut_paiement']  ?? 'impaye',
            $b['id_patient'],    $b['id_consultation']  ?? null,
        ]);
        success(['id_facture' => $db->lastInsertId()], 201);
        break;

    case 'PUT':
        canWrite();
        if (!$id) error('ID requis');
        $b = getBody();
        $st = $db->prepare("
            UPDATE Facture SET montant_total=?, montant_rembourse=?,
                               statut_paiement=? WHERE id_facture=?");
        $st->execute([
            $b['montant_total'], $b['montant_rembourse'] ?? 0,
            $b['statut_paiement'], $id,
        ]);
        success(['updated' => $st->rowCount()]);
        break;

    case 'DELETE':
        canDelete();
        if (!$id) error('ID requis');
        $db->prepare("DELETE FROM Facture WHERE id_facture=?")->execute([$id]);
        success(['deleted' => true]);
        break;

    default: error('Méthode non supportée', 405);
}
