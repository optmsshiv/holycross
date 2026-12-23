# =============================================================
# HOLY CROSS GIRLS SCHOOL - STAGE 5: DYNAMIC CONTENT & UPDATES
# -------------------------------------------------------------
# Content model + page registry for the seven update modules:
# news, events, notices, circulars, gallery, downloads, achievements.
#
# FACT RULE: every item below is a PLACEHOLDER. No news, events,
# notices, circular numbers, achievements, photographs, documents,
# dates or names are invented. Bracketed fields are editable
# slots for the school's backend (Stage 6: PHP/MySQL/PDO).
#
# Static fallbacks are built with the same factories the JS
# renderers mirror (assets/js/updates.js <- updates-data.js).
# =============================================================
from page_content import sec_head, cta_band, editable_note

# -------------------------------------------------------------
# EDITABLE CATEGORY CONFIGURATIONS (UI examples from the brief)
# -------------------------------------------------------------
CAT_NEWS = ["School News", "Academic", "Student Life", "Achievements", "Events", "Announcements"]
CAT_NOTICES = ["General", "Academic", "Admissions", "Examination", "Holiday", "Administration"]
CAT_AUDIENCE = ["Students", "Parents", "Faculty", "Staff", "All"]
CAT_GALLERY = ["Campus", "Events", "Sports", "Cultural", "Academic", "Celebrations"]
CAT_DOWNLOADS = ["Admission", "Academic", "Circulars", "Forms", "Policies", "CBSE", "School Information", "Other"]
CAT_ACH = ["Academic", "Sports", "Cultural", "Leadership", "Community", "Competition"]

EVENT_STATUS = {
    "upcoming":  ("Upcoming", "badge--upcoming"),
    "today":     ("Today", "badge--today"),
    "completed": ("Completed", "badge--done"),
    "cancelled": ("Cancelled", "badge--halt"),
    "postponed": ("Postponed", "badge--halt"),
}

EMPTY_MSG = {
    "news": "No news has been published yet.",
    "events_upcoming": "No upcoming events are currently available.",
    "notices": "No notices are currently published.",
    "circulars": "No circulars are currently available.",
    "gallery": "No gallery albums are available.",
    "downloads": "No documents are currently available.",
    "achievements": "No achievements have been published yet.",
}

IMG_POOL = ["news-feature.svg", "news-2.svg", "news-3.svg", "news-4.svg",
            "mosaic-classroom.svg", "mosaic-sports.svg", "mosaic-activity.svg", "mosaic-library.svg"]
PH_POOL = ["mosaic-classroom.svg", "mosaic-activity.svg", "mosaic-sports.svg", "mosaic-library.svg",
           "mosaic-labs.svg", "mosaic-building.svg", "mosaic-computer.svg", "life-main.svg",
           "intro-school.svg", "news-2.svg", "news-3.svg", "news-4.svg"]
ALT = "[Image placeholder — to be replaced with a verified school photograph]"

# -------------------------------------------------------------
# PLACEHOLDER DATA LAYER (mirrors the future backend rows)
# fields: id, title, slug, category, excerpt, content, image,
#         published_date, updated_date, status, featured, attachments
# -------------------------------------------------------------
def _news(i, title, cat, img, featured=False):
    return dict(id="n-%02d" % i, slug="article-slug", title=title, category=cat,
                excerpt="[Excerpt — one or two sentences summarising the story.]",
                image=img, published_date="[DD] [Month] [Year]", updated_date="[DD] [Month] [Year]",
                author="[Author — School Staff]", featured=featured, status="published")

UPD_NEWS = [
    _news(1, "[Featured news headline placeholder — the school's lead story]", "School News", "news-feature.svg", True),
    _news(2, "[News headline placeholder — academic life and classroom updates]", "Academic", "news-2.svg"),
    _news(3, "[News headline placeholder — student life beyond the classroom]", "Student Life", "news-3.svg"),
    _news(4, "[News headline placeholder — achievements and recognition]", "Achievements", "news-4.svg"),
    _news(5, "[News headline placeholder — events held on campus]", "Events", "mosaic-classroom.svg"),
    _news(6, "[News headline placeholder — official announcements]", "Announcements", "mosaic-library.svg"),
    _news(7, "[News headline placeholder — sports and games]", "School News", "mosaic-sports.svg"),
    _news(8, "[News headline placeholder — activities and clubs]", "Student Life", "mosaic-activity.svg"),
]

def _ev(i, cat, status, featured=False):
    return dict(id="e-%02d" % i, slug="event-slug", title="[Event title placeholder]",
                category=cat, excerpt="[Short description — one line about the event.]",
                day="[DD]", mon="[Mon]", year="[Year]", time="[Time]",
                location="[Venue — to be confirmed by the school]",
                status=status, featured=featured)

UPD_EVENTS = [
    _ev(1, "Cultural", "upcoming", True),
    _ev(2, "Academic", "upcoming"),
    _ev(3, "Sports", "upcoming"),
    _ev(4, "Celebrations", "completed"),
    _ev(5, "Academic", "completed"),
    _ev(6, "Community", "completed"),
]

def _notice(i, cat, pinned=False):
    return dict(id="no-%02d" % i, slug="notice-slug", title="[Notice title placeholder — official school notice]",
                category=cat, published_date="[DD] [Month] [Year]", updated_date="[DD] [Month] [Year]",
                excerpt="[Short description — the notice in one line.]",
                attachment="[Notice document — PDF]", pinned=pinned, status="published")

UPD_NOTICES = [
    _notice(1, "General", True),
    _notice(2, "Examination", False),
    _notice(3, "Admissions", False),
    _notice(4, "Holiday", False),
    _notice(5, "Academic", False),
    _notice(6, "Administration", False),
    _notice(7, "General", False),
    _notice(8, "Academic", False),
]

def _circ(i, aud, cat):
    return dict(id="c-%02d" % i, slug="circular-slug", number="[Circular No.]",
                title="[Circular title placeholder — as issued by the school]",
                audience=aud, category=cat, date="[DD] [Month] [Year]",
                attachment="[Circular document — PDF]")

UPD_CIRCULARS = [
    _circ(1, "Parents", "Academic"),
    _circ(2, "Students", "Examination"),
    _circ(3, "All", "Administration"),
    _circ(4, "Parents", "Admissions"),
    _circ(5, "Faculty", "Administration"),
    _circ(6, "Students", "General"),
]

def _album(i, cat, cover, featured=False):
    step = (i - 1) % 4
    photos = [dict(img=PH_POOL[(step * 3 + k) % len(PH_POOL)],
                   cap="[Photo caption — placeholder]") for k in range(9)]
    return dict(id="g-%02d" % i, slug="album-slug", title="[Album title placeholder]",
                category=cat, date="[DD] [Month] [Year]", count="[00]", photos=photos,
                cover=cover, desc="[Album description placeholder — one or two lines.]",
                featured=featured)

UPD_ALBUMS = [
    _album(1, "Events", "news-feature.svg", True),
    _album(2, "Campus", "mosaic-building.svg"),
    _album(3, "Sports", "mosaic-sports.svg"),
    _album(4, "Cultural", "mosaic-activity.svg"),
    _album(5, "Academic", "mosaic-labs.svg"),
    _album(6, "Celebrations", "life-main.svg"),
]

