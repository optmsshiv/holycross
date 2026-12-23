#!/usr/bin/env python3
"""
Stage 3 build — generates the internal pages of the site from
page_content.py (single source of truth) plus the Stage 1/2 chrome
extracted verbatim from index.html (header, drawer, footer, sprite).

Outputs the production tree:
  about/…  academics/…  admissions/  assets/js/data/inner-data.js

With --previews it also writes self-contained single-file previews
(all CSS/JS/SVG inlined, links rewritten to sibling files) into
/home/user/preview/, including a regenerated homepage preview.
It also upgrades the homepage's own cross-links to the new routes.
"""
import base64, json, pathlib, re, sys

WEB = pathlib.Path(__file__).resolve().parent
sys.path.insert(0, str(WEB))
import page_content as PC
import page_content_admissions as PCA
import page_content_updates as PUA
import page_content_production as PPP

PREVIEW_DIR = pathlib.Path("/home/user/preview")
DOMAIN = PC.DOMAIN

# ----------------------------------------------------------------
# Extract Stage 1/2 chrome from the approved homepage — verbatim
# ----------------------------------------------------------------


# Reverse map — restores the pristine Stage 2 markup from an already-
# upgraded homepage, so chrome extraction and the upgrade itself are
# both idempotent across repeated builds.
REVERSE_MAP = [
    # Stage 6/7 - label-agnostic mirrors (footer variants: "Contact Us", icon links)
    ('href="contact/index.html#map"',      'href="#"'),
    ('href="contact/index.html"',          'href="#contact"'),
    ('href="policies/index.html#privacy"', 'href="#"'),
    ('href="policies/index.html#terms"',   'href="#"'),
    ('href="policies/index.html#sitemap"', 'href="#"'),
    ('href="admissions/disclosure.html"',  'href="#"'),
    # Stage 6/7 - contact + legal mirrors
    ('href="contact/index.html">Contact</a>',                'href="#contact">Contact</a>'),
    ('href="contact/index.html#map">Get Directions</a>',     'href="#">Get Directions</a>'),
    ('href="policies/index.html#privacy">Privacy Policy</a>', 'href="#">Privacy Policy</a>'),
    ('href="policies/index.html#terms">Terms of Use</a>',    'href="#">Terms of Use</a>'),
    ('href="policies/index.html#sitemap">Sitemap</a>',       'href="#">Sitemap</a>'),
    ('href="admissions/disclosure.html">Mandatory Public Disclosure</a>', 'href="#">Mandatory Public Disclosure</a>'),
    # Stage 5 - generic chrome mirrors (label-specific View-All first)
    ('href="news/index.html">View All News',                 'href="#">View All News'),
    ('href="events/index.html">View All Events',             'href="#">View All Events'),
    ('href="notices/index.html">View All Notices',           'href="#">View All Notices'),
    ('href="achievements/index.html">View All Achievements', 'href="#">View All Achievements'),
    ('href="circulars/index.html">Circulars</a>',            'href="#">Circulars</a>'),
    ('href="news/index.html"',                               'href="#news"'),
    ('href="events/index.html"',                             'href="#events"'),
    ('href="notices/index.html"',                            'href="#notices"'),
    ('href="gallery/index.html"',                            'href="#gallery"'),
    ('href="achievements/index.html"',                       'href="#achievements"'),
                        ('href="about/index.html">Discover Our School',            'href="#">Discover Our School'),
    ('href="academics/senior-secondary.html">Explore senior secondary', 'href="#">Explore senior secondary'),
    ('href="academics/index.html">Explore Academics',           'href="#">Explore Academics'),
    ('href="admissions/index.html">Explore Admissions',         'href="#">Explore Admissions'),
    ('href="academics/index.html">Explore academics',           'href="#academics">Explore academics'),
    ('href="about/vision-mission.html">Vision &amp; Mission</a>', 'href="#">Vision &amp; Mission</a>'),
    ('href="about/history.html">History</a>',                   'href="#">History</a>'),
    ('href="about/infrastructure.html">Infrastructure</a>',     'href="#campus">Infrastructure</a>'),
    ('href="academics/cbse-curriculum.html">CBSE Curriculum</a>', 'href="#">CBSE Curriculum</a>'),
    ('href="academics/senior-secondary.html">Senior Secondary</a>', 'href="#">Senior Secondary</a>'),
    ('href="academics/departments.html">Departments</a>',       'href="#">Departments</a>'),
    ('href="academics/faculty.html">Faculty</a>',               'href="#">Faculty</a>'),
    ('href="admissions/index.html#process">Admission Process</a>', 'href="#">Admission Process</a>'),
    ('href="admissions/index.html#eligibility">Eligibility</a>', 'href="#">Eligibility</a>'),
    ('href="admissions/index.html#fees">Fee Structure</a>',     'href="#">Fee Structure</a>'),
    ('href="admissions/index.html#faqs">FAQs</a>',              'href="#">FAQs</a>'),
    ('href="admissions/index.html#disclosure">Mandatory Public Disclosure</a>', 'href="#">Mandatory Public Disclosure</a>'),
    ('href="#campus-life">Sports</a>',                          'href="#">Sports</a>'),
    ('href="#campus-life">Clubs &amp; Societies</a>',           'href="#">Clubs &amp; Societies</a>'),
    ('href="#notices">Circulars</a>',                           'href="#">Circulars</a>'),
    ('href="about/index.html"',                                 'href="#about"'),
    ('href="about/principal.html"',                             'href="#principal"'),
    ('href="academics/index.html"',                             'href="#academics"'),
    ('href="admissions/enquiry.html">Admission Enquiry</a>',    'href="#admissions">Admission Enquiry</a>'),
    ('href="admissions/enquiry.html">Admission Enquiry <svg',   'href="#admissions">Admission Enquiry <svg'),
    ('href="admissions/process.html">Admission Process</a>',    'href="#">Admission Process</a>'),
    ('href="admissions/eligibility.html">Eligibility</a>',      'href="#">Eligibility</a>'),
    ('href="admissions/fees.html">Fee Structure</a>',           'href="#">Fee Structure</a>'),
    ('href="admissions/faqs.html">FAQs</a>',                    'href="#">FAQs</a>'),
    ('href="admissions/documents.html#disclosure">Mandatory Public Disclosure</a>', 'href="#">Mandatory Public Disclosure</a>'),
    ('href="admissions/index.html"',                            'href="#admissions"'),
]

