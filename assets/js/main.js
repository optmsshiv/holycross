/* =============================================================
   HOLY CROSS GIRLS SCHOOL — SITE INTERACTIONS (Stage 2)
   Zero dependencies. Progressive enhancement only.
   ============================================================= */
(function () {
  "use strict";

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ----------------------------------------------------------
     1. HEADER — transparent overlay → sticky solid
     ---------------------------------------------------------- */
  var header = document.getElementById("siteHeader");
  var toTop = document.getElementById("toTop");
  function onScroll() {
    if (header) header.classList.toggle("is-scrolled", window.scrollY > 24);
    if (toTop) toTop.classList.toggle("is-visible", window.scrollY > 900);
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();
  if (toTop) {
    toTop.addEventListener("click", function () {
      window.scrollTo({ top: 0, behavior: reduceMotion ? "auto" : "smooth" });
    });
  }

  /* ----------------------------------------------------------
     2. MEGA MENU — CSS hover/focus + click & Esc support
     ---------------------------------------------------------- */
  document.querySelectorAll(".mega-wrap > .nav__link").forEach(function (trigger) {
    var wrap = trigger.closest(".mega-wrap");
    if (!wrap) return;
    trigger.setAttribute("aria-haspopup", "true");
    trigger.setAttribute("aria-expanded", "false");

    function setOpen(open) {
      document.querySelectorAll(".mega-wrap.is-open").forEach(function (w) {
        if (w !== wrap) {
          w.classList.remove("is-open");
          var t = w.querySelector(".nav__link");
          if (t) t.setAttribute("aria-expanded", "false");
        }
      });
      wrap.classList.toggle("is-open", open);
      trigger.setAttribute("aria-expanded", open ? "true" : "false");
    }

    trigger.addEventListener("click", function (e) {
      if (trigger.getAttribute("href") === "#" && !wrap.classList.contains("is-open")) {
        e.preventDefault();
        setOpen(true);
      }
    });
    wrap.addEventListener("keydown", function (e) {
      if (e.key === "Escape") setOpen(false);
    });
    wrap.addEventListener("focusout", function (e) {
      if (!wrap.contains(e.relatedTarget)) setOpen(false);
    });
  });
  document.addEventListener("click", function (e) {
    if (!e.target.closest(".mega-wrap")) {
      document.querySelectorAll(".mega-wrap.is-open").forEach(function (w) {
        w.classList.remove("is-open");
        var t = w.querySelector(".nav__link");
        if (t) t.setAttribute("aria-expanded", "false");
      });
    }
  });

  /* ----------------------------------------------------------
     3. MOBILE DRAWER + ACCORDIONS
     ---------------------------------------------------------- */
  var drawer = document.getElementById("siteDrawer");
  var burger = document.getElementById("burgerBtn");
  var lastFocus = null;

  function openDrawer() {
    lastFocus = document.activeElement;
    drawer.classList.add("is-open");
    drawer.setAttribute("aria-hidden", "false");
    burger.setAttribute("aria-expanded", "true");
    document.body.style.overflow = "hidden";
    var closeBtn = drawer.querySelector("[data-drawer-close]");
    if (closeBtn) closeBtn.focus();
  }
  function closeDrawer() {
    drawer.classList.remove("is-open");
    drawer.setAttribute("aria-hidden", "true");
    burger.setAttribute("aria-expanded", "false");
    document.body.style.overflow = "";
    if (lastFocus) lastFocus.focus();
  }
  if (drawer && burger) {
    burger.addEventListener("click", openDrawer);
    drawer.addEventListener("click", function (e) {
      if (e.target.hasAttribute("data-drawer-close") || e.target.classList.contains("drawer__backdrop")) closeDrawer();
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && drawer.classList.contains("is-open")) closeDrawer();
      if (e.key === "Tab" && drawer.classList.contains("is-open")) {
        var focusables = drawer.querySelectorAll("a[href], button:not([disabled])");
        if (!focusables.length) return;
        var first = focusables[0], last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
    // close the drawer after any in-app navigation link is activated
    drawer.querySelectorAll("a[href]").forEach(function (a) {
      a.addEventListener("click", function () { closeDrawer(); });
    });
  }
  document.querySelectorAll("[data-accordion]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var li = btn.closest("li");
      var isOpen = li.classList.contains("is-open");
      for (var i = 0; i < li.parentElement.children.length; i++) {
        var sib = li.parentElement.children[i];
        sib.classList.remove("is-open");
        var b = sib.querySelector("[data-accordion]");
        if (b) b.setAttribute("aria-expanded", "false");
      }
      li.classList.toggle("is-open", !isOpen);
      btn.setAttribute("aria-expanded", !isOpen ? "true" : "false");
    });
  });

  /* ----------------------------------------------------------
     4. SCROLL REVEALS — observer + sweep fallback
     ---------------------------------------------------------- */
  var revealEls = document.querySelectorAll("[data-reveal], [data-reveal-group]");
  var pending = [];
  if (reduceMotion) {
    revealEls.forEach(function (el) { el.classList.add("is-in"); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting || entry.boundingClientRect.bottom < 0) {
          entry.target.classList.add("is-in");
          io.unobserve(entry.target);
          var i = pending.indexOf(entry.target);
          if (i > -1) pending.splice(i, 1);
        }
      });
    }, { rootMargin: "0px 0px -6% 0px", threshold: 0.05 });
    revealEls.forEach(function (el) { pending.push(el); io.observe(el); });

    var sweepQueued = false;
    function sweep() {
      sweepQueued = false;
      var vh = window.innerHeight;
      pending = pending.filter(function (el) {
        var r = el.getBoundingClientRect();
        if (r.top < vh * 0.97 || r.bottom < 0) { el.classList.add("is-in"); return false; }
        return true;
      });
      if (!pending.length) {
        window.removeEventListener("scroll", onSweep);
        window.removeEventListener("resize", onSweep);
      }
    }
    function onSweep() {
      if (!sweepQueued) { sweepQueued = true; requestAnimationFrame(sweep); }
    }
    window.addEventListener("scroll", onSweep, { passive: true });
    window.addEventListener("resize", onSweep);
  }

  /* ----------------------------------------------------------
     5. STAT COUNTERS — activate only on elements that carry
        data-count-to (real verified numbers). Placeholder
        stats intentionally have no counters.
     ---------------------------------------------------------- */
  var counters = document.querySelectorAll("[data-count-to]");
  if (counters.length && !reduceMotion) {
    var co = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        co.unobserve(el);
        var end = parseFloat(el.getAttribute("data-count-to"));
        var dur = 1200, start = null;
        function step(ts) {
          if (!start) start = ts;
          var p = Math.min((ts - start) / dur, 1);
          el.textContent = String(Math.round(end * (1 - Math.pow(1 - p, 3))));
          if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
      });
    }, { threshold: 0.5 });
    counters.forEach(function (el) { co.observe(el); });
  }

  /* ----------------------------------------------------------
     6. DYNAMIC CONTENT — renders news / events / notices /
        achievements from window.HCGS_DATA (see data/home-data.js).
        The markup contains identical static fallbacks, so the
        page is complete without JavaScript (SEO-safe). When the
        PHP/MySQL backend arrives, only this data layer changes.
     ---------------------------------------------------------- */
  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function ic(name, cls) {
    return '<svg class="' + (cls || "") + '" aria-hidden="true"><use href="#' + name + '"/></svg>';
  }

  var D = window.HCGS_DATA || {};

  function renderNews() {
    var wrap = document.querySelector('[data-dynamic="news"]');
    if (!wrap || !D.news) return;
    var items = D.news;
    var feature = items.find(function (n) { return n.featured; }) || items[0];
    var rest = items.filter(function (n) { return n !== feature; });
    var html =
      '<article class="news-feature">' +
        '<a class="media media-zoom" href="' + esc(feature.url) + '">' +
          '<img class="cover" src="' + esc(feature.image) + '" alt="' + esc(feature.alt) + '" loading="lazy" width="1600" height="1000">' +
        "</a>" +
        "<div>" +
          '<span class="card__cat">' + esc(feature.category) + "</span>" +
          '<div class="card__meta" style="margin-top:0">' + ic("i-calendar") + " " + esc(feature.date) + "</div>" +
          '<h3 class="card__title">' + esc(feature.title) + "</h3>" +
          '<p class="card__excerpt">' + esc(feature.excerpt) + "</p>" +
          '<a class="card__more" href="' + esc(feature.url) + '">Read story ' + ic("i-arrow-right", "btn__arrow") + "</a>" +
        "</div>" +
      "</article>" +
      '<div class="news-rows">' +
        rest.map(function (n) {
          return '<article class="news-row">' +
            '<a class="media" href="' + esc(n.url) + '"><img class="cover" src="' + esc(n.image) + '" alt="' + esc(n.alt) + '" loading="lazy" width="800" height="600"></a>' +
            '<div class="news-row__body">' +
              '<span class="card__cat" style="margin:0">' + esc(n.category) + " · " + esc(n.date) + "</span>" +
              '<h3><a href="' + esc(n.url) + '" style="color:inherit">' + esc(n.title) + "</a></h3>" +
              '<p class="news-row__excerpt">' + esc(n.excerpt) + "</p>" +
            "</div>" +
            '<span class="news-row__arrow" aria-hidden="true">' + ic("i-arrow-right") + "</span>" +
          "</article>";
        }).join("") +
      "</div>";
    wrap.innerHTML = html;
  }

  function renderEvents() {
    var wrap = document.querySelector('[data-dynamic="events"]');
    if (!wrap || !D.events) return;
    wrap.innerHTML = D.events.map(function (ev) {
      return '<article class="card card--event">' +
        '<div class="event-date">' +
          '<div class="event-date__day">' + esc(ev.day) + "</div>" +
          '<div class="event-date__mon">' + esc(ev.month) + "</div>" +
          '<div class="event-date__yr">' + esc(ev.year) + "</div>" +
        "</div>" +
        '<div class="event-body">' +
          '<span class="card__cat">' + esc(ev.category) + "</span>" +
          '<h3 class="card__title">' + esc(ev.title) + "</h3>" +
          '<div class="event-meta">' +
            "<span>" + ic("i-clock") + " " + esc(ev.time) + "</span>" +
            "<span>" + ic("i-pin") + " " + esc(ev.venue) + "</span>" +
          "</div>" +
          '<p class="card__excerpt" style="margin-top:10px">' + esc(ev.desc) + "</p>" +
          '<a class="card__more" href="' + esc(ev.url) + '">View Event ' + ic("i-arrow-right", "btn__arrow") + "</a>" +
        "</div>" +
      "</article>";
    }).join("");
  }

  function renderNotices() {
    var wrap = document.querySelector('[data-dynamic="notices"]');
    if (!wrap || !D.notices) return;
    wrap.innerHTML = D.notices.map(function (n) {
      return '<div class="notice-row">' +
        '<span class="notice-row__icon">' + ic("i-file") + "</span>" +
        '<span class="notice-row__body">' +
          '<span class="notice-row__title">' + esc(n.title) + "</span>" +
          '<span class="notice-row__meta" style="display:flex;align-items:center;gap:8px;margin-top:4px">' +
            esc(n.date) + " · " + esc(n.category) +
            (n.isNew ? ' <span class="badge badge--new">New</span>' : "") +
          "</span>" +
        "</span>" +
        '<span class="file-chip">' + esc(n.type) + "</span>" +
        '<a class="notice-row__dl" href="' + esc(n.url) + '" aria-label="Download ' + esc(n.title) + '">' + ic("i-download") + "</a>" +
      "</div>";
    }).join("");
  }

  function renderAchievements() {
    var wrap = document.querySelector('[data-dynamic="achievements"]');
    if (!wrap || !D.achievements) return;
    wrap.innerHTML = D.achievements.map(function (a) {
      return '<article class="card card--achievement">' +
        '<div class="card--achievement__inner">' +
          '<div class="award-icon">' + ic("i-award") + "</div>" +
          '<span class="card__cat" style="margin:0 0 6px">' + esc(a.category) + "</span>" +
          '<div class="ach-year">' + esc(a.year) + "</div>" +
          '<h3 class="card__title">' + esc(a.title) + "</h3>" +
          "<p>" + esc(a.people) + "</p>" +
        "</div>" +
      "</article>";
    }).join("");
  }

  [renderNews, renderEvents, renderNotices, renderAchievements].forEach(function (fn) {
    try { fn(); } catch (err) { /* static fallbacks remain */ }
  });
  /* ----------------------------------------------------------
     Step 10. IMPORTANT LINKS — CMS-published links replace the
     static footer list on every page (window.HCGS_PAGE comes from
     api/public/page-data.php; absent/empty = static list stays).
     ---------------------------------------------------------- */
  function escS(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function renderFooterLinks() {
    var P = window.HCGS_PAGE;
    if (!P || !P.links || !P.links.length) return;
    var lists = document.querySelectorAll('nav[aria-label="Important links"] .footer-links');
    Array.prototype.forEach.call(lists, function (ul) {
      ul.innerHTML = P.links.map(function (l) {
        var ext = /^https?:/i.test(l.url || "");
        return '<li><a href="' + escS(l.url) + '"' + (ext ? ' target="_blank" rel="noopener"' : '') + '>' + escS(l.title) + '</a></li>';
      }).join("");
    });
  }
  try { renderFooterLinks(); } catch (err) { /* static footer remains */ }
})();