UPD_DOCS_GROUPS = []
for _cat, _titles in [
    ("Admission", ["Admission Form", "Admission Checklist"]),
    ("Academic", ["Academic Calendar [Year]"]),
    ("Circulars", ["Circular Compilation [Year]"]),
    ("Forms", ["Transfer Certificate Application", "Leave Application"]),
    ("Policies", ["School Policies Document"]),
    ("CBSE", ["CBSE Mandatory Disclosure"]),
    ("School Information", ["School Prospectus"]),
    ("Other", []),
]:
    UPD_DOCS_GROUPS.append((_cat, [dict(id="d-%02d" % (_gi + 1), slug="document-slug",
                                        title=_t, category=_cat,
                                        desc="[Short description — what this document covers.]",
                                        type="PDF", size="[File Size]", date="[DD] [Month] [Year]",
                                        available=False, attachments=[])
                                   for _gi, _t in enumerate(_titles, start=len(UPD_DOCS_GROUPS) * 2)]))

def _ach(i, cat, img, featured=False):
    return dict(id="a-%02d" % i, slug="achievement-slug", year="[Year]",
                title="[Achievement title placeholder]", who="[Student / Team Name]",
                category=cat, desc="[Description placeholder — the recognition in one or two lines.]",
                image=img, featured=featured)

UPD_ACHIEVEMENTS = [
    _ach(1, "Academic", "news-feature.svg", True),
    _ach(2, "Sports", "mosaic-sports.svg"),
    _ach(3, "Cultural", "mosaic-activity.svg"),
    _ach(4, "Leadership", "mosaic-library.svg"),
    _ach(5, "Community", "life-main.svg"),
    _ach(6, "Competition", "news-3.svg"),
]

# -------------------------------------------------------------
# SHARED FACTORIES (static fallbacks == JS renderer output)
# -------------------------------------------------------------
def _badge_cat(cat):
    return '<span class="badge badge--cat">%s</span>' % cat

def _status_badge(status):
    lbl, cls = EVENT_STATUS.get(status, ("[Status]", "badge--done"))
    return '<span class="badge %s">%s</span>' % (cls, lbl)

def _date_span(d):
    return '<span><svg aria-hidden="true"><use href="#i-calendar"/></svg>%s</span>' % d

def news_feat(it):
    return (
        '<article class="un-feat" itemscope itemtype="https://schema.org/Article">\n'
        '  <a class="un-feat__media media-zoom" href="{r}news/article.html?id=%s" aria-label="Read: %s">\n'
        '    <span class="un-feat__flag">Featured</span>\n'
        '    <img src="{r}assets/images/%s" alt="%s" loading="lazy" width="960" height="640">\n'
        '  </a>\n'
        '  <div class="un-feat__body">\n'
        '    <div class="un-feat__meta">%s <span>%s</span></div>\n'
        '    <h2 class="un-feat__title"><a href="{r}news/article.html?id=%s">%s</a></h2>\n'
        '    <p class="un-feat__excerpt">%s</p>\n'
        '    <a class="btn btn--secondary" href="{r}news/article.html?id=%s">Read More <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>\n'
        '  </div>\n'
        '</article>' % (it["id"], it["title"], it["image"], ALT, _badge_cat(it["category"]),
                        it["published_date"], it["id"], it["title"], it["excerpt"], it["id"]))

def news_row(it):
    return (
        '<article class="un-news-row">\n'
        '  <a class="un-news-row__media media-zoom" href="{r}news/article.html?id=%s" tabindex="-1" aria-hidden="true">\n'
        '    <img src="{r}assets/images/%s" alt="%s" loading="lazy" width="480" height="300">\n'
        '  </a>\n'
        '  <div>\n'
        '    <div class="un-news-row__meta">%s <span>%s</span></div>\n'
        '    <h3 class="un-news-row__title"><a href="{r}news/article.html?id=%s">%s</a></h3>\n'
        '    <p class="un-news-row__excerpt">%s</p>\n'
        '    <a class="card__more" href="{r}news/article.html?id=%s">Read More <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>\n'
        '  </div>\n'
        '</article>' % (it["id"], it["image"], ALT, _badge_cat(it["category"]),
                        it["published_date"], it["id"], it["title"], it["excerpt"], it["id"]))

def ev_date(day, mon, year):
    return ('<div class="event-date">\n'
            '  <div class="event-date__day">%s</div>\n'
            '  <div class="event-date__mon">%s</div>\n'
            '  <div class="event-date__yr">%s</div>\n'
            '</div>' % (day, mon, year))

def ev_feat(it):
    return (
        '<article class="un-ev-feat">\n'
        '  %s\n'
        '  <div>\n'
        '    <div class="un-ev-feat__kicker">Featured Upcoming Event</div>\n'
        '    <h2 class="un-ev-feat__title"><a href="{r}events/event.html?id=%s">%s</a></h2>\n'
        '    <div class="un-ev-feat__meta">\n'
        '      <span><svg aria-hidden="true"><use href="#i-clock"/></svg>%s</span>\n'
        '      <span><svg aria-hidden="true"><use href="#i-pin"/></svg>%s</span>\n'
        '      <span>%s</span>\n'
        '    </div>\n'
        '  </div>\n'
        '  <a class="btn btn--inverse" href="{r}events/event.html?id=%s">View Details <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>\n'
        '</article>' % (ev_date(it["day"], it["mon"], it["year"]), it["id"], it["title"],
                        it["time"], it["location"], _badge_cat(it["category"]), it["id"]))

def ev_row(it):
    halt = ' un-ev-row--halt' if it["status"] in ("cancelled", "postponed") else ""
    return (
        '<article class="un-ev-row%s">\n'
        '  %s\n'
        '  <div>\n'
        '    <h3 class="un-ev-row__title"><a href="{r}events/event.html?id=%s">%s</a></h3>\n'
        '    <p class="un-ev-row__desc">%s</p>\n'
        '    <div class="un-ev-row__meta">\n'
        '      <span><svg aria-hidden="true"><use href="#i-clock"/></svg>%s</span>\n'
        '      <span><svg aria-hidden="true"><use href="#i-pin"/></svg>%s</span>\n'
        '      <span>%s</span>\n'
        '    </div>\n'
        '  </div>\n'
        '  <div class="un-ev-row__side">%s<a class="card__more" href="{r}events/event.html?id=%s">View Details <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a></div>\n'
        '</article>' % (halt, ev_date(it["day"], it["mon"], it["year"]), it["id"], it["title"],
                        it["excerpt"], it["time"], it["location"], _badge_cat(it["category"]),
                        _status_badge(it["status"]), it["id"]))

def notice_row(it):
    pinned = " notice-row--pinned" if it.get("pinned") else ""
    pin_badge = ' <span class="badge badge--pinned">Pinned</span>' if it.get("pinned") else ""
    return (
        '<div class="notice-row%s">\n'
        '  <span class="notice-row__icon"><svg aria-hidden="true"><use href="#i-file"/></svg></span>\n'
        '  <span class="notice-row__body">\n'
        '    <span class="notice-row__title"><a href="{r}notices/notice.html?id=%s">%s</a>%s</span>\n'
        '    <span class="notice-row__meta" style="display:flex;align-items:center;gap:8px;margin-top:4px">%s · %s%s</span>\n'
        '  </span>\n'
        '  <span class="file-chip">PDF</span>\n'
        '  <a class="notice-row__dl" href="{r}notices/notice.html?id=%s" aria-label="View notice: %s"><svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>\n'
        '</div>' % (pinned, it["id"], it["title"], pin_badge, it["published_date"],
                    it["category"], "", it["id"], it["title"]))

def circ_row(it):
    return (
        '<div class="un-circ-row">\n'
        '  <div class="un-circ-no">%s<small>%s</small></div>\n'
        '  <div>\n'
        '    <h3 class="un-circ-row__title"><a href="{r}circulars/circular.html?id=%s">%s</a></h3>\n'
        '    <div class="un-circ-row__meta"><span>%s</span><span>·</span><span>To: %s</span><span>·</span>%s</div>\n'
        '  </div>\n'
        '  <span class="doc-action"><button class="btn btn--secondary btn--sm btn--disabled" aria-disabled="true" type="button" title="Download available once the school publishes the document">Download <svg aria-hidden="true"><use href="#i-download"/></svg></button></span>\n'
        '</div>' % (it["number"], it["date"], it["id"], it["title"], it["date"],
                    it["audience"], _badge_cat(it["category"])))

