# Holy Cross Girls School — Website (Final / Stage 7)

Premium homepage (Stage 2) + internal page system (Stage 3) on the Stage 1 design
system (v1.1). Static, dependency-free, production-ready. No backend yet — dynamic
sections read from mock data layers and are wired for a future
PHP 8 / MySQL / PDO / fetch integration (Stage 5).

## Pages

    index.html                        Homepage
    about/index.html                  About Our School
    about/principal.html              Principal's Message
    about/vision-mission.html         Vision & Mission
    about/history.html                School History (timeline)
    about/infrastructure.html         Infrastructure & Campus
    academics/index.html              Academics
    academics/cbse-curriculum.html    CBSE Curriculum (+ official documents)
    academics/senior-secondary.html   Senior Secondary (XI–XII)
    academics/departments.html        Department directory (+ 8 detail pages)
    academics/faculty.html            Faculty directory (search + filters)
    academics/faculty/profile.html    Faculty profile template (?id=…)
    admissions/index.html             Admissions landing
    admissions/process.html           Admission Process (6-step timeline)
    admissions/eligibility.html       Eligibility & Class-wise Admission
    admissions/documents.html         Required Documents (+ disclosure)
    admissions/dates.html             Important Dates (+ empty state)
    admissions/fees.html              Fee Structure (table → cards on mobile)
    admissions/faqs.html              Admission FAQs (accessible accordion)
    admissions/enquiry.html           Admission Enquiry (validated form)
    admissions/thank-you.html         Confirmation (noindex)
    news/index.html                   News & Stories (editorial listing)
    news/article.html                 News article (template, ?id= deep links)
    events/index.html                 School Events (calendar listing)
    events/event.html                 Event details (status badges)
    notices/index.html                 Notice Board (pinned + pagination)
    notices/notice.html               Notice document (+ attachments)
    circulars/index.html              Circular Register (by number/audience)
    circulars/circular.html           Circular document
    gallery/index.html                Gallery (featured album + grid)
    gallery/album.html                Album + keyboard lightbox
    downloads/index.html              Document Library (8 categories)
    achievements/index.html           Achievements (prestige grid)
    achievements/achievement.html     Achievement story
    404.html                          Page Not Found (noindex)
    admissions/disclosure.html        CBSE Mandatory Public Disclosure
    contact/index.html                Contact (office card, map, message form)
    policies/index.html               Policies & Site Map

## Builds

    python3 build_home.py              → ../holy-cross-homepage.html (homepage single-file preview)
    python3 build_pages.py             → all internal + admissions pages + both data layers
    python3 build_pages.py --previews  → ../preview/ self-contained bundle (every page, links flattened)

page_content.py (S3), page_content_admissions.py (S4) and page_content_updates.py (S5) are the single
sources of truth for page content and data layers; build_pages.py reuses the
Stage 1/2 chrome (header/drawer/footer/sprite) verbatim from index.html, so the
approved system cannot drift.

## Dynamic-ready (Stage 3)

    assets/js/data/inner-data.js  — faculty, departments, documents (window.HCGS_INNER)
    assets/js/inner.js            — faculty directory + filters + deep links (?dept=…),
                                    profile hydration (?id=…), dept detail hydration,
                                    document cards, polished empty states

## Admissions dynamic-ready (Stage 4)

    assets/js/data/admissions-data.js — steps, classes, documents, dates, fees,
                                        faqs (window.HCGS_ADM)
    assets/js/admissions.js           — renderers (static fallbacks identical),
                                        accessible FAQ accordion, enquiry form
                                        state machine (default/focused/error/
                                        submitting/success/server/network)

Stage 5: set DEMO = false in admissions.js and point submitEnquiry() at the
PHP endpoint — success, failure and network branches are already wired.
FAQ structured data is intentionally deferred until real answers exist.

Faculty filters are deep-linkable: /academics/faculty.html?dept=Science

## Updates dynamic-ready (Stage 5)

    assets/js/data/updates-data.js — news, events, notices, circulars, albums,
                                     docsGroups, achievements (window.HCGS_UPD)
    assets/js/updates.js           — module renderers (static fallbacks identical),
                                     filter bars (inline desktop / toggle panel ≤900px),
                                     pagination, load-more, detail hydration (?id=,
                                     defaults to first item), accessible lightbox
                                     (arrows/Esc/focus restore/swipe), share row

    QA state demos on any listing: ?state=loading | ?state=error | ?state=empty
    Deep links: news/article.html?id=n-01 ... achievements/achievement.html?id=a-06

