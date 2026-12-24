/* =============================================================
   HOLY CROSS GIRLS SCHOOL — INNER-PAGE RENDERERS (Stage 3)
   Zero dependencies. Progressive enhancement only.
   Renders faculty directory (search + filters), department
   directory, document cards and profile pages from
   window.HCGS_INNER (see data/inner-data.js).

   Rules carried over from Stage 2:
   - renderers emit NO data-reveal attributes (the IO in main.js
     only observes nodes present at init);
   - every dynamic string is escaped;
   - polished empty states when there is nothing to show.
   ============================================================= */
(function () {
  "use strict";

  var D = window.HCGS_INNER || null;
  var P = window.HCGS_PAGE || null;   /* Step 10: CMS data (api/public/page-data.php) */
  /* CMS faculty replaces the placeholder directory when published. */
  if (D && P && P.faculty && P.faculty.length) D.faculty = P.faculty;
  if (D && P && P.departments && P.departments.length) D.departments = P.departments;
  function fp(f) { var s = String((f && f.photo) || ""); return s.charAt(0) === "/" ? s : ROOT + s; }

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function ic(name) {
    return '<svg aria-hidden="true"><use href="#' + name + '"/></svg>';
  }

  /* Resolve links relative to the page the script runs on. The
     <body> carries data-depth (0 = site root, 1 = section, 2 = nested). */
  var depth = parseInt(document.body.getAttribute("data-depth") || "0", 10);
  var ROOT = ["", "../", "../../"][depth] || "";

  /* ----------------------------------------------------------
     FACULTY DIRECTORY — render once, filter in memory
     ---------------------------------------------------------- */
  var facultyState = { q: "", dept: "", desig: "" };

  function renderFacultyGrid(items) {
    var grid = document.getElementById("facultyGrid");
    var empty = document.getElementById("facultyEmpty");
    var count = document.getElementById("facultyCount");
    if (!grid) return;

    if (!D || !D.faculty || !D.faculty.length) {
      grid.innerHTML = "";
      if (empty) empty.hidden = false;
      if (count) count.innerHTML = "";
      return;
    }

    var list = D.faculty.filter(function (f) {
      if (facultyState.dept && f.department !== facultyState.dept) return false;
      if (facultyState.desig && f.designation !== facultyState.desig) return false;
      if (facultyState.q) {
        var hay = (f.name + " " + f.designation + " " + f.department + " " + f.qualification).toLowerCase();
        if (hay.indexOf(facultyState.q) === -1) return false;
      }
      return true;
    });

    if (!list.length) {
      grid.innerHTML = "";
      if (empty) empty.hidden = false;
    } else {
      if (empty) empty.hidden = true;
      grid.innerHTML = list.map(function (f) {
        return '<article class="card card--faculty">' +
          '<a class="card__media media-zoom" href="' + ROOT + 'academics/faculty/profile?id=' + encodeURIComponent(f.id) + '" aria-label="Profile: ' + esc(f.name) + '">' +
            '<img src="' + esc(fp(f)) + '" alt="' + esc(f.alt) + '" loading="lazy" width="900" height="1200">' +
          "</a>" +
          '<div class="card__body">' +
            '<h3 class="card__title"><a href="' + ROOT + 'academics/faculty/profile?id=' + encodeURIComponent(f.id) + '" style="color:inherit">' + esc(f.name) + "</a></h3>" +
            '<div class="faculty-role">' + esc(f.designation) + "</div>" +
            '<div class="faculty-dept">' + esc(f.department) + " · " + esc(f.qualification) + "</div>" +
            '<div class="faculty-line" aria-hidden="true"></div>' +
            '<a class="card__more" href="' + ROOT + 'academics/faculty/profile?id=' + encodeURIComponent(f.id) + '">View profile ' + ic("i-arrow-right") + "</a>" +
          "</div>" +
        "</article>";
      }).join("");
    }

    if (count) {
      count.innerHTML = "Showing <b>" + list.length + "</b> of " + D.faculty.length + " profiles" +
        (list.length ? " — <i>placeholder directory, pending verified staff information</i>" : "");
    }
  }

  function initFacultyFilters() {
    var grid = document.getElementById("facultyGrid");
    if (!grid) return;

    if (!D) {
      var empty = document.getElementById("facultyEmpty");
      if (empty) empty.hidden = false;
      return;
    }

    /* populate the department + designation selects from data */
    var deptSel = document.getElementById("filterDept");
    var desigSel = document.getElementById("filterDesig");
    if (deptSel) {
      var depts = [];
      D.faculty.forEach(function (f) { if (depts.indexOf(f.department) === -1) depts.push(f.department); });
      depts.sort();
      deptSel.innerHTML = '<option value="">All departments</option>' +
        depts.map(function (d) { return '<option value="' + esc(d) + '">' + esc(d) + "</option>"; }).join("");
    }
    if (desigSel && D.designations) {
      desigSel.innerHTML = '<option value="">All designations</option>' +
        D.designations.map(function (d) { return '<option value="' + esc(d) + '">' + esc(d) + "</option>"; }).join("");
    }

    var q = document.getElementById("facultySearch");
    function apply() {
      facultyState.q = (q && q.value || "").trim().toLowerCase();
      facultyState.dept = deptSel && deptSel.value || "";
      facultyState.desig = desigSel && desigSel.value || "";
      renderFacultyGrid();
    }
    if (q) q.addEventListener("input", apply);
    if (deptSel) deptSel.addEventListener("change", apply);
    if (desigSel) desigSel.addEventListener("change", apply);
    var reset = document.getElementById("facultyReset");
    if (reset) reset.addEventListener("click", function () {
      if (q) q.value = "";
      if (deptSel) deptSel.value = "";
      if (desigSel) desigSel.value = "";
      apply();
      if (q) q.focus();
    });

    /* deep link: faculty?dept=Science */
    try {
      var params = new URLSearchParams(window.location.search);
      var d = params.get("dept");
      if (d && deptSel) {
        for (var i = 0; i < deptSel.options.length; i++) {
          if (deptSel.options[i].value.toLowerCase() === d.toLowerCase()) { deptSel.selectedIndex = i; break; }
        }
      }
    } catch (e) { /* older browsers: filters simply start unfiltered */ }

    apply(); /* renders AND syncs state from the (possibly deep-linked) controls */
  }

  /* ----------------------------------------------------------
     DEPARTMENT DIRECTORY
     ---------------------------------------------------------- */
  function renderDeptDirectory() {
    var grid = document.getElementById("deptGrid");
    var empty = document.getElementById("deptEmpty");
    if (!grid) return;
    if (!D || !D.departments || !D.departments.length) {
      if (empty) empty.hidden = false;
      return;
    }
    if (empty) empty.hidden = true;
    grid.innerHTML = D.departments.map(function (d, i) {
      return '<article class="card card--dept">' +
        '<span class="dept-index" aria-hidden="true">' + String(i + 1).padStart(2, "0") + "</span>" +
        '<div class="card__body">' +
          '<span class="card__cat">Department</span>' +
          '<h3 class="card__title">' + esc(d.name) + "</h3>" +
          '<p class="card__excerpt">' + esc(d.desc) + "</p>" +
          '<div class="dept-head">' + ic("i-users") + "<span>Head / Coordinator — <b>" + esc(d.head) + "</b></span></div>" +
          '<a class="card__more" href="' + ROOT + 'academics/departments/' + esc(d.slug) + '">Explore department ' + ic("i-arrow-right") + "</a>" +
        "</div>" +
      "</article>";
    }).join("");
  }

  /* ----------------------------------------------------------
     DEPARTMENT DETAIL PAGE — hydrate by ?dept=slug (fallback:
     the static template content already on the page)
     ---------------------------------------------------------- */
  function renderDeptDetail() {
    var el = document.getElementById("deptDetail");
    if (!el || !D || !D.departments) return;
    var slug = "";
    try { slug = (new URLSearchParams(window.location.search).get("dept") || "").toLowerCase(); } catch (e) {}
    if (!slug) {
      /* Step 10b: on /academics/departments/{slug} pages, take the slug
         from the path so CMS rows hydrate the static detail page too. */
      var m = window.location.pathname.match(/\/academics\/departments\/([a-z0-9-]+)\/?$/i);
      if (m) slug = m[1].toLowerCase();
    }
    if (!slug) return;
    var d = D.departments.find(function (x) { return x.slug === slug; });
    if (!d) return;
    var t = document.getElementById("deptName");
    var desc = document.getElementById("deptDesc");
    var head = document.getElementById("deptHeadName");
    if (t) t.textContent = d.name;
    if (desc) desc.textContent = d.desc;
    if (head) head.textContent = d.head;
    document.title = d.name + " Department | Holy Cross Girls School, New Delhi";
  }

  /* ----------------------------------------------------------
     DOCUMENTS — official document cards (+ empty state)
     ---------------------------------------------------------- */
  function renderDocuments() {
    var wrap = document.getElementById("docGrid");
    var empty = document.getElementById("docEmpty");
    if (!wrap) return;
    if (!D || !D.documents || !D.documents.length) {
      if (empty) empty.hidden = false;
      return;
    }
    var available = D.documents.filter(function (d) { return d.available; });
    if (!available.length) {
      /* keep the placeholder cards visible: they communicate what
         will be published, and the empty state explains why */
      if (empty) empty.hidden = false;
      return;
    }
    if (empty) empty.hidden = true;
    wrap.innerHTML = available.map(function (d) {
      return '<article class="card card--doc">' +
        '<span class="doc-icon">' + ic("i-file") + "</span>" +
        "<div>" +
          '<h3 class="card__title">' + esc(d.title) + "</h3>" +
          '<div class="doc-meta"><span class="file-chip">PDF</span><span>' + esc(d.meta) + "</span></div>" +
        "</div>" +
        '<span class="doc-action"><a class="btn btn--secondary btn--sm" href="' + esc(d.url || "#") + '" download>Download ' + ic("i-download") + "</a></span>" +
      "</article>";
    }).join("");
  }

  /* ----------------------------------------------------------
     FACULTY PROFILE — hydrate from ?id=… (fallback: the static
     placeholder profile already on the page)
     ---------------------------------------------------------- */
  function renderProfile() {
    var el = document.getElementById("profilePage");
    if (!el || !D || !D.faculty) return;
    var id = "";
    try { id = new URLSearchParams(window.location.search).get("id") || ""; } catch (e) {}
    if (!id) return;
    var f = D.faculty.find(function (x) { return x.id === id; });
    if (!f) return;
    var map = {
      profileName: f.name, profileDesig: f.designation, profileDept: f.department,
      profileQual: f.qualification, profileExp: f.experience,
      profileInterests: f.interests, profileBio: f.bio
    };
    Object.keys(map).forEach(function (eid) {
      var node = document.getElementById(eid);
      if (node) node.textContent = map[eid];
    });
    var img = document.getElementById("profilePhoto");
    if (img) { img.src = fp(f); img.alt = f.alt; }
    var crumb = document.getElementById("crumbCurrent");
    if (crumb) crumb.textContent = f.name;
    document.title = f.name + " — " + f.designation + " | Holy Cross Girls School";
  }

  /* ----------------------------------------------------------
     BOOT
     ---------------------------------------------------------- */
  /* Step 10: POLICY DOCUMENTS — published policies render into the
     #policy-docs section on /policies (hidden until there is content). */
  function renderPolicies() {
    var sec = document.getElementById("policy-docs");
    var box = document.getElementById("policyDocs");
    if (!sec || !box || !P || !P.policies || !P.policies.length) return;
    box.innerHTML = P.policies.map(function (d) {
      var h = '<div class="prose" style="background:var(--clr-white);border:1px solid var(--clr-border);padding:var(--sp-6);margin-bottom:var(--sp-5)">';
      h += '<h2 style="margin-top:0">' + esc(d.title) + '</h2>';
      h += '<p><strong>' + esc(d.category) + '</strong></p>';
      if (d.summary) h += '<p>' + esc(d.summary) + '</p>';
      if (d.url) {
        h += '<p><a class="btn btn--text" href="' + esc(d.url) + '" target="_blank" rel="noopener">Download ' + esc(d.name || "document") + '</a></p>';
      } else if (d.body) {
        h += '<p>' + esc(d.body).replace(/\n/g, "<br>") + '</p>';
      }
      return h + '</div>';
    }).join("");
    sec.hidden = false;
  }

  /* Step 10b: FACILITIES — published rows replace the placeholder cards
     inside #facilities on /about/infrastructure. */
  function renderFacilities() {
    var sec = document.getElementById("facilities");
    if (!sec || !P || !P.facilities || !P.facilities.length) return;
    var grid = sec.querySelector(".cards-grid");
    if (!grid) return;
    grid.innerHTML = P.facilities.map(function (f) {
      var h = '<article class="card">';
      if (f.photo) {
        h += '<figure class="media media-zoom" style="aspect-ratio:3/2;margin:0">' +
             '<img src="' + esc(f.photo) + '" alt="Photograph of ' + esc(f.title) + '" loading="lazy" width="900" height="675">' +
             '</figure>';
      }
      h += '<div class="card__body">' +
           (f.category ? '<span class="card__cat">' + esc(f.category) + '</span>' : '') +
           '<h3 class="card__title">' + esc(f.title) + '</h3>' +
           (f.summary ? '<p class="card__excerpt">' + esc(f.summary) + '</p>' : '') +
           '</div></article>';
      return h;
    }).join("");
  }

  /* Step 10b: CBSE DISCLOSURE — published rows replace the matching
     placeholder table / document list on /admissions/disclosure.
     Values are inserted as text (never HTML) — official record, no markup. */
  function fillTable(id, rows) {
    var tb = document.getElementById(id);
    if (!tb || !rows || !rows.length) return;
    tb.innerHTML = rows.map(function (r) {
      return '<tr><td data-label="Item">' + esc(r.label) + '</td>' +
             '<td data-label="Information">' + esc(r.value || "\u2014") + '</td></tr>';
    }).join("");
  }
  function renderDisclosure() {
    if (!P || !P.cbse) return;
    fillTable("cbseGeneral", P.cbse.general);
    fillTable("cbseResults", P.cbse.results);
    fillTable("cbseStaff", P.cbse.staff);
    var docs = document.getElementById("cbseDocs");
    if (docs && P.cbse.documents && P.cbse.documents.length) {
      docs.innerHTML = P.cbse.documents.map(function (d) {
        var url = d.url || (/^https?:\/\//i.test(d.value || "") ? d.value : "");
        var chip = d.name ? d.name.replace(/^.*\./, "").toUpperCase() : (url ? "PDF" : "");
        var h = '<article class="card card--doc">' +
          '<span class="doc-icon">' + ic("i-file") + '</span>' +
          '<div><h3 class="card__title">' + esc(d.label) + '</h3>' +
          (chip ? '<div class="doc-meta"><span class="file-chip">' + esc(chip) + '</span></div>' : '') +
          (d.value && d.value !== url ? '<p class="card__excerpt" style="margin:8px 0 0">' + esc(d.value) + '</p>' : '') +
          '</div>';
        h += url
          ? '<span class="doc-action"><a class="btn btn--secondary btn--sm" href="' + esc(url) + '" target="_blank" rel="noopener">Download ' + ic("i-download") + '</a></span>'
          : '<span class="doc-action"><button class="btn btn--secondary btn--sm btn--disabled" aria-disabled="true" type="button" title="The download activates when the school publishes this document">Download ' + ic("i-download") + '</button></span>';
        return h + '</article>';
      }).join("");
    }
  }

  function renderAll() {
    renderPolicies();
    renderFacilities();
    renderDisclosure();
    initFacultyFilters();
    renderDeptDirectory();
    renderDeptDetail();
    renderDocuments();
    renderProfile();
  }

  window.HCGS_INNER_RENDER = { renderAll: renderAll };
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", renderAll);
  } else {
    renderAll();
  }
})();
