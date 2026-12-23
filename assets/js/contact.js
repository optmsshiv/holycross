/* =============================================================
   HOLY CROSS GIRLS SCHOOL - CONTACT FORM (Stage 6/7)
   Same state machine as the admissions enquiry form, scoped to
   #contactForm. DEMO=true simulates the submit round-trip;
   Stage 6 backend: set DEMO=false and point submitContact() at
   the PHP endpoint - success/failure/network branches are wired.
   ============================================================= */
(function () {
  "use strict";
  var form = document.getElementById("contactForm");
  if (!form) return;
  var DEMO = false; /* Step 9: live endpoint wired */
  var btn = document.getElementById("contactSubmit");
  var summary = document.getElementById("contactSummary");
  var success = document.getElementById("contactSuccess");
  var failure = document.getElementById("contactFailure");
  var failureText = document.getElementById("failureText");
  var REDUCED = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function $(id) { return document.getElementById(id); }
  function setErr(id, on) {
    var f = $(id), e = $("err-" + id);
    if (!f) return;
    f.classList.toggle("control--error", on);
    f.setAttribute("aria-invalid", on ? "true" : "false");
    if (e) e.hidden = !on;
  }
  var validators = {
    cName: function (v) { return v.trim().length >= 2; },
    cEmail: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()); },
    cPhone: function (v) { return v.trim() === "" || /^[0-9+\-\s()]{7,15}$/.test(v.trim()); },
    cSubject: function (v) { return v !== ""; },
    cMessage: function (v) { return v.trim().length >= 10; },
    cConsent: function (v, el) { return el.checked; }
  };
  function validate() {
    var firstBad = null;
    Object.keys(validators).forEach(function (id) {
      var el = $(id);
      var ok = el && validators[id](el.value || "", el);
      setErr(id, !ok);
      if (!ok && !firstBad) firstBad = el;
    });
    if (summary) summary.hidden = !firstBad;
    if (firstBad) firstBad.focus();
    return !firstBad;
  }
  ["cName", "cEmail", "cPhone", "cSubject", "cMessage", "cConsent"].forEach(function (id) {
    var el = $(id);
    if (!el) return;
    var ev = (el.type === "checkbox" || el.tagName === "SELECT") ? "change" : "input";
    el.addEventListener(ev, function () { setErr(id, false); if (summary) summary.hidden = true; });
  });
  function setBusy(on) {
    btn.disabled = on;
    btn.classList.toggle("is-busy", on);
    var lbl = btn.querySelector(".btn__label-text");
    if (lbl) lbl.textContent = on ? "Sending…" : "Send Message";
  }
  function show(el, on) { if (el) el.hidden = !on; }
  form.addEventListener("submit", function (e) {
    e.preventDefault();
    if (!validate()) return;
    setBusy(true);
    show(failure, false);
    if (DEMO) {
      setTimeout(function () {
        setBusy(false);
        show(form, false); show(success, true);
        if (!REDUCED && success) success.classList.add("is-in");
      }, 1000);
    } else {
      /* Step 9 — real endpoint: public, honeypot + per-IP rate limited server-side. */
      fetch("/api/public/contact-enquiry.php", { method: "POST", body: new FormData(form) })
        .then(function (r) { if (!r.ok) throw { server: true }; return r.json(); })
        .then(function () {
          setBusy(false);
          show(form, false); show(success, true);
          if (!REDUCED && success) success.classList.add("is-in");
        })
        .catch(function (err) {
          setBusy(false);
          show(failure, true);
          if (failureText) failureText.textContent = (err && err.server)
            ? "The message could not be sent. Please try again."
            : "We couldn't reach the server. Please check your connection and try again.";
        });
    }
  });
  var reset = document.getElementById("resetContact");
  if (reset) reset.addEventListener("click", function () {
    form.reset();
    show(success, false); show(form, true);
    var first = $("cName"); if (first) first.focus();
  });
  var retry = document.getElementById("retryContact");
  if (retry) retry.addEventListener("click", function () { show(failure, false); });
})();