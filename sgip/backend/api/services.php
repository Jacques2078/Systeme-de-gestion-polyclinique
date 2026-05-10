<?php
// ============================================================
//  SGIP — API Services
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
setCORS();
$db = getDB(); $method = $_SERVER['REQUEST_METHOD']; $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
switch ($method) {
    case 'GET':
        if ($id) { $st=$db->prepare("SELECT * FROM Service WHERE id_service=?"); $st->execute([$id]); success($st->fetch()); }
        else { success($db->query("SELECT * FROM Service ORDER BY nom_service")->fetchAll()); }
        break;
    case 'POST': $b=getBody(); requireField($b,'nom_service');
        $st=$db->prepare("INSERT INTO Service (nom_service,responsable_service,nombre_lits) VALUES (?,?,?)");
        $st->execute([$b['nom_service'],$b['responsable_service']??null,$b['nombre_lits']??0]);
        success(['id_service'=>$db->lastInsertId()],201); break;
    case 'PUT': if(!$id)error('ID requis'); $b=getBody();
        $st=$db->prepare("UPDATE Service SET nom_service=?,responsable_service=?,nombre_lits=? WHERE id_service=?");
        $st->execute([$b['nom_service'],$b['responsable_service']??null,$b['nombre_lits']??0,$id]);
        success(['updated'=>$st->rowCount()]); break;
    case 'DELETE': if(!$id)error('ID requis');
        $db->prepare("DELETE FROM Service WHERE id_service=?")->execute([$id]); success(['deleted'=>true]); break;
    default: error('Méthode non supportée',405);
}