def alb_card(it):
    return (
        '<a class="alb-card" href="{r}gallery/album.html?id=%s">\n'
        '  <span class="alb-card__media media-zoom">\n'
        '    <img src="{r}assets/images/%s" alt="%s" loading="lazy" width="640" height="480">\n'
        '    <span class="alb-card__count">%s Photos</span>\n'
        '  </span>\n'
        '  <span class="alb-card__body">\n'
        '    <span class="alb-card__title">%s</span>\n'
        '    <span class="alb-card__meta">%s <span>·</span> %s</span>\n'
        '  </span>\n'
        '</a>' % (it["id"], it["cover"], ALT, it["count"], it["title"], it["date"], _badge_cat(it["category"])))

def alb_feat(it):
    return (
        '<article class="un-alb-feat">\n'
        '  <a class="un-alb-feat__media media-zoom" href="{r}gallery/album.html?id=%s" tabindex="-1" aria-hidden="true">\n'
        '    <img src="{r}assets/images/%s" alt="%s" loading="lazy" width="1200" height="800">\n'
        '  </a>\n'
        '  <div class="un-alb-feat__body">\n'
        '    <div class="un-alb-feat__kicker">Featured Album</div>\n'
        '    <h2 class="un-alb-feat__title"><a href="{r}gallery/album.html?id=%s">%s</a></h2>\n'
        '    <div class="un-alb-feat__meta">%s · %s · %s Photos</div>\n'
        '    <div><a class="btn btn--inverse" href="{r}gallery/album.html?id=%s">Open Album <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a></div>\n'
        '  </div>\n'
        '</article>' % (it["id"], it["cover"], ALT, it["id"], it["title"],
                        it["date"], _badge_cat(it["category"]), it["count"], it["id"]))

def doc_row(it):
    return (
        '<article class="card card--doc">\n'
        '  <span class="doc-icon"><svg aria-hidden="true"><use href="#i-file"/></svg></span>\n'
        '  <div>\n'
        '    <h3 class="card__title">%s</h3>\n'
        '    <div class="doc-meta"><span class="file-chip">%s</span><span>%s</span><span>·</span><span>%s</span></div>\n'
        '    <p class="card__excerpt" style="margin:8px 0 0">%s</p>\n'
        '  </div>\n'
        '  <span class="doc-action"><button class="btn btn--secondary btn--sm btn--disabled" aria-disabled="true" type="button" title="The download activates when the school publishes this document">Download <svg aria-hidden="true"><use href="#i-download"/></svg></button></span>\n'
        '</article>' % (it["title"], it["type"], it["size"], it["date"], it["desc"]))

def ach_card(it):
    return (
        '<article class="ach-card">\n'
        '  <a class="ach-card__media media-zoom" href="{r}achievements/achievement.html?id=%s" tabindex="-1" aria-hidden="true">\n'
        '    <img src="{r}assets/images/%s" alt="%s" loading="lazy" width="640" height="400">\n'
        '  </a>\n'
        '  <div class="ach-card__body">\n'
        '    <div class="ach-card__year">%s</div>\n'
        '    <h3 class="ach-card__title"><a href="{r}achievements/achievement.html?id=%s">%s</a></h3>\n'
        '    <div class="ach-card__who">%s · %s</div>\n'
        '    <p class="card__excerpt" style="margin:0 0 12px">%s</p>\n'
        '    <a class="card__more" href="{r}achievements/achievement.html?id=%s">View Achievement <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>\n'
        '  </div>\n'
        '</article>' % (it["id"], it["image"], ALT, it["year"], it["id"], it["title"],
                        it["who"], _badge_cat(it["category"]), it["desc"], it["id"]))

def ach_feat(it):
    return (
        '<article class="un-ach-feat">\n'
        '  <a class="un-ach-feat__media media-zoom" href="{r}achievements/achievement.html?id=%s" tabindex="-1" aria-hidden="true">\n'
        '    <img src="{r}assets/images/%s" alt="%s" loading="lazy" width="900" height="700">\n'
        '  </a>\n'
        '  <div class="un-ach-feat__body">\n'
        '    <div class="un-ach-year">%s</div>\n'
        '    <h2 class="un-ach-feat__title"><a href="{r}achievements/achievement.html?id=%s">%s</a></h2>\n'
        '    <div class="un-ach-feat__meta">%s · %s</div>\n'
        '    <p class="un-ach-feat__excerpt">%s</p>\n'
        '    <div><a class="btn btn--secondary" href="{r}achievements/achievement.html?id=%s">View Achievement <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a></div>\n'
        '  </div>\n'
        '</article>' % (it["id"], it["image"], ALT, it["year"], it["id"], it["title"],
                        it["who"], _badge_cat(it["category"]), it["desc"], it["id"]))

def fbar(mid, placeholder, fields, note=True):
    """mid: unique id prefix. fields: list of (label, select_id, options)."""
    h = ('<form class="fbar" data-fbar="%s" role="search" aria-label="%s filters" onsubmit="return false">\n'
         '  <div class="fbar__search">\n'
         '    <svg aria-hidden="true"><use href="#i-search"/></svg>\n'
         '    <label class="sr-only" for="%s-q">Search</label>\n'
         '    <input type="search" id="%s-q" placeholder="%s" autocomplete="off">\n'
         '  </div>\n' % (mid, mid.title(), mid, mid, placeholder))
    h += '  <div class="fbar__panel">\n'
    for label, fid, opts in fields:
        h += ('    <div class="fbar__field">\n'
              '      <label for="%s">%s</label>\n'
              '      <select id="%s"><option value="">All</option>%s</select>\n'
              '    </div>\n' % (fid, label, fid,
                                 "".join("<option>%s</option>" % o for o in opts)))
    h += ('    <button type="button" class="fbar__reset" id="%s-reset" hidden>Reset filters</button>\n'
          '    <span class="fbar__count" id="%s-count" aria-live="polite"></span>\n'
          '  </div>\n' % (mid, mid))
    h += ('  <button type="button" class="fbar__toggle" id="%s-toggle" aria-expanded="false" aria-controls="%s-panel-wrap">'
          '<svg aria-hidden="true"><use href="#i-search"/></svg> Filter</button>\n' % (mid, mid))
    h += '</form>'
    return h

def pgn(mid, pages):
    h = '<nav class="pgn" id="%s" aria-label="Pagination">' % mid
    h += '<button class="pgn__btn" data-pgn="prev" aria-label="Previous page"><svg aria-hidden="true"><use href="#i-arrow-right" style="transform:rotate(180deg)"/></svg> Previous</button>'
    for i in range(1, pages + 1):
        h += ('<button class="pgn__btn%s" data-pgn="%d" aria-label="Page %d"%s>%d</button>'
              % (" is-current" if i == 1 else "", i, i,
                 ' aria-current="page"' if i == 1 else "", i))
    h += '<button class="pgn__btn" data-pgn="next" aria-label="Next page">Next <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></button>'
    return h + "</nav>"