def reverse_upgrade(html):
    for new, old in REVERSE_MAP:
        html = html.replace(new, old)
    return html

_home = reverse_upgrade((WEB / "index.html").read_text(encoding="utf-8"))

def _slice(start_marker, end_marker):
    s = _home.find(start_marker)
    e = _home.find(end_marker, s)
    assert s > -1 and e > -1, start_marker
    return _home[s:e + len(end_marker)]

SPRITE = _slice('<svg xmlns="http://www.w3.org/2000/svg" style="display:none"', "</svg>")
HEADER = _slice('<header class="site-header"', "</header>")
_drawer_raw = _slice('<div class="drawer"', '<main id="main">')
DRAWER = _drawer_raw[:_drawer_raw.rfind("<!--")].rstrip()
FOOTER = _slice('<footer class="site-footer">', "</footer>")
TOTOP  = _slice('<button class="to-top"', "</button>")
FAVICON = re.search(r'<link rel="icon" href="[^"]+">', _home).group(0)

# ----------------------------------------------------------------
# Navigation href rewrite (homepage value -> logical route)
# ----------------------------------------------------------------
HREF_MAP = [
    # label-specific "#" placeholders first
    ('<a href="#" aria-label="Facebook (placeholder)"><svg aria-hidden="true"><use href="#i-facebook"/></svg></a>', '<span class="soc-ph" title="Official Facebook profile — link published once confirmed by the school"><svg aria-hidden="true"><use href="#i-facebook"/></svg><span class="sr-only">Facebook (official profile pending)</span></span>'),
    ('<a href="#" aria-label="Instagram (placeholder)"><svg aria-hidden="true"><use href="#i-instagram"/></svg></a>', '<span class="soc-ph" title="Official Instagram profile — link published once confirmed by the school"><svg aria-hidden="true"><use href="#i-instagram"/></svg><span class="sr-only">Instagram (official profile pending)</span></span>'),
    ('<a href="#" aria-label="X (placeholder)"><svg aria-hidden="true"><use href="#i-x"/></svg></a>', '<span class="soc-ph" title="Official X profile — link published once confirmed by the school"><svg aria-hidden="true"><use href="#i-x"/></svg><span class="sr-only">X (official profile pending)</span></span>'),
    ('<a href="#" aria-label="YouTube (placeholder)"><svg aria-hidden="true"><use href="#i-youtube"/></svg></a>', '<span class="soc-ph" title="Official YouTube profile — link published once confirmed by the school"><svg aria-hidden="true"><use href="#i-youtube"/></svg><span class="sr-only">YouTube (official profile pending)</span></span>'),
    ('href="#">Vision &amp; Mission</a>',      'href="{r}about/vision-mission.html">Vision &amp; Mission</a>'),
    ('href="#">History</a>',                   'href="{r}about/history.html">History</a>'),
    ('href="#campus">Infrastructure</a>',      'href="{r}about/infrastructure.html">Infrastructure</a>'),
    ('href="#">CBSE Curriculum</a>',           'href="{r}academics/cbse-curriculum.html">CBSE Curriculum</a>'),
    ('href="#">Senior Secondary</a>',          'href="{r}academics/senior-secondary.html">Senior Secondary</a>'),
    ('href="#">Departments</a>',               'href="{r}academics/departments.html">Departments</a>'),
    ('href="#">Faculty</a>',                   'href="{r}academics/faculty.html">Faculty</a>'),
    ('href="#">Admission Process</a>',         'href="{r}admissions/process.html">Admission Process</a>'),
    ('href="#">Eligibility</a>',               'href="{r}admissions/eligibility.html">Eligibility</a>'),
    ('href="#">Fee Structure</a>',             'href="{r}admissions/fees.html">Fee Structure</a>'),
    ('href="#">FAQs</a>',                      'href="{r}admissions/faqs.html">FAQs</a>'),
    ('href="#">Sports</a>',                    'href="{r}#campus-life">Sports</a>'),
    ('href="#">Clubs &amp; Societies</a>',     'href="{r}#campus-life">Clubs &amp; Societies</a>'),
    ('href="#">Circulars</a>',                 'href="{r}circulars/index.html">Circulars</a>'),
    ('href="#">Mandatory Public Disclosure</a>', 'href="{r}admissions/disclosure.html">Mandatory Public Disclosure</a>'),
    # admissions CTA (header + drawer) — specific before generic
    ('href="#admissions">Admission Enquiry</a>',  'href="{r}admissions/enquiry.html">Admission Enquiry</a>'),
    ('href="#admissions">Admission Enquiry <svg', 'href="{r}admissions/enquiry.html">Admission Enquiry <svg'),
    ('href="#">Circulars</a>',                  'href="{r}circulars/index.html">Circulars</a>'),
    # Stage 5 - updates modules (chrome + homepage body links)
    ('href="#">View All Achievements',          'href="{r}achievements/index.html">View All Achievements'),
    ('href="#">View All Events',                'href="{r}events/index.html">View All Events'),
    ('href="#">View All News',                  'href="{r}news/index.html">View All News'),
    ('href="#">View All Notices',               'href="{r}notices/index.html">View All Notices'),
    ('href="#">Achievements</a>',               'href="{r}achievements/index.html">Achievements</a>'),
    ('href="#">News</a>',                       'href="{r}news/index.html">News</a>'),
    ('href="#">Notices</a>',                    'href="{r}notices/index.html">Notices</a>'),
    ('href="#">Gallery</a>',                    'href="{r}gallery/index.html">Gallery</a>'),
    # generic anchors
    ('href="index.html"',                      'href="{r}index.html"'),
    ('href="#about"',                          'href="{r}about/index.html"'),
    ('href="#principal"',                      'href="{r}about/principal.html"'),
    ('href="#academics"',                      'href="{r}academics/index.html"'),
    ('href="#admissions"',                     'href="{r}admissions/index.html"'),
    ('href="#campus-life"',                    'href="{r}#campus-life"'),
    ('href="#achievements"',                   'href="{r}achievements/index.html"'),
    ('href="#news"',                           'href="{r}news/index.html"'),
    ('href="#events"',                         'href="{r}events/index.html"'),
    ('href="#notices"',                        'href="{r}notices/index.html"'),
    ('href="#gallery"',                        'href="{r}gallery/index.html"'),
    ('href="#contact"',                        'href="{r}contact/index.html"'),
    ('href="#">Get Directions</a>',            'href="{r}contact/index.html#map">Get Directions</a>'),
    ('href="#">Privacy Policy</a>',            'href="{r}policies/index.html#privacy">Privacy Policy</a>'),
    ('href="#">Terms of Use</a>',              'href="{r}policies/index.html#terms">Terms of Use</a>'),
    ('href="#">Sitemap</a>',                   'href="{r}policies/index.html#sitemap">Sitemap</a>'),
]

