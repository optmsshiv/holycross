<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - reusable UI components (Stage 9)
 * Presentation helpers ONLY: no database queries live here (brief §12).
 * Every helper returns an HTML string; callers pass pre-escaped values
 * (or plain text which these helpers escape with e()).
 */
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

/* ------------------------------------------------------------------ *
 * STATUS SYSTEM (brief §16/§26)
 * Canonical content statuses for every future CMS module.
 * ------------------------------------------------------------------ */
function content_statuses(): array {
    return ['draft', 'published', 'scheduled', 'archived'];
}

/**
 * Consistent status pill. Knows content statuses (draft/published/
 * scheduled/archived) and account statuses (active/inactive/suspended).
 * Unknown values render neutrally — never a fake meaning.
 */
function adm_status_badge(string $status): string {
    $known = ['draft', 'published', 'scheduled', 'archived', 'active', 'inactive', 'suspended', 'success', 'failed', 'pending'];
    $s = strtolower(trim($status));
    $cls = in_array($s, $known, true) ? $s : 'neutral';
    return '<span class="adm-badge adm-badge--' . $cls . '">' . e(ucfirst($s !== '' ? $s : $status)) . '</span>';
}

/* ------------------------------------------------------------------ *
 * PAGE HEADER (brief §11)
 * ------------------------------------------------------------------ */
/**
 * adm_page_header(['title'=>…, 'description'=>…, 'primary_action'=>
 * ['label'=>…,'href'=>…]|['label'=>…,'attrs'=>…], 'secondary_action'=>…])
 * Actions: 'href' renders a link button; 'attrs' renders <button …>.
 */
function adm_page_header(array $o): string {
    $h = '<div class="adm-page-head"><div class="adm-page-head__text">';
    $h .= '<h2 class="adm-page-head__title">' . e((string) ($o['title'] ?? '')) . '</h2>';
    if (!empty($o['description'])) {
        $h .= '<p class="adm-page-head__desc">' . e((string) $o['description']) . '</p>';
    }
    $h .= '</div>';
    $acts = array_filter([$o['primary_action'] ?? null, $o['secondary_action'] ?? null]);
    if ($acts) {
        $h .= '<div class="adm-page-head__actions">';
        $first = true;
        foreach ($acts as $a) {
            if (!is_array($a) || empty($a['label'])) continue;
            $cls = 'adm-btn ' . ($first ? '' : 'adm-btn--ghost ');
            if (!empty($a['href'])) {
                $h .= '<a class="' . trim($cls) . '" href="' . e_url((string) $a['href']) . '">' . e($a['label']) . '</a>';
            } else {
                $h .= '<button class="' . trim($cls) . '" type="button" ' . ($a['attrs'] ?? '') . '>' . e($a['label']) . '</button>';
            }
            $first = false;
        }
        $h .= '</div>';
    }
    return $h . '</div>';
}

/* ------------------------------------------------------------------ *
 * EMPTY / ERROR / LOADING STATES (brief §21-§23)
 * ------------------------------------------------------------------ */
function adm_empty_state(string $title, string $description = '', string $icon = '', string $actionHtml = ''): string {
    $h = '<div class="adm-state adm-state--empty">';
    if ($icon !== '') $h .= '<svg class="adm-state__icon" aria-hidden="true"><use href="#i-' . e($icon) . '"/></svg>';
    $h .= '<p class="adm-state__title">' . e($title) . '</p>';
    if ($description !== '') $h .= '<p class="adm-state__desc">' . e($description) . '</p>';
    if ($actionHtml !== '') $h .= '<div class="adm-state__action">' . $actionHtml . '</div>';   // pre-escaped HTML
    return $h . '</div>';
}

/**
 * Error state. Kinds: server | network | permission | session.
 * $actionHtml: pre-escaped retry button / link, e.g.
 *   '<button class="adm-btn adm-btn--ghost adm-btn--sm" data-retry>Try again</button>'
 */
