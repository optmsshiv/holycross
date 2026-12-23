# =============================================================
# Stage 4 content — ADMISSIONS
# Single source of truth for the nine admissions pages, their
# static fallback markup and assets/js/data/admissions-data.js.
# {r} tokens are replaced with the page's root prefix at build time.
#
# CONTENT RULE: fees, dates, vacancies, eligibility rules, classes,
# contact details and assessment requirements are NEVER invented.
# Every such value is a clearly marked placeholder until the
# school supplies verified information.
# =============================================================
from page_content import sec_head, cta_band, editable_note

# -------------------------------------------------------------
# DATA (mirrored into admissions-data.js and static fallbacks)
# -------------------------------------------------------------
ADM_STEPS = [
    ("Enquiry",                 "[Step Description — how a family first contacts the school.]"),
    ("Application",             "[Step Description — how the application form is obtained and submitted.]"),
    ("Document Submission",     "[Step Description — which records accompany the application.]"),
    ("Interaction / Assessment", "[Step Description — published only if the school confirms it holds an interaction or assessment.]"),
    ("Admission Decision",      "[Step Description — how and when families are informed.]"),
    ("Confirmation",            "[Step Description — how a place is confirmed and the seat secured.]"),
]
ADM_STEP_REQ = "[School-defined requirement]"

ADM_CLASSES = 6  # number of placeholder class cards

ADM_DOCUMENTS = [
    ("Birth Certificate",           "[Requirement description — e.g. issued by the municipal authority; original with photocopy.]"),
    ("Previous School Records",     "[Requirement description — latest report card / academic records from the previous school.]"),
    ("Transfer Certificate",        "[Requirement description — original TC, countersigned where applicable.]"),
    ("Address Proof",               "[Requirement description — accepted document types to be confirmed by the school.]"),
    ("Passport-size Photographs",   "[Requirement description — number, size and format to be confirmed.]"),
    ("Identity / Parent Documents", "[Requirement description — which ID documents are accepted.]"),
    ("Other School-specific Documents", "[Requirement description — anything further the school specifies.]"),
]
ADM_DOC_META = "PDF · to be published"

ADM_DATES = [
    ("Admission Announcement"),
    ("Application Start Date"),
    ("Application Deadline"),
    ("Interaction / Assessment Date"),
    ("Selection Announcement"),
    ("Fee Submission Deadline"),
    ("Session Start Date"),
]

ADM_FEES = 4  # placeholder rows

ADM_FAQS = [
    ("What classes are open for admission?",
     "[Answer placeholder — the school confirms which classes are open before this answer is published.]"),
    ("What is the admission process?",
     "[Answer placeholder — a short summary of the school's own process, from enquiry to confirmation.]"),
    ("What documents are required?",
     "[Answer placeholder — the confirmed document list, mirroring the Required Documents page.]"),
    ("Is there an admission assessment?",
     "[Answer placeholder — published only if the school confirms it conducts an assessment or interaction, with details.]"),
    ("How can I submit an admission enquiry?",
     "[Answer placeholder — via the Admission Enquiry form on this website, by phone or by email, as the school prefers.]"),
    ("Where can I find the fee structure?",
     "[Answer placeholder — fee details are published on the Fee Structure page once the school shares its official schedule.]"),
    ("How will I receive admission updates?",
     "[Answer placeholder — the school's chosen channel for keeping families informed.]"),
    ("Whom should I contact for admission-related questions?",
     "[Answer placeholder — the admissions office contact details, supplied and verified before publication.]"),
]

# -------------------------------------------------------------
# SHARED FACTORIES — static fallbacks identical to JS renderers
# -------------------------------------------------------------

def adm_cta(heading, text, actions):
    """Compact contextual CTA — teal panel, not a full-width banner."""
    h = '<section class="hp-section hp-section--tight" style="padding-top:0">\n  <div class="container">\n    <div class="adm-cta" data-reveal>\n      <div>\n'
    h += "        <h3>" + heading + "</h3>\n"
    h += "        <p>" + text + "</p>\n"
    h += "      </div>\n"
    h += '      <div class="adm-cta__action">\n'
    for label, href, style in actions:
        arrow = ' <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg>' if "ghost" in style or "inverse" in style else ""
        h += '        <a class="btn ' + style + '" href="' + href + '">' + label + arrow + "</a>\n"
    h += "      </div>\n    </div>\n  </div>\n</section>"
    return h


def steps_html():
    h = '<div class="adm-steps" data-dynamic="adm-steps">\n'
    for i, (title, desc) in enumerate(ADM_STEPS):
        h += ('      <div class="adm-step">\n'
              '        <span class="adm-step__dot">' + str(i + 1).zfill(2) + "</span>\n"
              '        <h3 class="adm-step__title">' + title + "</h3>\n"
              '        <p class="adm-step__desc">' + desc + "</p>\n"
              '        <p class="adm-step__req">' + ADM_STEP_REQ + "</p>\n"
              "      </div>\n")
    h += "    </div>"
    return h


def classes_html():
    h = '<div class="class-grid" data-dynamic="adm-classes">\n'
    for i in range(ADM_CLASSES):
        h += ('      <article class="class-card">\n'
              '        <span class="class-card__index" aria-hidden="true">' + str(i + 1).zfill(2) + "</span>\n"
              '        <h3>[Class / Grade]</h3>\n'
              '        <div class="class-card__status"><span class="badge badge--notice">[Admission Status]</span></div>\n'
              "        <dl>\n"
              "          <div><dt>Eligibility</dt><dd>[Eligibility — confirmed by the school]</dd></div>\n"
              "          <div><dt>Additional</dt><dd>[Additional requirement — if any, as specified by the school]</dd></div>\n"
              "        </dl>\n"
              '        <a class="card__more" href="{r}admissions/enquiry.html">Ask About Admission <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>\n'
              "      </article>\n")
    h += "    </div>"
    return h