# Homepage body links upgraded to real routes (dead "#" links only,
# plus the approved cross-links; same-page anchors are left alone)
HOME_BODY_MAP = [
    # Stage 7: no dead links on the homepage fallback markup
    ('href="#"><span class="btn__label">Read Principal', 'href="{r}about/principal.html"><span class="btn__label">Read Principal'),
    ('href="#principal"',                         'href="{r}about/principal.html"'),
    ('href="#">Explore Our Campus ',            'href="{r}about/infrastructure.html">Explore Our Campus '),
    ('href="#">Explore Campus Life ',           'href="#campus-life">Explore Campus Life '),
    ('href="#">View Event ',                    'href="{r}events/index.html">View Event '),
    ('href="#">Admission Enquiry ',             'href="{r}admissions/enquiry.html">Admission Enquiry '),
    ('href="#">Contact School ',                'href="{r}contact/index.html">Contact School '),
    ('href="#news"',                             'href="{r}news/index.html"'),
    ('href="#" style="margin-top:auto">Explore senior secondary', 'href="{r}academics/senior-secondary.html" style="margin-top:auto">Explore senior secondary'),
    ('<a class="notice-row__dl" href="#" aria-label="Download notice placeholder"><svg aria-hidden="true"><use href="#i-download"/></svg></a>',
     '<span class="notice-row__dl notice-row__dl--ph" aria-disabled="true" title="Download available once the school publishes the notice"><svg aria-hidden="true"><use href="#i-download"/></svg></span>'),
    ('href="#" data-reveal style="--reveal-i:5">All Notices', 'href="{r}notices/index.html" data-reveal style="--reveal-i:5">All Notices'),
    ('href="#">Get Directions</a>',             'href="{r}contact/index.html#map">Get Directions</a>'),
    ('href="#">View All Achievements',          'href="{r}achievements/index.html">View All Achievements'),
    ('href="#">View All Events',                'href="{r}events/index.html">View All Events'),
    ('href="#">View All News',                  'href="{r}news/index.html">View All News'),
    ('href="#">View All Notices',               'href="{r}notices/index.html">View All Notices'),
    ('href="#">Discover Our School',           'href="{r}about/index.html">Discover Our School'),
    ("href=\"#principal\"><span class=\"btn__label\">Principal's message</span>",
     "href=\"{r}about/principal.html\"><span class=\"btn__label\">Principal's message</span>"),
    ('href="#">Explore senior secondary',      'href="{r}academics/senior-secondary.html">Explore senior secondary'),
    ('href="#">Explore Academics',             'href="{r}academics/index.html">Explore Academics'),
    ('href="#">Explore Admissions',            'href="{r}admissions/index.html">Explore Admissions'),
    ('href="#academics">Explore academics',    'href="{r}academics/index.html">Explore academics'),
]

SECTION_DIR = {"about": "about/", "academics": "academics/", "admissions": "admissions/"}