def states(mid, empty_msg, empty_note, empty_action=None):
    """skeleton + error + empty panels for a listing (all hidden)."""
    h = '<div class="skel-wrap" id="%s-skel" hidden><div class="skel-list">' % mid
    h += '<div class="skel skel--row"></div>' * 4 + "</div></div>"
    h += ('<div class="err-state err-state--flush" id="%s-error" hidden role="alert">\n'
          '  <div class="err-state__icon"><svg aria-hidden="true"><use href="#i-info"/></svg></div>\n'
          '  <h2>This content could not be loaded</h2>\n'
          '  <p>A network problem interrupted the request. Please check your connection and try again — the page itself is unaffected.</p>\n'
          '  <div class="err-state__actions"><button class="btn btn--primary btn--sm" type="button" data-retry>Try Again</button>'
          '<a class="btn btn--secondary btn--sm" href="{r}index.html">Return to Home</a></div>\n'
          '</div>\n' % mid)
    act = (' <a class="card__more" style="margin:0" href="%s">Browse the archive <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>' % empty_action) if empty_action else ""
    h += ('<div class="err-state err-state--flush" id="%s-empty" hidden>\n'
          '  <div class="err-state__icon"><svg aria-hidden="true"><use href="#i-file"/></svg></div>\n'
          '  <h2>%s</h2>\n'
          '  <p>%s</p>\n'
          '  <div class="err-state__actions">%s</div>\n'
          '</div>' % (mid, empty_msg, empty_note, act))
    return h

def loadmore(mid, label="Load More"):
    return ('<div class="loadmore" id="%s"><button class="btn btn--secondary" id="%s" type="button">%s'
            '<svg class="btn__arrow" aria-hidden="true" style="transform:rotate(90deg)"><use href="#i-chevron-down"/></svg></button></div>' % (mid + "-wrap", mid, label))

def rel_band(rid, heading, more_label, more_href, inner):
    h = ('<section class="rel"><div class="container">\n'
         '  <div class="rel__head" data-reveal><h2>%s</h2>'
         '<a class="card__more" href="%s">%s <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a></div>\n' % (heading, more_href, more_label))
    h += '  <div class="rel__grid" id="%s" data-reveal-group>\n' % rid
    h += inner
    h += "  </div>\n</div></section>"
    return h

def share_row():
    return ('<div class="un-share">\n'
            '  <span class="un-share__label">Share</span>\n'
            '  <button type="button" data-share="copy" aria-label="Copy link" title="Copy link"><svg aria-hidden="true"><use href="#i-mail"/></svg></button>\n'
            '  <button type="button" data-share="facebook" aria-label="Share on Facebook"><svg aria-hidden="true"><use href="#i-facebook"/></svg></button>\n'
            '  <button type="button" data-share="instagram" aria-label="Share on Instagram"><svg aria-hidden="true"><use href="#i-instagram"/></svg></button>\n'
            '  <button type="button" data-share="youtube" aria-label="Share on YouTube"><svg aria-hidden="true"><use href="#i-youtube"/></svg></button>\n'
            '</div>')


# =============================================================
# PAGE BODIES  (built from the same factories the JS mirrors)
# =============================================================
SEC_HEAD_NOTE = ("All entries are structural placeholders — the school's published "
                 "content replaces them, exactly as approved.")

def _detail_prose():
    """Editorial placeholder body shared by detail templates."""
    return (
        '<p>[Opening paragraph — the story or notice begins here. Write in the school\'s '
        'own voice; this placeholder is replaced exactly as approved.]</p>\n'
        '<p>[Body paragraph — context, detail and background. Names, dates and results '
        'appear only when the school supplies them.]</p>\n'
        '<blockquote>[Pull quote placeholder — a short line worth setting apart.]</blockquote>\n'
        '<p>[Continuing paragraph — the body of the item.]</p>\n'
        '<h2>[Section heading placeholder]</h2>\n'
        '<p>[Closing paragraph — how the item concludes, including whom to contact for '
        'questions where applicable.]</p>')

def _detail_figure(img, cap):
    return ('<figure class="un-detail__figure">\n'
            '  <img src="{r}assets/images/' + img + '" alt="' + ALT + '" loading="lazy" width="1200" height="675">\n'
            '  <figcaption class="un-detail__figcap">[' + cap + ' — placeholder pending a verified school photograph]</figcaption>\n'
            '</figure>')


# -------------------------------------------------------------
# NEWS LISTING + DETAIL / EVENTS LISTING + DETAIL
# -------------------------------------------------------------
def _news_body():
    h = '<!-- NEWS LISTING -->\n'
    h += '<section class="hp-section un-section" id="latest">\n  <div class="container">\n'
    h += sec_head("Latest", "From the School", lede=None, split=True,
                  note='<span class="tag-sample">Placeholder stories — replace with approved news</span>')
    h += states("news", EMPTY_MSG["news"],
                "When the school publishes its first stories, they appear here.",
                "{r}admissions/index.html")
    h += '    <div id="newsFeat" data-dynamic="news-feat">\n      ' + news_feat(UPD_NEWS[0]) + '\n    </div>\n'
    h += '    <div id="newsRows">\n'
    for it in UPD_NEWS[1:3]:
        h += "      " + news_row(it) + "\n"
    h += '    </div>\n'
    h += ('    <div class="un-head" style="margin-top:var(--sp-8);margin-bottom:var(--sp-5)">\n'
          '      <h2 style="font-family:var(--font-display);font-size:26px;color:var(--clr-teal);margin:0 0 6px;font-weight:600">All Stories</h2>\n'
          '      <p class="un-head__note"><svg aria-hidden="true"><use href="#i-info"/></svg>' + SEC_HEAD_NOTE + '</p>\n'
          '    </div>\n')
    h += fbar("newsf", "Search news…", [("Category", "newsf-cat", CAT_NEWS), ("Year", "newsf-year", ["[Year]"])])
    h += '    <div id="newsArchive" data-dynamic="news-archive" aria-live="polite">\n'
    for it in UPD_NEWS[:5]:
        h += "      " + news_row(it) + "\n"
    h += '    </div>\n'
    h += pgn("newsPgn", 2) + "\n"
    h += '    ' + editable_note() + '\n'
    h += '  </div>\n</section>\n'
    h += cta_band("Have a Story to Share?",
                  "Placeholder — an invitation for the school community to share news with the school office.",
                  [("Contact the School", "{r}index.html#contact", "btn--primary")])
    return h

def _news_detail_body():
    h = '<!-- NEWS DETAIL -->\n'
    h += '<section class="hp-section un-section" id="article">\n  <div class="container">\n'
    h += ('    <div class="err-state" id="artError" hidden role="alert">\n'
          '      <div class="err-state__icon"><svg aria-hidden="true"><use href="#i-info"/></svg></div>\n'
          '      <h2>This article is not available</h2>\n'
          '      <p>The story may have been moved or is not yet published. The news archive carries the latest updates.</p>\n'
          '      <div class="err-state__actions"><a class="btn btn--primary btn--sm" href="{r}news/index.html">Back to News</a></div>\n'
          '    </div>\n')
    h += '    <article class="un-detail" id="articleRoot">\n'
    h += ('      <header class="un-detail__head">\n'
          '        <div class="un-detail__meta" id="artMeta">\n'
          '          <span class="badge badge--cat" id="artCat">[Category]</span>\n'
          '          <span><svg aria-hidden="true"><use href="#i-calendar"/></svg><span id="artDate">[DD] [Month] [Year]</span></span>\n'
          '          <span><svg aria-hidden="true"><use href="#i-users"/></svg>[Author — School Staff]</span>\n'
          '          <span id="artUpdated">Updated: [DD] [Month] [Year]</span>\n'
          '        </div>\n'
          '        <h1 id="artTitle">[Article headline placeholder]</h1>\n'
          '      </header>\n')
    h += '      ' + _detail_figure("news-feature.svg", "Hero image") + '\n'
    h += '      <div class="prose" id="artBody">\n' + _detail_prose() + '\n'
    h += '        ' + _detail_figure("news-2.svg", "Inline image") + '\n      </div>\n'
    h += '      ' + share_row() + '\n'
    h += '    </article>\n'
    h += '  </div>\n</section>\n'
    rows = "".join(news_row(it) for it in UPD_NEWS[1:4])
    h += rel_band("relNews", "Related News", "All News", "{r}news/index.html", rows)
    h += ('<section class="hp-section un-section" style="padding-top:var(--sp-6)">\n  <div class="container">\n'
          '    <a class="btn btn--secondary" href="{r}news/index.html"><svg class="btn__arrow" aria-hidden="true" style="transform:rotate(180deg)"><use href="#i-arrow-right"/></svg> Back to News</a>\n'
          '  </div>\n</section>')
    return h

