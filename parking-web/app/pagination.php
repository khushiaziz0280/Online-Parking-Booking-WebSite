<?php
function paginate_params(int $defaultPerPage = 10): array {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, (int)($_GET['per_page'] ?? $defaultPerPage));
    $offset = ($page - 1) * $perPage;
    return [$page, $perPage, $offset];
}
function render_pager(int $page, int $perPage, int $total, string $baseUrl): string {
    $pages = max(1, (int)ceil($total / $perPage));
    $prev = max(1, $page - 1);
    $next = min($pages, $page + 1);
    $q = fn($p) => htmlspecialchars($baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . "page=$p&per_page=$perPage", ENT_QUOTES, 'UTF-8');
    return '<div class="footer-note">Page ' . $page . ' of ' . $pages . ' • ' .
           '<a class="actions" href="' . $q($prev) . '">Prev</a> | ' .
           '<a class="actions" href="' . $q($next) . '">Next</a></div>';
}
