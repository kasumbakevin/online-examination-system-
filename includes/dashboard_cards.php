<?php
/** Renders a row of stat cards from [label => value]. */
function stat_cards(array $stats): void {
    echo '<div class="row g-3 mb-4">';
    foreach ($stats as $label => [$value, $icon]) {
        echo '<div class="col-6 col-lg-3"><div class="card stat-card"><div class="card-body d-flex justify-content-between align-items-center">'
           . '<div><div class="text-muted small">' . e($label) . '</div><div class="stat-value">' . e($value) . '</div></div>'
           . '<i class="bi bi-' . e($icon) . ' fs-2 text-secondary"></i></div></div></div>';
    }
    echo '</div>';
}
function scalar(string $sql, array $params = []) { $s = db()->prepare($sql); $s->execute($params); return $s->fetchColumn() ?: 0; }