# Stage 5 - nav sections whose trigger sits outside SECTION_DIR
UPD_NAV = {
    "news": ("news/index.html", "News &amp; Events ", "News &amp; Events <svg"),
    "events": ("news/index.html", "News &amp; Events ", "News &amp; Events <svg"),
    "notices": ("news/index.html", "News &amp; Events ", "News &amp; Events <svg"),
    "circulars": ("news/index.html", "News &amp; Events ", "News &amp; Events <svg"),
    "achievements": ("news/index.html", "News &amp; Events ", "News &amp; Events <svg"),
    "downloads": ("news/index.html", "News &amp; Events ", "News &amp; Events <svg"),
    "gallery": ("gallery/index.html", None, None),
    "contact": ("contact/index.html", None, None),
}

def rewrite_chrome(html, r, page):
    """Prefix hrefs for the page depth and mark active nav items."""
    for old, new in HREF_MAP:
        html = html.replace(old, new.replace("{r}", r))
    sec = page["section"]
    if page["route"] != "index.html":
        # move the active state off "Home" (hardcoded in the Stage 2 header)
        html = html.replace(
            '<a class="nav__link is-active" href="' + r + 'index.html" aria-current="page">Home</a>',
            '<a class="nav__link" href="' + r + 'index.html">Home</a>', 1)
    if sec in SECTION_DIR:
        cap = {"about": "About", "academics": "Academics", "admissions": "Admissions"}[sec]
        cur = "page" if page["is_index"] else "true"
        # activate the section trigger (aria-current before the link text)
        html = html.replace(
            '<a class="nav__link" href="' + r + sec + '/index.html" aria-haspopup="true">' + cap + ' ',
            '<a class="nav__link is-active" aria-current="' + cur + '" href="' + r + sec + '/index.html" aria-haspopup="true">' + cap + ' ', 1)
        # activate the drawer accordion row
        html = html.replace(
            '<button class="mnav__row" data-accordion aria-expanded="false">' + cap + ' <svg',
            '<button class="mnav__row is-active" data-accordion aria-expanded="false">' + cap + ' <svg', 1)
    elif sec in UPD_NAV:
        href, trig, drawer = UPD_NAV[sec]
        if trig:
            html = html.replace(
                '<a class="nav__link" href="' + r + href + '" aria-haspopup="true">' + trig,
                '<a class="nav__link is-active" aria-current="true" href="' + r + href + '" aria-haspopup="true">' + trig, 1)
        if drawer:
            html = html.replace(
                '<button class="mnav__row" data-accordion aria-expanded="false">' + drawer,
                '<button class="mnav__row is-active" data-accordion aria-expanded="false">' + drawer, 1)
        elif sec == "gallery":
            html = html.replace(
                '<a class="nav__link" href="' + r + 'gallery/index.html">Gallery</a>',
                '<a class="nav__link is-active" aria-current="true" href="' + r + 'gallery/index.html">Gallery</a>', 1)
        elif sec == "contact":
            html = html.replace(
                '<a class="nav__link" href="' + r + 'contact/index.html">Contact</a>',
                '<a class="nav__link is-active" aria-current="page" href="' + r + 'contact/index.html">Contact</a>', 1)
    if page["route"] == "404.html":
        html = html.replace('href="#campus-life"', 'href="index.html#campus-life"')
        html = html.replace('href="#contact"', 'href="index.html#contact"')
        html = html.replace('href="#news"', 'href="index.html#news"').replace('href="#gallery"', 'href="index.html#gallery"').replace('href="#notices"', 'href="index.html#notices"')
    mc = page.get("mega_current")
    if mc:
        if "/" not in mc:
            full = r + SECTION_DIR[sec] + mc
        else:
            full = r + mc
        html = html.replace('<a class="mega__link" href="' + full + '"',
                            '<a class="mega__link is-current" href="' + full + '"', 1)
    return html

def normalize_dirs(html):
    """Directory-style links (about/) become explicit files (about/index.html)
    so the tree works identically over http:// and file://."""
    return re.sub(r'href="((?:\.\./)*(?:about|academics|admissions)/)"', r'href="\1index.html"', html)

# ----------------------------------------------------------------
# Page assembly
# ----------------------------------------------------------------
CSS_FILES = ["00-fonts", "01-tokens", "02-base", "04-components", "05-patterns", "06-motion", "07-brand", "03-home", "08-inner", "09-admissions", "10-updates", "11-production"]

def build_head(page, r):
    url = DOMAIN + "/" + page["route"]
    css = "\n".join('<link rel="stylesheet" href="%sassets/css/%s.css">' % (r, n) for n in CSS_FILES)
    crumbs_data = page.get("crumb") or [("Home", "index.html"), ("Admissions", "admissions/index.html"), ("Overview", None)]
    crumbs = ", ".join(
        '{"@type":"ListItem","position":%d,"name":"%s","item":"%s/%s"}' % (i + 1, lbl.replace("&amp;", "&"), DOMAIN, href if href else page["route"])
        for i, (lbl, href) in enumerate(crumbs_data))
    jsonld = ('<script type="application/ld+json">\n{\n  "@context": "https://schema.org",\n  "@type": "EducationalOrganization",\n'
              '  "name": "Holy Cross Girls School",\n  "url": "%s/",\n'
              '  "description": "CBSE affiliated senior secondary (10+2) school for girls in New Delhi.",\n'
              '  "address": { "@type": "PostalAddress", "addressLocality": "New Delhi", "addressCountry": "IN" }\n}\n</script>\n'
              '<script type="application/ld+json">\n{\n  "@context": "https://schema.org",\n  "@type": "BreadcrumbList",\n'
              '  "itemListElement": [%s]\n}\n</script>' % (DOMAIN, crumbs))
    return """<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>%(title)s</title>
<meta name="description" content="%(desc)s">
<!-- Canonical + OG: replace example domain with the school's real domain before launch -->
<link rel="canonical" href="%(url)s">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Holy Cross Girls School">
<meta property="og:title" content="%(title)s">
<meta property="og:description" content="%(desc)s">
<meta property="og:url" content="%(url)s">
<meta property="og:image" content="%(domain)s/assets/images/og-cover.svg">
<meta property="og:locale" content="en_IN">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="%(title)s">
<meta name="twitter:description" content="%(desc)s">
<meta name="theme-color" content="#0F4C4C">
<meta name="twitter:card" content="summary_large_image">
%(favicon)s
<link rel="apple-touch-icon" href="%(r)sassets/images/apple-touch-icon.png">
%(jsonld)s
<!-- NOTE: affiliation number, street address, phone, email and founding year are
     intentionally omitted until supplied and verified by the school. -->
<link rel="preload" href="%(r)sassets/fonts/playfair-var.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="%(r)sassets/fonts/inter-var.woff2" as="font" type="font/woff2" crossorigin>
%(css)s
%(extra)s</head>""" % dict(title=page["title"], desc=page["desc"], url=url, r=r, domain=DOMAIN,
                  favicon=FAVICON, jsonld=jsonld, css=css,
                  extra=(page.get("extra_head", "") + "\n"))

