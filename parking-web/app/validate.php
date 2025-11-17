<?php
function dt_valid(string $s): bool {
    // Accepts 'YYYY-MM-DD HH:MM:SS' or 'YYYY-MM-DDTHH:MM' from HTML5 datetime-local
    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/', $s);
}
function to_mysql_dt(string $s): string {
    // Normalize to 'YYYY-MM-DD HH:MM:00' if seconds missing
    $s = str_replace('T', ' ', $s);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $s)) return $s . ':00';
    return $s;
}
