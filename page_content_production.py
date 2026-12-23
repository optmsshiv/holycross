# ==============================================================
# HOLY CROSS GIRLS SCHOOL - STAGE 6/7: PRODUCTION PAGES
# CBSE Public Disclosure | Contact | Policies & Site Map
# --------------------------------------------------------------
# FACT RULE: no address, phone, email, principal name, affiliation
# number, school code or policy text is invented. Every
# institutional value is a bracketed placeholder for the school.
# ==============================================================
from page_content import sec_head, cta_band, editable_note
from page_content_updates import doc_row, UPD_DOCS_GROUPS, ALT

OFFICIAL_NOTE = ("This page carries official disclosures and documents exactly as "
                 "supplied by the school. Nothing is drafted, estimated or inferred.")

# -------------------------------------------------------------
# DISCLOSURE FACTORIES (reuses the responsive .fee-table pattern)
# -------------------------------------------------------------
def info_table(caption, rows):
    """rows: list of (item, value). value rendered verbatim."""
    h = '<div class="table-scroll">\n<table class="fee-table fee-table--info">\n'
    if caption:
        h += "<caption>%s</caption>\n" % caption
    h += "  <thead><tr><th scope=\"col\">Item</th><th scope=\"col\">Information</th></tr></thead>\n  <tbody>\n"
    for item, val in rows:
        h += ('    <tr><td data-label="Item">%s</td><td data-label="Information">%s</td></tr>\n' % (item, val))
    h += "  </tbody>\n</table>\n</div>"
    return h

def _dsc_fig():
    return ('<figure class="un-detail__figure">\n'
            '  <img src="{r}assets/images/mosaic-building.svg" alt="' + ALT + '" width="1200" height="675">\n'
            '  <figcaption class="un-detail__figcap">[Campus photograph — placeholder pending a verified school photograph]</figcaption>\n'
            '</figure>')

# -------------------------------------------------------------
# 1. CBSE MANDATORY PUBLIC DISCLOSURE
# -------------------------------------------------------------
def _disclosure_body():
    h = '<!-- CBSE DISCLOSURE -->\n'
    h += '<section class="hp-section un-section" id="disclosure">\n  <div class="container">\n'
    h += '    <div class="un-detail" style="max-width:1080px">\n'
    h += ('      <div class="un-head__note" style="max-width:none"><svg aria-hidden="true"><use href="#i-shield"/></svg>'
          '<span><strong>Official record.</strong> ' + OFFICIAL_NOTE + ' Items marked in brackets await the '
          'school&#39;s verified details and are published unchanged the moment they are supplied.</span></div>\n')
    # Part A - general information
    h += sec_head("Part A", "General Information", lede=None, split=True,
                  note='<span class="tag-sample">Affiliation and code are never estimated</span>')
    h += info_table("School particulars as required by the board", [
        ("School Name", "Holy Cross Girls School, New Delhi"),
        ("Affiliation Number", "[PLACEHOLDER — VERIFY with the school]"),
        ("School Code", "[To be supplied by the school]"),
        ("Address", "[School address — to be supplied and verified]"),
        ("Principal", "[Principal&#39;s name — to be supplied]"),
        ("Year of Establishment", "[To be supplied by the school]"),
        ("School Category", "Senior Secondary [PLACEHOLDER — VERIFY]"),
        ("Board", "CBSE"),
    ])
    # Part B - documents
    h += '    <div style="margin-top:var(--sp-8)">\n'
    h += sec_head("Part B", "Documents &amp; Information", lede=None, split=True,
                  note='<span class="tag-sample">Documents publish to the library as supplied</span>')
    h += ('      <p class="un-head__note" style="max-width:none;margin-bottom:var(--sp-4)">'
          '<svg aria-hidden="true"><use href="#i-info"/></svg>Disclosure documents are collected in the '
          'document library and become downloadable exactly when the school supplies them.</p>\n')
    docs = [d for c, ds in UPD_DOCS_GROUPS if c in ("CBSE", "Policies", "School Information") for d in ds]
    h += '      <div class="un-dl-list">\n'
    for d in docs:
        h += "        " + doc_row(d) + "\n"
    h += '      </div>\n'
    # Part C - results & staff
    h += '    <div style="margin-top:var(--sp-8)">\n'
    h += sec_head("Part C", "Results, Infrastructure &amp; Staff", lede=None, split=True,
                  note='<span class="tag-sample">No statistics are invented or estimated</span>')
    h += info_table("Academic result disclosure", [
        ("Board Result [Year]", "[To be published when the school supplies verified results]"),
        ("Result Summary", "[Pass percentage and statistics — supplied by the school]"),
    ])
    h += '        <div style="height:var(--sp-5)"></div>\n'
    h += info_table("Infrastructure & staff disclosure", [
        ("Infrastructure Details", "[See the campus overview — verified particulars to be published]"),
        ("Teaching Staff", "[Number and qualifications — to be supplied by the school]"),
        ("Library & Laboratories", "[Details — to be supplied by the school]"),
    ])
    h += '        ' + editable_note() + '\n'
    h += '      </div>\n    </div>\n  </div>\n</section>\n'
    h += cta_band("Document Requests",
                  "Disclosure documents and certificates are issued by the school office on request.",
                  [("Documents & Downloads", "{r}downloads/index.html", "btn--primary"),
                   ("Contact the School", "{r}contact/index.html", "btn--ghost-light")])
    return h