def build_hero(page, r):
    photo = ""
    if page.get("photo"):
        photo = ('  <div class="page-hero__media">\n'
                 '    <img src="%sassets/images/hero-campus.svg" alt="Placeholder for the Holy Cross Girls School campus photograph" fetchpriority="high">\n'
                 '  </div>\n'
                 '  <div class="page-hero__veil" aria-hidden="true"></div>\n' % r)
    lede = ('\n      <p class="page-hero__lede">%s</p>' % page["lede"]) if page["lede"] else ""
    lines = "".join('\n        <span class="tr-line"><span>%s</span></span>' % l for l in page["lines"])
    crumbs = []
    for i, (lbl, href) in enumerate(page["crumb"]):
        last = i == len(page["crumb"]) - 1
        if last:
            crumb_id = ' id="crumbCurrent"' if (page["route"].endswith("faculty/profile.html") or page.get("crumb_id")) else ""
            crumbs.append('<span class="breadcrumb__current"%s aria-current="page">%s</span>' % (crumb_id, lbl))
        else:
            crumbs.append('<a href="%s%s">%s</a>' % (r, href, lbl))
        crumbs.append('<span class="breadcrumb__sep" aria-hidden="true">/</span>')
    return """<section class="page-hero%(photocls)s">
%(photo)s  <svg class="crest page-hero__crest" aria-hidden="true"><use href="#crest"/></svg>
  <div class="container">
    <div class="page-hero__content" data-reveal="fade">
      <div class="eyebrow eyebrow--rule eyebrow--on-dark">%(kicker)s</div>
      <h1 class="page-hero__title">%(lines)s
      </h1>%(lede)s
      <nav class="breadcrumb breadcrumb--dark" aria-label="Breadcrumb">
        %(crumbs)s
      </nav>
    </div>
  </div>
</section>""" % dict(photocls=" page-hero--photo" if page.get("photo") else "", photo=photo,
                     kicker=page.get("kicker") or page["section"].replace("-", " ").title(), lines=lines, lede=lede,
                     crumbs=" ".join(crumbs[:-1]))

def build_page(page):
    r = ["", "../", "../../"][page["depth"]]
    body = page["body"].replace("{r}", r)
    hero = (page["hero_html"].replace("{r}", r) if page.get("hero_html") else build_hero(page, r))

    # static fallbacks for the dynamic directories (identical to JS output)
    if "#STATIC_DEPT_CARDS#" in body:
        body = body.replace("#STATIC_DEPT_CARDS#", "\n      ".join(
            PC.dept_card_static(i, slug, name).replace("{r}", r) for i, (slug, name, _d) in enumerate(PC.DEPT_DATA)))
    if "#STATIC_FACULTY_CARDS#" in body:
        body = body.replace("#STATIC_FACULTY_CARDS#", "\n      ".join(
            PC.faculty_card_static(f).replace("{r}", r) for f in PC.FACULTY_DATA))

    header = rewrite_chrome(HEADER, r, page)
    drawer = rewrite_chrome(DRAWER, r, page)
    footer = rewrite_chrome(FOOTER, r, page)
    if page.get("scripts") == "contact":
        scripts = ('<script src="%(r)sassets/js/main.js"></script>\n'
                   '<script src="%(r)sassets/js/contact.js"></script>' % dict(r=r))
    elif page.get("scripts") == "updates":
        scripts = ('<script src="%(r)sassets/js/main.js"></script>\n'
                   '<script src="%(r)sassets/js/data/updates-data.js"></script>\n'
                   '<script src="/api/public/updates-data.php"></script>\n'
                   '<script src="%(r)sassets/js/updates.js"></script>' % dict(r=r))
    elif page.get("scripts") == "admissions":
        scripts = ('<script src="%(r)sassets/js/main.js"></script>\n'
                   '<script src="%(r)sassets/js/data/admissions-data.js"></script>\n'
                   '<script src="%(r)sassets/js/admissions.js"></script>' % dict(r=r))
    else:
        scripts = ('<script src="%(r)sassets/js/main.js"></script>\n'
                   '<script src="%(r)sassets/js/data/inner-data.js"></script>\n'
                   '<script src="%(r)sassets/js/inner.js"></script>' % dict(r=r))
    return normalize_dirs("\n".join([build_head(page, r),
                      '<body class="page-inner" data-depth="%d">' % page["depth"],
                      "", SPRITE, "", '<a class="skip-link" href="#main">Skip to content</a>', "",
                      header, "", drawer, "", '<main id="main">', hero, body.strip(),
                      "</main>", "", footer, "", TOTOP, "", scripts, "</body>", "</html>"]))