def docs_html():
    h = '<div class="cards-grid cards-grid--2" data-dynamic="adm-docs">\n'
    for name, desc in ADM_DOCUMENTS:
        h += ('      <article class="card card--doc">\n'
              '        <span class="doc-icon"><svg aria-hidden="true"><use href="#i-file"/></svg></span>\n'
              "        <div>\n"
              '          <h3 class="card__title">[Document] ' + name + "</h3>\n"
              '          <p class="card__excerpt">' + desc + "</p>\n"
              '          <div class="doc-meta"><span class="file-chip">PDF</span><span>' + ADM_DOC_META + "</span></div>\n"
              "        </div>\n"
              '        <span class="doc-action"><button class="btn btn--secondary btn--sm btn--disabled" aria-disabled="true" type="button">Download <svg aria-hidden="true"><use href="#i-download"/></svg></button></span>\n'
              "      </article>\n")
    h += "    </div>"
    return h


def dates_html():
    h = '<div class="date-grid" data-dynamic="adm-dates">\n'
    for label in ADM_DATES:
        h += ('      <div class="date-card">\n'
              '        <div class="date-card__top"><span class="date-card__day">[DD]</span><span class="date-card__mon">[Month]</span></div>\n'
              '        <div class="date-card__label">' + label + "</div>\n"
              '        <div class="date-card__note">[To be confirmed by the school]</div>\n'
              "      </div>\n")
    h += "    </div>"
    return h


def fees_html():
    h = '<div class="fee-wrap" data-dynamic="adm-fees">\n'
    h += '  <table class="fee-table">\n'
    h += '    <caption>Placeholder schedule — every value below is replaced with the school\'s official fee structure.</caption>\n'
    h += "    <thead><tr><th scope=\"col\">Class / Grade</th><th scope=\"col\">Admission Fee</th><th scope=\"col\">Tuition Fee</th><th scope=\"col\">Annual Charges</th><th scope=\"col\">Other Charges</th><th scope=\"col\">Payment Frequency</th></tr></thead>\n"
    h += "    <tbody>\n"
    for i in range(ADM_FEES):
        h += ("      <tr><td>[Class / Grade]</td><td data-label=\"Admission Fee\">[Amount]</td><td data-label=\"Tuition Fee\">[Amount]</td><td data-label=\"Annual Charges\">[Amount]</td><td data-label=\"Other Charges\">[Amount]</td><td data-label=\"Payment Frequency\">[Frequency]</td></tr>\n")
    h += "    </tbody>\n"
    h += "  </table>\n</div>"
    return h


def faqs_html():
    h = '<div class="faq-list" data-dynamic="adm-faqs">\n'
    for i, (q, a) in enumerate(ADM_FAQS):
        open_attr = " is-open" if i == 0 else ""
        exp = "true" if i == 0 else "false"
        h += ('      <div class="faq-item' + open_attr + '">\n'
              '        <h3 class="faq-h" style="margin:0">\n'
              '          <button class="faq-q" id="faq-q-' + str(i + 1) + '" aria-expanded="' + exp + '" aria-controls="faq-a-' + str(i + 1) + '">' + q +
              '<span class="faq-q__icon" aria-hidden="true"><svg><use href="#i-chevron-down"/></svg></span></button>\n'
              "        </h3>\n"
              '        <div class="faq-a" id="faq-a-' + str(i + 1) + '" role="region" aria-labelledby="faq-q-' + str(i + 1) + '">\n'
              "          <div>\n"
              '            <div class="faq-a__body">\n'
              "              <p>" + a + "</p>\n"
              "            </div>\n"
              "          </div>\n"
              "        </div>\n"
              "      </div>\n")
    h += "    </div>"
    return h


# -------------------------------------------------------------
# LANDING HERO — photo hero + verified-safe information panel
# -------------------------------------------------------------
LANDING_HERO = """
<section class="page-hero page-hero--photo">
  <div class="page-hero__media">
    <img src="{r}assets/images/hero-campus.svg" alt="Placeholder for the Holy Cross Girls School campus photograph" fetchpriority="high">
  </div>
  <div class="page-hero__veil" aria-hidden="true"></div>
  <svg class="crest page-hero__crest" aria-hidden="true"><use href="#crest"/></svg>
  <div class="container">
    <div class="page-hero__content" data-reveal="fade">
      <div class="eyebrow eyebrow--rule eyebrow--on-dark">Admissions</div>
      <h1 class="page-hero__title">
        <span class="tr-line"><span>Begin Your Journey</span></span>
        <span class="tr-line"><span>With Holy Cross</span></span>
      </h1>
      <p class="page-hero__lede">Discover an environment where learning, character, confidence and opportunity come together.</p>
      <dl class="adm-hero__panel">
        <div class="adm-hero__cell">
          <dt>School</dt>
          <dd>Senior Secondary School</dd>
        </div>
        <div class="adm-hero__cell">
          <dt>Board</dt>
          <dd>CBSE Affiliated</dd>
        </div>
        <div class="adm-hero__cell">
          <dt>Classes</dt>
          <dd>Classes I–XII <span class="tag-sample">[Placeholder — verify]</span></dd>
        </div>
      </dl>
      <div class="split__actions" style="margin-top:28px">
        <a class="btn btn--inverse btn--lg" href="{r}admissions/enquiry.html">Admission Enquiry <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        <a class="btn btn--ghost-light btn--lg" href="{r}admissions/process.html">Explore Admission Process</a>
      </div>
      <nav class="breadcrumb breadcrumb--dark" aria-label="Breadcrumb" style="margin-top:clamp(24px,4vw,38px)">
        <a href="{r}index.html">Home</a><span class="breadcrumb__sep" aria-hidden="true">/</span><a href="{r}admissions/index.html">Admissions</a><span class="breadcrumb__sep" aria-hidden="true">/</span><span class="breadcrumb__current" aria-current="page">Overview</span>
      </nav>
    </div>
  </div>
</section>"""

