<?php
// ============================================================
//  SGIP — API Soins Infirmiers
//  Route : /backend/api/soins.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
setCORS();

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$pid    = isset($_GET['id_patient']) ? (int)$_GET['id_patient'] : null;

switch ($method) {
    case 'GET':
        $sql = "SELECT s.*,
                       CONCAT(p.nom,' ',p.prenom) AS patient_nom,
                       CONCAT(e.nom,' ',e.prenom) AS infirmier_nom
                FROM Soin s
                JOIN Patient  p ON p.id_patient = s.id_patient
                JOIN Employe  e ON e.id_employe = s.id_infirmier
                WHERE 1=1";
        $params = [];
        if ($id)  { $sql .= " AND s.id_soin=?";    $params[] = $id; }
        if ($pid) { $sql .= " AND s.id_patient=?"; $params[] = $pid; }
        $sql .= " ORDER BY s.date_soin DESC LIMIT 200";
        $st = $db->prepare($sql); $st->execute($params);
        $rows = $st->fetchAll();
        success($id ? ($rows[0] ?? null) : $rows);
        break;

    case 'POST':
        canWrite();
        $b = getBody();
        requireField($b, 'type_soin', 'date_soin', 'id_patient', 'id_infirmier');
        $st = $db->prepare("INSERT INTO Soin
            (type_soin, date_soin, constantes, observations, id_patient, id_infirmier)
            VALUES (?,?,?,?,?,?)");
        $st->execute([$b['type_soin'],$b['date_soin'],$b['constantes']??null,$b['observations']??null,$b['id_patient'],$b['id_infirmier']]);
        success(['id_soin' => $db->lastInsertId()], 201);
        break;

    case 'PUT':
        canWrite();
        if (!$id) error('ID requis');
        $b = getBody();
        $st = $db->prepare("UPDATE Soin SET type_soin=?,date_soin=?,constantes=?,observations=? WHERE id_soin=?");
        $st->execute([$b['type_soin'],$b['date_soin'],$b['constantes']??null,$b['observations']??null,$id]);
        success(['updated' => $st->rowCount()]);
        break;

    case 'DELETE':
        canDelete();
        if (!$id) error('ID requis');
        $db->prepare("DELETE FROM Soin WHERE id_soin=?")->execute([$id]);
        success(['deleted' => true]);
        break;

    default: error('Méthode non supportée', 405);
}