# ----------------------------------------------------------------
# Data layer emission (single source: page_content)
# ----------------------------------------------------------------
def write_inner_data():
    faculty = []
    for fid, dept, desig in PC.FACULTY_DATA:
        faculty.append({
            "id": fid, "name": "[Faculty Name]", "designation": desig, "department": dept,
            "qualification": "[Qualification]", "experience": "[Experience — e.g. X years]",
            "interests": "[Academic interests]", "bio": "[Short professional bio — supplied by the school.]",
            "photo": "assets/images/portrait.svg",
            "alt": "Placeholder portrait photograph of a faculty member",
        })
    departments = [{"slug": s, "name": n, "desc": PC.DEPT_DESC, "head": PC.DEPT_HEAD} for s, n, _d in PC.DEPT_DATA]
    documents = [{"title": t, "meta": m, "available": False} for t, m in PC.DOCUMENTS]
    js = """/* =============================================================
   HOLY CROSS GIRLS SCHOOL — INNER-PAGE DATA LAYER (Stage 3)
   -------------------------------------------------------------
   Mock data for the dynamic-ready areas of the internal pages:
     faculty      -> /academics/faculty.html         (directory + filters)
     departments  -> /academics/departments.html     (directory + detail pages)
     documents    -> /academics/cbse-curriculum.html (official documents)

   Every field is PLACEHOLDER content marked as such in the UI.
   Nothing here is factual information about the school.

   When the PHP 8 + MySQL + PDO backend arrives (Stage 5):
     fetch(JSON endpoints) -> assign to window.HCGS_INNER
     -> call HCGS_INNER_RENDER.renderAll()
   Renderers escape every string and fall back to polished empty
   states, so pages are complete without data.
   Generated by build_pages.py — edit page_content.py instead.
   ============================================================= */
window.HCGS_INNER = {
  designations: %s,
  faculty: %s,
  departments: %s,
  documents: %s
};
""" % (json.dumps(PC.FACULTY_DESIGNATIONS, indent=2),
       json.dumps(faculty, indent=2),
       json.dumps(departments, indent=2),
       json.dumps(documents, indent=2))
    out = WEB / "assets/js/data/inner-data.js"
    out.write_text(js, encoding="utf-8")
    print("wrote assets/js/data/inner-data.js (%.1f KB)" % (out.stat().st_size / 1024))

# ----------------------------------------------------------------
# Homepage cross-link upgrade (chrome via HREF_MAP, body via map)
# ----------------------------------------------------------------
def upgrade_homepage():
    html = reverse_upgrade((WEB / "index.html").read_text(encoding="utf-8"))
    main_open = html.find('<main id="main">')
    main_close = html.find("</main>")
    assert main_open > -1 and main_close > -1
    pre, body, post = html[:main_open], html[main_open:main_close], html[main_close:]
    for old, new in HREF_MAP:
        pre = pre.replace(old, new.replace("{r}", ""))
        post = post.replace(old, new.replace("{r}", ""))
    for old, new in HOME_BODY_MAP:
        body = body.replace(old, new.replace("{r}", ""))
    (WEB / "index.html").write_text(pre + body + post, encoding="utf-8")
    print("upgraded homepage cross-links (index.html)")

# ----------------------------------------------------------------
# Single-file previews (fonts/CSS/JS/SVG inlined, links flattened)
# ----------------------------------------------------------------
ROUTE_TO_PREVIEW = {}

def preview_name(route):
    if route == "index.html":
        return "holy-cross-homepage.html"
    base = route[:-len(".html")]
    if base.endswith("/index"):
        base = base[: -len("/index")]
    return base.replace("/", "--") + ".html"

def _b64(p): return base64.b64encode(p.read_bytes()).decode()

def inline_fonts(css):
    return re.sub(r"src:url\('([^']+\.woff2)'\) format\('woff2-variations'\)",
                  lambda m: "src:url(data:font/woff2;base64," + _b64(WEB / "assets/fonts" / m.group(1).split("/")[-1]) + ") format('woff2-variations')", css)

def flatten_links(html):
    def repl(m):
        route, q, anchor = m.group(2), m.group(3) or "", m.group(4) or ""
        if route in ROUTE_TO_PREVIEW:
            return 'href="%s%s%s"' % (ROUTE_TO_PREVIEW[route], q, anchor)
        return m.group(0)
    html = re.sub(r'href="((?:\.\./)*)((?:about|academics|admissions|news|events|notices|circulars|gallery|downloads|achievements)/[A-Za-z0-9./-]+)(\?[^"]*)?(#[a-z-]+)?"', repl, html)
    html = re.sub(r'href="(?:\.\./)*index\.html(#[a-z-]+)?"', lambda m: 'href="holy-cross-homepage.html%s"' % (m.group(1) or ""), html)
    html = re.sub(r'href="(?:\.\./)+#([a-z-]+)"', lambda m: 'href="holy-cross-homepage.html#%s"' % m.group(1), html)
    return html