function adm_error_state(string $kind, string $message = '', string $actionHtml = ''): string {
    $defaults = [
        'server'     => ['Something went wrong on our side.', 'The problem has been logged. Please try again.'],
        'network'    => ['Cannot reach the server.', 'Check your connection, then try again.'],
        'permission' => ['You do not have access to this.', 'Your role lacks the required permission. If this seems wrong, contact an administrator.'],
        'session'    => ['Your session has expired.', 'Please sign in again to continue.'],
    ];
    [$t, $d] = $defaults[$kind] ?? $defaults['server'];
    if ($kind === 'session' && $actionHtml === '') {
        $actionHtml = '<a class="adm-btn adm-btn--sm" href="/admin/login.php">Sign in</a>';
    }
    $h = '<div class="adm-state adm-state--err" role="alert">';
    $h .= '<svg class="adm-state__icon" aria-hidden="true"><use href="#i-alert"/></svg>';
    $h .= '<p class="adm-state__title">' . e($t) . '</p>';
    $h .= '<p class="adm-state__desc">' . e($message !== '' ? $message : $d) . '</p>';
    if ($actionHtml !== '') $h .= '<div class="adm-state__action">' . $actionHtml . '</div>';
    return $h . '</div>';
}

/**
 * Skeleton placeholders (brief §22). Types: text | stat | table | activity.
 * Used by JS while a region loads; purely decorative (aria-hidden).
 */
function adm_skeleton(string $type = 'text', int $lines = 3): string {
    $lines = max(1, min(12, $lines));
    $h = '<div class="adm-skel adm-skel--' . e($type) . '" aria-hidden="true">';
    if ($type === 'stat') {
        $h .= '<span class="adm-skel__n"></span><span class="adm-skel__l"></span>';
    } elseif ($type === 'table') {
        for ($i = 0; $i < $lines; $i++) $h .= '<span class="adm-skel__row"></span>';
    } elseif ($type === 'activity') {
        for ($i = 0; $i < $lines; $i++) $h .= '<span class="adm-skel__line adm-skel__line--w' . (60 + ($i * 13) % 40) . '"></span>';
    } else {
        for ($i = 0; $i < $lines; $i++) $h .= '<span class="adm-skel__line adm-skel__line--w' . (55 + ($i * 17) % 45) . '"></span>';
    }
    return $h . '</div>';
}

/* ------------------------------------------------------------------ *
 * SEARCH + FILTERS (brief §14-§15)
 * ------------------------------------------------------------------ */
/**
 * GET search form. opts: action, q, placeholder, id, hidden (k=>v pass-through),
 * label. Clear link appears when a query is active.
 */
function adm_search_bar(array $o = []): string {
    $action = (string) ($o['action'] ?? '');
    $q = (string) ($o['q'] ?? '');
    $id = (string) ($o['id'] ?? 'q');
    $h = '<form class="adm-search" method="get" action="' . e_url($action !== '' ? $action : '#') . '" role="search">';
    foreach ((array) ($o['hidden'] ?? []) as $k => $v) {
        if ($k === 'q' || $k === 'page') continue;
        $h .= '<input type="hidden" name="' . e((string) $k) . '" value="' . e((string) $v) . '">';
    }
    $h .= '<label class="sr-only" for="' . e($id) . '">' . e((string) ($o['label'] ?? 'Search')) . '</label>';
    $h .= '<input class="adm-control adm-search__input" type="search" id="' . e($id) . '" name="q"'
        . ' value="' . e($q) . '" placeholder="' . e((string) ($o['placeholder'] ?? 'Search…')) . '"'
        . ' autocomplete="off" data-search-input>';
    $h .= '<button class="adm-btn adm-search__go" type="submit">Search</button>';
    if ($q !== '') {
        $h .= '<a class="adm-btn adm-btn--ghost adm-search__clear" href="' . e_url($action !== '' ? $action : '#') . '">Clear</a>';
    }
    return $h . '</form>';
}

/**
 * Filter bar (GET). $filters: list of ['name','label','options'=>[value=>label],'value'].
 * Extensible: any select/filter set can be passed; date ranges use two
 * date inputs named <name>_from / <name>_to.
 */
