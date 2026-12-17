<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
function json_response(array $data, int $status=200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): array {
    $u = current_user();
    if (!$u) json_response(['error'=>'Authentication required'], 401);
    return $u;
}
function require_role(array $roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) json_response(['error'=>'You do not have permission to perform this action'], 403);
    return $u;
}
function body_json(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    if (!is_array($data)) json_response(['error'=>'Request body must be valid JSON'], 400);
    return $data;
}
function clean_string(mixed $v, int $max=255): string {
    return mb_substr(trim((string)$v), 0, $max);
}
function valid_email(string $email): bool { return (bool)filter_var($email, FILTER_VALIDATE_EMAIL); }
function api_method(): string { return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'); }
