<?php
function csrf_token_start(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function csrf_token(): string {
    csrf_token_start();
    return $_SESSION['csrf'];
}
function csrf_validate(?string $token): bool {
    csrf_token_start();
    return is_string($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}