# -------------------------------------------------------------
# 2. CONTACT
# -------------------------------------------------------------
def _cfield(fid, label, type_, required, autocomplete, ph="", msg=""):
    star = ' <span class="req">*</span>' if required else ""
    req = " required" if required else ""
    ac = ' autocomplete="%s"' % autocomplete if autocomplete else ""
    pha = ' placeholder="%s"' % ph if ph else ""
    return ('      <div class="field">\n'
            '        <label class="label" for="%s">%s%s</label>\n'
            '        <input class="control" type="%s" id="%s" name="%s"%s%s%s>\n'
            '        <p class="msg msg--error" id="err-%s" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>%s</span></p>\n'
            '      </div>\n' % (fid, label, star, type_, fid, fid, ac, req, pha, fid, msg))

def _contact_body():
    h = '<!-- CONTACT -->\n'
    h += '<section class="hp-section un-section" id="visit">\n  <div class="container">\n'
    h += sec_head("Reach Us", "Contact the School", lede=None, split=True,
                  note='<span class="tag-sample">Contact details publish when the school verifies them</span>')
    h += '    <div class="adm-enquiry__grid" style="display:grid;grid-template-columns:5fr 7fr;gap:var(--sp-7);align-items:start">\n'
    # left: contact card + map placeholder
    h += ('      <div class="card" style="padding:var(--sp-6)">\n'
          '        <h2 style="font-family:var(--font-display);font-size:24px;color:var(--clr-teal);margin:0 0 14px;font-weight:600">School Office</h2>\n'
          '        <dl class="un-detail__facts" style="grid-template-columns:1fr">\n'
          '          <div><dt>Phone</dt><dd>[Phone Number — to be supplied and verified]</dd></div>\n'
          '          <div><dt>Email</dt><dd>[Email Address — to be supplied and verified]</dd></div>\n'
          '          <div><dt>Office Hours</dt><dd>[Office Hours — to be confirmed by the school]</dd></div>\n'
          '          <div><dt>Address</dt><dd>[School Address — to be supplied and verified], New Delhi</dd></div>\n'
          '        </dl>\n'
          '        <p class="un-head__note" style="max-width:none"><svg aria-hidden="true"><use href="#i-info"/></svg>'
          'Contact details appear here exactly as the school publishes them — never estimated.</p>\n'
          '      </div>\n')
    h += ('      <figure class="un-detail__figure" id="map" style="margin:0">\n'
          '        <img src="{r}assets/images/map.svg" alt="[Map placeholder — the school&#39;s location map appears here once the address is verified]" width="800" height="520">\n'
          '        <figcaption class="un-detail__figcap">Location map — published with the school&#39;s verified address.</figcaption>\n'
          '      </figure>\n')
    h += '    </div>\n'
    # admissions contact strip
    h += ('    <div class="adm-cta" style="margin-top:var(--sp-7);display:flex;flex-wrap:wrap;gap:var(--sp-5);align-items:center;justify-content:space-between;border:1px solid var(--clr-border);background:var(--clr-white);padding:var(--sp-5) var(--sp-6)">\n'
          '      <div><span class="eyebrow">Admissions</span>\n'
          '      <h2 style="font-family:var(--font-display);font-size:22px;color:var(--clr-teal);margin:6px 0 0;font-weight:600">Thinking about admission?</h2></div>\n'
          '      <div style="display:flex;gap:12px;flex-wrap:wrap">\n'
          '        <a class="btn btn--primary" href="{r}admissions/enquiry.html">Admission Enquiry <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>\n'
          '        <a class="btn btn--secondary" href="{r}admissions/index.html">Admissions Overview</a>\n'
          '      </div>\n    </div>\n')
    h += '  </div>\n</section>\n'
    # form
    h += '<section class="hp-section un-section un-section--mist" id="form">\n  <div class="container">\n'
    h += '    <div class="adm-enquiry__grid" style="display:grid;grid-template-columns:5fr 7fr;gap:var(--sp-7);align-items:start">\n'
    h += ('      <div>\n'
          '        <span class="eyebrow eyebrow--rule">Write To Us</span>\n'
          '        <h2 style="font-family:var(--font-display);font-size:clamp(26px,2.6vw,34px);color:var(--clr-teal);margin:14px 0 12px;font-weight:600">Send a Message</h2>\n'
          '        <p style="color:var(--clr-text-muted);line-height:1.65">For general questions about the school, write to the office using this form. Admission enquiries have a dedicated form so the admissions team can respond faster.</p>\n'
          '        <p class="un-head__note" style="max-width:none"><svg aria-hidden="true"><use href="#i-info"/></svg>'
          'This form collects only the details needed to reply. Nothing is submitted to a server in this prototype — the connection point is prepared for the school&#39;s secure backend.</p>\n'
          '      </div>\n')
    h += ('      <div class="card" style="padding:var(--sp-6)">\n'
          '        <form id="contactForm" action="{r}contact/index.html" method="get" novalidate>\n')
    h += '          <div class="form-row">\n'
    h += _cfield("cName", "Full Name", "text", True, "name", msg="Please enter your full name.")
    h += _cfield("cEmail", "Email Address", "email", True, "email", msg="Please enter a valid email address.")
    h += '          </div>\n          <div class="form-row">\n'
    h += _cfield("cPhone", "Phone (optional)", "tel", False, "tel", msg="Please enter a valid phone number.")
    h += ('      <div class="field">\n'
          '        <label class="label" for="cSubject">Subject <span class="req">*</span></label>\n'
          '        <select class="control control--select" id="cSubject" name="subject" required>\n'
          '          <option value="">Select a subject…</option>\n'
          '          <option>General Question</option>\n'
          '          <option>Documents &amp; Certificates</option>\n'
          '          <option>Website Feedback</option>\n'
          '          <option>Other</option>\n'
          '        </select>\n'
          '        <p class="msg msg--error" id="err-cSubject" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please choose a subject.</span></p>\n'
          '      </div>\n')
    h += '          </div>\n'
    h += ('      <div class="field">\n'
          '        <label class="label" for="cMessage">Message <span class="req">*</span></label>\n'
          '        <textarea class="control" id="cMessage" name="message" rows="5" required></textarea>\n'
          '        <p class="msg msg--error" id="err-cMessage" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please write your message (at least 10 characters).</span></p>\n'
          '      </div>\n')
    h += ('      <div class="field field--choice">\n'
          '        <label class="choice"><input type="checkbox" id="cConsent" name="consent" required>'
          '<span>I agree to be contacted regarding this message.</span></label>\n'
          '        <p class="msg msg--error" id="err-cConsent" hidden><svg aria-hidden="true"><use href="#i-info"/></svg><span>Please agree to be contacted so we can respond.</span></p>\n'
          '      </div>\n')
    h += ('        <div class="msg msg--error" id="contactSummary" hidden role="alert">Please review the highlighted fields above.</div>\n')
    h += ('        <button class="btn btn--primary" type="submit" id="contactSubmit"><span class="btn__label-text">Send Message</span>'
          '<svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></button>\n        </form>\n')
    h += ('        <div class="form-success" id="contactSuccess" hidden>\n'
          '          <span class="form-success__mark"><svg viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24" fill="none"/><path d="M15 27l7.5 7.5L37 20" fill="none"/></svg></span>\n'
          '          <h2>Message Sent</h2>\n'
          '          <p>Thank you for writing to Holy Cross Girls School. The school office will respond using the details you provided.</p>\n'
          '          <div style="display:flex;gap:12px;flex-wrap:wrap;justify-content:center">\n'
          '            <button class="btn btn--secondary btn--sm" id="resetContact" type="button">Send Another Message</button>\n'
          '          </div>\n'
          '        </div>\n'
          '        <div class="msg msg--error" id="contactFailure" hidden role="alert"><span id="failureText">The message could not be sent. Please try again.</span> '
          '<button class="btn btn--secondary btn--sm" id="retryContact" type="button">Try Again</button></div>\n'
          '      </div>\n')
    h += '    </div>\n  </div>\n</section>'
    return h

