<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
function flash_set(string $key, string $msg): void { $_SESSION['flash'][$key] = $msg; }
function flash_get(string $key): ?string {
    $m = $_SESSION['flash'][$key] ?? null;
    if ($m !== null) unset($_SESSION['flash'][$key]);
    return $m;
}