def _events_body():
    h = '<!-- EVENTS LISTING -->\n'
    h += '<section class="hp-section un-section" id="calendar">\n  <div class="container">\n'
    h += sec_head("Calendar", "The Year Ahead", lede=None, split=True,
                  note='<span class="tag-sample">Dates, times and venues are placeholders</span>')
    h += states("ev", EMPTY_MSG["events_upcoming"],
                "The next confirmed event appears here as soon as the school announces it.",
                "{r}news/index.html")
    h += '    <div id="evFeat" data-dynamic="ev-feat">\n      ' + ev_feat(UPD_EVENTS[0]) + '\n    </div>\n'
    h += fbar("evf", "Search events…", [("Category", "evf-cat", ["Cultural", "Academic", "Sports", "Celebrations", "Community"]),
                                         ("Status", "evf-status", list(EVENT_STATUS.keys()))])
    h += '    <div id="evGroups" data-dynamic="ev-groups">\n'
    h += '      <div class="un-ev-group"><h2>Upcoming</h2><span class="un-ev-group__n">2 planned</span></div>\n'
    h += '      <div class="un-ev-list" id="evUpcoming">\n'
    for it in UPD_EVENTS[1:3]:
        h += "        " + ev_row(it) + "\n"
    h += '      </div>\n'
    h += '      <div class="un-ev-group"><h2>Past Events</h2><span class="un-ev-group__n">3 archived</span></div>\n'
    h += '      <div class="un-ev-list" id="evPast">\n'
    for it in UPD_EVENTS[3:6]:
        h += "        " + ev_row(it) + "\n"
    h += '      </div>\n    </div>\n'
    h += ('    <div id="evUpEmpty" hidden class="err-state err-state--flush">'
          '<div class="err-state__icon"><svg aria-hidden="true"><use href="#i-calendar"/></svg></div>'
          '<h2>' + EMPTY_MSG["events_upcoming"] + '</h2><p>The calendar fills as dates are confirmed.</p></div>\n')
    h += '    ' + loadmore("evMore", "Load Earlier Events") + '\n'
    h += '    ' + editable_note() + '\n'
    h += '  </div>\n</section>\n'
    h += cta_band("Planning to Visit?",
                  "Placeholder — families are welcome at school events; venue and schedule notes are confirmed with each event.",
                  [("Contact the School", "{r}index.html#contact", "btn--primary")])
    return h

def _event_detail_body():
    h = '<!-- EVENT DETAIL -->\n'
    h += '<section class="hp-section un-section" id="event">\n  <div class="container">\n'
    h += ('    <div class="err-state" id="artError" hidden role="alert">\n'
          '      <div class="err-state__icon"><svg aria-hidden="true"><use href="#i-info"/></svg></div>\n'
          '      <h2>This event is not available</h2>\n'
          '      <p>The event may have been removed or is not yet published.</p>\n'
          '      <div class="err-state__actions"><a class="btn btn--primary btn--sm" href="{r}events/index.html">Back to Events</a></div>\n'
          '    </div>\n')
    h += '    <article class="un-detail" id="articleRoot">\n'
    h += ('      <header class="un-detail__head">\n'
          '        <div class="un-detail__meta" id="artMeta">\n'
          '          <span class="badge badge--cat" id="artCat">[Category]</span>\n'
          '          <span id="artStatus">' + _status_badge("upcoming") + '</span>\n'
          '        </div>\n'
          '        <h1 id="artTitle">[Event title placeholder]</h1>\n'
          '      </header>\n')
    h += ('      <dl class="un-detail__facts">\n'
          '        <div><dt>Date</dt><dd id="artDate">[DD] [Month] [Year]</dd></div>\n'
          '        <div><dt>Time</dt><dd id="artTime">[Time]</dd></div>\n'
          '        <div><dt>Location</dt><dd id="artLoc">[Venue — to be confirmed by the school]</dd></div>\n'
          '        <div><dt>Status</dt><dd id="artStatusF">Upcoming</dd></div>\n'
          '      </dl>\n')
    h += '      ' + _detail_figure("mosaic-activity.svg", "Event image") + '\n'
    h += '      <div class="prose" id="artBody">\n' + _detail_prose() + '\n'
    h += ('        <h2>Additional Information</h2>\n'
          '        <p>[Additional information — open to whom, what to bring, accessibility notes and any schedule details, as the school confirms.]</p>\n'
          '      </div>\n')
    h += '      ' + share_row() + '\n'
    h += '    </article>\n'
    h += '  </div>\n</section>\n'
    rows = "".join(ev_row(it) for it in UPD_EVENTS[1:4])
    h += rel_band("relEvents", "More Events", "All Events", "{r}events/index.html", rows)
    h += ('<section class="hp-section un-section" style="padding-top:var(--sp-6)">\n  <div class="container">\n'
          '    <a class="btn btn--secondary" href="{r}events/index.html"><svg class="btn__arrow" aria-hidden="true" style="transform:rotate(180deg)"><use href="#i-arrow-right"/></svg> Back to Events</a>\n'
          '  </div>\n</section>')
    return h


def _attach_panel(label):
    return ('      <div class="un-attach" style="margin-top:var(--sp-6)">\n'
            '        <div class="un-attach__head">' + label + '</div>\n'
            '        <div class="un-attach__body">\n'
            '          <div class="notice-row">\n'
            '            <span class="notice-row__icon"><svg aria-hidden="true"><use href="#i-file"/></svg></span>\n'
            '            <span class="notice-row__body"><span class="notice-row__title" id="artAttach">[Document — PDF]</span>'
            '<span class="notice-row__meta" style="display:block;margin-top:4px">PDF · [File Size] · becomes downloadable when the school publishes it</span></span>\n'
            '            <span class="doc-action"><button class="btn btn--secondary btn--sm btn--disabled" aria-disabled="true" type="button">Download <svg aria-hidden="true"><use href="#i-download"/></svg></button></span>\n'
            '          </div>\n'
            '        </div>\n'
            '      </div>\n')

def _back_bar(label, href):
    return ('<section class="hp-section un-section" style="padding-top:var(--sp-6)">\n  <div class="container">\n'
            '    <a class="btn btn--secondary" href="' + href + '"><svg class="btn__arrow" aria-hidden="true" style="transform:rotate(180deg)"><use href="#i-arrow-right"/></svg> ' + label + '</a>\n'
            '  </div>\n</section>')

def _detail_error(msg, back_label, back_href):
    return ('    <div class="err-state" id="artError" hidden role="alert">\n'
            '      <div class="err-state__icon"><svg aria-hidden="true"><use href="#i-info"/></svg></div>\n'
            '      <h2>' + msg + '</h2>\n'
            '      <p>The item may have been withdrawn, moved, or is not yet published.</p>\n'
            '      <div class="err-state__actions"><a class="btn btn--primary btn--sm" href="' + back_href + '">' + back_label + '</a></div>\n'
            '    </div>\n')

