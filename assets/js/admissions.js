/* =============================================================
   HOLY CROSS GIRLS SCHOOL — ADMISSIONS (Stage 4)
   Zero dependencies. Progressive enhancement only.
   - renders steps / classes / documents / dates / fees / FAQs
     from window.HCGS_ADM (see data/admissions-data.js); the
     markup contains identical static fallbacks (SEO-safe);
   - accessible FAQ accordion (aria-expanded + region, one open);
   - enquiry form: validation, submitting / success / server /
     network states.

   Stage 5 swap: point submitEnquiry() at the PHP endpoint, set
   DEMO = false, and delete the simulated latency. The success,
   failure and network branches are already wired.
   ============================================================= */
(function () {
  "use strict";

  var D = window.HCGS_ADM || null;
  /* Step 10b: published CMS collections (window.HCGS_PAGE.admissions from
     api/public/page-data.php) replace the static placeholder collection —
     per block, so unpublished blocks keep their placeholders. */
  var PA = (window.HCGS_PAGE && window.HCGS_PAGE.admissions) || null;
  if (D && PA) {
    ["steps", "classes", "documents", "dates", "fees", "faqs"].forEach(function (k) {
      if (PA[k] && PA[k].length) D[k] = PA[k];
    });
  }

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function ic(name) {
    return '<svg aria-hidden="true"><use href="#' + name + '"/></svg>';
  }
  var depth = parseInt(document.body.getAttribute("data-depth") || "0", 10);
  var ROOT = ["", "../", "../../"][depth] || "";

  /* ----------------------------------------------------------
     RENDERERS — identical output to the static fallbacks
     ---------------------------------------------------------- */
  function renderSteps() {
    var wrap = document.querySelector('[data-dynamic="adm-steps"]');
    if (!wrap || !D || !D.steps || !D.steps.length) return;
    wrap.innerHTML = D.steps.map(function (s, i) {
      return '<div class="adm-step">' +
        '<span class="adm-step__dot">' + String(i + 1).padStart(2, "0") + "</span>" +
        '<h3 class="adm-step__title">' + esc(s.title) + "</h3>" +
        '<p class="adm-step__desc">' + esc(s.desc) + "</p>" +
        '<p class="adm-step__req">' + esc(s.req) + "</p>" +
        "</div>";
    }).join("");
  }

  function renderClasses() {
    var wrap = document.querySelector('[data-dynamic="adm-classes"]');
    if (!wrap || !D || !D.classes || !D.classes.length) return;
    wrap.innerHTML = D.classes.map(function (c, i) {
      return '<article class="class-card">' +
        '<span class="class-card__index" aria-hidden="true">' + String(i + 1).padStart(2, "0") + "</span>" +
        "<h3>" + esc(c.klass) + "</h3>" +
        '<div class="class-card__status"><span class="badge badge--notice">' + esc(c.status) + "</span></div>" +
        "<dl>" +
        "<div><dt>Eligibility</dt><dd>" + esc(c.eligibility) + "</dd></div>" +
        "<div><dt>Additional</dt><dd>" + esc(c.additional) + "</dd></div>" +
        "</dl>" +
        '<a class="card__more" href="' + ROOT + 'admissions/enquiry">Ask About Admission ' + ic("i-arrow-right") + "</a>" +
        "</article>";
    }).join("");
  }

  function renderDocs() {
    var wrap = document.querySelector('[data-dynamic="adm-docs"]');
    if (!wrap || !D || !D.documents || !D.documents.length) return;
    wrap.innerHTML = D.documents.map(function (d) {
      return '<article class="card card--doc">' +
        '<span class="doc-icon">' + ic("i-file") + "</span>" +
        "<div>" +
        '<h3 class="card__title">[Document] ' + esc(d.name) + "</h3>" +
        '<p class="card__excerpt">' + esc(d.desc) + "</p>" +
        '<div class="doc-meta"><span class="file-chip">' + esc(d.type) + "</span><span>" + esc(d.meta) + "</span></div>" +
        "</div>" +
        '<span class="doc-action"><button class="btn btn--secondary btn--sm btn--disabled" aria-disabled="true" type="button">Download ' + ic("i-download") + "</button></span>" +
        "</article>";
    }).join("");
  }

  function renderDates() {
    var wrap = document.querySelector('[data-dynamic="adm-dates"]');
    if (!wrap || !D || !D.dates || !D.dates.length) return;
    wrap.innerHTML = D.dates.map(function (d) {
      return '<div class="date-card">' +
        '<div class="date-card__top"><span class="date-card__day">' + esc(d.day) + '</span><span class="date-card__mon">' + esc(d.month) + "</span></div>" +
        '<div class="date-card__label">' + esc(d.label) + "</div>" +
        '<div class="date-card__note">' + esc(d.note) + "</div>" +
        "</div>";
    }).join("");
  }

  function renderFees() {
    var wrap = document.querySelector('[data-dynamic="adm-fees"]');
    if (!wrap || !D || !D.fees || !D.fees.length) return;
    wrap.innerHTML =
      '<table class="fee-table">' +
      "<caption>" + esc(D.feesCaption || "Fee schedule") + "</caption>" +
      '<thead><tr><th scope="col">Class / Grade</th><th scope="col">Admission Fee</th><th scope="col">Tuition Fee</th><th scope="col">Annual Charges</th><th scope="col">Other Charges</th><th scope="col">Payment Frequency</th></tr></thead>' +
      "<tbody>" +
      D.fees.map(function (f) {
        return "<tr><td>" + esc(f.klass) + "</td>" +
          '<td data-label="Admission Fee">' + esc(f.admission) + "</td>" +
          '<td data-label="Tuition Fee">' + esc(f.tuition) + "</td>" +
          '<td data-label="Annual Charges">' + esc(f.annual) + "</td>" +
          '<td data-label="Other Charges">' + esc(f.other) + "</td>" +
          '<td data-label="Payment Frequency">' + esc(f.frequency) + "</td></tr>";
      }).join("") +
      "</tbody></table>";
  }

  function renderFaqs() {
    var wrap = document.querySelector('[data-dynamic="adm-faqs"]');
    if (!wrap || !D || !D.faqs || !D.faqs.length) return;
    wrap.innerHTML = D.faqs.map(function (f, i) {
      var open = i === 0;
      var n = i + 1;
      return '<div class="faq-item' + (open ? " is-open" : "") + '">' +
        '<h3 class="faq-h" style="margin:0">' +
        '<button class="faq-q" id="faq-q-' + n + '" aria-expanded="' + (open ? "true" : "false") + '" aria-controls="faq-a-' + n + '">' +
        esc(f.q) + '<span class="faq-q__icon" aria-hidden="true"><svg><use href="#i-chevron-down"/></svg></span></button>' +
        "</h3>" +
        '<div class="faq-a" id="faq-a-' + n + '" role="region" aria-labelledby="faq-q-' + n + '">' +
        "<div><div class=\"faq-a__body\"><p>" + esc(f.a) + "</p></div></div>" +
        "</div>" +
        "</div>";
    }).join("");
  }

  /* ----------------------------------------------------------
     FAQ ACCORDION — accessible, one open at a time
     ---------------------------------------------------------- */
  function initFaqs() {
    document.querySelectorAll(".faq-q").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var item = btn.closest(".faq-item");
        var isOpen = item.classList.contains("is-open");
        var list = btn.closest(".faq-list");
        if (list) {
          list.querySelectorAll(".faq-item.is-open").forEach(function (other) {
            other.classList.remove("is-open");
            var b = other.querySelector(".faq-q");
            if (b) b.setAttribute("aria-expanded", "false");
          });
        }
        item.classList.toggle("is-open", !isOpen);
        btn.setAttribute("aria-expanded", !isOpen ? "true" : "false");
      });
    });
  }

  /* ----------------------------------------------------------
     ENQUIRY FORM — validation + state machine
     ---------------------------------------------------------- */
  var DEMO = false; /* Step 9: live endpoint wired */

  function initForm() {
    var form = document.getElementById("enquiryForm");
    if (!form) return;

    var success = document.getElementById("formSuccess");
    var failure = document.getElementById("formFailure");
    var failureText = document.getElementById("failureText");
    var summary = document.getElementById("formSummary");
    var btn = document.getElementById("submitBtn");
    var btnLabel = btn ? btn.querySelector(".btn__label-text") : null;

    var fields = {
      fParentName: function (v) { return v.trim().length >= 2; },
      fStudentName: function (v) { return v.trim().length >= 2; },
      fDob: function (v) {
        if (!v) return false;
        var d = new Date(v);
        return !isNaN(d.getTime()) && d <= new Date();
      },
      fClass: function (v) { return v !== ""; },
      fEmail: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()); },
      fPhone: function (v) { return (v.replace(/[^\d]/g, "").length >= 7); },
      fMethod: function (v) { return v !== ""; }
    };

    function setFieldError(id, on) {
      var input = document.getElementById(id);
      var msg = document.getElementById("err-" + id);
      if (!input) return;
      if (on) {
        input.classList.add("control--error");
        input.setAttribute("aria-invalid", "true");
        if (msg) msg.hidden = false;
        if (id === "fConsent" && input) input.closest(".choice").style.color = "var(--clr-error)";
      } else {
        input.classList.remove("control--error");
        input.removeAttribute("aria-invalid");
        if (msg) msg.hidden = true;
        if (id === "fConsent" && input) input.closest(".choice").style.color = "";
      }
    }

    function validate() {
      var firstBad = null;
      Object.keys(fields).forEach(function (id) {
        var el = document.getElementById(id);
        var ok = el && fields[id](el.value || "");
        setFieldError(id, !ok);
        if (!ok && !firstBad) firstBad = el;
      });
      var consent = document.getElementById("fConsent");
      var consentOk = consent && consent.checked;
      setFieldError("fConsent", !consentOk);
      if (!consentOk && !firstBad) firstBad = consent;
      if (summary) summary.hidden = !!firstBad ? false : true;
      if (firstBad) firstBad.focus();
      return !firstBad;
    }

    /* clear errors while the visitor types */
    Object.keys(fields).forEach(function (id) {
      var el = document.getElementById(id);
      if (!el) return;
      var ev = el.tagName === "SELECT" ? "change" : "input";
      el.addEventListener(ev, function () { setFieldError(id, false); if (summary) summary.hidden = true; });
    });
    var consent = document.getElementById("fConsent");
    if (consent) consent.addEventListener("change", function () { setFieldError("fConsent", false); if (summary) summary.hidden = true; });

    function setBusy(busy) {
      if (!btn) return;
      btn.classList.toggle("is-busy", busy);
      btn.disabled = busy;
      if (busy) {
        btnLabel.textContent = "Submitting…";
        var sp = document.createElement("span");
        sp.className = "btn__spinner";
        sp.setAttribute("aria-hidden", "true");
        btn.insertBefore(sp, btn.firstChild);
        btn.insertBefore(sp, btn.querySelector(".btn__arrow"));
      } else {
        btnLabel.textContent = "Submit Enquiry";
        var old = btn.querySelector(".btn__spinner");
        if (old) old.remove();
      }
    }

    function showSuccess() {
      form.hidden = true;
      if (summary) summary.hidden = true;
      failure.hidden = true;
      success.hidden = false;
      success.classList.add("is-in");
      success.scrollIntoView({ behavior: "smooth", block: "center" });
      var again = document.getElementById("resetForm");
      if (again) again.addEventListener("click", function () {
        success.hidden = true;
        form.hidden = false;
        form.reset();
        form.scrollIntoView({ behavior: "smooth", block: "center" });
      });
    }

    function showFailure(kind) {
      form.hidden = false;
      success.hidden = true;
      failure.hidden = false;
      if (failureText) {
        failureText.textContent = kind === "network"
          ? "We couldn't reach the server. Please check your connection and try again, or contact the school office directly."
          : "We couldn't submit your enquiry just now. Please try again in a moment, or contact the school office directly.";
      }
      failure.scrollIntoView({ behavior: "smooth", block: "center" });
      var retry = document.getElementById("retryForm");
      if (retry) retry.addEventListener("click", function () {
        failure.hidden = true;
        setBusy(false);
      });
    }

    function submitEnquiry(payload, done, fail) {
      /* Step 9 — real endpoint: public, honeypot + per-IP rate limited server-side. */
      fetch("/api/public/admission-enquiry.php", { method: "POST", body: payload })
        .then(function (r) { return r.ok ? r.json() : Promise.reject({ server: true }); })
        .then(done)
        .catch(function (err) { fail(err && err.server ? "server" : "network"); });
    }

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (!validate()) return;
      setBusy(true);
      var data = new FormData(form);
      submitEnquiry(data, function () {
        setBusy(false);
        showSuccess();
      }, function (kind) {
        setBusy(false);
        showFailure(kind);
      });
    });
  }

  /* ----------------------------------------------------------
     BOOT
     ---------------------------------------------------------- */
  function renderAll() {
    renderSteps();
    renderClasses();
    renderDocs();
    renderDates();
    renderFees();
    renderFaqs();
    initFaqs();
    initForm();
  }

  window.HCGS_ADM_RENDER = { renderAll: renderAll };
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", renderAll);
  } else {
    renderAll();
  }
})();
