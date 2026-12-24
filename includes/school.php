<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS — Step 10: school-info modules.
 * Three lean entity modules that are NOT part of the Stage-10 content
 * family (no slugs / scheduling / pretty detail URLs — they hydrate
 * existing public pages instead):
 *   faculty  → /academics/faculty + profile pages   (perm: faculty.*)
 *   policies → /policies "Policy Documents" section (perm: settings.*)
 *   links    → the "Important Links" footer list    (perm: settings.*)
 * Public delivery: api/public/page-data.php → window.HCGS_PAGE,
 * merged over the static placeholder data by main.js / inner.js.
 */
declare(strict_types=1);

function school_modules(): array {
    static $m = null;
    if ($m !== null) return $m;
    $m = [
        'faculty' => [
            'table' => 'faculty', 'perm_view' => 'faculty.view', 'perm_manage' => 'faculty.manage',
            'label' => 'Faculty', 'one' => 'faculty member',
            'list'  => '/admin/school/faculty/',
            'form'  => '/admin/school/faculty/form',
            'icon'  => 'faculty',
            'search' => ['name', 'designation', 'department', 'qualification'],
            /* field schema: name => [label, type, required, hint, extra] */
            'fields' => [
                'name'          => ['Full name', 'text', true, '', ['max' => 120]],
                'designation'   => ['Designation', 'text', true, 'E.g. Head of Department, Senior Teacher, Principal.', ['max' => 120]],
                'department'    => ['Department', 'select', true, '', ['options' => ['English', 'Mathematics', 'Science', 'Social Science', 'Languages', 'Computer Technology', 'Arts & Activities', 'Physical Education', 'Administration', 'Other']]],
                'qualification' => ['Qualification', 'text', false, 'E.g. M.Sc. Physics, B.Ed.', ['max' => 160]],
                'experience'    => ['Experience', 'text', false, 'E.g. 12 years.', ['max' => 120]],
                'interests'     => ['Academic interests', 'text', false, '', ['max' => 255]],
                'bio'           => ['Short bio', 'textarea', false, 'Two or three sentences — supplied by the school.', []],
                'photo'         => ['Portrait photo', 'upload:image', false, 'JPG, PNG or WebP — max 5 MB. A neutral placeholder shows until a photo is set.', []],
                'email'         => ['E-mail (optional)', 'email', false, 'Only published on the profile page when filled in.', ['max' => 190]],
                'phone'         => ['Phone (optional)', 'text', false, '', ['max' => 30]],
            ],
        ],
        'policies' => [
            'table' => 'policies', 'perm_view' => 'settings.view', 'perm_manage' => 'policies.manage',
            'label' => 'Policies', 'one' => 'policy',
            'list'  => '/admin/school/policies/',
            'form'  => '/admin/school/policies/form',
            'icon'  => 'doc',
            'search' => ['title', 'category', 'summary'],
            'fields' => [
                'title'    => ['Policy title', 'text', true, 'E.g. Anti-Ragging Policy, POCSO Policy.', ['max' => 190]],
                'category' => ['Category', 'select', true, '', ['options' => ['Statutory', 'Safety & Wellbeing', 'Academic', 'Administration', 'Privacy', 'Terms', 'General']]],
                'summary'  => ['Short summary', 'textarea', false, 'One or two lines shown in the public list.', ['rows' => 2, 'max' => 500]],
                'body'     => ['Policy text (optional)', 'textarea', false, 'Paste the approved text here when there is no PDF. Published verbatim.', ['rows' => 10]],
                'file_path' => ['Policy document (optional)', 'upload:document', false, 'PDF, DOC or DOCX — max 10 MB. When a document is attached the public list links to it.', ['name_field' => 'original_filename']],
            ],
        ],
        'links' => [
            'table' => 'important_links', 'perm_view' => 'settings.view', 'perm_manage' => 'links.manage',
            'label' => 'Important Links', 'one' => 'link',
            'list'  => '/admin/school/links/',
            'form'  => '/admin/school/links/form',
            'icon'  => 'link',
            'search' => ['title', 'url'],
            'fields' => [
                'title' => ['Link title', 'text', true, 'Shown in the site footer, e.g. CBSE Official Website.', ['max' => 120]],
                'url'   => ['URL', 'url', true, 'Full address including https:// — internal paths like /admissions/ also work.', ['max' => 500]],
            ],
        ],
    ];
    return $m;
}