Stage 6: replace updates-data.js with fetch(JSON) from the PHP/MySQL/PDO
backend — renderers unchanged. No news, events, notices, circular numbers,
achievements, photographs or documents are invented; every entry is a
bracketed placeholder and downloads stay disabled until files exist.
Structured data (NewsArticle/Event) is deferred until real content arrives.

Faculty filters are deep-linkable: /academics/faculty.html?dept=Science
Department pages hydrate: /academics/departments/english.html?dept=Mathematics
Profiles hydrate:         /academics/faculty/profile.html?id=f-05


## Run it locally

Option A — just open the file (no server needed):

    open holy-cross-homepage.html          # macOS
    # or double-click it; everything (fonts, CSS, JS, images) is inlined

Option B — run the real tree (this is what you deploy):

    cd website
    python3 -m http.server 8000
    # → http://localhost:8000  (all 21 pages, real routes)

Option C — click through everything without a server: open the files in
/home/user/preview/ (self-contained bundle; links flattened between files).
/home/user/holy-cross-homepage.html links into that bundle via preview/….

`holy-cross-homepage.html` is a self-contained preview generated from `website/`.
After editing anything in `website/`, regenerate it:

    python3 build_home.py        # run from inside website/

## Structure

    website/
    ├── index.html              Homepage (16 sections, locked order)
    ├── assets/
    │   ├── css/
    │   │   ├── 00-fonts.css    Local @font-face (Playfair Display + Inter variable)
    │   │   ├── 01-tokens.css   Palette, type scale, spacing, radii, motion tokens
    │   │   ├── 02-base.css     Reset, typography, focus, utilities
    │   │   ├── 03-home.css     Homepage section styles
    │   │   ├── 04-components.css Header, drawer, megas, buttons, badges, cards, footer
    │   │   ├── 05-patterns.css Split layouts, grids, section heads
    │   │   ├── 06-sections.css Showcase-era section styles (reused subset)
    │   │   └── 07-overrides.css
    │   ├── js/
    │   │   └── main.js         Header state, megas, drawer, accordions, reveals,
    │   │                       counters, and the four dynamic renderers
    │   ├── images/             17 SVG placeholders (swap for real photography)
    │   └── fonts/              4 variable woff2 files (served locally, no CDN)
    ├── build_home.py           Single-file preview builder
    └── README.md

## Dynamic-ready sections

News, Events, Notices and Achievements each live in a `data-dynamic` region with an
identical static fallback. The mock data layer is `assets/js/data/home-data.js`
(`window.HCGS_DATA`); renderers in `main.js` build the DOM from it. To go live later:
delete the static fallback children, `fetch()` JSON from your PHP/MySQL/PDO endpoint,
assign it to `window.HCGS_DATA`, and call the same renderers. Gallery is a static
mosaic by design.

Renderers escape all strings (`esc()`), emit no animation attributes (the
IntersectionObserver only observes nodes present at init), and never hard-code claims.

## Placeholder policy — replace before launch

Everything in `[brackets]` or marked “placeholder” is deliberately unverified.
Search `index.html` and `data/home-data.js` for `[` and:

- [School Address] / [Phone Number] / [Email Address] — contact section, footer, JSON-LD
- [Principal Name] + portrait — principal section
- [XX] Students / Faculty / Years — “By the Numbers” band. Counters only run on real
  numbers (add `data-count-to` to the value element once verified).
- [Achievement Title] / [Student / Team] / [Year] — achievements
- Event dates “DD MON 2026”, times “Time TBA” — events
- News categories/dates/excerpts — news
- CBSE affiliation number — intentionally absent; footer shows a placeholder line.
  Do not fabricate it.

Images: replace files in `assets/images/` keeping filenames (or update references).
All images are lazy-loaded, aspect-ratio locked, `object-fit: cover`, with real alt text.

## SEO

- Title / meta description: claim-free, per spec
- `rel=canonical` + Open Graph on placeholder domain `holycrossgirls.example`
  → swap to the real domain at launch
- EducationalOrganization JSON-LD (no fabricated fields)

## Fonts & performance

Fonts are self-hosted variable woff2 (Playfair Display, Inter), preloaded in the
production tree. No JS/CSS libraries; all effects are hand-rolled vanilla JS + CSS.
`prefers-reduced-motion` collapses all reveals/transitions to instant states.

## Production layer (Stage 7)

    assets/css/11-production.css — print stylesheet (disclosure/notices/circulars/
                                   fees read as documents), focus-ring refinement,
                                   touch-target floor, form-row rhythm, disclosure
                                   mobile-card label fix
    assets/js/contact.js         — contact form state machine (validate / busy /
                                   success / failure / retry), DEMO=true until the
                                   school's PHP endpoint exists
    sitemap.xml · robots.txt     — generated by build_pages.py (36 public URLs;
                                   blocks /assets/js/data/, /api/, /admin/)
    assets/images/apple-touch-icon.png — placeholder crest until official brand
                                   assets are supplied