# -------------------------------------------------------------
# OFFICE CARD + ENQUIRY FORM (shared by the enquiry page)
# -------------------------------------------------------------
OFFICE_CARD = """
<div class="adm-office" data-reveal>
  <span class="eyebrow eyebrow--rule">Admissions Office</span>
  <h2 style="margin-top:14px">Let's Begin the Conversation</h2>
  <div class="prose" style="margin-top:14px">
    <p>Placeholder welcome — a short, warm note inviting families to reach out: what to expect after an enquiry, and reassurance that someone from the school will respond personally.</p>
  </div>
  <div class="contact-list">
    <div class="contact-item">
      <span class="contact-item__icon"><svg aria-hidden="true"><use href="#i-phone"/></svg></span>
      <div>
        <div class="contact-item__label">Admissions Office</div>
        <div class="contact-item__value">[Phone Number] — placeholder</div>
      </div>
    </div>
    <div class="contact-item">
      <span class="contact-item__icon"><svg aria-hidden="true"><use href="#i-mail"/></svg></span>
      <div>
        <div class="contact-item__label">Email</div>
        <div class="contact-item__value">[Email Address] — placeholder</div>
      </div>
    </div>
    <div class="contact-item">
      <span class="contact-item__icon"><svg aria-hidden="true"><use href="#i-clock"/></svg></span>
      <div>
        <div class="contact-item__label">Office Hours</div>
        <div class="contact-item__value">[Office Hours] — placeholder</div>
      </div>
    </div>
    <div class="contact-item">
      <span class="contact-item__icon"><svg aria-hidden="true"><use href="#i-pin"/></svg></span>
      <div>
        <div class="contact-item__label">Visit</div>
        <div class="contact-item__value">[School Address] — placeholder, New Delhi</div>
      </div>
    </div>
  </div>
  <p class="editable-note"><svg aria-hidden="true"><use href="#i-info"/></svg>Contact details are placeholders until the school supplies and verifies them.</p>
</div>"""

FORM_PANEL = """
<div class="adm-form-panel" data-reveal style="--reveal-i:1">
  <span class="card__cat">Admission Enquiry Form</span>
  <p class="sec-head__lede" style="margin-top:8px">Fields marked <span style="color:var(--clr-gold-ink);font-weight:var(--fw-sans-7)">*</span> are required. The class list below is a placeholder until the school confirms its offerings.</p>

  <div class="form-summary" id="formSummary" hidden role="alert">
    <svg aria-hidden="true"><use href="#i-info"/></svg>
    <span>Please complete the highlighted fields before submitting.</span>
  </div>

  <form id="enquiryForm" action="thank-you.html" method="get" novalidate>
    <div class="form-row">
      <div class="field">
        <label class="label" for="fParentName">Parent / Guardian Name <span class="req">*</span></label>
        <input class="control" type="text" id="fParentName" name="parentName" autocomplete="name" required>
        <p class="msg msg--error" id="err-fParentName" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please enter the parent or guardian's full name.</span></p>
      </div>
      <div class="field">
        <label class="label" for="fStudentName">Student Name <span class="req">*</span></label>
        <input class="control" type="text" id="fStudentName" name="studentName" required>
        <p class="msg msg--error" id="err-fStudentName" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please enter the student's full name.</span></p>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label class="label" for="fDob">Student Date of Birth <span class="req">*</span></label>
        <input class="control" type="date" id="fDob" name="studentDob" required>
        <p class="msg msg--error" id="err-fDob" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please enter a valid date of birth (not in the future).</span></p>
      </div>
      <div class="field">
        <label class="label" for="fClass">Applying For Class <span class="req">*</span></label>
        <select class="control control--select" id="fClass" name="applyingFor" required>
          <option value="" selected>Select a class…</option>
          <option>Class I</option>
          <option>Class II</option>
          <option>Class III</option>
          <option>Class IV</option>
          <option>Class V</option>
          <option>Class VI</option>
          <option>Class VII</option>
          <option>Class VIII</option>
          <option>Class IX</option>
          <option>Class X</option>
          <option>Class XI</option>
          <option>Class XII</option>
        </select>
        <p class="help">Placeholder class list — to be confirmed by the school.</p>
        <p class="msg msg--error" id="err-fClass" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please select the class you are applying for.</span></p>
      </div>
    </div>
    <div class="field">
      <label class="label" for="fSchool">Current School <span class="label-opt">(optional)</span></label>
      <input class="control" type="text" id="fSchool" name="currentSchool" autocomplete="off">
    </div>
    <div class="form-row">
      <div class="field">
        <label class="label" for="fEmail">Parent Email <span class="req">*</span></label>
        <input class="control" type="email" id="fEmail" name="parentEmail" autocomplete="email" required>
        <p class="msg msg--error" id="err-fEmail" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please enter a valid email address.</span></p>
      </div>
      <div class="field">
        <label class="label" for="fPhone">Parent Phone <span class="req">*</span></label>
        <input class="control" type="tel" id="fPhone" name="parentPhone" autocomplete="tel" required>
        <p class="msg msg--error" id="err-fPhone" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please enter a valid phone number.</span></p>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label class="label" for="fMethod">Preferred Contact Method <span class="req">*</span></label>
        <select class="control control--select" id="fMethod" name="contactMethod" required>
          <option value="" selected>Select…</option>
          <option>Phone call</option>
          <option>Email</option>
          <option>Either</option>
        </select>
        <p class="msg msg--error" id="err-fMethod" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please choose how you prefer to be contacted.</span></p>
      </div>
      <div class="field">
        <label class="label" for="fSource">How Did You Hear About Us? <span class="label-opt">(optional)</span></label>
        <select class="control control--select" id="fSource" name="source">
          <option value="" selected>Select…</option>
          <option>Website</option>
          <option>Google</option>
          <option>Social Media</option>
          <option>Referral</option>
          <option>Other</option>
        </select>
      </div>
    </div>
    <div class="field">
      <label class="label" for="fMessage">Message / Enquiry <span class="label-opt">(optional)</span></label>
      <textarea class="control" id="fMessage" name="message" placeholder="Anything you would like us to know before we call or write back…"></textarea>
    </div>
    <div class="field">
      <label class="choice" for="fConsent">
        <input type="checkbox" id="fConsent" name="consent" required>
        <span class="choice__text">I agree to be contacted regarding my admission enquiry. <span style="color:var(--clr-gold-ink);font-weight:var(--fw-sans-7)">*</span></span>
      </label>
      <p class="msg msg--error" id="err-fConsent" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please agree to be contacted so we can respond to your enquiry.</span></p>
    </div>
    <div class="split__actions" style="margin-top:28px">
      <button class="btn btn--primary btn--lg" id="submitBtn" type="submit"><span class="btn__label-text">Submit Enquiry</span> <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></button>
    </div>
    <p class="form-note">This form collects only the details needed to respond to your enquiry. Nothing is submitted to a server in this prototype — the connection point for the school's secure backend is prepared (Stage 5).</p>
  </form>

  <div class="adm-success" id="formSuccess" hidden aria-live="polite">
    <div class="adm-success__mark"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 12.5l4.8 4.8L19.5 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
    <h3>Thank You for Your Enquiry</h3>
    <p>Thank you for your enquiry. Our admissions team will contact you using the details provided.</p>
    <div class="adm-success__actions">
      <a class="btn btn--primary" href="{r}admissions/thank-you.html">View Confirmation <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
      <button class="btn btn--secondary" id="resetForm" type="button">Submit Another Enquiry</button>
    </div>
  </div>

  <div class="adm-failure" id="formFailure" hidden aria-live="polite">
    <div class="adm-success__mark" style="color:var(--clr-error)"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M12 8v5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M12 16.5v.05" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></div>
    <h3>Something Went Wrong</h3>
    <p id="failureText">We couldn't submit your enquiry just now. Please try again in a moment, or contact the school office directly.</p>
    <div class="adm-success__actions">
      <button class="btn btn--primary" id="retryForm" type="button">Try Again</button>
      <a class="btn btn--secondary" href="{r}#contact">Contact the School</a>
    </div>
  </div>
</div>"""

