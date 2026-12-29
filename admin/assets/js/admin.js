/* =============================================================
   HOLY CROSS GIRLS SCHOOL CMS - admin behaviour (Stage 8 → 9)
   fetch() bridge with CSRF header, server-validated forms,
   accessible confirm modals, variant toasts, responsive sidebar,
   notifications panel, global-search UI foundation, bulk select,
   upload dropzone states, slug helper. No inline handlers (CSP).
   Success toasts fire ONLY after the server confirms success.
   ============================================================= */
(function () {
  "use strict";
  var meta = document.querySelector('meta[name="csrf-token"]');
  var CSRF = meta ? meta.getAttribute("content") : "";
  var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function api(path, opts) {
    opts = opts || {};
    var headers = { "X-CSRF-Token": CSRF, "X-Requested-With": "XMLHttpRequest", "Accept": "application/json" };
    var body = null;
    if (opts.body) { headers["Content-Type"] = "application/json"; body = JSON.stringify(opts.body); }
    var init = { method: opts.method || "POST", headers: headers, credentials: "same-origin" };
    if (body) init.body = body;
    return fetch(path, init).then(function (r) {
      if (r.status === 401 && !path.endsWith("/login.php")) {
        window.location.href = "/admin/session-expired";
        return new Promise(function () {});
      }
      return r.json().catch(function () {
        return { success: false, message: "Unexpected response from the server." };
      });
    }, function () {
      return { success: false, message: "Cannot reach the server. Check your connection and try again.", network: true };
    });
  }

  /* ---------------- toasts (brief §19) ---------------- */
  var ICONS = { success: "#i-check", info: "#i-info", warning: "#i-alert", error: "#i-x" };
  function showToast(type, msg) {
    if (!ICONS[type]) type = "info";
    var host = document.querySelector("[data-toasts]");
    if (!host) return;
    var t = document.createElement("div");
    t.className = "adm-toast adm-toast--" + type;
    var svg = '<svg aria-hidden="true"><use href="' + ICONS[type] + '"/></svg>';
    t.innerHTML = svg; /* svg markup is a fixed constant, message goes via textContent */
    var span = document.createElement("span");
    span.textContent = msg;
    t.appendChild(span);
    var close = document.createElement("button");
    close.type = "button";
    close.className = "adm-toast__close";
    close.setAttribute("aria-label", "Dismiss notification");
    close.textContent = "\u00d7";
    t.appendChild(close);
    host.appendChild(t);
    while (host.children.length > 3) host.removeChild(host.firstChild);
    function dismiss() { t.classList.add("is-out"); setTimeout(function () { t.remove(); }, reduceMotion ? 0 : 220); }
    close.addEventListener("click", dismiss);
    t._h = setTimeout(dismiss, type === "error" ? 7000 : 4200);
  }
  /* Stage-8 compatible wrapper */
  function toast(msg, isErr) { showToast(isErr ? "error" : "success", msg); }

  /* ---------------- modal (brief §20): accessible confirm ---------------- */
  var lastFocus = null;
  function confirmDialog(opts) {
    if (typeof opts === "string") opts = { message: opts };   /* legacy signature */
    opts = opts || {};
    var title = opts.title || "Please confirm";
    return new Promise(function (resolve) {
      lastFocus = document.activeElement;
      var wrap = document.createElement("div");
      wrap.className = "adm-modal";
      var box = document.createElement("div");
      box.className = "adm-modal__box" + (opts.danger ? " adm-modal__box--danger" : "");
      box.setAttribute("role", "dialog");
      box.setAttribute("aria-modal", "true");
      box.setAttribute("aria-labelledby", "adm-modal-t");
      box.setAttribute("aria-describedby", "adm-modal-m");
      var h = document.createElement("h2"); h.id = "adm-modal-t"; h.textContent = title;
      var p = document.createElement("p");  p.id = "adm-modal-m"; p.textContent = opts.message || "";
      var row = document.createElement("div"); row.className = "adm-actions adm-modal__actions";
      var ok = document.createElement("button");
      ok.type = "button"; ok.className = "adm-btn" + (opts.danger ? " adm-btn--danger" : "");
      ok.textContent = opts.confirmText || (opts.danger ? "Yes, continue" : "Confirm");
      var no = document.createElement("button");
      no.type = "button"; no.className = "adm-btn adm-btn--ghost";
      no.textContent = opts.cancelText || "Cancel";
      row.appendChild(no); row.appendChild(ok);
      box.appendChild(h); box.appendChild(p); box.appendChild(row);
      wrap.appendChild(box);
      document.body.appendChild(wrap);
      document.body.classList.add("adm-noscroll");
      function done(v) {
        wrap.remove();
        document.body.classList.remove("adm-noscroll");
        document.removeEventListener("keydown", onKey, true);
        if (lastFocus && lastFocus.focus) lastFocus.focus();
        resolve(v);
      }
      function onKey(e) {
        if (e.key === "Escape") { e.preventDefault(); done(false); return; }
        if (e.key === "Tab") {   /* focus trap between the two buttons */
          var f = [no, ok];
          var i = f.indexOf(document.activeElement);
          e.preventDefault();
          f[(i + (e.shiftKey ? -1 : 1) + f.length * 2) % f.length].focus();
        }
      }
      ok.addEventListener("click", function () { done(true); });
      no.addEventListener("click", function () { done(false); });
      wrap.addEventListener("click", function (e) { if (e.target === wrap) done(false); });
      document.addEventListener("keydown", onKey, true);
      (opts.danger ? no : ok).focus();     /* danger: default rests on Cancel */
    });
  }

  /* ---------------- forms via data-api ---------------- */
  function fieldError(form, key, msg) {
    var wrap = form.querySelector('[data-field="' + key + '"]');
    if (!wrap) return;
    var err = wrap.querySelector("[data-err]");
    if (err) { err.textContent = msg; err.hidden = false; }
    var input = wrap.querySelector("input,select,textarea");
    if (input) input.setAttribute("aria-invalid", "true");
  }
  function clearErrors(form) {
    form.querySelectorAll("[data-err]").forEach(function (e) { e.hidden = true; e.textContent = ""; });
    form.querySelectorAll("[aria-invalid]").forEach(function (i) { i.removeAttribute("aria-invalid"); });
  }

  /* Upload every selected file first (real server call), then submit JSON.
     Never reports success unless /api/media/upload.php confirmed it. */
  function uploadFormFiles(form) {
    var inputs = [];
    form.querySelectorAll('input[type=file]').forEach(function (i) { if (i.files && i.files.length) inputs.push(i); });
    if (!inputs.length) return Promise.resolve(true);
    var moduleName = form.getAttribute("data-upload-module") || "";
    return inputs.reduce(function (chain, input) {
      return chain.then(function (ok) {
        if (!ok) return false;
        var kind = input.getAttribute("data-upload-kind") || (input.accept && input.accept.indexOf("image/") === 0 ? "images" : "documents");
        if (input.closest("[data-dropzone]") && input.getAttribute("data-drop-input") !== null && kind === "documents") kind = "documents";
        var fd = new FormData();
        fd.append("file", input.files[0]);
        fd.append("module", moduleName);
        fd.append("kind", kind);
        fd.append("csrf_token", CSRF);
        return fetch("/api/media/upload.php", {
          method: "POST",
          headers: { "X-CSRF-Token": CSRF, "X-Requested-With": "XMLHttpRequest", "Accept": "application/json" },
          body: fd, credentials: "same-origin"
        }).then(function (r) {
          return r.json().catch(function () { return { success: false, message: "Unexpected response from the server." }; });
        }).then(function (res) {
          if (!res.success) { showToast("error", res.message || "Upload failed."); return false; }
          function hidden(name, value) {
            var h = form.querySelector('input[type=hidden][name="' + name + '"]');
            if (!h) { h = document.createElement("input"); h.type = "hidden"; h.name = name; form.appendChild(h); }
            h.value = value;
          }
          hidden(input.name, res.data.url);
          hidden(input.name + "_name", res.data.name || "");
          input.disabled = true;              // keep the raw file out of the JSON payload
          var dz = input.closest("[data-dropzone]");
          if (dz) {
            dz.classList.remove("is-selected"); dz.classList.add("is-uploaded");
            var meta = dz.querySelector("[data-drop-meta]");
            if (meta) { meta.hidden = false; meta.textContent = "Uploaded: " + (res.data.name || "file"); }
            /* swap the local object-URL preview for the real server URL */
            var pv = dz.querySelector("img[data-drop-preview]");
            if (pv && kind === "images") {
              if (pv._objUrl) { URL.revokeObjectURL(pv._objUrl); pv._objUrl = null; }
              pv.src = res.data.url; pv.hidden = false;
            }
          }
          showToast("success", "File uploaded.");
          return true;
        }, function () { showToast("error", "Cannot reach the server. Check your connection and try again."); return false; });
      });
    }, Promise.resolve(true));
  }

  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (form.matches("form[data-noop]")) {           /* reference page demos */
      e.preventDefault();
      showToast("info", "Reference page — nothing is saved.");
      return;
    }
    if (!form.matches("form[data-api]")) return;
    e.preventDefault();
    var submitter = e.submitter;
    clearErrors(form);
    var msgBox = form.querySelector("[data-form-msg]");
    if (msgBox) msgBox.hidden = true;
    form.querySelectorAll("[type=submit]").forEach(function (b) { b.disabled = true; b.classList.add("is-loading"); });
    form.setAttribute("aria-busy", "true");
    var unlockForm = function () {
      form.removeAttribute("aria-busy");
      form.querySelectorAll("[type=submit]").forEach(function (b) { b.disabled = false; b.classList.remove("is-loading"); });
    };
    var submit = submitter || form.querySelector("[type=submit]");
    uploadFormFiles(form).then(function (uploadsOk) {
    if (!uploadsOk) { unlockForm(); return; }
    var data = {};
    new FormData(form).forEach(function (v, k) {
      if (k.endsWith("[]")) {
        var key = k.slice(0, -2);
        if (!Array.isArray(data[key])) data[key] = [];
        data[key].push(v);
      } else data[k] = v;
    });
    if (submitter && submitter.getAttribute("data-intent")) data.intent = submitter.getAttribute("data-intent");
    api(form.getAttribute("data-api"), { body: data }).then(function (res) {
      if (res.success) {
        var redirect = form.getAttribute("data-redirect") || (res.data && res.data.redirect) || null;
        if (redirect) {
          /* keep the spinner spinning until the browser actually navigates */
          showToast("success", res.message || "Saved.");     /* only after server confirmation */
          setTimeout(function () { window.location.href = redirect; }, 450);
          return;
        }
        unlockForm();
        showToast("success", res.message || "Saved.");     /* only after server confirmation */
        if (msgBox) { msgBox.className = "adm-form-msg adm-form-msg--ok"; msgBox.textContent = res.message; msgBox.hidden = false; }
        if (form.hasAttribute("data-reset-on-success")) form.reset();
        return;
      }
      unlockForm();
      showToast("error", res.message || "The server rejected the request.");
      if (msgBox) { msgBox.className = "adm-form-msg adm-form-msg--err"; msgBox.textContent = res.message; msgBox.hidden = false; }
      if (res.errors) Object.keys(res.errors).forEach(function (k) { fieldError(form, k, res.errors[k]); });
      var first = form.querySelector('[aria-invalid="true"]');
      if (first) first.focus();
    });
    });
  });

  /* ---------------- confirmable action buttons ---------------- */
  document.addEventListener("click", function (e) {
    var btn = e.target.closest("[data-confirm]");
    if (!btn) return;
    e.preventDefault();
    confirmDialog({
      title: btn.getAttribute("data-confirm-title") || "Please confirm",
      message: btn.getAttribute("data-confirm"),
      danger: btn.hasAttribute("data-confirm-danger"),
      confirmText: btn.getAttribute("data-confirm-ok") || undefined,
      cancelText: btn.getAttribute("data-confirm-cancel") || undefined
    }).then(function (yes) {
      if (!yes) return;
      var apiPath = btn.getAttribute("data-api");
      if (!apiPath) return;
      btn.disabled = true;
      var payload = {};
      (btn.getAttribute("data-payload") || "").split(";").forEach(function (pair) {
        if (!pair) return;
        var kv = pair.split("=");
        payload[kv[0]] = kv[1];
      });
      payload.csrf_token = CSRF;
      api(apiPath, { body: payload }).then(function (res) {
        btn.disabled = false;
        showToast(res.success ? "success" : "error", res.message || "Done.");
        if (res.success && btn.hasAttribute("data-redirect")) setTimeout(function () { window.location.href = btn.getAttribute("data-redirect"); }, 500);
        else if (res.success && btn.hasAttribute("data-reload")) setTimeout(function () { window.location.reload(); }, 500);
      });
    });
  });

  /* ---------------- sidebar: collapse + off-canvas drawer (brief §5) ---------------- */
  var shell = document.querySelector("[data-shell]");
  var side = document.getElementById("admSide");
  var burger = document.querySelector("[data-side-toggle]");
  var backdrop = document.querySelector("[data-side-backdrop]");
  var collapseBtn = document.querySelector("[data-side-collapse]");

  if (shell && localStorage.getItem("hcg-side-collapsed") === "1") {
    shell.classList.add("is-collapsed");
    if (collapseBtn) collapseBtn.setAttribute("aria-pressed", "true");
  }
  function closeDrawer() {
    if (!side) return;
    side.classList.remove("is-open");
    if (backdrop) backdrop.hidden = true;
    if (burger) { burger.setAttribute("aria-expanded", "false"); }
  }
  if (burger && side) {
    burger.addEventListener("click", function () {
      var open = side.classList.toggle("is-open");
      burger.setAttribute("aria-expanded", open ? "true" : "false");
      if (backdrop) backdrop.hidden = !open;
      if (open) {
        var first = side.querySelector(".adm-nav__link");
        if (first) first.focus();
      } else burger.focus();
    });
  }
  if (backdrop) backdrop.addEventListener("click", closeDrawer);
  if (side) {
    /* close the drawer after navigating on touch sizes */
    side.addEventListener("click", function (e) {
      if (e.target.closest("a") && window.matchMedia("(max-width: 900px)").matches) closeDrawer();
    });
  }
  if (collapseBtn && shell) {
    collapseBtn.addEventListener("click", function () {
      var c = shell.classList.toggle("is-collapsed");
      collapseBtn.setAttribute("aria-pressed", c ? "true" : "false");
      localStorage.setItem("hcg-side-collapsed", c ? "1" : "0");
      hideFlyout();
    });
  }
  /* collapsed sidebar: hovering or focusing an icon shows its name in a flyout */
  var flyout = document.querySelector("[data-flyout]");
  function sideCollapsed() {
    return !!(shell && shell.classList.contains("is-collapsed") && window.matchMedia("(min-width: 901px)").matches);
  }
  function hideFlyout() { if (flyout) flyout.hidden = true; }
  function showFlyout(link) {
    if (!flyout || !side || !sideCollapsed()) return hideFlyout();
    var label = link.querySelector(".adm-nav__label");
    if (!label) return hideFlyout();
    flyout.textContent = label.textContent.trim();
    var r = link.getBoundingClientRect();
    flyout.style.top = (r.top + r.height / 2) + "px";
    flyout.style.left = (side.getBoundingClientRect().right + 10) + "px";
    flyout.hidden = false;
  }
  if (side && flyout) {
    side.addEventListener("mouseover", function (e) {
      var a = e.target.closest(".adm-nav__link");
      if (a) showFlyout(a); else hideFlyout();
    });
    side.addEventListener("mouseleave", hideFlyout);
    side.addEventListener("focusin", function (e) {
      var a = e.target.closest(".adm-nav__link");
      if (a) showFlyout(a);
    });
    side.addEventListener("focusout", hideFlyout);
    side.addEventListener("scroll", hideFlyout, true);
  }
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") { hideFlyout(); }
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") { closeDrawer(); closeGSearch(); }
  });

  /* ---------------- topbar: user menu ---------------- */
  var userBtn = document.querySelector("[data-user-menu]");
  var userPanel = document.querySelector("[data-user-menu-panel]");
  if (userBtn && userPanel) {
    userBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      var open = userPanel.hidden;
      userPanel.hidden = !open;
      userBtn.setAttribute("aria-expanded", open ? "true" : "false");
      if (open) { var f = userPanel.querySelector("a,button"); if (f) f.focus(); }
    });
    document.addEventListener("click", function (e) {
      if (!e.target.closest("[data-user-menu]") && !e.target.closest("[data-user-menu-panel]")) {
        userPanel.hidden = true; userBtn.setAttribute("aria-expanded", "false");
      }
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") { userPanel.hidden = true; userBtn.setAttribute("aria-expanded", "false"); }
    });
  }

  /* ---------------- logout with confirmation (brief §20) ---------------- */
  var logoutBtn = document.querySelector("[data-logout]");
  if (logoutBtn) {
    logoutBtn.addEventListener("click", function () {
      confirmDialog({ title: "Log out?", message: "Your session will be ended and you will return to the sign-in page.", confirmText: "Log out" })
        .then(function (yes) {
          if (!yes) return;
          logoutBtn.disabled = true;
          api("/api/auth/logout.php", { body: { csrf_token: CSRF } }).then(function () {
            window.location.href = "/admin/login";
          });
        });
    });
  }

  /* ---------------- selects with data-autosubmit ---------------- */
  document.querySelectorAll("select[data-autosubmit]").forEach(function (sel) {
    sel.addEventListener("change", function () {
      var form = sel.form;
      if (form && form.querySelector('[type="submit"]')) { form.querySelector('[type="submit"]').click(); }
      else if (form) { form.submit(); }
    });
  });

  /* ---------------- notifications panel (brief §30) ---------------- */
  var notifWrap = document.querySelector("[data-notif]");
  if (notifWrap) {
    var nBtn = notifWrap.querySelector("[data-notif-toggle]");
    var nPanel = notifWrap.querySelector("[data-notif-panel]");
    var nCount = notifWrap.querySelector("[data-notif-count]");
    var nLoaded = false;
    function setCount(n) {
      if (n > 0) { nCount.textContent = n > 99 ? "99+" : String(n); nCount.hidden = false; }
      else nCount.hidden = true;
    }
    /* Badge: fetch only the unread count on page load and poll it, so new
       enquiries show on the bell without opening the panel. The full list
       still loads lazily on first open. */
    function refreshCount() {
      api("/api/notifications/index.php", { method: "GET" }).then(function (res) {
        if (res && res.success && res.data) setCount(res.data.unread);
      }).catch(function () { /* transient: keep the last known badge */ });
    }
    refreshCount();
    setInterval(function () { if (!document.hidden) refreshCount(); }, 60000);
    document.addEventListener("visibilitychange", function () { if (!document.hidden) refreshCount(); });
    function relTime(s) {
      var d = new Date(s.replace(" ", "T"));
      if (isNaN(d)) return s;
      var diff = Math.max(0, (Date.now() - d.getTime()) / 1000);
      if (diff < 60) return "just now";
      if (diff < 3600) return Math.floor(diff / 60) + " min ago";
      if (diff < 86400) return Math.floor(diff / 3600) + " h ago";
      return d.toLocaleDateString();
    }
    function renderPanel(data) {
      nPanel.textContent = "";
      var head = document.createElement("div");
      head.className = "adm-notif__head";
      var h = document.createElement("strong"); h.textContent = "Notifications"; head.appendChild(h);
      if (data.unread > 0) {
        var all = document.createElement("button");
        all.type = "button"; all.className = "adm-btn adm-btn--ghost adm-btn--sm";
        all.textContent = "Mark all read";
        all.addEventListener("click", function () {
          all.disabled = true;
          api("/api/notifications/read.php", { body: { all: 1, csrf_token: CSRF } }).then(function (res) {
            if (res.success) { nLoaded = false; load(); showToast("success", res.message); }
            else { all.disabled = false; showToast("error", res.message); }
          });
        });
        head.appendChild(all);
      }
      nPanel.appendChild(head);
      if (!data.items.length) {
        var empty = document.createElement("p");
        empty.className = "adm-notif__empty";
        empty.textContent = "No notifications. Real events (enquiries, publishing actions) will appear here once their modules ship.";
        nPanel.appendChild(empty);
        return;
      }
      var ul = document.createElement("ul");
      ul.className = "adm-notif__list";
      data.items.forEach(function (it) {
        var li = document.createElement("li");
        li.className = "adm-notif__item" + (it.is_read === "0" || it.is_read === 0 ? " is-unread" : "");
        var t = document.createElement("p"); t.className = "adm-notif__t"; t.textContent = it.title;
        var b = document.createElement("p"); b.className = "adm-notif__b"; b.textContent = it.body;
        var m = document.createElement("small"); m.textContent = relTime(it.created_at);
        li.appendChild(t); if (it.body) li.appendChild(b); li.appendChild(m);
        if (!li.classList.contains("is-unread") === false) {
          var rd = document.createElement("button");
          rd.type = "button"; rd.className = "adm-notif__read"; rd.textContent = "Mark read";
          rd.addEventListener("click", function () {
            rd.disabled = true;
            api("/api/notifications/read.php", { body: { ids: [Number(it.id)], csrf_token: CSRF } }).then(function (res) {
              if (res.success) { nLoaded = false; load(); }
              else { rd.disabled = false; showToast("error", res.message); }
            });
          });
          li.appendChild(rd);
        }
        if (it.link) {
          li.addEventListener("click", function (ev) {
            if (ev.target.tagName !== "BUTTON") window.location.href = it.link;
          });
        }
        ul.appendChild(li);
      });
      nPanel.appendChild(ul);
    }
    function load() {
      nPanel.textContent = "";
      var sk = document.createElement("div");
      sk.className = "adm-skel adm-skel--activity"; sk.setAttribute("aria-hidden", "true");
      for (var i = 0; i < 3; i++) { var l = document.createElement("span"); l.className = "adm-skel__line"; sk.appendChild(l); }
      nPanel.appendChild(sk);
      api("/api/notifications/index.php", { method: "GET" }).then(function (res) {
        if (res.success) { nLoaded = true; setCount(res.data.unread); renderPanel(res.data); }
        else {
          nPanel.textContent = "";
          var err = document.createElement("div");
          err.innerHTML = '<p class="adm-notif__empty"></p>';
          err.querySelector("p").textContent = res.message || "Could not load notifications.";
          var retry = document.createElement("button");
          retry.type = "button"; retry.className = "adm-btn adm-btn--ghost adm-btn--sm";
          retry.textContent = "Try again";
          retry.addEventListener("click", load);
          err.appendChild(retry);
          nPanel.appendChild(err);
        }
      });
    }
    nBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      var open = nPanel.hidden;
      nPanel.hidden = !open;
      nBtn.setAttribute("aria-expanded", open ? "true" : "false");
      if (open && !nLoaded) load();
    });
    document.addEventListener("click", function (e) {
      if (!e.target.closest("[data-notif]")) { nPanel.hidden = true; nBtn.setAttribute("aria-expanded", "false"); }
    });
  }

  /* ---------------- global search overlay (UI foundation, brief §31) ---------------- */
  var gs = document.querySelector("[data-gsearch]");
  function closeGSearch() {
    if (!gs || gs.hidden) return;
    gs.hidden = true;
    document.body.classList.remove("adm-noscroll");
    var opener = document.querySelector("[data-gsearch-open]");
    if (opener) opener.focus();
  }
  if (gs) {
    var gsInput = gs.querySelector("[data-gsearch-input]");
    var gsNote  = gs.querySelector("[data-gsearch-note]");
    var gsRes   = gs.querySelector("[data-gsearch-results]");
    var gsHint  = "Searches titles, descriptions and file names across the modules you have access to. Type at least 2 characters \u2014 results appear as you type.";
    var gsTimer = null;
    function gsEsc(s) {
      return String(s).replace(/[&<>"']/g, function (c) {
        return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
      });
    }
    function gsRender(d) {
      if (!d.groups || !d.groups.length) {
        gsRes.innerHTML = "";
        gsNote.textContent = 'No matches for \u201c' + d.q + '\u201d. Try another spelling, or search a different module.';
        return;
      }
      gsNote.textContent = d.total + (d.total === 1 ? " result" : " results") + ' for \u201c' + d.q + '\u201d \u2014 grouped by module, newest first.';
      var html = "";
      d.groups.forEach(function (g) {
        html += '<div class="adm-gsearch__group"><h3>' + gsEsc(g.label) + "</h3><ul>";
        g.items.forEach(function (it) {
          html += '<li><a href="' + gsEsc(it.url) + '">'
               +  '<span class="adm-gsearch__t">' + gsEsc(it.title) + "</span>"
               +  '<span class="adm-badge adm-badge--' + gsEsc(it.status) + '">' + gsEsc(it.status) + "</span>"
               +  (it.sub ? '<span class="adm-gsearch__sub">' + gsEsc(it.sub) + "</span>" : "")
               +  '<span class="adm-gsearch__date">' + gsEsc(String(it.updated).slice(0, 10)) + "</span></a></li>";
        });
        html += "</ul></div>";
      });
      gsRes.innerHTML = html;
    }
    function gsRun() {
      var q = gsInput.value.trim();
      if (q.length < 2) { gsRes.innerHTML = ""; gsNote.textContent = gsHint; return; }
      gsNote.textContent = "Searching\u2026";
      fetch("/api/admin/search.php?q=" + encodeURIComponent(q), { headers: { "Accept": "application/json" } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (!res.ok || !res.j.success) { gsRes.innerHTML = ""; gsNote.textContent = res.j.message || "Search failed. Please try again."; return; }
          gsRender(res.j.data);
        })
        .catch(function () { gsRes.innerHTML = ""; gsNote.textContent = "Search is unavailable right now (network error). Please try again."; });
    }
    document.querySelector("[data-gsearch-open]").addEventListener("click", function () {
      gs.hidden = false;
      document.body.classList.add("adm-noscroll");
      gsInput.value = "";
      gsRes.innerHTML = "";
      gsNote.textContent = gsHint;
      gsInput.focus();
    });
    gs.querySelector("[data-gsearch-close]").addEventListener("click", closeGSearch);
    gs.addEventListener("click", function (e) { if (e.target === gs) closeGSearch(); });
    gs.querySelector("[data-gsearch-form]").addEventListener("submit", function (e) { e.preventDefault(); gsRun(); });
    gsInput.addEventListener("input", function () { clearTimeout(gsTimer); gsTimer = setTimeout(gsRun, 250); });
    gsInput.addEventListener("keydown", function (e) {
      if (e.key === "ArrowDown") { var first = gsRes.querySelector("a"); if (first) { e.preventDefault(); first.focus(); } }
    });
    gsRes.addEventListener("keydown", function (e) {
      if (e.key !== "ArrowDown" && e.key !== "ArrowUp") return;
      var links = Array.prototype.slice.call(gsRes.querySelectorAll("a"));
      var i = links.indexOf(document.activeElement);
      if (i === -1) return;
      e.preventDefault();
      if (e.key === "ArrowDown" && i < links.length - 1) links[i + 1].focus();
      if (e.key === "ArrowUp") { if (i === 0) gsInput.focus(); else links[i - 1].focus(); }
    });
  }

  /* ---------------- bulk selection (brief §12) ---------------- */
  document.querySelectorAll(".adm-table--bulk").forEach(function (table) {
    var all = table.querySelector("[data-check-all]");
    var boxes = function () { return table.querySelectorAll(".adm-row-check"); };
    var block = table.closest(".adm-tableblock") || table.closest(".adm-card") || document;
    var bar = block.querySelector("[data-bulk-bar]");
    function sync() {
      var n = table.querySelectorAll(".adm-row-check:checked").length;
      if (bar) {
        bar.hidden = n === 0;
        var c = bar.querySelector("[data-bulk-count]");
        if (c) c.textContent = n + " selected";
      }
      if (all) all.checked = n > 0 && n === boxes().length;
    }
    if (all) all.addEventListener("change", function () {
      boxes().forEach(function (b) { b.checked = all.checked; });
      sync();
    });
    table.addEventListener("change", function (e) { if (e.target.classList.contains("adm-row-check")) sync(); });
  });

  /* ---------------- upload dropzone states (brief §24) ----------------
     idle → dragging → selected (real). uploading/success/failed classes
     exist for modules that wire data-upload-api; nothing is faked here:
     selecting a file never claims it was uploaded. */
  document.querySelectorAll("[data-dropzone]").forEach(function (dz) {
    var input = dz.querySelector("[data-drop-input]");
    var text = dz.querySelector("[data-drop-text]");
    var meta = dz.querySelector("[data-drop-meta]");
    ["dragenter", "dragover"].forEach(function (ev) {
      dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add("is-dragging"); });
    });
    ["dragleave", "drop"].forEach(function (ev) {
      dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove("is-dragging"); });
    });
    dz.addEventListener("drop", function (e) {
      if (e.dataTransfer && e.dataTransfer.files.length && input) {
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event("change"));
      }
    });
    if (input) input.addEventListener("change", function () {
      if (!input.files.length) return;
      var f = input.files[0];
      dz.classList.add("is-selected");
      if (text) text.textContent = "Selected file";
      if (meta) { meta.hidden = false; meta.textContent = f.name + " · " + Math.max(1, Math.round(f.size / 1024)) + " KB — uploads when you save"; }
      /* Step 4 fix: immediate visual preview of the picked image. */
      var isImage = (input.accept || "").indexOf("image/") === 0 || /\.(jpe?g|png|webp)$/i.test(f.name);
      var cur = dz.querySelector("[data-drop-current]");
      if (cur) cur.hidden = true;
      if (isImage) {
        var pv = dz.querySelector("img[data-drop-preview]");
        if (!pv) {
          pv = document.createElement("img");
          pv.className = "adm-drop__preview"; pv.setAttribute("data-drop-preview", ""); pv.alt = "";
          dz.insertBefore(pv, dz.querySelector("label"));
        }
        if (pv._objUrl) URL.revokeObjectURL(pv._objUrl);
        pv._objUrl = URL.createObjectURL(f);
        pv.src = pv._objUrl; pv.hidden = false;
        var doc = dz.querySelector(".adm-drop__preview--doc");
        if (doc) doc.hidden = true;
      }
    });
  });

  /* ---------------- slug auto-generation (content editor) ---------------- */
  document.querySelectorAll("input[data-slug]").forEach(function (slugEl) {
    var src = document.getElementById(slugEl.getAttribute("data-slug-source"));
    if (!src) return;
    var touched = slugEl.value !== "";
    slugEl.addEventListener("input", function () { touched = true; });
    src.addEventListener("input", function () {
      if (touched) return;
      slugEl.value = src.value.toLowerCase().trim()
        .replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "").slice(0, 80);
    });
  });

  /* ---------------- reference-page demo hooks ---------------- */
  document.addEventListener("click", function (e) {
    if (e.target.closest("[data-noop-btn]") || e.target.closest("[data-noop-link]")) {
      e.preventDefault();
      showToast("info", "Reference page — nothing is saved.");
    }
    var dt = e.target.closest("[data-demo-toast]");
    if (dt) { showToast(dt.getAttribute("data-demo-toast"), "This is a " + dt.getAttribute("data-demo-toast") + " toast."); }
    if (e.target.closest("[data-demo-modal]")) {
      confirmDialog({ title: "Sample confirmation", message: "Reusable modal with focus trap. Destructive flows use the danger variant.", confirmText: "OK" })
        .then(function (v) { showToast("info", v ? "Confirmed." : "Cancelled."); });
    }
    if (e.target.closest("[data-demo-modal-danger]")) {
      confirmDialog({ title: "Delete this item?", message: "Danger variant: focus starts on Cancel. No server call is made from this demo.", danger: true, confirmText: "Delete" })
        .then(function (v) { showToast("info", v ? "Confirmed (demo only)." : "Cancelled."); });
    }
  });

  /* ---------------- gallery image manager (Stage 11) ----------------
     Multi-file upload: every file goes to /api/media/upload.php, then the
     batch is registered with /api/gallery/images_add.php. The button only
     reports completion after the server confirms (brief: no fake success). */
  var galUploader = document.querySelector("[data-gallery-uploader]");
  if (galUploader) {
    galUploader.addEventListener("submit", function (e) {
      e.preventDefault();
      var albumId = galUploader.getAttribute("data-album");
      var input = galUploader.querySelector('input[type=file]');
      var btn = galUploader.querySelector("[data-upload-btn]");
      var status = galUploader.querySelector("[data-upload-status]");
      var files = input && input.files ? Array.prototype.slice.call(input.files) : [];
      if (!files.length) { showToast("info", "Choose at least one photo to upload."); return; }
      if (files.length > 20) { showToast("error", "Upload at most 20 photos at a time."); return; }
      var total = files.length, done = 0, ok = [];
      function setBusy(busy, label) {
        btn.disabled = busy;
        btn.classList.toggle("is-loading", busy);
        btn.textContent = label;
        if (status) { status.hidden = !busy; }
      }
      setBusy(true, "Uploading…");
      function step(i) {
        if (i >= total) return finish();
        if (status) status.textContent = "Uploading photo " + (i + 1) + " of " + total + "…";
        var fd = new FormData();
        fd.append("file", files[i]);
        fd.append("module", "gallery");
        fd.append("kind", "images");
        fd.append("csrf_token", CSRF);
        fetch("/api/media/upload.php", {
          method: "POST",
          headers: { "X-CSRF-Token": CSRF, "X-Requested-With": "XMLHttpRequest", "Accept": "application/json" },
          body: fd, credentials: "same-origin"
        }).then(function (r) {
          return r.json().catch(function () { return { success: false, message: "Unexpected response from the server." }; });
        }).then(function (res) {
          done++;
          if (res.success) ok.push({ path: res.data.url });
          else showToast("error", files[i].name + ": " + (res.message || "Upload failed."));
          step(i + 1);
        }, function () {
          done++;
          showToast("error", files[i].name + ": cannot reach the server.");
          step(i + 1);
        });
      }
      function finish() {
        if (!ok.length) {
          setBusy(false, "Upload photos");
          if (status) status.textContent = "No photos were uploaded.";
          showToast("error", "No photos could be uploaded.");
          return;
        }
        if (status) status.textContent = "Processing " + ok.length + " photo" + (ok.length === 1 ? "" : "s") + "…";
        api("/api/gallery/images_add.php", { body: { album_id: albumId, images: ok } }).then(function (res) {
          if (res.success) {
            if (status) status.textContent = "Completed.";
            showToast("success", res.message || "Photos added.");
            setTimeout(function () { window.location.reload(); }, 600);
            return;
          }
          setBusy(false, "Upload photos");
          if (status) status.textContent = "Failed.";
          showToast("error", res.message || "The photos could not be added to the album.");
        });
      }
      step(0);
    });
  }

  /* per-image move buttons (↑ / ↓) */
  document.addEventListener("click", function (e) {
    var mv = e.target.closest("[data-move]");
    if (!mv) return;
    mv.disabled = true;
    api("/api/gallery/image_reorder.php", { body: { id: mv.getAttribute("data-move"), direction: mv.getAttribute("data-dir") } })
      .then(function (res) {
        showToast(res.success ? "success" : "error", res.message || "Done.");
        if (res.success) setTimeout(function () { window.location.reload(); }, 400);
        else mv.disabled = false;
      });
  });

  /* drag & drop reorder for the image grid */
  var imgGrid = document.querySelector("[data-image-grid]");
  if (imgGrid) {
    var dragId = null;
    imgGrid.addEventListener("dragstart", function (e) {
      var card = e.target.closest("[data-image-id]");
      if (!card) return;
      dragId = card.getAttribute("data-image-id");
      card.classList.add("is-dragging");
      if (e.dataTransfer) { e.dataTransfer.effectAllowed = "move"; try { e.dataTransfer.setData("text/plain", dragId); } catch (err) {} }
    });
    imgGrid.addEventListener("dragend", function () {
      dragId = null;
      imgGrid.querySelectorAll(".is-dragging, .is-dragover").forEach(function (c) { c.classList.remove("is-dragging", "is-dragover"); });
    });
    imgGrid.addEventListener("dragover", function (e) {
      if (!dragId) return;
      e.preventDefault();
      var card = e.target.closest("[data-image-id]");
      imgGrid.querySelectorAll(".is-dragover").forEach(function (c) { c.classList.remove("is-dragover"); });
      if (card && card.getAttribute("data-image-id") !== dragId) card.classList.add("is-dragover");
    });
    imgGrid.addEventListener("drop", function (e) {
      if (!dragId) return;
      e.preventDefault();
      var target = e.target.closest("[data-image-id]");
      if (!target || target.getAttribute("data-image-id") === dragId) return;
      var ids = Array.prototype.map.call(imgGrid.querySelectorAll("[data-image-id]"), function (c) { return c.getAttribute("data-image-id"); });
      var from = ids.indexOf(dragId), to = ids.indexOf(target.getAttribute("data-image-id"));
      if (from < 0 || to < 0) return;
      ids.splice(to, 0, ids.splice(from, 1)[0]);
      api("/api/gallery/image_reorder.php", { body: { album_id: imgGrid.getAttribute("data-album"), order: ids } })
        .then(function (res) {
          showToast(res.success ? "success" : "error", res.message || "Done.");
          if (res.success) setTimeout(function () { window.location.reload(); }, 400);
        });
    });
  }

  /* ---------------- public surface ---------------- */
  window.HCG = {
    api: api, toast: toast, showToast: showToast, confirm: confirmDialog, csrf: CSRF
  };

  /* ---------------- Step 10b: per-type field labels ----------------
     Forms carrying data-type-field + data-type-labels (JSON) relabel the
     generic columns as the editor switches type, and hide fields marked
     "— unused —" for the chosen type (admissions module). */
  document.querySelectorAll("form[data-type-labels]").forEach(function (form) {
    var sel = form.querySelector('[name="' + form.getAttribute("data-type-field") + '"]');
    if (!sel) return;
    var labels = {};
    try { labels = JSON.parse(form.getAttribute("data-type-labels")); } catch (err) { return; }
    function applyTypeLabels() {
      var map = labels[sel.value] || {};
      Object.keys(map).forEach(function (key) {
        var wrap = form.querySelector('[data-field="' + key + '"]');
        if (!wrap) return;
        var unused = map[key].indexOf("\u2014") === 0;
        wrap.hidden = unused;
        var lab = wrap.querySelector("label, .adm-field__label");
        if (lab && !unused) {
          var req = lab.querySelector(".req");
          lab.textContent = map[key];
          if (req) lab.appendChild(req);
        }
      });
    }
    sel.addEventListener("change", applyTypeLabels);
    applyTypeLabels();
  });
})();


/* Top-bar clock: date and time with seconds, AM/PM. Updates every second. */
(function () {
  var clock = document.querySelector('[data-live-clock]');
  if (!clock) return;
  var MON = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function tick() {
    var d = new Date();
    var h = d.getHours(), ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12; if (h === 0) h = 12;
    clock.textContent = pad(d.getDate()) + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear()
      + ' · ' + pad(h) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()) + ' ' + ampm;
    clock.setAttribute('datetime', d.toISOString());
  }
  tick();
  setInterval(tick, 1000);
})();