def make_preview(page_html, main_js_src, inner_js_src, adm_js_src, upd_js_src):
    html = page_html
    css = "\n".join(inline_fonts((WEB / ("assets/css/%s.css" % n)).read_text(encoding="utf-8")) for n in CSS_FILES)
    html = re.sub(r'<link rel="preload" href="[^"]*assets/fonts/[^"]*"[^>]*>\n?', "", html)
    html = re.sub(r'<link rel="stylesheet" href="[^"]*assets/css/[^"]*">\n?', "", html)
    html = html.replace("</head>", "<style>\n" + css + "\n</style>\n</head>")
    # flatten routes inside the JS, then inline all scripts (inner + admissions
    # are combined into one block: each renderer no-ops without its container)
    flat_inner = inner_js_src
    flat_adm = adm_js_src
    flat_upd = upd_js_src
    for route, name in ROUTE_TO_PREVIEW.items():
        flat_inner = flat_inner.replace("'" + route, "'" + name).replace('"' + route, '"' + name)
        flat_adm = flat_adm.replace("'" + route, "'" + name).replace('"' + route, '"' + name)
        flat_upd = flat_upd.replace("'" + route, "'" + name).replace('"' + route, '"' + name)
    flat_inner = flat_inner.replace("'academics/departments/'", "'academics--departments--'")
    js_all = ((WEB / "assets/js/data/home-data.js").read_text(encoding="utf-8") + "\n"
              + (WEB / "assets/js/data/inner-data.js").read_text(encoding="utf-8") + "\n" + flat_inner + "\n"
              + (WEB / "assets/js/data/admissions-data.js").read_text(encoding="utf-8") + "\n" + flat_adm + "\n"
              + (WEB / "assets/js/data/updates-data.js").read_text(encoding="utf-8") + "\n" + flat_upd)
    html = re.sub(r'<script src="[^"]*assets/js/data/(home-data|inner-data|admissions-data|updates-data)\.js"></script>\n?', "", html)
    html = re.sub(r'<script src="[^"]*assets/js/main\.js"></script>\n?', lambda m: "<script>\n" + main_js_src + "\n</script>\n", html)
    html = re.sub(r'<script src="[^"]*assets/js/(inner|admissions|updates)\.js"></script>', lambda m: "<script>\n" + js_all + "\n</script>", html)
    html = html.replace('data-depth="1">', 'data-depth="0">').replace('data-depth="2">', 'data-depth="0">')
    def img_repl(m):
        return 'src="data:image/svg+xml;base64,' + _b64(WEB / re.sub(r"^(?:\.\./)+", "", m.group(1))) + '"'
    def img_repl_any(m):
        return '"data:image/svg+xml;base64,' + _b64(WEB / re.sub(r"^(?:\.\./)+", "", m.group(1))) + '"'
    html = re.sub(r'src="((?:\.\./)*assets/images/[^"]+\.svg)"', img_repl, html)
    html = re.sub(r'"((?:\.\./)*assets/images/[^"]+\.svg)"', img_repl_any, html)
    return flatten_links(html)

# ----------------------------------------------------------------
# MAIN
# ----------------------------------------------------------------
def write_admissions_data():
    steps = [{"title": s, "desc": d, "req": PCA.ADM_STEP_REQ} for s, d in PCA.ADM_STEPS]
    classes = [{"klass": "[Class / Grade]", "status": "[Admission Status]",
                "eligibility": "[Eligibility — confirmed by the school]",
                "additional": "[Additional requirement — if any, as specified by the school]"}
               for _ in range(PCA.ADM_CLASSES)]
    documents = [{"name": n, "desc": d, "type": "PDF", "meta": PCA.ADM_DOC_META} for n, d in PCA.ADM_DOCUMENTS]
    dates = [{"day": "[DD]", "month": "[Month]", "label": lbl, "note": "[To be confirmed by the school]"}
             for lbl in PCA.ADM_DATES]  # ADM_DATES is a list of label strings
    fees = [{"klass": "[Class / Grade]", "admission": "[Amount]", "tuition": "[Amount]",
             "annual": "[Amount]", "other": "[Amount]", "frequency": "[Frequency]"}
            for _ in range(PCA.ADM_FEES)]
    faqs = [{"q": q, "a": a} for q, a in PCA.ADM_FAQS]
    payload = dict(steps=steps, classes=classes, documents=documents, dates=dates, fees=fees,
                   feesCaption="Placeholder schedule — every value below is replaced with the school's official fee structure.",
                   faqs=faqs)
    banner = (
        "/* =============================================================\n"
        "   HOLY CROSS GIRLS SCHOOL - ADMISSIONS DATA LAYER (Stage 4)\n"
        "   -------------------------------------------------------------\n"
        "   Mock data for the dynamic-ready admissions areas:\n"
        "     steps -> process | classes -> eligibility | documents\n"
        "     dates | fees | faqs\n"
        "   Every field is PLACEHOLDER content marked as such in the UI.\n"
        "   Nothing here is factual information about the school - fees,\n"
        "   dates, vacancies and policies arrive via the Stage 5 backend\n"
        "   (PHP 8 + MySQL + PDO): fetch(JSON) -> window.HCGS_ADM\n"
        "   -> HCGS_ADM_RENDER.renderAll()\n"
        "   Generated by build_pages.py - edit page_content_admissions.py.\n"
        "   ============================================================= */\n")
    js = banner + "window.HCGS_ADM = " + json.dumps(payload, indent=2) + ";\n"
    out = WEB / "assets/js/data/admissions-data.js"
    out.write_text(js, encoding="utf-8")
    print("wrote assets/js/data/admissions-data.js (%.1f KB)" % (out.stat().st_size / 1024))


