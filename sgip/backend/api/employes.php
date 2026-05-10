<?php
// ============================================================
//  SGIP — API Employés / Médecins
//  Route : /backend/api/employes.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
setCORS();

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {

    case 'GET':
        $poste  = $_GET['poste'] ?? '';
        $search = $_GET['q']     ?? '';
        $sql    = "SELECT e.*, s.nom_service
                   FROM Employe e
                   LEFT JOIN Service s ON s.id_service = e.id_service
                   WHERE 1=1";
        $params = [];
        if ($id)     { $sql .= " AND e.id_employe = ?";           $params[] = $id; }
        if ($poste)  { $sql .= " AND e.poste LIKE ?";             $params[] = "%$poste%"; }
        if ($search) { $sql .= " AND (e.nom LIKE ? OR e.prenom LIKE ?)";
                       $params[] = "%$search%"; $params[] = "%$search%"; }
        $sql .= " ORDER BY e.nom";
        $st = $db->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();
        success($id ? ($rows[0] ?? null) : $rows);
        break;

    case 'POST':
        canWrite();
        $b = getBody();
        requireField($b, 'nom', 'prenom', 'poste', 'date_embauche');
        $st = $db->prepare("
            INSERT INTO Employe (nom, prenom, poste, service_affectation,
                                 date_embauche, diplomes, id_service)
            VALUES (?,?,?,?,?,?,?)");
        $st->execute([
            $b['nom'], $b['prenom'], $b['poste'],
            $b['service_affectation'] ?? null,
            $b['date_embauche'], $b['diplomes'] ?? null,
            $b['id_service'] ?? null,
        ]);
        success(['id_employe' => $db->lastInsertId()], 201);
        break;

    case 'PUT':
        canWrite();
        if (!$id) error('ID requis');
        $b = getBody();
        $st = $db->prepare("
            UPDATE Employe SET nom=?, prenom=?, poste=?, service_affectation=?,
                               date_embauche=?, diplomes=?, id_service=?
            WHERE id_employe=?");
        $st->execute([
            $b['nom'], $b['prenom'], $b['poste'],
            $b['service_affectation'] ?? null,
            $b['date_embauche'], $b['diplomes'] ?? null,
            $b['id_service'] ?? null, $id,
        ]);
        success(['updated' => $st->rowCount()]);
        break;

    case 'DELETE':
        canDelete();
        if (!$id) error('ID requis');
        $st = $db->prepare("DELETE FROM Employe WHERE id_employe=?");
        $st->execute([$id]);
        success(['deleted' => $st->rowCount()]);
        break;

    default: error('Méthode non supportée', 405);
}