# =============================================================
# PAGE BODIES
# =============================================================

ADM_LANDING = """
<!-- WHY HOLY CROSS — editorial intro -->
<section class="hp-section page-intro" id="intro">
  <div class="container">
    <div class="split">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>An Admission, A Beginning</div>
        <h2 data-reveal style="--reveal-i:1">Admission With Care,<br>Not Paperwork</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — the school's own welcome to prospective families: what the admissions journey feels like, how families are guided through it, and what the school looks for in its students.</p>
        <div class="split__actions" data-reveal style="--reveal-i:3">
          <a class="btn btn--primary" href="{r}admissions/enquiry.html">Admission Enquiry <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
          <a class="btn btn--text" href="{r}admissions/process.html"><span class="btn__label">See how admission works</span> <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <div class="intro__media" data-reveal="image">
          <figure class="media" style="aspect-ratio:4/3;margin:0">
            <img src="{r}assets/images/intro-school.svg" alt="Placeholder for a Holy Cross Girls School photograph" loading="lazy" width="1400" height="1050">
          </figure>
          <div class="intro__badge">
            <svg class="crest" aria-hidden="true"><use href="#crest"/></svg>
            <span><b>Classes I–XII</b><span>[Placeholder — verify]</span></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- QUICK ACCESS -->
<section class="hp-section hp-section--mist" id="quick">
  <div class="container">
    {sec_quick}
    <div class="adm-quick" data-reveal-group style="margin-top:clamp(30px,4vw,44px)">
      <a class="card" href="{r}admissions/process.html">
        <div class="card__body">
          <span class="adm-quick__num">01</span>
          <h3 class="card__title" style="margin-top:6px">Admission Process</h3>
          <p class="card__excerpt">Placeholder — the six-step journey from first enquiry to confirmed place, as the school defines it.</p>
          <span class="card__more">View the process <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></span>
        </div>
      </a>
      <a class="card" href="{r}admissions/eligibility.html">
        <div class="card__body">
          <span class="adm-quick__num">02</span>
          <h3 class="card__title" style="margin-top:6px">Eligibility &amp; Classes</h3>
          <p class="card__excerpt">Placeholder — class-wise eligibility and admission status, published as confirmed by the school.</p>
          <span class="card__more">Check eligibility <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></span>
        </div>
      </a>
      <a class="card" href="{r}admissions/documents.html">
        <div class="card__body">
          <span class="adm-quick__num">03</span>
          <h3 class="card__title" style="margin-top:6px">Required Documents</h3>
          <p class="card__excerpt">Placeholder — the document checklist families prepare, with a downloadable checklist.</p>
          <span class="card__more">See the checklist <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></span>
        </div>
      </a>
      <a class="card" href="{r}admissions/dates.html">
        <div class="card__body">
          <span class="adm-quick__num">04</span>
          <h3 class="card__title" style="margin-top:6px">Important Dates</h3>
          <p class="card__excerpt">Placeholder — announcement, application and decision dates appear here once published.</p>
          <span class="card__more">View dates <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></span>
        </div>
      </a>
      <a class="card" href="{r}admissions/fees.html">
        <div class="card__body">
          <span class="adm-quick__num">05</span>
          <h3 class="card__title" style="margin-top:6px">Fee Structure</h3>
          <p class="card__excerpt">Placeholder — the official fee schedule, published only from the school's records.</p>
          <span class="card__more">View fees <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></span>
        </div>
      </a>
      <a class="card" href="{r}admissions/faqs.html">
        <div class="card__body">
          <span class="adm-quick__num">06</span>
          <h3 class="card__title" style="margin-top:6px">Admission FAQs</h3>
          <p class="card__excerpt">Placeholder — the questions parents ask most, answered from the school's own guidance.</p>
          <span class="card__more">Read the FAQs <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></span>
        </div>
      </a>
    </div>
  </div>
</section>

<!-- THE SCHOOL BEHIND THE ADMISSION -->
<section class="hp-section" id="school">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Behind the Admission</div>
        <h2 data-reveal style="--reveal-i:1">The School Your Daughter Would Join</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — a short passage connecting admission to belonging: the classrooms, the values and the confidence the school is known for, in the school's own words.</p>
        <div class="split__actions" data-reveal style="--reveal-i:3">
          <a class="btn btn--secondary" href="{r}about/index.html">About Holy Cross <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <figure class="media media-zoom" data-reveal="image" style="aspect-ratio:4/3;margin:0">
          <img src="{r}assets/images/life-main.svg" alt="Placeholder for a photograph of students at Holy Cross Girls School" loading="lazy" width="1400" height="1050">
          <figcaption>School life — placeholder photograph</figcaption>
        </figure>
      </div>
    </div>
  </div>
</section>

""" + adm_cta(
    "Ready to Explore the Next Step?",
    "Start with a simple enquiry — the admissions team will guide you through everything that follows.",
    [("Submit an Admission Enquiry", "{r}admissions/enquiry.html", "btn--inverse btn--lg")]) + "\n" + cta_band(
    "We Look Forward to Meeting Your Family",
    "Every admission conversation begins with a simple hello. Ask us anything.",
    [("Admission Enquiry", "{r}admissions/enquiry.html", "btn--inverse btn--lg"),
     ("Explore the School", "{r}about/index.html", "btn--ghost-light btn--lg")],
    "Admission dates are announced on the Important Dates page — placeholder") + "\n"

