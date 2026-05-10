<?php
// ============================================================
//  SGIP — API Dashboard (statistiques globales)
//  Route : /backend/api/dashboard.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
setCORS();

$db = getDB();

$stats = [];

// Comptages généraux
$stats['patients']      = $db->query("SELECT COUNT(*) FROM Patient")->fetchColumn();
$stats['medecins']      = $db->query("SELECT COUNT(*) FROM Employe WHERE poste LIKE '%médecin%' OR poste LIKE '%medecin%'")->fetchColumn();
$stats['consultations_jour'] = $db->query("SELECT COUNT(*) FROM Consultation WHERE DATE(date_consultation)=CURDATE()")->fetchColumn();
$stats['factures_impayees']  = $db->query("SELECT COUNT(*) FROM Facture WHERE statut_paiement='impaye'")->fetchColumn();

// CA du mois
$stats['ca_mois'] = $db->query("
    SELECT COALESCE(SUM(montant_total),0) FROM Facture
    WHERE MONTH(date_edition)=MONTH(CURDATE()) AND YEAR(date_edition)=YEAR(CURDATE())
")->fetchColumn();

// Consultations des 7 derniers jours (pour graphique)
$st = $db->query("
    SELECT DATE(date_consultation) AS jour, COUNT(*) AS total
    FROM Consultation
    WHERE date_consultation >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY jour ORDER BY jour");
$stats['consultations_semaine'] = $st->fetchAll();

// Répartition factures par statut
$st = $db->query("SELECT statut_paiement, COUNT(*) AS nb, SUM(montant_total) AS total
                  FROM Facture GROUP BY statut_paiement");
$stats['factures_repartition'] = $st->fetchAll();

// Services et occupation
$st = $db->query("
    SELECT s.nom_service, s.nombre_lits,
           COUNT(p.id_patient) AS patients_actuels
    FROM Service s
    LEFT JOIN Patient p ON p.id_service = s.id_service
    GROUP BY s.id_service");
$stats['services'] = $st->fetchAll();

success($stats);