# -------------------------------------------------------------
# NOTICES LISTING + DETAIL / CIRCULARS LISTING + DETAIL
# -------------------------------------------------------------
def _notices_body():
    h = '<!-- NOTICES LISTING -->\n'
    h += '<section class="hp-section un-section" id="board">\n  <div class="container">\n'
    h += sec_head("Official", "The Notice Board", lede=None, split=True,
                  note='<span class="tag-sample">Placeholder notices — replaced as the school publishes</span>')
    h += states("no", EMPTY_MSG["notices"],
                "Official notices appear here the moment they are issued.",
                "{r}circulars/index.html")
    h += '    <div class="un-board">\n'
    h += ('      <div class="un-board__head"><h2><svg aria-hidden="true"><use href="#i-file"/></svg> Notice Board</h2>'
          '<span class="fbar__count" id="no-count" aria-live="polite"></span></div>\n')
    h += '      <div style="padding:0 var(--sp-6)">' + fbar("nof", "Search notices…", [("Category", "nof-cat", CAT_NOTICES), ("Year", "nof-year", ["[Year]"])]) + '</div>\n'
    h += '      <div class="un-board__body" id="noBoard" data-dynamic="notices">\n'
    for it in UPD_NOTICES[:6]:
        h += "        " + notice_row(it) + "\n"
    h += '      </div>\n    </div>\n'
    h += pgn("noPgn", 2) + "\n"
    h += '    ' + editable_note() + '\n'
    h += '  </div>\n</section>\n'
    h += cta_band("Looking for a Circular?",
                  "Class and group circulars are filed separately in the circular register.",
                  [("Browse Circulars", "{r}circulars/index.html", "btn--primary"),
                   ("Documents & Downloads", "{r}downloads/index.html", "btn--ghost-light")])
    return h

def _notice_detail_body():
    h = '<!-- NOTICE DETAIL -->\n'
    h += '<section class="hp-section un-section" id="notice">\n  <div class="container">\n'
    h += _detail_error("This notice is not available", "Back to Notices", "{r}notices/index.html")
    h += '    <article class="un-detail" id="articleRoot">\n'
    h += ('      <header class="un-detail__head">\n'
          '        <div class="un-detail__meta" id="artMeta">\n'
          '          <span class="badge badge--cat" id="artCat">[Category]</span>\n'
          '          <span>Published: <span id="artDate">[DD] [Month] [Year]</span></span>\n'
          '          <span id="artUpdated">Updated: [DD] [Month] [Year]</span>\n'
          '        </div>\n'
          '        <h1 id="artTitle">[Notice title placeholder]</h1>\n'
          '      </header>\n')
    h += '      <div class="prose" id="artBody">\n' + _detail_prose() + '\n      </div>\n'
    h += _attach_panel("Attachments")
    h += '      ' + share_row() + '\n'
    h += '    </article>\n'
    h += '  </div>\n</section>\n'
    rows = "".join(notice_row(it) for it in UPD_NOTICES[1:4])
    h += rel_band("relNotices", "Related Notices", "All Notices", "{r}notices/index.html", rows)
    h += _back_bar("Back to Notices", "{r}notices/index.html")
    return h

def _circulars_body():
    h = '<!-- CIRCULARS LISTING -->\n'
    h += '<section class="hp-section un-section" id="register">\n  <div class="container">\n'
    h += sec_head("Circular Register", "Circulars", lede=None, split=True,
                  note='<span class="tag-sample">Circular numbers are placeholders — never invented</span>')
    h += states("cir", EMPTY_MSG["circulars"],
                "Issued circulars are filed here by number and audience.",
                "{r}notices/index.html")
    h += fbar("cirf", "Search circulars…", [("Audience", "cirf-aud", CAT_AUDIENCE), ("Year", "cirf-year", ["[Year]"])])
    h += '    <div class="un-circ" id="cirRows" data-dynamic="circulars">\n'
    for it in UPD_CIRCULARS:
        h += "      " + circ_row(it) + "\n"
    h += '    </div>\n'
    h += '    ' + editable_note() + '\n'
    h += '  </div>\n</section>\n'
    h += cta_band("Need a Document?",
                  "Forms, policies and disclosure documents are collected in the download library.",
                  [("Documents & Downloads", "{r}downloads/index.html", "btn--primary")])
    return h

def _circular_detail_body():
    h = '<!-- CIRCULAR DETAIL -->\n'
    h += '<section class="hp-section un-section" id="circular">\n  <div class="container">\n'
    h += _detail_error("This circular is not available", "Back to Circulars", "{r}circulars/index.html")
    h += '    <article class="un-detail" id="articleRoot">\n'
    h += ('      <header class="un-detail__head">\n'
          '        <div class="un-detail__meta" id="artMeta">\n'
          '          <span class="badge badge--cat" id="artCat">[Category]</span>\n'
          '          <span id="artNo">Circular: [Circular No.]</span>\n'
          '          <span>Date: <span id="artDate">[DD] [Month] [Year]</span></span>\n'
          '        </div>\n'
          '        <h1 id="artTitle">[Circular title placeholder]</h1>\n'
          '      </header>\n')
    h += ('      <dl class="un-detail__facts">\n'
          '        <div><dt>Circular Number</dt><dd id="artNoF">[Circular No.]</dd></div>\n'
          '        <div><dt>Audience</dt><dd id="artAud">[Audience]</dd></div>\n'
          '        <div><dt>Category</dt><dd id="artCatF">[Category]</dd></div>\n'
          '        <div><dt>Issued</dt><dd>[DD] [Month] [Year]</dd></div>\n'
          '      </dl>\n')
    h += '      <div class="prose" id="artBody">\n' + _detail_prose() + '\n      </div>\n'
    h += _attach_panel("Attachment")
    h += '    </article>\n'
    h += '  </div>\n</section>\n'
    rows = "".join(circ_row(it) for it in UPD_CIRCULARS[1:4])
    h += rel_band("relCirculars", "Related Circulars", "All Circulars", "{r}circulars/index.html", rows)
    h += _back_bar("Back to Circulars", "{r}circulars/index.html")
    return h


# -------------------------------------------------------------
# GALLERY LISTING + ALBUM DETAIL / DOWNLOADS / ACHIEVEMENTS / 404
# -------------------------------------------------------------
def _gallery_body():
    h = '<!-- GALLERY LISTING -->\n'
    h += '<section class="hp-section un-section" id="albums">\n  <div class="container">\n'
    h += sec_head("Photographs", "Gallery", lede=None, split=True,
                  note='<span class="tag-sample">Album covers are placeholders — verified photographs follow</span>')
    h += states("gal", EMPTY_MSG["gallery"],
                "Albums appear here as photographs are reviewed and published.",
                "{r}news/index.html")
    h += '    <div id="galFeat" data-dynamic="alb-feat">\n      ' + alb_feat(UPD_ALBUMS[0]) + '\n    </div>\n'
    h += '    <div class="alb-grid" id="galGrid" data-dynamic="alb-grid" data-reveal-group>\n'
    for it in UPD_ALBUMS[1:4]:
        h += "      " + alb_card(it) + "\n"
    h += '    </div>\n'
    h += '    ' + loadmore("galMore") + '\n'
    h += '    ' + editable_note() + '\n'
    h += '  </div>\n</section>\n'
    h += cta_band("Every Frame Has a Story",
                  "Placeholder — the gallery grows with the school year, one verified album at a time.",
                  [("Browse News", "{r}news/index.html", "btn--primary")])
    return h