ADM_LANDING = ADM_LANDING.replace(
    "{sec_quick}",
    sec_head("Your Admission, Step by Step", "Everything You Need, in One Place", split=True,
             note="Each page below is a ready framework — content publishes exactly as the school confirms it."))


ADM_PROCESS = """
<!-- PROCESS TIMELINE -->
<section class="hp-section page-intro" id="process">
  <div class="container">
    {sec_process}
    <div style="margin-top:clamp(36px,5vw,56px)">
      """ + steps_html() + """
    </div>
    {note_process}
  </div>
</section>

<!-- WHAT TO EXPECT -->
<section class="hp-section hp-section--mist" id="expect">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>What to Expect</div>
        <h2 data-reveal style="--reveal-i:1">Guided at Every Step</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — the school's own description of how it supports families through the admission journey: clear communication, unhurried conversations and no surprises.</p>
        <ul class="check-list" data-reveal style="--reveal-i:3">
          <li>[What families can expect — editable placeholder]</li>
          <li>[What families can expect — editable placeholder]</li>
          <li>[What families can expect — editable placeholder]</li>
        </ul>
      </div>
      <div class="split__media">
        <figure class="media media-zoom" data-reveal="image" style="aspect-ratio:4/3;margin:0">
          <img src="{r}assets/images/mosaic-classroom.svg" alt="Placeholder for a Holy Cross classroom photograph" loading="lazy" width="900" height="675">
        </figure>
      </div>
    </div>
  </div>
</section>

""" + adm_cta(
    "Have Questions About the Process?",
    "The admissions team will walk you through each step before you commit to anything.",
    [("Admission Enquiry", "{r}admissions/enquiry.html", "btn--inverse btn--lg")]) + "\n"

ADM_PROCESS = (ADM_PROCESS
    .replace("{sec_process}", sec_head("The Admission Process", "Six Steps From Enquiry to Confirmation", split=True,
        note="This sequence is a visual and content framework — the school's actual process is confirmed before publication, and steps are added or removed as defined."))
    .replace("{note_process}", editable_note("Step descriptions and requirements are placeholders pending the school's confirmed admission process.")))


ADM_ELIGIBILITY = """
<!-- ELIGIBILITY -->
<section class="hp-section page-intro" id="eligibility">
  <div class="container">
    <div class="split">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Eligibility</div>
        <h2 data-reveal style="--reveal-i:1">It Depends on the Class<br>— and the School's Policy</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — an honest framing: admission eligibility depends on the class applied for and the school's admission policy. The specific criteria below are published only as the school confirms them.</p>
        <dl class="profile-facts" data-reveal style="--reveal-i:3; margin-top:24px; max-width:560px">
          <div><dt>Criteria</dt><dd>[Eligibility Criteria — supplied by the school]</dd></div>
          <div><dt>Age</dt><dd>[Age Requirement — as on the confirmed cut-off date]</dd></div>
          <div><dt>Previous Class</dt><dd>[Previous Class Requirement — passed / appearing, as applicable]</dd></div>
          <div><dt>Transfers</dt><dd>[Transfer Requirements — TC, records, equivalency, as applicable]</dd></div>
        </dl>
        {note_elig}
      </div>
      <div class="split__media">
        <figure class="media media-zoom" data-reveal="image" style="aspect-ratio:4/5;margin:0">
          <img src="{r}assets/images/mosaic-library.svg" alt="Placeholder for a Holy Cross school photograph" loading="lazy" width="900" height="1125">
        </figure>
      </div>
    </div>
  </div>
</section>

<!-- CLASS-WISE ADMISSION -->
<section class="hp-section hp-section--mist" id="class-wise">
  <div class="container">
    {sec_classes}
    <div style="margin-top:clamp(30px,4vw,44px)">
      """ + classes_html() + """
    </div>
    {note_classes}
  </div>
</section>

""" + adm_cta(
    "Not Sure Which Class Applies?",
    "Tell us your daughter's age and current grade — the admissions office will confirm the right entry point.",
    [("Ask About Admission", "{r}admissions/enquiry.html", "btn--inverse btn--lg")]) + "\n"

