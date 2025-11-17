<?php
require_once __DIR__ . '/config.php';

function redirect(string $path): void {
    header('Location: ' . rtrim(APP_URL, '/') . '/' . ltrim($path, '/'));
    exit;
}
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