# -------------------------------------------------------------
# 3. POLICIES & SITE MAP
# -------------------------------------------------------------
def _policy_block(anchor, title, kind):
    return ('    <div class="prose" id="%s" style="background:var(--clr-white);border:1px solid var(--clr-border);padding:var(--sp-6)">\n'
            '      <h2 style="margin-top:0">%s</h2>\n'
            '      <p><em>[%s — the school&#39;s approved policy text publishes here verbatim.]</em></p>\n'
            '      <p>[Scope: what the policy covers, whom it applies to, and how questions or grievances are raised — supplied by the school.]</p>\n'
            '    </div>\n' % (anchor, title, kind))

def _policies_body():
    import page_content as PC
    import page_content_admissions as PCA
    import page_content_updates as PUA
    h = '<!-- POLICIES & SITE MAP -->\n'
    h += '<section class="hp-section un-section" id="legal">\n  <div class="container un-detail" style="max-width:1080px">\n'
    h += ('    <div class="un-head__note" style="max-width:none"><svg aria-hidden="true"><use href="#i-shield"/></svg>'
          '<span><strong>Official text.</strong> Policy documents publish exactly as approved by the school — '
          'nothing is drafted on the school&#39;s behalf.</span></div>\n')
    h += '    <div style="height:var(--sp-5)"></div>\n'
    h += _policy_block("privacy", "Privacy Policy", "Privacy Policy text")
    h += '    <div style="height:var(--sp-5)"></div>\n'
    h += _policy_block("terms", "Terms of Use", "Terms of Use text")
    h += '    <div style="height:var(--sp-6)"></div>\n'
    h += '    <div id="sitemap" style="background:var(--clr-white);border:1px solid var(--clr-border);padding:var(--sp-6)">\n'
    h += '      <h2 style="margin-top:0">Site Map</h2>\n'
    byroute = {pg["route"]: pg for pg in PC.PAGES + PCA.ADM_PAGES + PUA.PAGES}
    # Stage 6/7 pages are registered after this body builds - inline their entries
    byroute["admissions/disclosure.html"] = {"route": "admissions/disclosure.html",
                                             "title": "CBSE Mandatory Public Disclosure | x"}
    byroute["contact/index.html"] = {"route": "contact/index.html", "title": "Contact | x"}
    curated = [
        ("About", ["about/index.html", "about/vision-mission.html", "about/history.html",
                   "about/infrastructure.html", "about/principal.html"]),
        ("Academics", ["academics/index.html", "academics/cbse-curriculum.html",
                       "academics/senior-secondary.html", "academics/departments.html",
                       "academics/faculty.html"]),
        ("Admissions", ["admissions/index.html", "admissions/process.html", "admissions/eligibility.html",
                        "admissions/documents.html", "admissions/dates.html", "admissions/fees.html",
                        "admissions/faqs.html", "admissions/enquiry.html", "admissions/disclosure.html"]),
        ("News &amp; Updates", ["news/index.html", "events/index.html", "notices/index.html",
                                "circulars/index.html", "achievements/index.html"]),
        ("Gallery", ["gallery/index.html"]),
        ("Documents &amp; Contact", ["downloads/index.html", "contact/index.html"]),
    ]
    groups = [(label, [byroute[r] for r in routes if r in byroute]) for label, routes in curated]
    depth = 0  # this page sits at depth 1 -> prefix below
    for label, pages in groups:
        h += '      <div style="margin:0 0 var(--sp-4)">\n        <h3 style="font-size:13px;letter-spacing:.14em;text-transform:uppercase;color:var(--clr-text-muted);margin:0 0 10px;font-family:var(--font-body)">' + label + '</h3>\n'
        h += '        <ul style="list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:8px var(--sp-5)">\n'
        seen = set()
        for p in pages:
            href = "../" + p["route"] if "/" in p["route"] else p["route"]
            title = p["title"].split("|")[0].strip()
            if title in seen:
                continue
            seen.add(title)
            h += '          <li><a href="%s" style="color:var(--clr-teal);text-decoration:none;border-bottom:1px solid var(--clr-border)">%s</a></li>\n' % (href, title)
        h += '        </ul>\n      </div>\n'
    h += '    </div>\n  </div>\n</section>\n'
    h += cta_band("Questions About This Site?",
                  "For corrections, document requests or policy questions, write to the school office.",
                  [("Contact the School", "{r}contact/index.html", "btn--primary")])
    return h