def _album_detail_body():
    h = '<!-- ALBUM DETAIL -->\n'
    h += '<section class="hp-section un-section" id="album">\n  <div class="container">\n'
    h += _detail_error("This album is not available", "Back to Gallery", "{r}gallery/index.html")
    h += '    <article id="articleRoot">\n'
    h += ('      <header class="un-detail__head">\n'
          '        <div class="un-detail__meta" id="artMeta">\n'
          '          <span class="badge badge--cat" id="artCat">[Category]</span>\n'
          '          <span><svg aria-hidden="true"><use href="#i-calendar"/></svg><span id="artDate">[DD] [Month] [Year]</span></span>\n'
          '          <span><svg aria-hidden="true"><use href="#i-camera"/></svg><span id="artCount">[00]</span> photographs</span>\n'
          '        </div>\n'
          '        <h1 id="artTitle">[Album title placeholder]</h1>\n'
          '        <p class="un-head__note" id="artDesc" style="max-width:none">[Album description placeholder — one or two lines.]</p>\n'
          '      </header>\n')
    h += '      <div class="ph-grid" id="phGrid" data-reveal-group>\n'
    for k, ph in enumerate(UPD_ALBUMS[0]["photos"]):
        # .ph--tall (span-2 mosaic slot) is reserved for verified portrait
        # photographs - uniform 4:3 wall until real assets arrive
        h += ('        <figure><button type="button" data-ph="%d" aria-label="Open photograph %d of 9">\n'
              '          <img src="{r}assets/images/%s" alt="%s" width="640" height="480">\n'
              '        </button></figure>\n' % (k, k + 1, ph["img"], ALT))
    h += '      </div>\n'
    h += '      ' + share_row() + '\n'
    h += '    </article>\n'
    h += '  </div>\n</section>\n'
    h += ('<div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Photograph viewer" hidden>\n'
          '  <div class="lb__stage"><img id="lbImg" alt=""></div>\n'
          '  <div class="lb__cap"><span id="lbCap">[Photo caption — placeholder]</span><span class="lb__n" id="lbN">1 / 9</span></div>\n'
          '  <button class="lb__btn lb__btn--close" id="lbClose" aria-label="Close viewer"><svg aria-hidden="true"><use href="#i-close"/></svg></button>\n'
          '  <button class="lb__btn lb__btn--prev" id="lbPrev" aria-label="Previous photograph"><svg aria-hidden="true" style="transform:rotate(180deg)"><use href="#i-arrow-right"/></svg></button>\n'
          '  <button class="lb__btn lb__btn--next" id="lbNext" aria-label="Next photograph"><svg aria-hidden="true"><use href="#i-arrow-right"/></svg></button>\n'
          '</div>')
    cards = "".join(alb_card(it) for it in UPD_ALBUMS[1:4])
    h += rel_band("relAlb", "More Albums", "All Albums", "{r}gallery/index.html", cards)
    h += _back_bar("Back to Gallery", "{r}gallery/index.html")
    return h

def _downloads_body():
    h = '<!-- DOWNLOADS LISTING -->\n'
    h += '<section class="hp-section un-section" id="library">\n  <div class="container">\n'
    h += sec_head("Library", "The Document Library", lede=None, split=True,
                  note='<span class="tag-sample">No files are offered until the school supplies them</span>')
    h += states("dl", EMPTY_MSG["downloads"],
                "Published documents become downloadable here as the school supplies them.",
                "{r}notices/index.html")
    h += fbar("dlf", "Search documents…", [("Category", "dlf-cat", CAT_DOWNLOADS)])
    h += '    <div id="dlGroups" data-dynamic="downloads">\n'
    for cat, docs in UPD_DOCS_GROUPS:
        h += '      <div class="un-dl-group" data-dlgroup="%s">\n' % cat.lower().replace(" ", "-")
        h += ('        <div class="un-dl-group__head"><h2>%s</h2><small>%d document%s</small></div>\n'
              % (cat, len(docs), "" if len(docs) == 1 else "s"))
        if docs:
            h += '        <div class="un-dl-list">\n'
            for it in docs:
                h += "          " + doc_row(it) + "\n"
            h += '        </div>\n'
        else:
            h += ('        <div class="empty-state" style="border:1px dashed var(--clr-border);padding:var(--sp-5);font-size:14px;color:var(--clr-text-muted)">'
                  + EMPTY_MSG["downloads"] + '</div>\n')
        h += '      </div>\n'
    h += '    </div>\n'
    h += '    ' + editable_note() + '\n'
    h += '  </div>\n</section>\n'
    h += cta_band("Can't Find a Document?",
                  "Placeholder — requests for a specific form or policy can be made to the school office.",
                  [("Enquire With Us", "{r}admissions/enquiry.html", "btn--primary")])
    return h

def _achievements_body():
    h = '<!-- ACHIEVEMENTS LISTING -->\n'
    h += '<section class="hp-section un-section" id="wall">\n  <div class="container">\n'
    h += sec_head("Recognition", "Achievements", lede=None, split=True,
                  note='<span class="tag-sample">No achievements are claimed — entries are placeholders</span>')
    h += states("ach", EMPTY_MSG["achievements"],
                "Recognitions appear here once the school records and approves them.",
                "{r}news/index.html")
    h += '    <div id="achFeat" data-dynamic="ach-feat">\n      ' + ach_feat(UPD_ACHIEVEMENTS[0]) + '\n    </div>\n'
    h += fbar("achf", "Search achievements…", [("Category", "achf-cat", CAT_ACH), ("Year", "achf-year", ["[Year]"])])
    h += '    <div class="ach-grid" id="achGrid" data-dynamic="ach-grid" data-reveal-group>\n'
    for it in UPD_ACHIEVEMENTS[1:]:
        h += "      " + ach_card(it) + "\n"
    h += '    </div>\n'
    h += '    ' + editable_note() + '\n'
    h += '  </div>\n</section>\n'
    h += cta_band("Celebrate With Us",
                  "Placeholder — the school community celebrates effort and character as much as results.",
                  [("Read the News", "{r}news/index.html", "btn--primary")])
    return h

def _achievement_detail_body():
    h = '<!-- ACHIEVEMENT DETAIL -->\n'
    h += '<section class="hp-section un-section" id="achievement">\n  <div class="container">\n'
    h += _detail_error("This achievement is not available", "Back to Achievements", "{r}achievements/index.html")
    h += '    <article class="un-detail" id="articleRoot">\n'
    h += ('      <header class="un-detail__head">\n'
          '        <div class="un-detail__meta" id="artMeta">\n'
          '          <span class="badge badge--cat" id="artCat">[Category]</span>\n'
          '          <span>Year: <span id="artDate">[Year]</span></span>\n'
          '          <span id="artWho"><svg aria-hidden="true"><use href="#i-users"/></svg>[Student / Team Name]</span>\n'
          '        </div>\n'
          '        <h1 id="artTitle">[Achievement title placeholder]</h1>\n'
          '      </header>\n')
    h += '      ' + _detail_figure("news-feature.svg", "Achievement image") + '\n'
    h += '      <div class="prose" id="artBody">\n' + _detail_prose() + '\n      </div>\n'
    h += '      ' + share_row() + '\n'
    h += '    </article>\n'
    h += '  </div>\n</section>\n'
    cards = "".join(ach_card(it) for it in UPD_ACHIEVEMENTS[1:4])
    h += rel_band("relAch", "More Achievements", "All Achievements", "{r}achievements/index.html", cards)
    h += _back_bar("Back to Achievements", "{r}achievements/index.html")
    return h

def _404_body():
    h = '<!-- 404 -->\n'
    h += ('<section class="hp-section un-section" id="not-found">\n  <div class="container">\n'
          '    <div class="err-state">\n'
          '      <div class="un-404__code" aria-hidden="true">404</div>\n'
          '      <h2>We couldn&#39;t find that page</h2>\n'
          '      <p>The address may be out of date or the page may have moved. Everything that matters is one click away.</p>\n'
          '      <div class="err-state__actions">\n'
          '        <a class="btn btn--primary" href="{r}index.html">Return to Home</a>\n'
          '        <a class="btn btn--secondary" href="{r}news/index.html">Latest News</a>\n'
          '        <a class="btn btn--secondary" href="{r}admissions/index.html">Admissions</a>\n'
          '      </div>\n'
          '    </div>\n'
          '  </div>\n</section>')
    return h


