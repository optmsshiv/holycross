/* =============================================================
   HOLY CROSS GIRLS SCHOOL - STAGE 5: UPDATES LAYER
   -------------------------------------------------------------
   Renders the seven dynamic-content modules from
   window.HCGS_UPD (assets/js/data/updates-data.js):
     news | events | notices | circulars | gallery | downloads
     achievements
   Static fallbacks in the HTML are identical to these renderers,
   so pages are complete without JavaScript. Deep links:
     news/article.html?id=n-01   events/event.html?id=e-01
     notices/notice.html?id=no-01 ... etc.
   State demos for QA: ?state=loading | ?state=error | ?state=empty
   Stage 6 swap: replace updates-data.js with fetch(JSON) from the
   PHP/MySQL/PDO backend - the renderers stay unchanged.
   ============================================================= */
(function () {
  "use strict";
  var D = window.HCGS_UPD || {};
  var ROOT = { "0": "", "1": "../", "2": "../../", "3": "../../../" }[document.body.getAttribute("data-depth") || "0"] || "";
  var REDUCED = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function $(id) { return document.getElementById(id); }
  function ic(name, cls) { return '<svg class="' + (cls || "") + '" aria-hidden="true"><use href="#i-' + name + '"/></svg>'; }
  function detailHref(kind, id) {
    /* Stage 10: DB-backed modules use pretty URLs served by the CMS */
    var pretty = { news: "news/", events: "events/", notices: "notices/", circulars: "circulars/",
                   gallery: "gallery/", achievements: "achievements/" };
    if (pretty[kind]) return ROOT + pretty[kind] + encodeURIComponent(id) + "/";
    return ROOT + "index.html";
  }
  function imgSrc(path) {
    if (!path) return "";
    return String(path).charAt(0) === "/" ? path : ROOT + "assets/images/" + path;
  }
  function param(name) { return new URLSearchParams(location.search).get(name); }

  /* ---------- badges ---------- */
  var STATUS = { upcoming: ["Upcoming", "badge--upcoming"], today: ["Today", "badge--today"],
                 completed: ["Completed", "badge--done"], cancelled: ["Cancelled", "badge--halt"],
                 postponed: ["Postponed", "badge--halt"] };
  function catBadge(cat) { return '<span class="badge badge--cat">' + esc(cat) + "</span>"; }
  function statusBadge(st) {
    var s = STATUS[st] || ["[Status]", "badge--done"];
    return '<span class="badge ' + s[1] + '">' + esc(s[0]) + "</span>";
  }

  /* Stage 12 · Step 3: pager builder.
     mode "links"  -> real anchors to server-rendered /{module}/page/N/ (crawlable)
     mode "buttons"-> client-side [data-pgn] buttons (used while filters are active) */
  function pagerHtml(moduleName, mode, page, total) {
    var prevIc = '<svg aria-hidden="true"><use href="#i-arrow-right" style="transform:rotate(180deg)"/></svg>';
    var nextIc = '<svg aria-hidden="true"><use href="#i-arrow-right"/></svg>';
    function href(n) { return n <= 1 ? ROOT + moduleName + "/" : ROOT + moduleName + "/page/" + n + "/"; }
    var h = "", n;
    if (mode === "links") {
      h += page > 1 ? '<a class="pgn__btn" href="' + href(page - 1) + '" aria-label="Previous page">' + prevIc + " Previous</a>"
                    : '<button class="pgn__btn" disabled aria-label="Previous page">' + prevIc + " Previous</button>";
      for (n = 1; n <= total; n++) {
        h += n === page ? '<span class="pgn__btn is-current" aria-current="page">' + n + "</span>"
                        : '<a class="pgn__btn" href="' + href(n) + '" aria-label="Page ' + n + '">' + n + "</a>";
      }
      h += page < total ? '<a class="pgn__btn" href="' + href(page + 1) + '" aria-label="Next page">Next ' + nextIc + "</a>"
                        : '<button class="pgn__btn" disabled aria-label="Next page">Next ' + nextIc + "</button>";
    } else {
      h += '<button class="pgn__btn" data-pgn="prev" aria-label="Previous page"' + (page === 1 ? " disabled" : "") + ">" + prevIc + " Previous</button>";
      for (n = 1; n <= total; n++) {
        h += '<button class="pgn__btn' + (n === page ? " is-current" : "") + '" data-pgn="' + n + '" aria-label="Page ' + n + '"' + (n === page ? ' aria-current="page"' : "") + ">" + n + "</button>";
      }
      h += '<button class="pgn__btn" data-pgn="next" aria-label="Next page"' + (page === total ? " disabled" : "") + ">Next " + nextIc + "</button>";
    }
    return h;
  }

  /* =========================================================
     RENDERERS (mirror the Python factories exactly)
     ========================================================= */
  function newsFeat(it) {
    var h = '<article class="un-feat">';
    h += '<a class="un-feat__media media-zoom" href="' + detailHref("news", it.id) + '" aria-label="Read: ' + esc(it.title) + '">';
    h += '<span class="un-feat__flag">Featured</span>';
    h += '<img src="' + imgSrc(it.image) + '" alt="[Image placeholder - to be replaced with a verified school photograph]" loading="lazy" width="960" height="640"></a>';
    h += '<div class="un-feat__body"><div class="un-feat__meta">' + catBadge(it.category) + " <span>" + esc(it.published_date) + "</span></div>";
    h += '<h2 class="un-feat__title"><a href="' + detailHref("news", it.id) + '">' + esc(it.title) + "</a></h2>";
    h += '<p class="un-feat__excerpt">' + esc(it.excerpt) + "</p>";
    h += '<a class="btn btn--secondary" href="' + detailHref("news", it.id) + '">Read More ' + ic("arrow-right", "btn__arrow") + "</a></div></article>";
    return h;
  }
  function newsRow(it) {
    var h = '<article class="un-news-row">';
    h += '<a class="un-news-row__media media-zoom" href="' + detailHref("news", it.id) + '" tabindex="-1" aria-hidden="true">';
    h += '<img src="' + imgSrc(it.image) + '" alt="[Image placeholder]" loading="lazy" width="480" height="300"></a>';
    h += "<div><div class=\"un-news-row__meta\">" + catBadge(it.category) + " <span>" + esc(it.published_date) + "</span></div>";
    h += '<h3 class="un-news-row__title"><a href="' + detailHref("news", it.id) + '">' + esc(it.title) + "</a></h3>";
    h += '<p class="un-news-row__excerpt">' + esc(it.excerpt) + "</p>";
    h += '<a class="card__more" href="' + detailHref("news", it.id) + '">Read More ' + ic("arrow-right") + "</a></div></article>";
    return h;
  }
  function evDate(day, mon, year) {
    return '<div class="event-date"><div class="event-date__day">' + esc(day) + '</div><div class="event-date__mon">' +
           esc(mon) + '</div><div class="event-date__yr">' + esc(year) + "</div></div>";
  }
  function evFeat(it) {
    var h = '<article class="un-ev-feat">' + evDate(it.day, it.mon, it.year);
    h += '<div><div class="un-ev-feat__kicker">Featured Upcoming Event</div>';
    h += '<h2 class="un-ev-feat__title"><a href="' + detailHref("events", it.id) + '">' + esc(it.title) + "</a></h2>";
    h += '<div class="un-ev-feat__meta"><span>' + ic("clock") + esc(it.time) + "</span><span>" + ic("pin") + esc(it.location) +
         "</span><span>" + catBadge(it.category) + "</span></div></div>";
    h += '<a class="btn btn--inverse" href="' + detailHref("events", it.id) + '">View Details ' + ic("arrow-right", "btn__arrow") + "</a></article>";
    return h;
  }
  function evRow(it) {
    var halt = (it.status === "cancelled" || it.status === "postponed") ? " un-ev-row--halt" : "";
    var h = '<article class="un-ev-row' + halt + '">' + evDate(it.day, it.mon, it.year);
    h += "<div><h3 class=\"un-ev-row__title\"><a href=\"" + detailHref("events", it.id) + '">' + esc(it.title) + "</a></h3>";
    h += '<p class="un-ev-row__desc">' + esc(it.excerpt) + "</p>";
    h += '<div class="un-ev-row__meta"><span>' + ic("clock") + esc(it.time) + "</span><span>" + ic("pin") + esc(it.location) +
         "</span><span>" + catBadge(it.category) + "</span></div></div>";
    h += '<div class="un-ev-row__side">' + statusBadge(it.status) +
         '<a class="card__more" href="' + detailHref("events", it.id) + '">View Details ' + ic("arrow-right") + "</a></div></article>";
    return h;
  }
  function noticeRow(it) {
    var pinned = it.pinned ? " notice-row--pinned" : "";
    var pin = it.pinned ? ' <span class="badge badge--pinned">Important</span>' : "";
    var fresh = it.is_new ? ' <span class="badge badge--upcoming">New</span>' : "";
    var ext = esc(it.attachment_ext || "PDF");
    var h = '<div class="notice-row' + pinned + '"><span class="notice-row__icon">' + ic("file") + "</span>";
    h += '<span class="notice-row__body"><span class="notice-row__title"><a href="' + detailHref("notices", it.id) + '">' +
         esc(it.title) + "</a>" + pin + fresh + "</span>";
    h += '<span class="notice-row__meta" style="display:flex;align-items:center;gap:8px;margin-top:4px">' +
         esc(it.published_date) + " · " + esc(it.category) + "</span></span>";
    h += it.download ? '<a class="file-chip" href="' + esc(it.download) + '" target="_blank" rel="noopener">' + ext + "</a>" : '<span class="file-chip">' + ext + "</span>";
    h += '<a class="notice-row__dl" href="' + detailHref("notices", it.id) + '" aria-label="View notice: ' + esc(it.title) + '">' + ic("arrow-right") + "</a></div>";
    return h;
  }
  function circRow(it) {
    var h = '<div class="un-circ-row"><div class="un-circ-no">' + esc(it.number || "\u2014") + "<small>" + esc(it.date) + "</small></div>";
    h += "<div><h3 class=\"un-circ-row__title\"><a href=\"" + detailHref("circulars", it.id) + '">' + esc(it.title) + "</a></h3>";
    h += '<div class="un-circ-row__meta"><span>' + esc(it.date) + '</span>' +
         (it.audience ? "<span>·</span><span>To: " + esc(it.audience) + "</span>" : "") +
         (it.category ? "<span>·</span>" + catBadge(it.category) : "") + "</div></div>";
    h += '<span class="doc-action">' +
         (it.download
           ? '<a class="btn btn--secondary btn--sm" href="' + esc(it.download) + '" target="_blank" rel="noopener">Download ' + ic("download") + "</a>"
           : '<button class="btn btn--secondary btn--sm btn--disabled" aria-disabled="true" type="button" title="Download available once the school publishes the document">Download ' + ic("download") + "</button>") +
         "</span></div>";
    return h;
  }
  function albCard(it) {
    var h = '<a class="alb-card" href="' + detailHref("gallery", it.id) + '">';
    h += '<span class="alb-card__media media-zoom">' +
         (it.cover ? '<img src="' + imgSrc(it.cover) + '" alt="" loading="lazy" width="640" height="480">' : "") +
         '<span class="alb-card__count">' + esc(it.count) + " Photos</span></span>";
    h += '<span class="alb-card__body"><span class="alb-card__title">' + esc(it.title) + "</span>";
    h += '<span class="alb-card__meta">' + esc(it.date) + " <span>·</span> " + catBadge(it.category) + "</span></span></a>";
    return h;
  }
  function albFeat(it) {
    var h = '<article class="un-alb-feat"><a class="un-alb-feat__media media-zoom" href="' + detailHref("gallery", it.id) +
            '" tabindex="-1" aria-hidden="true">' +
            (it.cover ? '<img src="' + imgSrc(it.cover) + '" alt="" loading="lazy" width="1200" height="800">' : "") + "</a>";
    h += '<div class="un-alb-feat__body"><div class="un-alb-feat__kicker">Featured Album</div>';
    h += '<h2 class="un-alb-feat__title"><a href="' + detailHref("gallery", it.id) + '">' + esc(it.title) + "</a></h2>";
    h += '<div class="un-alb-feat__meta">' + esc(it.date) + " · " + esc(it.category) + " · " + esc(it.count) + " Photos</div>";
    h += '<div><a class="btn btn--inverse" href="' + detailHref("gallery", it.id) + '">Open Album ' + ic("arrow-right", "btn__arrow") + "</a></div></div></article>";
    return h;
  }
  function docRow(it) {
    var h = '<article class="card card--doc"><span class="doc-icon">' + ic("file") + "</span><div>";
    h += '<h3 class="card__title">' + esc(it.title) + "</h3>";
    h += '<div class="doc-meta"><span class="file-chip">' + esc(it.type) + "</span><span>" + esc(it.size) + "</span><span>·</span><span>" + esc(it.date) + "</span></div>";
    h += '<p class="card__excerpt" style="margin:8px 0 0">' + esc(it.desc) + "</p></div>";
    h += '<span class="doc-action">' +
         (it.download
           ? '<a class="btn btn--secondary btn--sm" href="' + esc(it.download) + '">Download ' + ic("download") + "</a>"
           : '<button class="btn btn--secondary btn--sm btn--disabled" aria-disabled="true" type="button" title="The download activates when the school publishes this document">Download ' + ic("download") + "</button>") +
         "</span></article>";
    return h;
  }
  function achCard(it) {
    var h = '<article class="ach-card">';
    h += '<a class="ach-card__media media-zoom" href="' + detailHref("achievements", it.id) + '" tabindex="-1" aria-hidden="true">' +
         (it.image ? '<img src="' + imgSrc(it.image) + '" alt="" loading="lazy" width="640" height="400">' : "") + "</a>";
    h += '<div class="ach-card__body"><div class="ach-card__year">' + esc(it.year) + "</div>";
    h += '<h3 class="ach-card__title"><a href="' + detailHref("achievements", it.id) + '">' + esc(it.title) + "</a></h3>";
    h += '<div class="ach-card__who">' + (it.who ? esc(it.who) + " · " : "") + esc(it.category) + "</div>";
    h += '<p class="card__excerpt" style="margin:0 0 12px">' + esc(it.desc) + "</p>";
    h += '<a class="card__more" href="' + detailHref("achievements", it.id) + '">View Achievement ' + ic("arrow-right") + "</a></div></article>";
    return h;
  }
  function achFeat(it) {
    var h = '<article class="un-ach-feat"><a class="un-ach-feat__media media-zoom" href="' + detailHref("achievements", it.id) +
            '" tabindex="-1" aria-hidden="true">' +
            (it.image ? '<img src="' + imgSrc(it.image) + '" alt="" loading="lazy" width="900" height="700">' : "") + "</a>";
    h += '<div class="un-ach-feat__body"><div class="un-ach-year">' + esc(it.year) + "</div>";
    h += '<h2 class="un-ach-feat__title"><a href="' + detailHref("achievements", it.id) + '">' + esc(it.title) + "</a></h2>";
    h += '<div class="un-ach-feat__meta">' + (it.who ? esc(it.who) + " · " : "") + esc(it.category) + "</div>";
    h += '<p class="un-ach-feat__excerpt">' + esc(it.desc) + "</p>";
    h += '<div><a class="btn btn--secondary" href="' + detailHref("achievements", it.id) + '">View Achievement ' + ic("arrow-right", "btn__arrow") + "</a></div></div></article>";
    return h;
  }

  /* ---------- shared state helpers ---------- */
  function showState(mid, which) {
    ["skel", "error", "empty"].forEach(function (k) {
      var el = $(mid + "-" + k);
      if (el) el.hidden = (k !== which);
    });
  }
  function hideStates(mid) { showState(mid, "none"); }
  function setCount(id, n, word) {
    var el = $(id);
    if (el) el.innerHTML = "<b>" + n + "</b> " + (n === 1 ? word : word + "s");
  }

  /* ---------- filter engine ---------- */
  function wireFilters(mid, cfg) {
    var q = $(mid + "-q"), reset = $(mid + "-reset"), toggle = $(mid + "-toggle");
    var selects = cfg.selects.map(function (s) { return $(s); });
    function active() {
      var on = (q && q.value.trim()) || selects.some(function (s) { return s && s.value; });
      if (reset) reset.hidden = !on;
      return on;
    }
    function read() {
      return { q: q ? q.value.trim().toLowerCase() : "",
               vals: selects.map(function (s) { return s ? s.value : ""; }) };
    }
    function onChange() { active(); cfg.onChange(read()); }
    if (q) {
      var t; q.addEventListener("input", function () { clearTimeout(t); t = setTimeout(onChange, 160); });
    }
    selects.forEach(function (s) { if (s) s.addEventListener("change", onChange); });
    if (reset) reset.addEventListener("click", function () {
      if (q) q.value = "";
      selects.forEach(function (s) { if (s) s.value = ""; });
      reset.hidden = true; cfg.onChange(read());
    });
    if (toggle) {
      var fbar = toggle.closest(".fbar");
      toggle.addEventListener("click", function () {
        var open = fbar.classList.toggle("is-open");
        toggle.setAttribute("aria-expanded", open ? "true" : "false");
      });
    }
  }
  function matchQ(item, q, fields) {
    if (!q) return true;
    return fields.some(function (f) { return String(item[f] || "").toLowerCase().indexOf(q) > -1; });
  }

  /* =========================================================
     PAGE LOGIC
     ========================================================= */
  function pageNews() {
    var feat = $("newsFeat"), rows = $("newsRows"), archive = $("newsArchive"), pgnEl = $("newsPgn");
    if (!archive) return;
    var items = D.news || [];
    var LP = window.HCGS_LISTPAGE && window.HCGS_LISTPAGE.module === "news" ? window.HCGS_LISTPAGE : null;
    var PAGE = 5, page = LP ? (LP.page || 1) : 1, filtered = false;

    function renderPgn() {
      if (!pgnEl) return;
      var total = Math.max(1, Math.ceil(items.length / PAGE));
      pgnEl.innerHTML = pagerHtml("news", filtered ? "buttons" : "links", page, total);
    }
    function renderList() {
      var slice = items.slice((page - 1) * PAGE, page * PAGE);
      archive.innerHTML = slice.map(newsRow).join("\n") || "";
      renderPgn();
      var none = items.length === 0;
      $("news-empty").hidden = !none;
      if (feat) { feat.innerHTML = none ? "" : newsFeat(items[0]); feat.hidden = none; }
      if (rows) { rows.innerHTML = none ? "" : items.slice(1, 3).map(newsRow).join("\n"); rows.hidden = none || items.length < 2; }
    }
    if (pgnEl) pgnEl.addEventListener("click", function (e) {
      var b = e.target.closest("[data-pgn]"); if (!b || b.disabled) return;
      var total = Math.max(1, Math.ceil(items.length / PAGE));
      var v = b.getAttribute("data-pgn");
      page = v === "prev" ? Math.max(1, page - 1) : v === "next" ? Math.min(total, page + 1) : Number(v);
      renderList();
      archive.scrollIntoView({ behavior: REDUCED ? "auto" : "smooth", block: "start" });
    });
    wireFilters("newsf", {
      selects: ["newsf-cat", "newsf-year"],
      onChange: function (r) {
        var cat = r.vals[0], yr = r.vals[1];
        items = (D.news || []).filter(function (it) {
          return (!cat || it.category === cat) && (!yr || String(it.published_date).indexOf(yr) > -1) && matchQ(it, r.q, ["title", "excerpt", "category"]);
        });
        filtered = !!(cat || yr || r.q);
        page = 1; renderList(); setCount("newsf-count", items.length, "story");
      }
    });
    setCount("newsf-count", items.length, "story");
    renderList();
  }

  function pageEvents() {
    var feat = $("evFeat"), groups = $("evGroups");
    if (!groups) return;
    var items = D.events || [];
    var upcoming = items.filter(function (i) { return i.status === "upcoming"; });
    var past = items.filter(function (i) { return i.status !== "upcoming"; });
    var PAST_SHOWN = 2, shown = PAST_SHOWN;

    function render() {
      var up = upcoming.filter(function (i) { return !filters.cat || i.category === filters.cat; });
      var pa = past.filter(function (i) { return !filters.cat || i.category === filters.cat; })
                   .filter(function (i) { return !filters.st || i.status === filters.st; })
                   .filter(function (i) { return matchQ(i, filters.q, ["title", "excerpt", "category"]); });
      up = up.filter(function (i) { return matchQ(i, filters.q, ["title", "excerpt", "category"]); });
      var f = $("evFeat");
      if (f) f.innerHTML = (up.length && !filters.st && !filters.q) ? evFeat(up[0]) : "";
      var h = "";
      if (up.length) {
        h += '<div class="un-ev-group"><h2>Upcoming</h2><span class="un-ev-group__n">' + up.length + " planned</span></div>";
        h += '<div class="un-ev-list">' + up.map(evRow).join("\n") + "</div>";
      }
      if (pa.length) {
        h += '<div class="un-ev-group"><h2>Past Events</h2><span class="un-ev-group__n">' + pa.length + " archived</span></div>";
        h += '<div class="un-ev-list">' + pa.slice(0, shown).map(evRow).join("\n") + "</div>";
      }
      groups.innerHTML = h;
      var upEmpty = $("evUpEmpty");
      if (upEmpty) upEmpty.hidden = !(up.length === 0 && !filters.st);
      var evEmpty = $("ev-empty");
      if (evEmpty) evEmpty.hidden = !(up.length === 0 && pa.length === 0);
      var lm = $("evMore"), lmwrap = $("evMore-wrap");
      if (lmwrap) {
        if (!pa.length || shown >= pa.length) {
          lmwrap.innerHTML = '<p class="loadmore__end">You&rsquo;re all caught up &mdash; no earlier events in the archive.</p>';
        }
      }
    }
    var filters = { q: "", cat: "", st: "" };
    wireFilters("evf", {
      selects: ["evf-cat", "evf-status"],
      onChange: function (r) { filters = { q: r.q, cat: r.vals[0], st: r.vals[1] }; shown = PAST_SHOWN; render(); }
    });
    var lm = $("evMore");
    if (lm) lm.addEventListener("click", function () { shown += 4; render(); });
    render();
  }

  function pageNotices() {
    var board = $("noBoard"), pgnEl = $("noPgn");
    if (!board) return;
    var items = D.notices || [];
    var LP = window.HCGS_LISTPAGE && window.HCGS_LISTPAGE.module === "notices" ? window.HCGS_LISTPAGE : null;
    var PAGE = 6, page = LP ? (LP.page || 1) : 1, filtered = false;
    function renderPgn() {
      if (!pgnEl) return;
      var total = Math.max(1, Math.ceil(items.length / PAGE));
      pgnEl.innerHTML = pagerHtml("notices", filtered ? "buttons" : "links", page, total);
    }
    function renderList() {
      board.innerHTML = items.slice((page - 1) * PAGE, page * PAGE).map(noticeRow).join("\n");
      renderPgn();
      $("no-empty").hidden = items.length !== 0;
      setCount("no-count", items.length, "notice");
    }
    if (pgnEl) pgnEl.addEventListener("click", function (e) {
      var b = e.target.closest("[data-pgn]"); if (!b || b.disabled) return;
      var total = Math.max(1, Math.ceil(items.length / PAGE));
      var v = b.getAttribute("data-pgn");
      page = v === "prev" ? Math.max(1, page - 1) : v === "next" ? Math.min(total, page + 1) : Number(v);
      renderList();
    });
    wireFilters("nof", {
      selects: ["nof-cat", "nof-year"],
      onChange: function (r) {
        items = (D.notices || []).filter(function (it) {
          return (!r.vals[0] || it.category === r.vals[0]) &&
                 (!r.vals[1] || String(it.published_date).indexOf(r.vals[1]) > -1) &&
                 matchQ(it, r.q, ["title", "excerpt", "category"]);
        });
        filtered = !!(r.vals[0] || r.vals[1] || r.q);
        page = 1; renderList();
      }
    });
    renderList();
  }

  function pageCirculars() {
    var wrap = $("cirRows");
    if (!wrap) return;
    var items = D.circulars || [];
    function render() { wrap.innerHTML = items.map(circRow).join("\n"); $("cir-empty").hidden = items.length !== 0; }
    wireFilters("cirf", {
      selects: ["cirf-aud", "cirf-year"],
      onChange: function (r) {
        items = (D.circulars || []).filter(function (it) {
          return (!r.vals[0] || it.audience === r.vals[0]) &&
                 (!r.vals[1] || String(it.date).indexOf(r.vals[1]) > -1) &&
                 matchQ(it, r.q, ["title", "number", "audience"]);
        });
        render(); setCount("cirf-count", items.length, "circular");
      }
    });
    setCount("cirf-count", items.length, "circular");
    render();
  }

  function pageGallery() {
    var feat = $("galFeat"), grid = $("galGrid");
    if (!grid) return;
    var items = D.albums || [];
    var SHOWN = 3, shown = SHOWN;
    function render() {
      feat.innerHTML = items.length ? albFeat(items[0]) : "";
      grid.innerHTML = items.slice(1, 1 + shown).map(albCard).join("\n");
      $("gal-empty").hidden = items.length !== 0;
      var lmwrap = $("galMore-wrap");
      if (lmwrap && shown >= items.length - 1) {
        lmwrap.innerHTML = '<p class="loadmore__end">All published albums are shown.</p>';
      }
    }
    var lm = $("galMore");
    if (lm) lm.addEventListener("click", function () { shown += 3; render(); });
    render();
  }

  function pageDownloads() {
    var wrap = $("dlGroups");
    if (!wrap) return;
    var groups = D.docsGroups || [];

    /* rebuild the category filter from the live data (keeps the static
       options when the payload is unavailable) */
    var catSel = $("dlf-cat");
    if (catSel && groups.length) {
      var opts = ['<option value="">All Categories</option>'];
      groups.forEach(function (g) { opts.push('<option value="' + esc(g.cat) + '">' + esc(g.cat) + "</option>"); });
      catSel.innerHTML = opts.join("\n");
    }

    function groupHtml(g, docs, emptyNote) {
      var h = '<div class="un-dl-group" data-dlgroup="' + esc(g.cat.toLowerCase().replace(/ /g, "-")) + '">';
      h += '<div class="un-dl-group__head"><h2>' + esc(g.cat) + "</h2><small>" + docs.length + (docs.length === 1 ? " document" : " documents") + "</small></div>";
      h += docs.length
        ? '<div class="un-dl-list">' + docs.map(docRow).join("\n") + "</div>"
        : emptyNote;
      return h + "</div>";
    }
    var NOTE = '<div class="empty-state" style="border:1px dashed var(--clr-border);padding:var(--sp-5);font-size:14px;color:var(--clr-text-muted)">No documents are currently available.</div>';

    function render(f) {
      var filtered = !!(f.q || f.cat);
      var html = [], any = false;
      groups.forEach(function (g) {
        var docs = g.docs.filter(function (it) {
          return (!f.cat || it.category === f.cat) && matchQ(it, f.q, ["title", "desc"]);
        });
        if (docs.length) any = true;
        if (filtered && !docs.length) return;             /* hide non-matching groups */
        html.push(groupHtml(g, docs, filtered ? "" : NOTE));
      });
      wrap.innerHTML = html.join("\n");
      var em = $("dl-empty"); if (em) em.hidden = any;
      var sc = $("dlf-count"); if (sc && groups.length) {
        var total = groups.reduce(function (n, g) { return n + g.docs.length; }, 0);
        setCount("dlf-count", total, "document");
      }
    }
    wireFilters("dlf", { selects: ["dlf-cat"], onChange: function (r) { render({ q: r.q, cat: r.vals[0] }); } });
    render({ q: "", cat: "" });
  }

  function pageAchievements() {
    var feat = $("achFeat"), grid = $("achGrid");
    if (!grid) return;
    var items = D.achievements || [];
    function render(f) {
      var list = items.filter(function (it) {
        return (!f.cat || it.category === f.cat) &&
               (!f.yr || String(it.year).indexOf(f.yr) > -1) &&
               matchQ(it, f.q, ["title", "who", "desc"]);
      });
      var featOk = list.length > 0 && !f.q && !f.cat && !f.yr;
      feat.innerHTML = featOk ? achFeat(list[0]) : "";
      grid.innerHTML = (featOk ? list.slice(1) : list).map(achCard).join("\n");
      $("ach-empty").hidden = list.length !== 0;
      setCount("achf-count", list.length, "achievement");
    }
    var yrSel = $("achf-year");
    if (yrSel && items.length) {
      var years = [];
      items.forEach(function (it) { if (it.year && years.indexOf(String(it.year)) < 0) years.push(String(it.year)); });
      if (years.length) {
        years.sort().reverse();
        yrSel.innerHTML = ['<option value="">All Years</option>'].concat(years.map(function (y) {
          return '<option value="' + esc(y) + '">' + esc(y) + "</option>";
        })).join("\n");
      }
    }
    wireFilters("achf", { selects: ["achf-cat", "achf-year"], onChange: function (r) { render({ q: r.q, cat: r.vals[0], yr: r.vals[1] }); } });
    setCount("achf-count", items.length, "achievement");
    render({ q: "", cat: "", yr: "" });
  }

  /* ---------- detail hydration (?id=) ---------- */
  function hydrate(kind) {
    var root = $("articleRoot");
    if (!root) return;
    var pool = { news: D.news, events: D.events, notices: D.notices, circulars: D.circulars,
                 gallery: D.albums, achievements: D.achievements }[kind] || [];
    var id = param("id");
    if (!id) {
      var seg = location.pathname.split("/").filter(Boolean);
      if (seg.length >= 2 && ["news", "events", "notices", "circulars", "gallery", "achievements"].indexOf(seg[seg.length - 2]) > -1) id = decodeURIComponent(seg[seg.length - 1]);
    }
    if (!id && pool.length) id = pool[0].id;
    var it = null;
    /* the server-rendered SINGLE item is authoritative (it carries the full
       detail payload, e.g. album photos); the list pool is the fallback */
    if (window.HCGS_UPD_SINGLE && HCGS_UPD_SINGLE.module === kind && HCGS_UPD_SINGLE.item && HCGS_UPD_SINGLE.item.id === id) it = HCGS_UPD_SINGLE.item;
    if (!it) for (var i = 0; i < pool.length; i++) if (pool[i].id === id) it = pool[i];
    if (!it) {
      root.hidden = true;
      var err = $("artError"); if (err) err.hidden = false;
      return;
    }
    var t = $("artTitle"); if (t) t.textContent = it.title;
    var c = $("artCat"); if (c) c.textContent = it.category;
    var d = $("artDate"); if (d) d.textContent = it.published_date || it.date || it.year;
    var u = $("artUpdated"); if (u && it.updated_date) u.textContent = "Updated: " + it.updated_date;
    var cc = $("crumbCurrent"); if (cc) cc.textContent = it.title.length > 42 ? it.title.slice(0, 40) + "…" : it.title;
    var bodyEl = $("artBody");
    if (bodyEl && it.content) {
      bodyEl.innerHTML = it.content;   /* sanitized server-side (Stage 10 whitelist) */
      if (it.download) {
        var dp = document.createElement("p");
        var da = document.createElement("a");
        da.className = "btn btn--secondary";
        da.href = it.download; da.target = "_blank"; da.rel = "noopener";
        da.textContent = "Download " + (it.attachment || "document");
        dp.appendChild(da);
        bodyEl.appendChild(dp);
      }
    }
    document.title = (it.title.replace(/\[|\]/g, "").trim().slice(0, 46) + " | Holy Cross Girls School New Delhi");
    /* Step 4 fix: news articles must show their uploaded featured image
       in the hero figure (previously only events/achievements hydrated). */
    if (kind === "news" || kind === "events") {
      var fig = root.querySelector(".un-detail__figure");
      var img = fig ? fig.querySelector("img") : null;
      if (img && it.image) {
        img.src = imgSrc(it.image);
        if (kind === "news") {
          img.alt = it.title;
          var fc = fig.querySelector("figcaption");
          if (fc) fc.textContent = it.title;
        }
      }
      if (kind === "events") {
        var dd = $("artDate"); if (dd) dd.textContent = it.day + " " + it.mon + " " + it.year;
        var tm = $("artTime"); if (tm) tm.textContent = it.time;
        var lc = $("artLoc"); if (lc) lc.textContent = it.location;
        var sb = statusBadge(it.status), sf = $("artStatusF");
        var stEl = $("artStatus"); if (stEl) stEl.innerHTML = sb;
        if (sf) sf.textContent = (STATUS[it.status] || ["[Status]"])[0];
      }
    }
    if (kind === "circulars") {
      var no = $("artNo"); if (no) no.textContent = it.number ? "Circular: " + it.number : "";
      var nof = $("artNoF"); if (nof) nof.textContent = it.number || "";
      var aud = $("artAud"); if (aud) aud.textContent = it.audience;
      var cf = $("artCatF"); if (cf) cf.textContent = it.category;
    }
    if (kind === "achievements") {
      var who = $("artWho"); if (who) { who.innerHTML = it.who ? ic("users") + esc(it.who) : ""; }
      var img2 = root.querySelector(".un-detail__figure img");
      if (img2 && it.image) img2.src = imgSrc(it.image);
    }
    if (kind === "gallery") {
      var cnt = $("artCount"); if (cnt) cnt.textContent = it.count;
      var ds = $("artDesc"); if (ds) ds.textContent = it.desc;
      var photos = it.photos || [];
      var grid = $("phGrid");
      if (grid) {
        grid.innerHTML = photos.map(function (ph, k) {
          return '<figure><button type="button" data-ph="' + k + '" aria-label="Open photograph ' + (k + 1) + " of " + photos.length + '">' +
                 '<img src="' + imgSrc(ph.img) + '" alt="' + esc(ph.alt || "") + '" loading="lazy" width="640" height="480">' +
                 "</button></figure>";
        }).join("\n");
      }
      window.__lbPhotos = photos;
    }
  }

  /* ---------- lightbox (album page) ---------- */
  function lightbox() {
    var lb = $("lb"), grid = $("phGrid");
    if (!lb || !grid) return;
    var photos = window.__lbPhotos || [];
    var idx = 0, opener = null;
    var img = $("lbImg"), cap = $("lbCap"), n = $("lbN");
    function render() {
      var ph = photos[idx];
      if (!ph) return;
      img.src = imgSrc(ph.img);
      img.alt = ph.alt || "";
      cap.textContent = ph.cap || "";
      n.textContent = (idx + 1) + " / " + photos.length;
    }
    function open(k, from) {
      idx = k; opener = from || null; render();
      lb.hidden = false; lb.classList.add("is-open");
      document.body.style.overflow = "hidden";
      $("lbClose").focus();
    }
    function close() {
      lb.hidden = true; lb.classList.remove("is-open");
      document.body.style.overflow = "";
      if (opener) opener.focus();
    }
    function move(d) { idx = (idx + d + photos.length) % photos.length; render(); }
    grid.addEventListener("click", function (e) {
      var b = e.target.closest("[data-ph]");
      if (b) open(Number(b.getAttribute("data-ph")), b);
    });
    $("lbClose").addEventListener("click", close);
    $("lbPrev").addEventListener("click", function () { move(-1); });
    $("lbNext").addEventListener("click", function () { move(1); });
    lb.addEventListener("click", function (e) { if (e.target === lb || e.target.classList.contains("lb__stage")) close(); });
    document.addEventListener("keydown", function (e) {
      if (lb.hidden) return;
      if (e.key === "Escape") close();
      else if (e.key === "ArrowLeft") move(-1);
      else if (e.key === "ArrowRight") move(1);
    });
    var sx = null;
    lb.addEventListener("touchstart", function (e) { sx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener("touchend", function (e) {
      if (sx === null) return;
      var dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 42) move(dx > 0 ? -1 : 1);
      sx = null;
    }, { passive: true });
  }

  /* ---------- share row ---------- */
  function shareRow() {
    document.querySelectorAll(".un-share").forEach(function (row) {
      row.addEventListener("click", function (e) {
        var b = e.target.closest("button"); if (!b) return;
        var kind = b.getAttribute("data-share");
        if (kind === "copy") {
          if (navigator.clipboard) navigator.clipboard.writeText(location.href);
          var prev = b.title; b.title = "Link copied";
          setTimeout(function () { b.title = prev; }, 1600);
        } else {
          b.title = "Sharing links activate once this content is published";
        }
      });
    });
  }

  /* ---------- state demo (?state=) ---------- */
  function boot() {
    var kind = null;
    if ($("newsArchive")) { pageNews(); kind = "news"; }
    else if ($("evGroups")) { pageEvents(); kind = "ev"; }
    else if ($("noBoard")) { pageNotices(); kind = "no"; }
    else if ($("cirRows")) { pageCirculars(); kind = "cir"; }
    else if ($("galGrid")) { pageGallery(); kind = "gal"; }
    else if ($("dlGroups")) { pageDownloads(); kind = "dl"; }
    else if ($("achGrid")) { pageAchievements(); kind = "ach"; }
    else if ($("phGrid")) { hydrate("gallery"); lightbox(); }
    else if ($("articleRoot")) {
      var p = location.pathname;
      kind = /news/.test(p) ? "news" : /events/.test(p) ? "events" : /notices/.test(p) ? "notices" :
             /circulars/.test(p) ? "circulars" : "achievements";
      hydrate(kind);
    }
    shareRow();
    var st = param("state");
    if (st && kind && $("" + kind + "-skel")) {
      if (st === "loading") {
        showState(kind, "skel");
        setTimeout(function () { hideStates(kind); }, REDUCED ? 10 : 1200);
      } else if (st === "error") {
        showState(kind, "error");
        var rb = document.querySelector("#" + kind + "-error [data-retry]");
        if (rb) rb.addEventListener("click", function () { hideStates(kind); });
      } else if (st === "empty") {
        showState(kind, "empty");
        var main = document.querySelector("main .un-section .container") ;
        ["newsFeat", "newsRows", "newsArchive", "evFeat", "evGroups", "noBoard", "cirRows", "galFeat", "galGrid", "dlGroups", "achFeat", "achGrid"].forEach(function (id2) {
          var el = $(id2); if (el) el.style.display = "none";
        });
        document.querySelectorAll(".fbar, .pgn, .loadmore").forEach(function (el) { el.style.display = "none"; });
      }
    }
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();
})();