def write_updates_data():
    cats = dict(news=PUA.CAT_NEWS, notices=PUA.CAT_NOTICES, audience=PUA.CAT_AUDIENCE,
                gallery=PUA.CAT_GALLERY, downloads=PUA.CAT_DOWNLOADS, achievements=PUA.CAT_ACH)
    payload = dict(categories=cats, news=PUA.UPD_NEWS, events=PUA.UPD_EVENTS,
                   notices=PUA.UPD_NOTICES, circulars=PUA.UPD_CIRCULARS,
                   albums=PUA.UPD_ALBUMS,
                   docsGroups=[dict(cat=c, docs=d) for c, d in PUA.UPD_DOCS_GROUPS],
                   achievements=PUA.UPD_ACHIEVEMENTS,
                   empty=PUA.EMPTY_MSG, status={k: v[0] for k, v in PUA.EVENT_STATUS.items()})
    banner = (
        "/* =============================================================\n"
        "   HOLY CROSS GIRLS SCHOOL - UPDATES DATA LAYER (Stage 5)\n"
        "   -------------------------------------------------------------\n"
        "   Mock rows for the seven dynamic-content modules:\n"
        "     news | events | notices | circulars | albums | docsGroups\n"
        "     | achievements  ->  window.HCGS_UPD\n"
        "   Every entry is a PLACEHOLDER (bracketed fields). Nothing is\n"
        "   factual: no news, events, notices, circular numbers,\n"
        "   achievements, photographs, documents or dates exist yet.\n"
        "   Stage 6 (PHP 8 + MySQL + PDO): fetch(JSON) fills this shape\n"
        "   -> HCGS_UPD renderers in updates.js stay unchanged.\n"
        "   Generated by build_pages.py - edit page_content_updates.py.\n"
        "   ============================================================= */\n")
    js = banner + "window.HCGS_UPD = " + json.dumps(payload, indent=2) + ";\n"
    out = WEB / "assets/js/data/updates-data.js"
    out.write_text(js, encoding="utf-8")
    print("wrote assets/js/data/updates-data.js (%.1f KB)" % (out.stat().st_size / 1024))


DETAIL_TEMPLATES = {"news/article.html", "events/event.html", "notices/notice.html",
                    "circulars/circular.html", "gallery/album.html",
                    "achievements/achievement.html", "academics/faculty/profile.html"}

def write_sitemap():
    urls, seen = [], set()
    for page in PC.PAGES + PCA.ADM_PAGES + PUA.PAGES + PPP.PAGES:
        route = page["route"]
        if route in seen or route in DETAIL_TEMPLATES or "noindex" in page.get("extra_head", ""):
            continue
        seen.add(route)
        urls.append(DOMAIN + ("/" if route == "index.html" else "/" + route))
    lines = ['<?xml version="1.0" encoding="UTF-8"?>',
             '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">']
    for u in urls:
        lines.append("  <url><loc>%s</loc></url>" % u)
    lines.append("</urlset>")
    (WEB / "sitemap.xml").write_text("\n".join(lines) + "\n", encoding="utf-8")
    (WEB / "robots.txt").write_text(
        "User-agent: *\n"
        "Allow: /\n"
        "Disallow: /assets/js/data/\n"
        "Disallow: /api/\n"
        "Disallow: /admin/\n\n"
        "Sitemap: " + DOMAIN + "/sitemap.xml\n", encoding="utf-8")
    print("wrote sitemap.xml (%d URLs) + robots.txt" % len(urls))


def main():
    write_inner_data()
    write_admissions_data()
    write_updates_data()
    write_sitemap()
    for page in PC.PAGES + PCA.ADM_PAGES + PUA.PAGES + PPP.PAGES:
        out = WEB / page["route"]
        out.parent.mkdir(parents=True, exist_ok=True)
        out.write_text(build_page(page), encoding="utf-8")
        print("wrote %s (%.0f KB)" % (page["route"], out.stat().st_size / 1024))
    upgrade_homepage()

    if "--previews" in sys.argv:
        main_js_src = (WEB / "assets/js/main.js").read_text(encoding="utf-8")
        inner_js_src = (WEB / "assets/js/inner.js").read_text(encoding="utf-8")
        adm_js_src = (WEB / "assets/js/admissions.js").read_text(encoding="utf-8")
        upd_js_src = (WEB / "assets/js/updates.js").read_text(encoding="utf-8")
        ALL_PAGES = PC.PAGES + PCA.ADM_PAGES + PUA.PAGES + PPP.PAGES
        ROUTE_TO_PREVIEW["index.html"] = "holy-cross-homepage.html"
        for page in ALL_PAGES:
            ROUTE_TO_PREVIEW[page["route"]] = preview_name(page["route"])
        PREVIEW_DIR.mkdir(exist_ok=True)
        for page in ALL_PAGES:
            name = preview_name(page["route"])
            (PREVIEW_DIR / name).write_text(make_preview(build_page(page), main_js_src, inner_js_src, adm_js_src, upd_js_src), encoding="utf-8")
            print("preview: %s (%.0f KB)" % (name, (PREVIEW_DIR / name).stat().st_size / 1024))
        home = (WEB / "index.html").read_text(encoding="utf-8")
        (PREVIEW_DIR / "holy-cross-homepage.html").write_text(make_preview(home, main_js_src, inner_js_src, adm_js_src, upd_js_src), encoding="utf-8")
        print("preview: holy-cross-homepage.html (regenerated)")

if __name__ == "__main__":
    main()