function adm_filter_bar(array $filters, string $action, array $extraButtonsHtml = []): string {
    $h = '<form class="adm-filters" method="get" action="' . e_url($action) . '">';
    foreach ($filters as $f) {
        $name = (string) $f['name'];
        if (($f['type'] ?? 'select') === 'daterange') {
            $h .= '<div class="adm-field adm-filters__field"><label for="' . e($name) . '_from">' . e((string) $f['label']) . '</label>'
                . '<span class="adm-filters__range">'
                . '<input class="adm-control" type="date" id="' . e($name) . '_from" name="' . e($name) . '_from" value="' . e((string) ($f['from'] ?? '')) . '">'
                . '<input class="adm-control" type="date" id="' . e($name) . '_to" name="' . e($name) . '_to" value="' . e((string) ($f['to'] ?? '')) . '" aria-label="' . e((string) $f['label']) . ' (end)">'
                . '</span></div>';
            continue;
        }
        $h .= '<div class="adm-field adm-filters__field"><label for="' . e($name) . '">' . e((string) $f['label']) . '</label>'
            . '<select class="adm-control" id="' . e($name) . '" name="' . e($name) . '" data-autosubmit>';
        foreach ((array) $f['options'] as $val => $label) {
            $sel = ((string) ($f['value'] ?? '')) === (string) $val ? ' selected' : '';
            $h .= '<option value="' . e((string) $val) . '"' . $sel . '>' . e((string) $label) . '</option>';
        }
        $h .= '</select></div>';
    }
    // keep search query through filter changes
    $q = $_GET['q'] ?? '';
    if (is_string($q) && $q !== '') $h .= '<input type="hidden" name="q" value="' . e($q) . '">';
    $h .= '<noscript><button class="adm-btn" type="submit">Apply</button></noscript>';
    foreach ($extraButtonsHtml as $b) $h .= $b;   // pre-escaped HTML (action links etc.)
    return $h . '</form>';
}

/* ------------------------------------------------------------------ *
 * PAGINATION (brief §13)
 * ------------------------------------------------------------------ */
/**
 * Validate + normalise pagination input. Never negative, never silly:
 * page ≥ 1 (clamped to total_pages), per_page 1..100.
 * Returns ['page','per_page','total','total_pages','offset'].
 */
function paginate($page, $perPage, int $total): array {
    $perPage = (int) $perPage;
    if ($perPage < 1)   $perPage = 12;
    if ($perPage > 100) $perPage = 100;
    $total = max(0, $total);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = (int) $page;
    if (!is_numeric($page) || $page < 1) $page = 1;
    if ($page > $pages) $page = $pages;
    return [
        'page' => $page, 'per_page' => $perPage, 'total' => $total,
        'total_pages' => $pages, 'offset' => ($page - 1) * $perPage,
    ];
}

/**
 * Pager links preserving the current query string.
 * $baseUrl kept for Stage-8 call compatibility (explicit query base).
 */
function adm_pager(int $page, int $pages, string $baseUrl = ''): string {
    if ($pages <= 1) return '';
    if ($baseUrl === '') {
        $get = $_GET;
        $build = function (int $p) use ($get) {
            $get['page'] = $p;
            return e_url('?' . http_build_query($get));
        };
    } else {
        $build = fn(int $p) => e_url($baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . 'page=' . $p);
    }
    $h = '<nav class="adm-pager" aria-label="Pagination">';
    $h .= $page > 1 ? '<a href="' . $build($page - 1) . '">Previous</a>' : '<span aria-disabled="true">Previous</span>';
    $from = max(1, $page - 2); $to = min($pages, $from + 4); $from = max(1, $to - 4);
    for ($i = $from; $i <= $to; $i++) {
        $h .= $i === $page ? '<span class="is-current" aria-current="page">' . $i . '</span>'
                           : '<a href="' . $build($i) . '">' . $i . '</a>';
    }
    $h .= $page < $pages ? '<a href="' . $build($page + 1) . '">Next</a>' : '<span aria-disabled="true">Next</span>';
    return $h . '</nav>';
}

/* ------------------------------------------------------------------ *
 * DATA TABLE (brief §12) — presentation only; rows come pre-built.
 * ------------------------------------------------------------------ */
/**
 * adm_table([
 *   'columns' => [['label'=>'Name','class'=>''], …],
 *   'rows'    => [['id'=>3,'cells'=>['<escaped html>', …]], …],
 *   'bulk'    => bool,                 // checkbox column + selection bar
 *   'bulk_actions' => '<button …>',    // pre-escaped HTML shown when rows selected
 *   'empty'   => adm_empty_state(…),   // pre-escaped HTML when no rows
 *   'caption' => '…',                  // sr-only table caption
 * ])
 * Cells MUST be escaped by the caller (they may contain markup like badges).
 */