ADM_ELIGIBILITY = (ADM_ELIGIBILITY
    .replace("{sec_classes}", sec_head("Class-wise Admission", "Find Your Daughter's Entry Point", split=True,
        note="Class names, eligibility and admission status are placeholders — no vacancies are claimed or implied until the school confirms them."))
    .replace("{note_elig}", editable_note())
    .replace("{note_classes}", editable_note("Admission status per class publishes only from the school's confirmed availability.")))


ADM_DOCUMENTS_PAGE = """
<!-- CHECKLIST -->
<section class="hp-section page-intro" id="checklist">
  <div class="container">
    {sec_docs}
    <div style="margin-top:clamp(30px,4vw,44px)">
      """ + docs_html() + """
    </div>
    <div class="adm-download-row" data-reveal>
      <div>
        <p><b style="color:var(--clr-teal)">Download Admission Checklist</b> — a single printable list of everything to prepare, published once the school confirms the final set.</p>
        <p class="help">The download activates when the school supplies the official checklist. No placeholder file is offered.</p>
      </div>
      <span><button class="btn btn--secondary btn--disabled" aria-disabled="true" type="button">Download Checklist <svg aria-hidden="true"><use href="#i-download"/></svg></button></span>
    </div>
  </div>
</section>

<!-- KEEPING RECORDS READY -->
<section class="hp-section hp-section--mist" id="ready">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Keeping Records Ready</div>
        <h2 data-reveal style="--reveal-i:1">A Little Preparation Helps</h2>
        <div class="prose" data-reveal style="--reveal-i:2; margin-top:14px">
          <p>Placeholder — gentle, practical guidance on gathering documents early, keeping originals and copies, and what to do if a record is hard to obtain. The school's own advice replaces this text.</p>
        </div>
      </div>
      <div class="split__media">
        <div class="card" data-reveal="right" style="padding:26px 28px">
          <span class="card__cat">Good to Know</span>
          <h3 class="card__title" style="font-size:22px">Originals vs Photocopies</h3>
          <p class="card__excerpt">[Placeholder — the school's guidance on originals, attested copies and return of documents.]</p>
          <ul class="check-list" style="margin-bottom:0">
            <li>[Guidance point — editable placeholder]</li>
            <li>[Guidance point — editable placeholder]</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- MANDATORY PUBLIC DISCLOSURE -->
<section class="hp-section" id="disclosure">
  <div class="container">
    {sec_disclosure}
    <div class="empty-state" style="margin-top:clamp(28px,4vw,40px)" data-reveal>
      <svg aria-hidden="true"><use href="#i-file"/></svg>
      <h3>No documents available.</h3>
      <p>Mandatory public disclosure documents are published here exactly as required, as soon as the school supplies them. Nothing is listed until it can be verified.</p>
    </div>
  </div>
</section>

""" + adm_cta(
    "Unsure About a Document?",
    "Ask the admissions office before you arrange anything — a quick message saves unnecessary trips.",
    [("Admission Enquiry", "{r}admissions/enquiry.html", "btn--inverse btn--lg")]) + "\n"

ADM_DOCUMENTS_PAGE = (ADM_DOCUMENTS_PAGE
    .replace("{sec_docs}", sec_head("Required Documents", "The Checklist, Made Simple", split=True,
        note="Document names are common examples — the school's confirmed list replaces them, and the download activates with the official checklist."))
    .replace("{sec_disclosure}", sec_head("Mandatory Public Disclosure", "Published From Official Records Only")))


ADM_DATES_PAGE = """
<!-- DATES -->
<section class="hp-section page-intro" id="dates">
  <div class="container">
    {sec_dates}
    <div style="margin-top:clamp(30px,4vw,44px)">
      """ + dates_html() + """
    </div>
    <div class="empty-state" style="margin-top:26px" data-reveal>
      <svg aria-hidden="true"><use href="#i-calendar"/></svg>
      <h3>No admission dates have been published yet.</h3>
      <p>When the school announces its admission schedule, each date appears in the cards above — exactly as published, never earlier and never invented.</p>
    </div>
  </div>
</section>

<!-- HOW DATES ARE ANNOUNCED -->
<section class="hp-section" id="announced" style="padding-top:0">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>How Dates Are Announced</div>
        <h2 data-reveal style="--reveal-i:1">One Place, Once Confirmed</h2>
        <div class="prose" data-reveal style="--reveal-i:2; margin-top:14px">
          <p>Placeholder — the school's own note on how and where admission dates are announced (this page, the notice board, official communication to enrolled families), so parents know the dates they see here are authoritative.</p>
        </div>
      </div>
      <div class="split__media">
        <div class="card" data-reveal="right" style="padding:26px 28px">
          <span class="card__cat">Stay Informed</span>
          <h3 class="card__title" style="font-size:22px">Ask, and We'll Tell You</h3>
          <p class="card__excerpt">Until dates are published, the admissions office is the most reliable source — an enquiry takes less than a minute.</p>
          <div class="split__actions" style="margin-top:18px">
            <a class="btn btn--primary" href="{r}admissions/enquiry.html">Admission Enquiry <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

""" + adm_cta(
    "Waiting on Dates?",
    "Register your interest now — the school can inform you the moment the schedule is announced.",
    [("Admission Enquiry", "{r}admissions/enquiry.html", "btn--inverse btn--lg")]) + "\n"

ADM_DATES_PAGE = ADM_DATES_PAGE.replace(
    "{sec_dates}",
    sec_head("Important Dates", "The Admission Calendar", split=True,
             note="Every card below is a placeholder slot. Dates appear only when the school publishes them — none are assumed."))