function school_module(string $key): ?array {
    return school_modules()[$key] ?? null;
}

/** Columns every school table shares. */
function school_common_fields(): array {
    return ['sort_order', 'status'];
}

/** Validate + normalise one field value; returns [value, errorOrNull]. */
function school_validate_field(string $module, string $name, array $def, $raw): array {
    [$label, $type, $required, , $extra] = $def;
    $max = (int) ($extra['max'] ?? ($type === 'textarea' ? 5000 : 255));
    if (str_starts_with($type, 'upload')) {
        /* Media uploads happen through /api/media/upload.php before save;
           the form then posts the stored /media/… URL. */
        $v = is_string($raw) ? trim($raw) : '';
        if ($v !== '' && !preg_match('#^/media/[A-Za-z0-9/_.-]+$#', $v)) {
            return ['', $label . ': invalid media path.'];
        }
        return [$v, null];
    }
    $v = is_string($raw) ? trim($raw) : (is_scalar($raw) ? (string) $raw : '');
    if ($required && $v === '') return ['', 'Please fill in ' . mb_strtolower($label) . '.'];
    if ($v !== '') {
        if (mb_strlen($v) > $max) return [$v, $label . ': too long (max ' . $max . ' characters).'];
        if ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) return [$v, $label . ': invalid e-mail address.'];
        if ($type === 'url' && !preg_match('#^(https?://|/|mailto:|tel:)#i', $v)) return [$v, $label . ': must start with https:// (or / for internal pages).'];
        if ($type === 'select' && !in_array($v, $extra['options'] ?? [], true)) return [$v, $label . ': choose one of the listed options.'];
    }
    return [$v, null];
}

/** Public payload rows for api/public/page-data.php (published only). */
function school_public_rows(string $module): array {
    $mod = school_module($module);
    if (!$mod) return [];
    try {
        $rows = db()->query('SELECT * FROM ' . $mod['table'] . "
                             WHERE status = 'published' AND deleted_at IS NULL
                             ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('page-data ' . $module . ': ' . $e->getMessage());
        return [];   // table missing (migration not run yet) — public pages keep static data
    }
    $out = [];
    foreach ($rows as $r) {
        if ($module === 'faculty') {
            $out[] = [
                'id'            => 'db-' . (int) $r['id'],
                'name'          => $r['name'],
                'designation'   => $r['designation'],
                'department'    => $r['department'],
                'qualification' => $r['qualification'],
                'experience'    => $r['experience'],
                'interests'     => $r['interests'],
                'bio'           => (string) ($r['bio'] ?? ''),
                'photo'         => $r['photo'] !== '' ? $r['photo'] : '/assets/images/portrait.svg',
                'alt'           => 'Portrait photograph of ' . $r['name'],
                'email'         => (string) ($r['email'] ?? ''),
                'phone'         => (string) ($r['phone'] ?? ''),
            ];
        } elseif ($module === 'policies') {
            $out[] = [
                'id'       => (int) $r['id'],
                'title'    => $r['title'],
                'category' => $r['category'],
                'summary'  => $r['summary'],
                'body'     => $r['file_path'] === '' ? (string) ($r['body'] ?? '') : '',
                'url'      => $r['file_path'],
                'name'     => $r['original_filename'] !== '' ? $r['original_filename'] : basename($r['file_path']),
            ];
        } else {
            $out[] = ['title' => $r['title'], 'url' => $r['url']];
        }
    }
    return $out;
}