function adm_table(array $cfg): string {
    $cols = (array) ($cfg['columns'] ?? []);
    $rows = (array) ($cfg['rows'] ?? []);
    $bulk = !empty($cfg['bulk']);
    $span = count($cols) + ($bulk ? 1 : 0);
    $h = '<div class="adm-tableblock"><div class="adm-table-wrap">';
    $h .= '<table class="adm-table' . ($bulk ? ' adm-table--bulk' : '') . '">';
    if (!empty($cfg['caption'])) $h .= '<caption class="sr-only">' . e((string) $cfg['caption']) . '</caption>';
    $h .= '<thead><tr>';
    if ($bulk) {
        $h .= '<th scope="col" class="adm-table__check"><span class="sr-only">Select</span>'
            . '<input type="checkbox" data-check-all aria-label="Select all rows on this page"></th>';
    }
    foreach ($cols as $c) {
        $h .= '<th scope="col"' . (!empty($c['class']) ? ' class="' . e($c['class']) . '"' : '') . '>'
            . e((string) ($c['label'] ?? '')) . '</th>';
    }
    $h .= '</tr></thead><tbody>';
    if (!$rows) {
        $h .= '<tr><td colspan="' . $span . '">'
            . ($cfg['empty'] ?? adm_empty_state('No records found', 'Nothing matches the current filters.'))
            . '</td></tr>';
    }
    foreach ($rows as $r) {
        $h .= '<tr>';
        if ($bulk) {
            $h .= '<td class="adm-table__check"><input type="checkbox" class="adm-row-check" value="'
                . e((string) ($r['id'] ?? '')) . '" aria-label="Select row ' . e((string) ($r['id'] ?? '')) . '"></td>';
        }
        foreach ((array) ($r['cells'] ?? []) as $cell) $h .= '<td>' . $cell . '</td>';
        $h .= '</tr>';
    }
    $h .= '</tbody></table></div>';
    if ($bulk) {
        $h .= '<div class="adm-bulkbar" data-bulk-bar hidden>'
            . '<span data-bulk-count>0 selected</span>'
            . ($cfg['bulk_actions'] ?? '')
            . '</div>';
    }
    return $h . '</div>';   // .adm-tableblock
}

/* ------------------------------------------------------------------ *
 * FORM FIELD HELPERS (brief §17) — extend Stage 8's adm_field().
 * All share the .adm-field / .adm-control / [data-err] conventions the
 * Stage 8 JS bridge already understands.
 * ------------------------------------------------------------------ */
function adm_field(string $id, string $label, string $type, string $value = '', bool $required = false, string $hint = '', string $error = ''): string {
    $req = $required ? ' <span class="req" aria-hidden="true">*</span>' : '';
    $h = '<div class="adm-field" data-field="' . e($id) . '"><label for="' . e($id) . '">' . e($label) . $req . '</label>';
    $h .= '<input class="adm-control" type="' . e($type) . '" id="' . e($id) . '" name="' . e($id) . '" value="' . e($value) . '"'
        . ($required ? ' required aria-required="true"' : '') . '>'
        . adm_field_tail($hint, $error, $required);
    return $h;
}

function adm_textarea_field(string $id, string $label, string $value = '', bool $required = false, string $hint = '', int $rows = 4): string {
    $req = $required ? ' <span class="req" aria-hidden="true">*</span>' : '';
    $h = '<div class="adm-field" data-field="' . e($id) . '"><label for="' . e($id) . '">' . e($label) . $req . '</label>';
    $h .= '<textarea class="adm-control" id="' . e($id) . '" name="' . e($id) . '" rows="' . max(2, $rows) . '"'
        . ($required ? ' required aria-required="true"' : '') . '>' . e($value) . '</textarea>'
        . adm_field_tail($hint);
    return $h;
}

function adm_select_field(string $id, string $label, array $options, string $value = '', bool $required = false, string $hint = ''): string {
    $req = $required ? ' <span class="req" aria-hidden="true">*</span>' : '';
    $h = '<div class="adm-field" data-field="' . e($id) . '"><label for="' . e($id) . '">' . e($label) . $req . '</label>';
    $h .= '<select class="adm-control" id="' . e($id) . '" name="' . e($id) . '"' . ($required ? ' required aria-required="true"' : '') . '>';
    foreach ($options as $val => $text) {
        $h .= '<option value="' . e((string) $val) . '"' . ((string) $value === (string) $val ? ' selected' : '') . '>' . e((string) $text) . '</option>';
    }
    $h .= '</select>' . adm_field_tail($hint);
    return $h;
}

function adm_checkbox_field(string $id, string $label, bool $checked = false, string $hint = ''): string {
    $h = '<div class="adm-field adm-field--choice" data-field="' . e($id) . '">';
    $h .= '<label class="adm-choice" for="' . e($id) . '"><input type="checkbox" id="' . e($id) . '" name="' . e($id) . '" value="1"'
        . ($checked ? ' checked' : '') . '> <span>' . e($label) . '</span></label>'
        . adm_field_tail($hint);
    return $h;
}