ADM_FEES_PAGE = """
<!-- FEE TABLE -->
<section class="hp-section page-intro" id="fees">
  <div class="container">
    {sec_fees}
    <div class="head-note" data-reveal style="margin-top:22px; max-width:720px">Fee details are subject to the school's official fee structure and applicable policies. The schedule below is a placeholder framework — no amounts are shown until the school publishes them.</div>
    <div style="margin-top:clamp(24px,3.4vw,36px)">
      """ + fees_html() + """
    </div>
    <div class="adm-download-row" data-reveal>
      <div>
        <p><b style="color:var(--clr-teal)">Download Fee Structure</b> — the official schedule as a printable document, once the school supplies it.</p>
        <p class="help">The download activates with the school's official document. No placeholder file is offered.</p>
      </div>
      <span><button class="btn btn--secondary btn--disabled" aria-disabled="true" type="button">Download Fee Structure <svg aria-hidden="true"><use href="#i-download"/></svg></button></span>
    </div>
  </div>
</section>

<!-- UNDERSTANDING THE SCHEDULE -->
<section class="hp-section hp-section--mist" id="understanding">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Understanding the Schedule</div>
        <h2 data-reveal style="--reveal-i:1">What Each Column Means</h2>
        <dl class="profile-facts" data-reveal style="--reveal-i:2; margin-top:20px; max-width:560px">
          <div><dt>Admission Fee</dt><dd>[Applicable Condition — one-time, as defined by the school's policy]</dd></div>
          <div><dt>Tuition Fee</dt><dd>[Frequency — the recurring academic charge and its payment schedule]</dd></div>
          <div><dt>Annual Charges</dt><dd>[Applicable Condition — services and facilities covered, as defined]</dd></div>
          <div><dt>Other Charges</dt><dd>[Applicable Condition — anything else the school specifies]</dd></div>
        </dl>
        {note_fees}
      </div>
      <div class="split__media">
        <div class="card" data-reveal="right" style="padding:26px 28px">
          <span class="card__cat">Clarity First</span>
          <h3 class="card__title" style="font-size:22px">No Surprises</h3>
          <p class="card__excerpt">Placeholder — the school's own commitment to transparent fee communication: what is included, what is optional, and when each amount falls due.</p>
          <ul class="check-list" style="margin-bottom:0">
            <li>[Transparency commitment — editable placeholder]</li>
            <li>[Transparency commitment — editable placeholder]</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

""" + adm_cta(
    "Have a Question About Fees?",
    "The admissions office can explain the schedule line by line once it is published.",
    [("Admission Enquiry", "{r}admissions/enquiry.html", "btn--inverse btn--lg")]) + "\n"

ADM_FEES_PAGE = ADM_FEES_PAGE.replace(
    "{sec_fees}", sec_head("Fee Structure", "Clear, Official, Complete")) \
    .replace("{note_fees}", editable_note("Column meanings are populated from the school's official fee policy."))


ADM_FAQS_BODY = """
<!-- FAQ -->
<section class="hp-section page-intro" id="faq">
  <div class="container">
    {sec_faq}
    <!-- FAQPage structured data is intentionally deferred until real
         answers exist — markup must never contain invented answers. -->
    <div style="margin-top:clamp(30px,4vw,44px)">
      """ + faqs_html() + """
    </div>
    {note_faq}
  </div>
</section>

<!-- STILL HAVE QUESTIONS -->
<section class="hp-section" id="still" style="padding-top:0">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Still Have Questions?</div>
        <h2 data-reveal style="--reveal-i:1">Ask Us Directly</h2>
        <div class="prose" data-reveal style="--reveal-i:2; margin-top:14px">
          <p>Placeholder — an invitation to ask anything the FAQs don't cover. Questions from families often shape this page, so the school welcomes them.</p>
        </div>
      </div>
      <div class="split__media">
        <div class="card" data-reveal="right" style="padding:26px 28px">
          <span class="card__cat">Admissions Office</span>
          <h3 class="card__title" style="font-size:22px">Speak With the Admissions Team</h3>
          <p class="card__excerpt">[Phone Number] · [Email Address] — placeholders until the school verifies its contact details.</p>
          <div class="split__actions" style="margin-top:18px">
            <a class="btn btn--primary" href="{r}admissions/enquiry.html">Submit an Enquiry <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
"""

ADM_FAQS_PAGE = ADM_FAQS_BODY.replace(
    "{sec_faq}", sec_head("Admission FAQs", "Questions Families Ask Most", split=True,
        note="Answers publish only as the school confirms them. FAQ structured data is added at that point — never before.")) \
    .replace("{note_faq}", editable_note("Questions are real parent questions; answers remain placeholders until approved."))


ADM_ENQUIRY = """
<!-- ENQUIRY -->
<section class="hp-section page-intro" id="enquire">
  <div class="container">
    <div class="adm-enquiry">
      """ + OFFICE_CARD + "\n" + FORM_PANEL + """
    </div>
  </div>
</section>
"""

ADM_THANKYOU = """
<!-- CONFIRMATION -->
<section class="hp-section page-intro" id="confirm" style="padding-top:clamp(40px,6vw,72px)">
  <div class="container">
    <div class="adm-confirm" data-reveal>
      <div class="adm-success__mark adm-success is-in" style="margin-inline:auto"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 12.5l4.8 4.8L19.5 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
      <h2 style="margin-top:24px; font-family:var(--font-serif); font-size:clamp(1.7rem,1.2rem+1.6vw,2.4rem); color:var(--clr-teal)">Thank You for Reaching Out</h2>
      <p style="margin:14px auto 0; max-width:460px; font-size:15.5px; line-height:1.75; color:var(--ink-72)">Your admission enquiry has been submitted successfully.</p>
      <p class="adm-confirm__ref">Enquiry Reference: <b>[REFERENCE ID]</b></p>
      <p style="margin:16px auto 0; font-size:12.5px; color:var(--ink-45); max-width:420px">The reference is issued by the school's system when the enquiry is received — this prototype does not generate one.</p>
      <div class="adm-success__actions">
        <a class="btn btn--primary btn--lg" href="{r}index.html">Return to Home</a>
        <a class="btn btn--secondary btn--lg" href="{r}about/index.html">Explore the School</a>
      </div>
    </div>
  </div>
</section>
"""

