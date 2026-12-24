<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS — Step 10: school-info modules.
 * Lean entity modules that are NOT part of the Stage-10 content
 * family (no slugs / scheduling / pretty detail URLs — they hydrate
 * existing public pages instead):
 * Batch 1 (Step 10):
 *   faculty  → /academics/faculty + profile pages   (perm: faculty.*)
 *   policies → /policies "Policy Documents" section (perm: settings.*)
 *   links    → the "Important Links" footer list    (perm: settings.*)
 * Batch 2 (Step 10b):
 *   departments → /academics/departments grid       (perm: academics.*)
 *   facilities  → /about/infrastructure cards       (perm: infrastructure.*)
 *   admissions  → the six /admissions data blocks   (perm: admissions.*)
 *   cbse        → /admissions/disclosure tables     (perm: cbse.*)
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
        'departments' => [
            'table' => 'departments', 'perm_view' => 'academics.view', 'perm_manage' => 'academics.manage',
            'label' => 'Academics', 'one' => 'department',
            'list'  => '/admin/academics/',
            'form'  => '/admin/academics/form',
            'icon'  => 'book',
            'search' => ['name', 'head', 'slug'],
            'fields' => [
                'slug'    => ['Department page', 'select', true, 'Each choice is one of the eight public department pages.', ['options' => ['english', 'mathematics', 'science', 'social-science', 'languages', 'computer-technology', 'arts-activities', 'physical-education']]],
                'name'    => ['Department name', 'text', true, 'E.g. Mathematics.', ['max' => 120]],
                'head'    => ['Head / Coordinator', 'text', false, 'Published only when the school supplies a name.', ['max' => 120]],
                'summary' => ['Description', 'textarea', false, 'A short description of the department — supplied by the school.', ['rows' => 5]],
                'photo'   => ['Department photo', 'upload:image', false, 'JPG, PNG or WebP — max 5 MB.', []],
            ],
        ],
        'facilities' => [
            'table' => 'facilities', 'perm_view' => 'infrastructure.view', 'perm_manage' => 'infrastructure.manage',
            'label' => 'Infrastructure', 'one' => 'facility',
            'list'  => '/admin/infrastructure/',
            'form'  => '/admin/infrastructure/form',
            'icon'  => 'building',
            'search' => ['title', 'category', 'summary'],
            'fields' => [
                'title'    => ['Facility name', 'text', true, 'E.g. Classrooms, Library, Science Laboratories.', ['max' => 120]],
                'category' => ['Category', 'select', true, '', ['options' => ['Academic', 'Sports', 'Arts', 'Technology', 'Campus', 'Other']]],
                'summary'  => ['Description', 'textarea', false, 'Published only after the school verifies it.', ['rows' => 4]],
                'photo'    => ['Facility photo', 'upload:image', false, 'JPG, PNG or WebP — max 5 MB. The card shows no image until one is set.', []],
            ],
        ],
        'admissions' => [
            'table' => 'admissions_content', 'perm_view' => 'admissions.view', 'perm_manage' => 'admissions.manage',
            'label' => 'Admissions', 'one' => 'admissions entry',
            'list'  => '/admin/admissions/',
            'form'  => '/admin/admissions/form',
            'icon'  => 'cap',
            'search' => ['title', 'body', 'type'],
            'type_field' => 'type',
            /* Per-type field labels — used by the admin form JS to relabel
               the generic columns as the editor switches `type`. */
            'type_labels' => [
                'step'     => ['title' => 'Step name', 'body' => 'Description', 'f1' => 'Requirement', 'f2' => '— unused —', 'f3' => '— unused —', 'f4' => '— unused —'],
                'class'    => ['title' => 'Class / Grade', 'body' => 'Eligibility', 'f1' => 'Admission status', 'f2' => 'Additional requirement', 'f3' => '— unused —', 'f4' => '— unused —'],
                'document' => ['title' => 'Document name', 'body' => 'Description', 'f1' => 'Type (e.g. PDF)', 'f2' => 'Meta line', 'f3' => '— unused —', 'f4' => '— unused —'],
                'date'     => ['title' => 'Label', 'body' => 'Note', 'f1' => 'Day (e.g. 12)', 'f2' => 'Month (e.g. May)', 'f3' => '— unused —', 'f4' => '— unused —'],
                'fee'      => ['title' => 'Class band', 'body' => 'Other charges', 'f1' => 'Frequency', 'f2' => 'Tuition', 'f3' => 'Admission fee', 'f4' => 'Annual fee'],
                'faq'      => ['title' => 'Question', 'body' => 'Answer', 'f1' => '— unused —', 'f2' => '— unused —', 'f3' => '— unused —', 'f4' => '— unused —'],
            ],
            'fields' => [
                'type'  => ['Entry type', 'select', true, 'Decides which public Admissions block the entry feeds.', ['options' => ['step', 'class', 'document', 'date', 'fee', 'faq']]],
                'title' => ['Title', 'text', true, 'Step name · class/grade · document name · date label · fee class band · FAQ question.', ['max' => 190]],
                'body'  => ['Details', 'textarea', false, 'Step description · eligibility · document description · date note · other charges · FAQ answer.', ['rows' => 4]],
                'f1'    => ['Field 1', 'text', false, 'Step requirement · admission status · document type · date day · fee frequency.', ['max' => 255]],
                'f2'    => ['Field 2', 'text', false, 'Class additional requirement · document meta line · date month · fee tuition.', ['max' => 255]],
                'f3'    => ['Field 3', 'text', false, 'Fee: admission fee.', ['max' => 255]],
                'f4'    => ['Field 4', 'text', false, 'Fee: annual fee.', ['max' => 255]],
            ],
        ],
        'cbse' => [
            'table' => 'cbse_disclosure', 'perm_view' => 'cbse.view', 'perm_manage' => 'cbse.manage',
            'label' => 'CBSE Disclosure', 'one' => 'disclosure row',
            'list'  => '/admin/cbse/',
            'form'  => '/admin/cbse/form',
            'icon'  => 'shield',
            'search' => ['label', 'value', 'section'],
            'type_field' => 'section',
            'fields' => [
                'section'   => ['Page section', 'select', true, 'General Information · Documents & Information · Results · Infrastructure & Staff.', ['options' => ['general', 'documents', 'results', 'staff']]],
                'label'     => ['Item', 'text', true, 'E.g. Affiliation Number, School Code, Principal.', ['max' => 190]],
                'value'     => ['Information', 'textarea', false, 'Published exactly as supplied — never estimated. For the Documents section this may be a full https:// URL.', ['rows' => 3]],
                'file_path' => ['Attached document (optional)', 'upload:document', false, 'PDF, DOC or DOCX — max 10 MB. Used by the Documents & Information section.', ['name_field' => 'original_filename']],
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
    if ($module === 'admissions') {
        /* grouped per public block; empty collections are omitted so
           admissions.js keeps the static placeholder for that block */
        $groups = ['steps' => [], 'classes' => [], 'documents' => [], 'dates' => [], 'fees' => [], 'faqs' => []];
        foreach ($rows as $g) {
            $ty   = (string) $g['type'];
            $body = (string) ($g['body'] ?? '');
            if ($ty === 'step')         $groups['steps'][]     = ['title' => $g['title'], 'desc' => $body, 'req' => $g['f1']];
            elseif ($ty === 'class')    $groups['classes'][]   = ['klass' => $g['title'], 'status' => $g['f1'], 'eligibility' => $body, 'additional' => $g['f2']];
            elseif ($ty === 'document') $groups['documents'][] = ['name' => $g['title'], 'type' => $g['f1'], 'meta' => $g['f2'], 'desc' => $body];
            elseif ($ty === 'date')     $groups['dates'][]     = ['label' => $g['title'], 'day' => $g['f1'], 'month' => $g['f2'], 'note' => $body];
            elseif ($ty === 'fee')      $groups['fees'][]      = ['klass' => $g['title'], 'frequency' => $g['f1'], 'tuition' => $g['f2'], 'admission' => $g['f3'], 'annual' => $g['f4'], 'other' => $body];
            elseif ($ty === 'faq')      $groups['faqs'][]      = ['q' => $g['title'], 'a' => $body];
        }
        return array_filter($groups);   // drop empty collections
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
        } elseif ($module === 'departments') {
            $out[] = [
                'slug'  => $r['slug'],
                'name'  => $r['name'],
                'desc'  => (string) ($r['summary'] ?? ''),
                'head'  => $r['head'] !== '' ? $r['head'] : '[Head / Coordinator]',
                'photo' => $r['photo'],
            ];
        } elseif ($module === 'facilities') {
            $out[] = [
                'title'    => $r['title'],
                'category' => $r['category'],
                'summary'  => (string) ($r['summary'] ?? ''),
                'photo'    => $r['photo'],
            ];
        } elseif ($module === 'cbse') {
            $sec = (string) $r['section'];
            $item = ['label' => $r['label'], 'value' => (string) ($r['value'] ?? '')];
            if ($r['file_path'] !== '') {
                $item['url']  = $r['file_path'];
                $item['name'] = $r['original_filename'] !== '' ? $r['original_filename'] : basename($r['file_path']);
            }
            $out[$sec][] = $item;
        } else {
            $out[] = ['title' => $r['title'], 'url' => $r['url']];
        }
    }
    if ($module === 'cbse') {
        /* normalise to the four section keys so the client can trust them */
        foreach (['general', 'documents', 'results', 'staff'] as $s) {
            if (!isset($out[$s])) $out[$s] = [];
        }
        $out = array_filter($out);   // drop empty sections
    }
    return $out;
}