function adm_radio_group(string $name, string $legend, array $options, string $value = '', string $hint = ''): string {
    $h = '<fieldset class="adm-field adm-field--choice" data-field="' . e($name) . '"><legend>' . e($legend) . '</legend>';
    foreach ($options as $val => $text) {
        $id = $name . '_' . preg_replace('/[^a-z0-9]/i', '_', (string) $val);
        $h .= '<label class="adm-choice" for="' . e($id) . '"><input type="radio" id="' . e($id) . '" name="' . e($name)
            . '" value="' . e((string) $val) . '"' . ((string) $value === (string) $val ? ' checked' : '') . '> <span>' . e((string) $text) . '</span></label>';
    }
    // NOTE: fieldset wrapper — must NOT use adm_field_tail() (it closes a div).
    if ($hint !== '') $h .= '<p class="adm-hint">' . e($hint) . '</p>';
    $h .= '<p class="adm-err" data-err hidden></p></fieldset>';
    return $h;
}

function adm_toggle_field(string $id, string $label, bool $on = false, string $hint = ''): string {
    $h = '<div class="adm-field adm-field--toggle" data-field="' . e($id) . '">';
    $h .= '<span class="adm-toggle"><input type="checkbox" role="switch" id="' . e($id) . '" name="' . e($id) . '" value="1"'
        . ($on ? ' checked' : '') . '><label for="' . e($id) . '"><span class="sr-only">' . e($label) . '</span></label></span>';
    $h .= '<span class="adm-toggle__label" id="' . e($id) . '_label">' . e($label) . '</span>'
        . adm_field_tail($hint);
    return $h;
}

/** File input styled as dropzone (frontend foundation; brief §24). */
function adm_upload_field(string $id, string $label, string $hint = '', string $accept = '', string $currentUrl = '', string $currentName = ''): string {
    $h = '<div class="adm-field" data-field="' . e($id) . '"><span class="adm-field__label" id="' . e($id) . '_label">' . e($label) . '</span>';
    /* Current-file preview (Step 4 fix): editing a record must SHOW its
       image/document instead of an empty dropzone. Images render as a
       thumbnail; documents as a named chip linking to the file. */
    $preview = '';
    if ($currentUrl !== '') {
        $name = $currentName !== '' ? $currentName : basename($currentUrl);
        if (preg_match('/\.(jpe?g|png|webp)$/i', $currentUrl)) {
            $preview = '<img class="adm-drop__preview" data-drop-preview src="' . e_url($currentUrl) . '" alt="">'
                     . '<span class="adm-drop__meta" data-drop-current>Current image: ' . e($name) . ' — choose a new file to replace it.</span>';
        } else {
            $preview = '<span class="adm-drop__preview adm-drop__preview--doc" data-drop-preview>'
                     . '<svg aria-hidden="true"><use href="#i-doc"/></svg>'
                     . '<a href="' . e_url($currentUrl) . '" target="_blank" rel="noopener">' . e($name) . '</a></span>'
                     . '<span class="adm-drop__meta" data-drop-current>Current attachment — choose a new file to replace it.</span>';
        }
    }
    $h .= '<div class="adm-drop" data-dropzone aria-labelledby="' . e($id) . '_label">'
        . '<input type="file" id="' . e($id) . '" name="' . e($id) . '"' . ($accept !== '' ? ' accept="' . e($accept) . '"' : '') . ' data-drop-input class="sr-only">'
        . ($preview !== '' ? $preview : '<img class="adm-drop__preview" data-drop-preview alt="" hidden>')
        . '<label class="adm-drop__inner" for="' . e($id) . '">'
        . '<svg class="adm-drop__icon" aria-hidden="true"><use href="#i-upload"/></svg>'
        . '<span class="adm-drop__text" data-drop-text>Drag a file here, or <span class="adm-drop__browse">browse</span></span>'
        . '<span class="adm-drop__meta" data-drop-meta hidden></span>'
        . '</label></div>'
        . adm_field_tail($hint !== '' ? $hint : 'The file uploads when you save. Validated server-side (type, size, integrity) and stored under a random name.');
    return $h;
}

function adm_field_tail(string $hint = '', string $error = '', bool $required = false): string {
    $h = '';
    if ($hint !== '')  $h .= '<p class="adm-hint">' . e($hint) . '</p>';
    $h .= '<p class="adm-err" data-err hidden>' . ($error !== '' ? e($error) : '') . '</p></div>';
    return $h;
}
