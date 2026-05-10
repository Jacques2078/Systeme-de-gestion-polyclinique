<?php
// ============================================================
//  SGIP — API Examens Complémentaires
//  Route : /backend/api/examens.php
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
        $sql = "SELECT e.*,
                       CONCAT(p.nom,' ',p.prenom) AS patient_nom,
                       CONCAT(m.nom,' ',m.prenom) AS medecin_nom
                FROM ExamenComplementaire e
                JOIN Patient  p ON p.id_patient  = e.id_patient
                JOIN Employe  m ON m.id_employe  = e.id_prescripteur
                WHERE 1=1";
        $params = [];
        if ($id)  { $sql .= " AND e.id_examen=?";   $params[] = $id; }
        if ($pid) { $sql .= " AND e.id_patient=?";  $params[] = $pid; }
        $sql .= " ORDER BY e.date_examen DESC LIMIT 200";
        $st = $db->prepare($sql); $st->execute($params);
        $rows = $st->fetchAll();
        success($id ? ($rows[0] ?? null) : $rows);
        break;

    case 'POST':
        canWrite();
        $b = getBody();
        requireField($b, 'type_examen', 'date_examen', 'id_patient', 'id_prescripteur');
        $st = $db->prepare("INSERT INTO ExamenComplementaire
            (type_examen, date_examen, resultat, id_patient, id_prescripteur)
            VALUES (?,?,?,?,?)");
        $st->execute([$b['type_examen'],$b['date_examen'],$b['resultat']??null,$b['id_patient'],$b['id_prescripteur']]);
        success(['id_examen' => $db->lastInsertId()], 201);
        break;

    case 'PUT':
        canWrite();
        if (!$id) error('ID requis');
        $b = getBody();
        $st = $db->prepare("UPDATE ExamenComplementaire SET type_examen=?,date_examen=?,resultat=? WHERE id_examen=?");
        $st->execute([$b['type_examen'],$b['date_examen'],$b['resultat']??null,$id]);
        success(['updated' => $st->rowCount()]);
        break;

    case 'DELETE':
        canDelete();
        if (!$id) error('ID requis');
        $db->prepare("DELETE FROM ExamenComplementaire WHERE id_examen=?")->execute([$id]);
        success(['deleted' => true]);
        break;

    default: error('Méthode non supportée', 405);
}