# ==============================================================
# PAGE REGISTRY (Stage 5) - 14 pages
# ==============================================================
NOINDEX = '<meta name="robots" content="noindex">'

PAGES = [
    # -- NEWS ---------------------------------------------------
    dict(route="news/index.html", depth=1, section="news", is_index=True,
         scripts="updates", mega_current="news/index.html",
         title="News & Stories | Holy Cross Girls School New Delhi",
         desc="News, stories and happenings from the Holy Cross Girls School community — published as the school shares them.",
         crumb=[("Home", "index.html"), ("News & Events", "news/index.html"), ("News & Stories", None)],
         lines=["News &", "Stories"],
         lede="Stay connected with the latest updates, stories and happenings from our school community.",
         kicker="News",
         body=_news_body()),
    dict(route="news/article.html", depth=1, section="news", crumb_id=True,
         scripts="updates", mega_current="news/index.html",
         title="News Article | Holy Cross Girls School New Delhi",
         desc="A news story from the Holy Cross Girls School community.",
         crumb=[("Home", "index.html"), ("News & Events", "news/index.html"), ("Article", None)],
         lines=["News", "Article"],
         lede=None,
         kicker="News & Events",
         body=_news_detail_body()),
    # -- EVENTS -------------------------------------------------
    dict(route="events/index.html", depth=1, section="news", is_index=True,
         scripts="updates", mega_current="news/index.html",
         title="School Events | Holy Cross Girls School New Delhi",
         desc="The school events calendar — upcoming and past events, published exactly as the school confirms them.",
         crumb=[("Home", "index.html"), ("News & Events", "events/index.html"), ("School Events", None)],
         lines=["School", "Events"],
         lede="Assemblies, celebrations, competitions and gatherings — the school year at a glance.",
         kicker="Events",
         body=_events_body()),
    dict(route="events/event.html", depth=1, section="news", crumb_id=True,
         scripts="updates", mega_current="news/index.html",
         title="Event Details | Holy Cross Girls School New Delhi",
         desc="Details of a school event — date, time, venue and additional information.",
         crumb=[("Home", "index.html"), ("News & Events", "events/index.html"), ("Event", None)],
         lines=["Event", "Details"],
         lede=None,
         kicker="News & Events",
         body=_event_detail_body()),
    # -- NOTICES ------------------------------------------------
    dict(route="notices/index.html", depth=1, section="news", is_index=True,
         scripts="updates", mega_current="notices/index.html",
         title="Notices | Holy Cross Girls School New Delhi",
         desc="Official school notices — the notice board, published as issued by the school administration.",
         crumb=[("Home", "index.html"), ("News & Events", "notices/index.html"), ("Notices", None)],
         lines=["Official", "Notices"],
         lede="The school's official notice board — practical, dated and authoritative.",
         kicker="Notices",
         body=_notices_body()),
    dict(route="notices/notice.html", depth=1, section="news", crumb_id=True,
         scripts="updates", mega_current="notices/index.html",
         title="Notice | Holy Cross Girls School New Delhi",
         desc="An official notice from Holy Cross Girls School with attachments where supplied.",
         crumb=[("Home", "index.html"), ("News & Events", "notices/index.html"), ("Notice", None)],
         lines=["Notice", "Document"],
         lede=None,
         kicker="News & Events",
         body=_notice_detail_body()),
    # -- CIRCULARS ----------------------------------------------
    dict(route="circulars/index.html", depth=1, section="news", is_index=True,
         scripts="updates", mega_current="circulars/index.html",
         title="Circulars | Holy Cross Girls School New Delhi",
         desc="The circular register — circulars by number, date and audience, exactly as the school issues them.",
         crumb=[("Home", "index.html"), ("News & Events", "circulars/index.html"), ("Circulars", None)],
         lines=["Circular", "Register"],
         lede="Circulars addressed to students, parents, faculty and staff — filed by number.",
         kicker="Circulars",
         body=_circulars_body()),
    dict(route="circulars/circular.html", depth=1, section="news", crumb_id=True,
         scripts="updates", mega_current="circulars/index.html",
         title="Circular | Holy Cross Girls School New Delhi",
         desc="A circular issued by Holy Cross Girls School — number, audience and attachment.",
         crumb=[("Home", "index.html"), ("News & Events", "circulars/index.html"), ("Circular", None)],
         lines=["Circular", "Document"],
         lede=None,
         kicker="News & Events",
         body=_circular_detail_body()),
    # -- GALLERY ------------------------------------------------
    dict(route="gallery/index.html", depth=1, section="gallery", is_index=True,
         scripts="updates", mega_current="gallery/index.html",
         title="Gallery | Holy Cross Girls School New Delhi",
         desc="Photo albums from campus, events, sports and celebrations — published only as verified school photographs.",
         crumb=[("Home", "index.html"), ("Gallery", "gallery/index.html"), ("Gallery", None)],
         lines=["Photo", "Albums"],
         lede="The school year in photographs — albums published as images are reviewed and approved.",
         kicker="Gallery",
         body=_gallery_body()),
    dict(route="gallery/album.html", depth=1, section="gallery", crumb_id=True,
         scripts="updates", mega_current="gallery/index.html",
         title="Photo Album | Holy Cross Girls School New Delhi",
         desc="A photo album from Holy Cross Girls School.",
         crumb=[("Home", "index.html"), ("Gallery", "gallery/index.html"), ("Album", None)],
         lines=["Photo", "Album"],
         lede=None,
         kicker="Gallery",
         body=_album_detail_body()),
    # -- DOWNLOADS ----------------------------------------------
    dict(route="downloads/index.html", depth=1, section="news", is_index=True,
         scripts="updates", mega_current="notices/index.html",
         title="Documents & Downloads | Holy Cross Girls School New Delhi",
         desc="Forms, policies, circulars and school information documents — organised by category, downloadable as published.",
         crumb=[("Home", "index.html"), ("News & Events", "downloads/index.html"), ("Documents & Downloads", None)],
         lines=["Documents &", "Downloads"],
         lede="An organised library of school documents — every download supplied by the school.",
         kicker="Documents",
         body=_downloads_body()),
    # -- ACHIEVEMENTS -------------------------------------------
    dict(route="achievements/index.html", depth=1, section="news", is_index=True,
         scripts="updates", mega_current="achievements/index.html",
         title="Achievements | Holy Cross Girls School New Delhi",
         desc="Student and team achievements — academic, sports, cultural and community — recorded with the school's quiet pride.",
         crumb=[("Home", "index.html"), ("News & Events", "achievements/index.html"), ("Achievements", None)],
         lines=["Achievements &", "Recognition"],
         lede="Recognition earned by our students — recorded with pride, never exaggeration.",
         kicker="Achievements",
         body=_achievements_body()),
    dict(route="achievements/achievement.html", depth=1, section="news", crumb_id=True,
         scripts="updates", mega_current="achievements/index.html",
         title="Achievement | Holy Cross Girls School New Delhi",
         desc="An achievement recorded by Holy Cross Girls School.",
         crumb=[("Home", "index.html"), ("News & Events", "achievements/index.html"), ("Achievement", None)],
         lines=["Achievement", "Story"],
         lede=None,
         kicker="News & Events",
         body=_achievement_detail_body()),
    # -- 404 ----------------------------------------------------
    dict(route="404.html", depth=0, section="news", is_index=False,
         scripts="updates", extra_head=NOINDEX,
         title="Page Not Found | Holy Cross Girls School New Delhi",
         desc="The page could not be found.",
         crumb=[("Home", "index.html"), ("Page Not Found", None)],
         lines=["Page Not", "Found"],
         lede=None,
         kicker="Holy Cross Girls School",
         body=_404_body()),
]