# ==============================================================
# REGISTRY (Stage 6/7) - 3 pages
# ==============================================================
PAGES = [
    dict(route="admissions/disclosure.html", depth=1, section="admissions", is_index=False,
         scripts="none", mega_current="admissions/documents.html",
         kicker="CBSE",
         title="CBSE Mandatory Public Disclosure | Holy Cross Girls School New Delhi",
         desc="The school's CBSE mandatory public disclosure — official particulars and documents published exactly as supplied.",
         crumb=[("Home", "index.html"), ("Admissions", "admissions/index.html"), ("Mandatory Public Disclosure", None)],
         lines=["Mandatory Public", "Disclosure"],
         lede=None,
         body=_disclosure_body()),
    dict(route="contact/index.html", depth=1, section="contact", is_index=True,
         scripts="contact", mega_current=None,
         kicker="Contact",
         title="Contact | Holy Cross Girls School New Delhi",
         desc="Contact the Holy Cross Girls School office — phone, email, address, office hours and a general message form, published as the school verifies them.",
         crumb=[("Home", "index.html"), ("Contact", None)],
         lines=["Contact the", "School"],
         lede="The school office welcomes questions from parents, guardians and well-wishers.",
         body=_contact_body()),
    dict(route="policies/index.html", depth=1, section="policies", is_index=True,
         scripts="none", mega_current=None,
         kicker="School Policies",
         title="Policies & Site Map | Holy Cross Girls School New Delhi",
         desc="School policies — privacy, terms of use — and a complete site map, published as approved by the school.",
         crumb=[("Home", "index.html"), ("Policies &amp; Site Map", None)],
         lines=["Policies &", "Site Map"],
         lede="Official policy text and a guide to every public page on this website.",
         body=_policies_body()),
]