# =============================================================
# PAGE REGISTRY
# =============================================================
ADM_PAGES = [
    dict(route="admissions/index.html", depth=1, section="admissions", is_index=True, mega_current=None,
         title="Admissions | Holy Cross Girls School, New Delhi",
         desc="Admissions at Holy Cross Girls School, New Delhi — the process, eligibility, documents, dates, fees and FAQs, published as the school confirms them.",
         hero_html=LANDING_HERO, crumb=None, body=ADM_LANDING, scripts="admissions"),

    dict(route="admissions/process.html", depth=1, section="admissions", is_index=False, mega_current="process.html",
         title="Admission Process | Holy Cross Girls School, New Delhi",
         desc="The admission process at Holy Cross Girls School, New Delhi — a six-step framework from enquiry to confirmation, published as the school confirms it.",
         kicker="Admission Process", lines=["From First Enquiry", "to Confirmed Place"],
         lede="Placeholder — one line introducing the school's admission journey.",
         photo=False, crumb=[("Home", "index.html"), ("Admissions", "admissions/index.html"), ("Process", None)],
         body=ADM_PROCESS, scripts="admissions"),

    dict(route="admissions/eligibility.html", depth=1, section="admissions", is_index=False, mega_current="eligibility.html",
         title="Eligibility & Class-wise Admission | Holy Cross Girls School, New Delhi",
         desc="Eligibility and class-wise admission at Holy Cross Girls School, New Delhi — criteria and availability published only as the school confirms them.",
         kicker="Eligibility", lines=["Eligibility &", "Class-wise Admission"],
         lede="Placeholder — one line on how eligibility is determined.",
         photo=False, crumb=[("Home", "index.html"), ("Admissions", "admissions/index.html"), ("Eligibility", None)],
         body=ADM_ELIGIBILITY, scripts="admissions"),

    dict(route="admissions/documents.html", depth=1, section="admissions", is_index=False, mega_current=None,
         title="Required Documents | Holy Cross Girls School, New Delhi",
         desc="The admission document checklist for Holy Cross Girls School, New Delhi — a ready framework, published from the school's confirmed requirements.",
         kicker="Required Documents", lines=["The Document", "Checklist"],
         lede="Placeholder — one line on preparing documents with confidence.",
         photo=False, crumb=[("Home", "index.html"), ("Admissions", "admissions/index.html"), ("Required Documents", None)],
         body=ADM_DOCUMENTS_PAGE, scripts="admissions"),

    dict(route="admissions/dates.html", depth=1, section="admissions", is_index=False, mega_current=None,
         title="Important Dates | Holy Cross Girls School, New Delhi",
         desc="Important admission dates for Holy Cross Girls School, New Delhi — published here the moment the school announces its schedule. No dates are assumed.",
         kicker="Important Dates", lines=["The Admission", "Calendar"],
         lede="Dates appear here exactly as the school publishes them — never earlier.",
         photo=False, crumb=[("Home", "index.html"), ("Admissions", "admissions/index.html"), ("Important Dates", None)],
         body=ADM_DATES_PAGE, scripts="admissions"),

    dict(route="admissions/fees.html", depth=1, section="admissions", is_index=False, mega_current="fees.html",
         title="Fee Structure | Holy Cross Girls School, New Delhi",
         desc="The fee structure of Holy Cross Girls School, New Delhi — an official schedule framework. No amounts are shown until the school publishes them.",
         kicker="Fee Structure", lines=["Fees, Clearly", "Explained"],
         lede="The official schedule appears here when the school publishes it.",
         photo=False, crumb=[("Home", "index.html"), ("Admissions", "admissions/index.html"), ("Fee Structure", None)],
         body=ADM_FEES_PAGE, scripts="admissions"),

    dict(route="admissions/faqs.html", depth=1, section="admissions", is_index=False, mega_current="faqs.html",
         title="Admission FAQs | Holy Cross Girls School, New Delhi",
         desc="Answers to the questions families ask most about admission at Holy Cross Girls School, New Delhi — published as the school confirms each answer.",
         kicker="Admission FAQs", lines=["Questions,", "Answered"],
         lede="Real parent questions — answers publish as the school confirms them.",
         photo=False, crumb=[("Home", "index.html"), ("Admissions", "admissions/index.html"), ("FAQs", None)],
         body=ADM_FAQS_PAGE, scripts="admissions"),

    dict(route="admissions/enquiry.html", depth=1, section="admissions", is_index=False, mega_current=None,
         title="Admission Enquiry | Holy Cross Girls School, New Delhi",
         desc="Submit an admission enquiry to Holy Cross Girls School, New Delhi — the admissions team will respond using your preferred contact method.",
         kicker="Admission Enquiry", lines=["Let's Start", "the Conversation"],
         lede="A short form, a personal reply — no commitment required.",
         photo=False, crumb=[("Home", "index.html"), ("Admissions", "admissions/index.html"), ("Enquiry", None)],
         body=ADM_ENQUIRY, scripts="admissions"),

    dict(route="admissions/thank-you.html", depth=1, section="admissions", is_index=False, mega_current=None,
         title="Thank You | Holy Cross Girls School, New Delhi",
         desc="Your admission enquiry has been received by Holy Cross Girls School, New Delhi.",
         kicker="Admission Enquiry", lines=["Thank You for", "Reaching Out"],
         lede=None,
         photo=False, crumb=[("Home", "index.html"), ("Admissions", "admissions/index.html"), ("Thank You", None)],
         body=ADM_THANKYOU, scripts="admissions",
         extra_head='<meta name="robots" content="noindex">'),
]