Structured data: EducationalOrganization + BreadcrumbList only — both built from
verified facts (school name, New Delhi, real page hierarchy). No fictional
schema. Placeholder inventory: every bracketed value ([Phone Number],
[PLACEHOLDER — VERIFY with the school], [File Size], [DD] [Month] [Year] …) is
intentional and listed in the delivery report; nothing invented is published.


---

## Stage 8 — Admin Authentication & Authorization Foundation (PHP + MySQL)

A secure admin/CMS foundation now lives alongside the static site (public site unchanged).

- **Stack:** PHP ≥ 8.1, MySQL/MariaDB via PDO, vanilla JS `fetch()`; admin UI reuses the school design system (custom CSS, no framework).
- **Entry points:** `/admin/login.php` (UI) and `/api/auth/*.php` (JSON API).
- **Key directories:** `config/`, `includes/`, `api/`, `admin/`, `database/`, `scripts/`, `var/` (logs/uploads).
- **Setup:** see `STAGE8-AUTH-REPORT.md` (project root of the workspace) — create DB + DML-only user, load `database/schema.sql` + `database/seed.sql` with a DDL-capable account, copy `.env.example` → `.env` (never committed), run `php scripts/setup_admin.php --name … --email … --username … --password …`, then serve with Apache (AllowOverride All) or `php -S 0.0.0.0:8410 -t website website/public_router.php` for dev.
- **Security model:** DB-backed sessions, per-session CSRF (form field or `X-CSRF-Token` header), configurable rate-limit/lockout, hashed single-use reset tokens, 53-permission RBAC matrix, full audit trail, CSP + hardening headers scoped to `/api/*` and `/admin/*`, prepared statements everywhere.
- **Status:** 33/33 automated auth checks pass; browser smoke clean. TODOs (SMTP, HTTPS/HSTS, server hardening, content modules) are listed in the report — not production-certified.


---

## Stage 9 — Admin Dashboard + CMS Foundation

The reusable administration layer every future CMS module will build on. Public site untouched; Stage 8 auth reused as-is.

- **AdminShell:** `admin/includes/layout.php` composes `admin/components/{sidebar,topbar,breadcrumb,page-header,footer}.php`. Sidebar: full grouped menu (Website Content / School / Official Information / Communication / Administration), permission-hinted via `can()`, pending modules link to `module-pending.php` ("Module not yet configured" — never fake CRUD). Desktop collapse (persisted), tablet/mobile off-canvas drawer with backdrop.
- **Component library:** `includes/components.php` — page header, data table (columns/rows/bulk/empty), pagination (`paginate()` validated server-side), search bar, filter bar (select + date-range, extensible), status badges (canonical `draft/published/scheduled/archived`), empty/error/skeleton states, form helpers (input, textarea, select, checkbox, radio, toggle, date/time, upload dropzone).
- **Content editor foundation:** `admin/components/content-form.php` — Title/Slug/Summary/Content/Featured image/Category/Status/Publish date/SEO fields, reused by future modules; saves nothing on its own.
- **JS (`admin/assets/js/admin.js`):** fetch bridge with CSRF, variant toasts (success only after server confirmation), accessible confirm modals (focus trap/restore, danger variant), notifications panel (real DB-backed), global-search UI foundation (honest "no backend yet"), bulk selection, dropzone states, slug auto-generation.
- **Settings:** `settings` table extended (`setting_group`, `is_public`, `updated_by`); Settings hub tabs General/Website/Notifications/Security/SEO/Media — General saves for real (API `/api/settings/save.php`, whitelisted keys, audited `SETTINGS_CHANGED`), pending tabs say so honestly. Placeholder values stay bracketed until the school verifies them.
- **Notifications foundation:** `notifications` table + `/api/notifications/{index,read}.php`; nothing is seeded or faked.
- **Migration:** `database/migrations/001_stage9.sql` (schema.sql/seed.sql already reflect the final state for fresh installs).
- **Reference page:** `/admin/components-preview.php` demos every component live (saves nothing; sample rows labelled).
- **QA:** `qa9_test_ui.py` 44/44 (dashboard honesty, permissions-scoped sidebar, drawer, collapse, notifications, search overlay, toasts/modals, bulk, upload states, settings, responsive sweep 360–1440 with zero horizontal overflow, console clean) and Stage 8 regression `qa8_test_auth.py` 33/33.
