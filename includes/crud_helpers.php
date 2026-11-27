<?php
/** Reusable helpers for list/CRUD pages: pagination and small POST-button forms. */

/** @return array [page, pages, offset, perPage] - values are ints so they are safe to inline in LIMIT. */
function paginate(int $total, int $per = 10): array {
    $pages = max(1, (int)ceil($total / $per));
    $page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return [$page, $pages, ($page - 1) * $per, $per];
}

function pager(int $page, int $pages): string {
    if ($pages <= 1) return '';
    $q = $_GET; $out = '<nav class="mt-3"><ul class="pagination pagination-sm mb-0">';
    for ($i = 1; $i <= $pages; $i++) {
        $q['page'] = $i;
        $out .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="?'
              . e(http_build_query($q)) . '">' . $i . '</a></li>';
    }
    return $out . '</ul></nav>';
}

/** Small inline POST form rendered as a button (CSRF protected, optional confirm dialog). */
function post_button(string $action, array $hidden, string $label, string $class = 'btn-outline-secondary', string $confirm = ''): string {
    $h = csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '">';
    foreach ($hidden as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    $js = $confirm ? ' onsubmit="return confirm(\'' . e(addslashes($confirm)) . '\')"' : '';
    return '<form method="post" class="d-inline"' . $js . '>' . $h . '<button class="btn btn-sm ' . e($class) . '">' . $label . '</button></form>';
}

/** Parse an HTML datetime-local value into 'Y-m-d H:i:s' or null. */
function parse_dt(string $s): ?string {
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $s);
    return $d ? $d->format('Y-m-d H:i:s') : null;
}
function dt_input(?string $mysql): string { return $mysql ? date('Y-m-d\TH:i', strtotime($mysql)) : ''; }
