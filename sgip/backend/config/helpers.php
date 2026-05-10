<?php
// ============================================================
//  SGIP — Helpers partagés (CORS, réponses JSON, auth, droits)
// ============================================================

function setCORS(): void {
    header("Access-Control-Allow-Origin: *");
    header("Content-Type: application/json; charset=UTF-8");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Profil");
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
}

function success($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}

function error(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

function getBody(): array {
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

function requireField(array $body, string ...$fields): void {
    foreach ($fields as $f) {
        if (empty($body[$f])) error("Champ requis manquant : $f", 422);
    }
}

// ── Vérification des droits ───────────────────────────────────
// Le frontend envoie le profil dans l'en-tête X-Profil
// Hiérarchie : lecture < modification < administration
function getProfil(): string {
    return $_SERVER['HTTP_X_PROFIL'] ?? 'lecture';
}

function canWrite(): void {
    $profil = getProfil();
    if ($profil === 'lecture') {
        error('Accès refusé : votre profil "lecture" ne permet pas de modifier les données.', 403);
    }
}

function canDelete(): void {
    $profil = getProfil();
    if ($profil === 'lecture' || $profil === 'modification') {
        error('Accès refusé : seuls les administrateurs peuvent supprimer des données.', 403);
    }
}

function canAdmin(): void {
    $profil = getProfil();
    if ($profil !== 'administration') {
        error('Accès refusé : cette action nécessite un profil administrateur.', 403);
    }
}
