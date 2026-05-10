<?php
// ============================================================
//  SGIP — API Équipements
//  Route : /backend/api/equipements.php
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
        $sql    = "SELECT eq.*, s.nom_service
                   FROM Equipement eq
                   LEFT JOIN Service s ON s.id_service = eq.id_service
                   WHERE 1=1";
        $params = [];
        if ($id)     { $sql .= " AND eq.id_equipement=?";    $params[] = $id; }
        if ($statut) { $sql .= " AND eq.statut_disponibilite=?"; $params[] = $statut; }
        $sql .= " ORDER BY eq.nom_equipement";
        $st = $db->prepare($sql); $st->execute($params);
        $rows = $st->fetchAll();
        success($id ? ($rows[0] ?? null) : $rows);
        break;

    case 'POST':
        canWrite();
        $b = getBody();
        requireField($b, 'nom_equipement');
        $st = $db->prepare("INSERT INTO Equipement (nom_equipement,statut_disponibilite,localisation,id_service) VALUES (?,?,?,?)");
        $st->execute([$b['nom_equipement'],$b['statut_disponibilite']??'disponible',$b['localisation']??null,$b['id_service']??null]);
        success(['id_equipement' => $db->lastInsertId()], 201);
        break;

    case 'PUT':
        canWrite();
        if (!$id) error('ID requis');
        $b = getBody();
        $st = $db->prepare("UPDATE Equipement SET nom_equipement=?,statut_disponibilite=?,localisation=?,id_service=? WHERE id_equipement=?");
        $st->execute([$b['nom_equipement'],$b['statut_disponibilite']??'disponible',$b['localisation']??null,$b['id_service']??null,$id]);
        success(['updated' => $st->rowCount()]);
        break;

    case 'DELETE':
        canDelete();
        if (!$id) error('ID requis');
        $db->prepare("DELETE FROM Equipement WHERE id_equipement=?")->execute([$id]);
        success(['deleted' => true]);
        break;

    default: error('Méthode non supportée', 405);
}
