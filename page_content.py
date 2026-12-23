# =============================================================
# Stage 3 content — single source of truth for:
#   - every internal page body
#   - the static fallback markup (identical to JS-rendered output)
#   - assets/js/data/inner-data.js (mock data layer)
# {r} tokens are replaced with the page's root prefix at build time.
# Content rule: NO invented facts — placeholders everywhere the
# school has not supplied verified information.
# =============================================================

SITE = "Holy Cross Girls School"
DOMAIN = "https://www.holycrossgirls.example"

# -------------------------------------------------------------
# DATA (mirrored into inner-data.js and static fallbacks)
# -------------------------------------------------------------
DEPT_DATA = [
    ("english",             "English",               "This department's description is an editable placeholder — replace it with the school's own summary of the department's focus, classrooms and approach."),
    ("mathematics",         "Mathematics",           "This department's description is an editable placeholder — replace it with the school's own summary of the department's focus, classrooms and approach."),
    ("science",             "Science",               "This department's description is an editable placeholder — replace it with the school's own summary of the department's focus, classrooms and approach."),
    ("social-science",      "Social Science",        "This department's description is an editable placeholder — replace it with the school's own summary of the department's focus, classrooms and approach."),
    ("computer-technology", "Computer / Technology", "This department's description is an editable placeholder — replace it with the school's own summary of the department's focus, classrooms and approach."),
    ("languages",           "Languages",             "This department's description is an editable placeholder — replace it with the school's own summary of the department's focus, classrooms and approach."),
    ("physical-education",  "Physical Education",    "This department's description is an editable placeholder — replace it with the school's own summary of the department's focus, classrooms and approach."),
    ("arts-activities",     "Arts / Activities",     "This department's description is an editable placeholder — replace it with the school's own summary of the department's focus, classrooms and approach."),
]
DEPT_DESC = "Placeholder — a short description of the department written by the school: its purpose within the curriculum, how classes are taught and what students gain from it."
DEPT_HEAD = "[Head / Coordinator]"

FACULTY_DATA = [
    ("f-01", "English",               "Head of Department"),
    ("f-02", "Mathematics",           "Senior Teacher"),
    ("f-03", "Science",               "Teacher"),
    ("f-04", "Social Science",        "Teacher"),
    ("f-05", "Computer / Technology", "Head of Department"),
    ("f-06", "Languages",             "Senior Teacher"),
    ("f-07", "Physical Education",    "Activity Coach"),
    ("f-08", "Arts / Activities",     "Teacher"),
    ("f-09", "English",               "Teacher"),
    ("f-10", "Science",               "Senior Teacher"),
    ("f-11", "Mathematics",           "Teacher"),
    ("f-12", "Languages",             "[Designation]"),
]
FACULTY_DESIGNATIONS = ["[Designation]", "Principal", "Vice Principal", "Head of Department", "Senior Teacher", "Teacher", "Activity Coach"]

DOCUMENTS = [
    ("[Document Title — e.g. Curriculum Overview]",   "PDF · to be published"),
    ("[Document Title — e.g. Assessment Framework]",  "PDF · to be published"),
    ("[Document Title — e.g. Academic Calendar]",     "PDF · to be published"),
    ("[Document Title — e.g. Book List / Materials]", "PDF · to be published"),
]

# -------------------------------------------------------------
# SHARED SNIPPETS
# -------------------------------------------------------------

def editable_note(text="Editable content — to be confirmed and supplied by the school."):
    return ('<p class="editable-note"><svg aria-hidden="true"><use href="#i-info"/></svg>' + text + "</p>")


def sec_head(eyebrow, title, lede=None, note=None, split=False, reveal_i=0):
    cls = "sec-head sec-head--split" if split else "sec-head"
    h = '<header class="' + cls + '" data-reveal>\n'
    if split:
        h += '  <div>\n'
    h += '  <div class="eyebrow eyebrow--rule">' + eyebrow + "</div>\n"
    h += "  <h2>" + title + "</h2>\n"
    if lede:
        h += '  <p class="sec-head__lede">' + lede + "</p>\n"
    if split:
        h += "  </div>\n"
        if note:
            h += '  <p class="head-note" data-reveal style="--reveal-i:1">' + note + "</p>\n"
    elif note:
        h += '  <p class="head-note" style="margin-top:16px">' + note + "</p>\n"
    h += "</header>"
    return h


def cta_band(heading, text, actions, note=None):
    """Full-width teal CTA — same band as the homepage admissions section."""
    h = '<section class="admissions-band admissions-band--page">\n  <svg class="crest" aria-hidden="true"><use href="#crest"/></svg>\n  <div class="container">\n    <div class="admissions__inner">\n'
    h += '      <span class="eyebrow" data-reveal>Holy Cross Girls School</span>\n'
    h += "      <h2 data-reveal style=\"--reveal-i:1\">" + heading + "</h2>\n"
    h += '      <p data-reveal style="--reveal-i:2">' + text + "</p>\n"
    h += '      <div class="admissions__actions" data-reveal style="--reveal-i:3">\n'
    for label, href, style in actions:
        arrow = ' <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg>' if "ghost" in style or "inverse" in style else ""
        h += '        <a class="btn ' + style + '" href="' + href + '">' + label + arrow + "</a>\n"
    h += "      </div>\n"
    if note:
        h += '      <p class="admissions__note" data-reveal style="--reveal-i:4">' + note + "</p>\n"
    h += "    </div>\n  </div>\n</section>"
    return h


def facility_card(img, w, hgt, title, alt):
    return ('<article class="card">\n'
            '  <figure class="media media-zoom" style="aspect-ratio:3/2;margin:0">\n'
            '    <img src="{r}assets/images/' + img + '" alt="' + alt + '" loading="lazy" width="' + str(w) + '" height="' + str(hgt) + '">\n'
            "  </figure>\n"
            '  <div class="card__body">\n'
            '    <span class="card__cat">[Facility]</span>\n'
            '    <h3 class="card__title">' + title + "</h3>\n"
            '    <p class="card__excerpt">[Description placeholder — supplied and verified by the school before publication.]</p>\n'
            "  </div>\n"
            "</article>")


def faculty_card_static(f):
    fid, dept, desig = f
    prof = "{r}academics/faculty/profile.html?id=" + fid
    return ('<article class="card card--faculty">\n'
            '  <a class="card__media media-zoom" href="' + prof + '" aria-label="Profile: [Faculty Name]">\n'
            '    <img src="{r}assets/images/portrait.svg" alt="Placeholder portrait photograph of a faculty member" loading="lazy" width="900" height="1200">\n'
            "  </a>\n"
            '  <div class="card__body">\n'
            '    <h3 class="card__title"><a href="' + prof + '" style="color:inherit">[Faculty Name]</a></h3>\n'
            '    <div class="faculty-role">' + desig + "</div>\n"
            '    <div class="faculty-dept">' + dept + " · [Qualification]</div>\n"
            '    <div class="faculty-line" aria-hidden="true"></div>\n'
            '    <a class="card__more" href="' + prof + '">View profile <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>\n'
            "  </div>\n"
            "</article>")


def dept_card_static(i, slug, name):
    return ('<article class="card card--dept">\n'
            '  <span class="dept-index" aria-hidden="true">' + str(i + 1).zfill(2) + "</span>\n"
            '  <div class="card__body">\n'
            '    <span class="card__cat">Department</span>\n'
            '    <h3 class="card__title">' + name + "</h3>\n"
            '    <p class="card__excerpt">[Short department description — editable placeholder describing the department\'s focus and approach.]</p>\n'
            '    <div class="dept-head"><svg aria-hidden="true"><use href="#i-users"/></svg><span>Head / Coordinator — <b>[Head / Coordinator]</b></span></div>\n'
            '    <a class="card__more" href="{r}academics/departments/' + slug + '.html">Explore department <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>\n'
            "  </div>\n"
            "</article>")


def doc_card_static(title, meta):
    return ('<article class="card card--doc">\n'
            '  <span class="doc-icon"><svg aria-hidden="true"><use href="#i-file"/></svg></span>\n'
            "  <div>\n"
            '    <h3 class="card__title">' + title + "</h3>\n"
            '    <div class="doc-meta"><span class="file-chip">PDF</span><span>' + meta + "</span></div>\n"
            "  </div>\n"
            '  <span class="doc-action"><button class="btn btn--secondary btn--sm btn--disabled" aria-disabled="true" type="button">Download <svg aria-hidden="true"><use href="#i-download"/></svg></button></span>\n'
            "</article>")


# =============================================================
# PAGE BODIES
# =============================================================

ABOUT_INDEX = """
<!-- WHO WE ARE -->
<section class="hp-section page-intro" id="who-we-are">
  <div class="container">
    <div class="split">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Who We Are</div>
        <h2 data-reveal style="--reveal-i:1">A Senior Secondary School<br>Where Girls Come First</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder introduction — the school's own description of who it is goes here. Holy Cross Girls School, New Delhi, is a CBSE-affiliated senior secondary (10+2) school for girls. This copy is deliberately unverified until the school supplies its approved text.</p>
        <p class="sec-head__lede" data-reveal style="--reveal-i:3; margin-top:14px">A second short paragraph can carry the school's ethos in its own words — what families can expect from the community, the classroom and the care around every student.</p>
        <div class="split__actions" data-reveal style="--reveal-i:4">
          <a class="btn btn--primary" href="{r}about/principal.html">Principal's Message <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
          <a class="btn btn--text" href="{r}about/infrastructure.html"><span class="btn__label">Explore our campus</span> <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <div class="intro__media" data-reveal="image">
          <figure class="media" style="aspect-ratio:4/3;margin:0">
            <img src="{r}assets/images/intro-school.svg" alt="Placeholder for a Holy Cross Girls School building photograph" loading="lazy" width="1400" height="1050">
          </figure>
          <div class="intro__badge">
            <svg class="crest" aria-hidden="true"><use href="#crest"/></svg>
            <span><b>CBSE · 10+2</b><span>Senior Secondary · Girls</span></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- SCHOOL PHILOSOPHY -->
<section class="hp-section hp-section--mist" id="philosophy">
  <div class="container">
    {sec_philosophy}
    <div class="quote-sec" data-reveal style="margin-top:34px">
      <span class="quote-sec__mark" aria-hidden="true">&ldquo;</span>
      <blockquote>[School philosophy statement — one or two sentences in the school's own words, supplied and approved before publication.]</blockquote>
      <cite>The School Philosophy — Placeholder</cite>
    </div>
    <div class="prose" style="margin:34px auto 0" data-reveal>
      <p>Supporting paragraph placeholder — how the philosophy becomes daily practice: the tone of the classroom, the expectations set for students, and the way teachers and parents work together. This text is replaced with the school's approved description of its educational philosophy.</p>
    </div>
  </div>
</section>

<!-- HOW WE LEARN — EDUCATIONAL APPROACH -->
<section class="hp-section" id="how-we-learn">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>How We Learn</div>
        <h2 data-reveal style="--reveal-i:1">An Educational Approach<br>Built for Understanding</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — the school's description of its teaching and learning approach: how lessons are planned, how understanding is checked, and how students are encouraged to ask, try and improve.</p>
        <ul class="check-list" data-reveal style="--reveal-i:3">
          <li>[Approach point 1 — editable placeholder, e.g. concept-first teaching]</li>
          <li>[Approach point 2 — editable placeholder, e.g. regular, low-stress feedback]</li>
          <li>[Approach point 3 — editable placeholder, e.g. reading, speaking and writing across subjects]</li>
          <li>[Approach point 4 — editable placeholder, e.g. mentoring and parent partnership]</li>
        </ul>
        <div class="split__actions" data-reveal style="--reveal-i:4">
          <a class="btn btn--primary" href="{r}academics/">Explore Academics <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <figure class="media media-zoom" data-reveal="image" style="aspect-ratio:4/3;margin:0">
          <img src="{r}assets/images/life-main.svg" alt="Placeholder for a photograph of students in a classroom activity" loading="lazy" width="1400" height="1050">
          <figcaption>Teaching &amp; Learning — placeholder photograph</figcaption>
        </figure>
      </div>
    </div>
  </div>
</section>

<!-- WHAT WE VALUE -->
<section class="hp-section hp-section--mist" id="values">
  <div class="container">
    {sec_values}
    <div class="value-grid" data-reveal-group>
      <div class="value-card"><span class="value-card__num">01</span><h3>Integrity</h3><p>[Editable — one sentence on how integrity is understood and practised at school.]</p></div>
      <div class="value-card"><span class="value-card__num">02</span><h3>Respect</h3><p>[Editable — one sentence on respect for people, differences and the community.]</p></div>
      <div class="value-card"><span class="value-card__num">03</span><h3>Responsibility</h3><p>[Editable — one sentence on responsibility for one's own learning and actions.]</p></div>
      <div class="value-card"><span class="value-card__num">04</span><h3>Excellence</h3><p>[Editable — one sentence on doing one's best work, steadily and honestly.]</p></div>
      <div class="value-card"><span class="value-card__num">05</span><h3>Leadership</h3><p>[Editable — one sentence on the confidence to take initiative and serve others.]</p></div>
      <div class="value-card"><span class="value-card__num">06</span><h3>Compassion</h3><p>[Editable — one sentence on kindness and care within the school community.]</p></div>
    </div>
    {note_values}
    <div style="margin-top:26px" data-reveal>
      <a class="btn btn--text" href="{r}about/vision-mission.html"><span class="btn__label">Vision &amp; Mission</span> <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
    </div>
  </div>
</section>

<!-- LEARNING ENVIRONMENT -->
<section class="hp-section" id="environment">
  <div class="container">
    {sec_env}
    <div class="cards-grid" data-reveal-group>
      """ + facility_card("mosaic-classroom.svg", 900, 675, "Classrooms", "Placeholder for a Holy Cross classroom photograph") + "\n" + \
    facility_card("mosaic-library.svg", 900, 1125, "Library", "Placeholder for a Holy Cross library photograph") + "\n" + \
    facility_card("mosaic-sports.svg", 900, 675, "Sports Spaces", "Placeholder for a Holy Cross sports area photograph") + """
    </div>
    <div style="margin-top:24px" data-reveal>
      <a class="btn btn--secondary" href="{r}about/infrastructure.html">Explore Infrastructure <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
    </div>
  </div>
</section>

<!-- WHY HOLY CROSS -->
<section class="hp-section hp-section--mist" id="why">
  <div class="container">
    {sec_why}
    <div class="why-grid" data-reveal-group>
      <article class="why-feature">
        <svg class="why-feature__icon" aria-hidden="true"><use href="#i-grad"/></svg>
        <span class="eyebrow eyebrow--bare" style="color:var(--clr-gold)">Featured Pillar</span>
        <h3>Academic Excellence</h3>
        <p>Placeholder description — rigorous CBSE-aligned teaching that builds strong foundations, encourages inquiry and prepares students for board examinations and beyond.</p>
        <a class="card__more" href="{r}academics/">Explore academics <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
      </article>
      <div class="why-list">
        <div class="why-item">
          <span class="why-item__icon"><svg aria-hidden="true"><use href="#i-heart"/></svg></span>
          <div><h3>Character &amp; Values</h3><p>Placeholder — honesty, compassion and integrity woven into everyday school life.</p></div>
        </div>
        <div class="why-item">
          <span class="why-item__icon"><svg aria-hidden="true"><use href="#i-star"/></svg></span>
          <div><h3>Holistic Development</h3><p>Placeholder — academics, arts, sport and service given equal dignity.</p></div>
        </div>
        <div class="why-item">
          <span class="why-item__icon"><svg aria-hidden="true"><use href="#i-flag"/></svg></span>
          <div><h3>Leadership &amp; Confidence</h3><p>Placeholder — opportunities for every girl to lead, speak and take initiative.</p></div>
        </div>
        <div class="why-item">
          <span class="why-item__icon"><svg aria-hidden="true"><use href="#i-shield"/></svg></span>
          <div><h3>Safe &amp; Supportive Environment</h3><p>Placeholder — a secure, caring campus where students are known and supported.</p></div>
        </div>
        <div class="why-item">
          <span class="why-item__icon"><svg aria-hidden="true"><use href="#i-music"/></svg></span>
          <div><h3>Co-curricular Learning</h3><p>Placeholder — clubs, culture and competition that widen each student's world.</p></div>
        </div>
      </div>
    </div>
  </div>
</section>

""" + cta_band(
    "Begin Your Journey With Holy Cross",
    "Explore admissions, eligibility, important dates and the application process.",
    [("Explore Admissions", "{r}admissions/", "btn--inverse btn--lg"),
     ("Admission Enquiry", "{r}#contact", "btn--ghost-light btn--lg")],
    "Admission dates are announced here — placeholder") + "\n"

ABOUT_INDEX = (ABOUT_INDEX
    .replace("{sec_philosophy}", sec_head("School Philosophy", "Learning Anchored in Purpose", note="Statements below are placeholders until the school approves its philosophy text."))
    .replace("{sec_values}", sec_head("What We Value", "The Values We Grow By"))
    .replace("{sec_env}", sec_head("Learning Environment", "Spaces Where Girls Thrive", lede="Placeholder — a short description of the school's learning spaces, confirmed before publication.", split=True, note="Photography slots keep their aspect ratios — replace each image without layout change."))
    .replace("{sec_why}", sec_head("Why Choose Holy Cross", "What Families Can Expect", lede="Placeholder — the school's own reasons, in its own words. This block reuses the homepage pillars exactly as approved.", split=True, note="Mirror of the homepage \"Why Holy Cross\" section — kept visually identical on purpose.")))
ABOUT_INDEX = ABOUT_INDEX.replace("{note_values}", editable_note("Values are shown as editable placeholders — they are presented as official school values only after confirmation."))


PRINCIPAL = """
<!-- THE MESSAGE -->
<section class="hp-section page-intro" id="message">
  <div class="container">
    <div class="profile-head">
      <div class="profile-photo" data-reveal="image">
        <figure class="media" style="aspect-ratio:4/5;margin:0">
          <img id="profilePortrait" src="{r}assets/images/principal.svg" alt="Placeholder for the Principal's portrait photograph" loading="lazy" width="1200" height="1500">
        </figure>
      </div>
      <div class="profile-body">
        <div class="eyebrow eyebrow--rule" data-reveal>Message From the Principal</div>
        <div class="quote-sec" data-reveal style="--reveal-i:1; margin-top:18px">
          <span class="quote-sec__mark" aria-hidden="true">&ldquo;</span>
          <blockquote>[Official Principal Message — this space carries the Principal's message in her own words, supplied and approved by the school before publication.]</blockquote>
          <cite>[Principal Name] — Principal, Holy Cross Girls School</cite>
        </div>
        <div class="prose" data-reveal style="--reveal-i:2; margin-top:26px">
          <p>Supporting paragraph placeholder — a warm continuation of the message in the Principal's own voice: an invitation to families to visit, to ask questions and to experience the school's spirit first-hand. Replaced with the approved text when supplied.</p>
          <p>A second short paragraph can speak to parents directly — partnership, communication and the shared work of raising confident young women.</p>
        </div>
      </div>
    </div>

    <dl class="profile-facts" data-reveal style="margin-top:clamp(36px,5vw,56px)">
      <div>
        <dt>Name</dt>
        <dd>[Principal Name] — placeholder, supplied by the school</dd>
      </div>
      <div>
        <dt>Designation</dt>
        <dd>Principal</dd>
      </div>
      <div>
        <dt>Qualifications</dt>
        <dd>[Academic qualifications — placeholder]</dd>
      </div>
      <div>
        <dt>Experience</dt>
        <dd>[Years in education / previous roles — placeholder]</dd>
      </div>
    </dl>
  </div>
</section>

<!-- ABOUT THE PRINCIPAL -->
<section class="hp-section hp-section--mist" id="about-the-principal">
  <div class="container">
    <div class="split">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>About the Principal</div>
        <h2 data-reveal style="--reveal-i:1">A Short Profile</h2>
        <div class="prose" data-reveal style="--reveal-i:2; margin-top:14px">
          <p>[Biography placeholder — the Principal's journey in education, her beliefs about girls' education and her hopes for the school. Supplied by the school; nothing is invented here.]</p>
          <p>[Second paragraph placeholder — professional memberships, recognition or milestones, only as provided and verified.]</p>
        </div>
        {note_bio}
      </div>
      <div class="split__media">
        <div class="card" data-reveal="right" style="padding:26px 28px">
          <span class="card__cat">Meet the Principal</span>
          <h3 class="card__title" style="font-size:22px">Families Are Welcome to Visit</h3>
          <p class="card__excerpt">Placeholder — an invitation to meet the Principal during scheduled school visits, with appointment details supplied by the office.</p>
          <div class="split__actions" style="margin-top:18px">
            <a class="btn btn--primary" href="{r}#contact">Contact the School <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- VALUES QUOTE BAND -->
<section class="band band--teal">
  <div class="container">
    <div class="quote-sec" data-reveal>
      <span class="quote-sec__mark" aria-hidden="true">&ldquo;</span>
      <blockquote>[A second reflection placeholder — one line on teaching girls to think for themselves and lead with grace, in the Principal's words.]</blockquote>
      <cite>[Principal Name] — Principal</cite>
    </div>
  </div>
</section>

""" + cta_band(
    "Come and See the School",
    "Families considering Holy Cross are warmly invited to visit, ask questions and meet us.",
    [("Plan a Visit", "{r}#contact", "btn--inverse btn--lg"),
     ("About Our School", "{r}about/", "btn--ghost-light btn--lg")]) + "\n"

PRINCIPAL = PRINCIPAL.replace("{note_bio}", editable_note("Biography and photograph are placeholders until supplied by the school."))


VISION_MISSION = """
<!-- VISION -->
<section class="hp-section page-intro" id="vision">
  <div class="container">
    <div class="eyebrow eyebrow--rule" data-reveal>Vision</div>
    <p class="vm-statement" data-reveal style="--reveal-i:1; margin-top:20px">[Vision statement — <em>one aspirational sentence</em> in the school's own words, describing the young women Holy Cross hopes to shape. Editable placeholder until supplied and approved.]</p>
    <div class="prose" data-reveal style="--reveal-i:2; margin-top:24px">
      <p>Supporting paragraph placeholder — what the vision looks like in practice, day to day, in classrooms, corridors and on the sports field.</p>
    </div>
    {note_vm}
  </div>
</section>

<!-- MISSION -->
<section class="band band--teal" id="mission">
  <div class="container">
    <div class="eyebrow eyebrow--on-dark" data-reveal>Mission</div>
    <p class="vm-statement" data-reveal style="--reveal-i:1; margin-top:20px">[Mission statement — <em>the school's commitment</em> to its students and families: how teaching, character formation and care work together. Editable placeholder until supplied and approved.]</p>
    <ul class="check-list" data-reveal style="--reveal-i:2; margin-top:26px">
      <li style="color:var(--ivory-80)">[Mission commitment 1 — editable placeholder]</li>
      <li style="color:var(--ivory-80)">[Mission commitment 2 — editable placeholder]</li>
      <li style="color:var(--ivory-80)">[Mission commitment 3 — editable placeholder]</li>
    </ul>
  </div>
</section>

<!-- VALUES -->
<section class="hp-section hp-section--mist" id="values">
  <div class="container">
    {sec_values}
    <div class="value-grid" data-reveal-group>
      <div class="value-card"><span class="value-card__num">01</span><h3>Integrity</h3><p>[Editable — one sentence on how integrity is understood and practised at school.]</p></div>
      <div class="value-card"><span class="value-card__num">02</span><h3>Respect</h3><p>[Editable — one sentence on respect for people, differences and the community.]</p></div>
      <div class="value-card"><span class="value-card__num">03</span><h3>Responsibility</h3><p>[Editable — one sentence on responsibility for one's own learning and actions.]</p></div>
      <div class="value-card"><span class="value-card__num">04</span><h3>Excellence</h3><p>[Editable — one sentence on doing one's best work, steadily and honestly.]</p></div>
      <div class="value-card"><span class="value-card__num">05</span><h3>Leadership</h3><p>[Editable — one sentence on the confidence to take initiative and serve others.]</p></div>
      <div class="value-card"><span class="value-card__num">06</span><h3>Compassion</h3><p>[Editable — one sentence on kindness and care within the school community.]</p></div>
    </div>
    {note_values}
  </div>
</section>

<!-- HOW IT COMES TOGETHER -->
<section class="hp-section" id="together">
  <div class="container">
    {sec_flow}
    <div class="vm-flow" data-reveal-group>
      <div class="vm-step">
        <span class="vm-step__num">Step 01</span>
        <h3>Vision</h3>
        <p>The destination — the people our students become. [Editable placeholder.]</p>
      </div>
      <div class="vm-step">
        <span class="vm-step__num">Step 02</span>
        <h3>Mission</h3>
        <p>The daily work — teaching and care directed at that destination. [Editable placeholder.]</p>
      </div>
      <div class="vm-step">
        <span class="vm-step__num">Step 03</span>
        <h3>Values</h3>
        <p>The compass — integrity, respect, responsibility, excellence, leadership, compassion. [Editable placeholder.]</p>
      </div>
      <div class="vm-step">
        <span class="vm-step__num">Step 04</span>
        <h3>Student Development</h3>
        <p>The outcome — confident, capable young women ready for what comes next. [Editable placeholder.]</p>
      </div>
    </div>
  </div>
</section>

""" + cta_band(
    "A Purpose You Can See",
    "Visit the school to see how vision and mission become everyday classroom practice.",
    [("Explore Academics", "{r}academics/", "btn--inverse btn--lg"),
     ("Admission Enquiry", "{r}#contact", "btn--ghost-light btn--lg")]) + "\n"

VISION_MISSION = (VISION_MISSION
    .replace("{sec_values}", sec_head("Our Values", "Six Values, One Community"))
    .replace("{sec_flow}", sec_head("How It Comes Together", "Vision → Mission → Values → Students", lede="Placeholder — a one-line explanation of how the four connect, in the school's words.")))

VISION_MISSION = (VISION_MISSION
    .replace("{note_vm}", editable_note())
    .replace("{note_values}", editable_note("Values are shown as editable placeholders — they are presented as official school values only after confirmation.")))


HISTORY = """
<!-- INTRO -->
<section class="hp-section page-intro" id="story">
  <div class="container">
    <div class="prose" style="max-width:780px">
      <p data-reveal>Placeholder introduction — the story of Holy Cross Girls School in the school's own words: how it began, how it grew, and what has stayed constant. No dates, names or events are invented on this page; every entry below is a slot awaiting the school's official history.</p>
      <p data-reveal style="--reveal-i:1; margin-top:14px">When the school supplies its milestones, each timeline entry is filled in exactly as provided — year, title and description.</p>
    </div>
    {note_history}
  </div>
</section>

<!-- TIMELINE -->
<section class="hp-section hp-section--mist" id="timeline">
  <div class="container">
    {sec_timeline}
    <div class="timeline timeline--alt" style="margin-top:clamp(36px,5vw,56px)">
      <div class="tl-item" data-reveal>
        <div class="tl-item__year">[Year]</div>
        <div class="tl-item__title">Founding &amp; Early Years</div>
        <p class="tl-item__desc">[Historical milestone] — [Description of the school's founding and its first years, as supplied by the school.]</p>
      </div>
      <div class="tl-item" data-reveal style="--reveal-i:1">
        <div class="tl-item__year">[Year]</div>
        <div class="tl-item__title">Growth</div>
        <p class="tl-item__desc">[Historical milestone] — [Description of how the school grew: classes added, community expanded, as supplied by the school.]</p>
      </div>
      <div class="tl-item" data-reveal style="--reveal-i:2">
        <div class="tl-item__year">[Year]</div>
        <div class="tl-item__title">Academic Development</div>
        <p class="tl-item__desc">[Historical milestone] — [Description of academic landmarks: affiliation, results, programmes — only as officially provided.]</p>
      </div>
      <div class="tl-item" data-reveal style="--reveal-i:3">
        <div class="tl-item__year">[Year]</div>
        <div class="tl-item__title">Campus Development</div>
        <p class="tl-item__desc">[Historical milestone] — [Description of how the campus developed over time, as supplied by the school.]</p>
      </div>
      <div class="tl-item" data-reveal style="--reveal-i:4">
        <div class="tl-item__year">Today</div>
        <div class="tl-item__title">Present Day</div>
        <p class="tl-item__desc">[Description of the school today — replaced with the school's own closing line for the timeline.]</p>
      </div>
    </div>
  </div>
</section>

<!-- HERITAGE QUOTE -->
<section class="hp-section">
  <div class="container">
    <div class="quote-sec" data-reveal>
      <span class="quote-sec__mark" aria-hidden="true">&ldquo;</span>
      <blockquote>[Heritage reflection — one line about the school's founding spirit, supplied by the school leadership.]</blockquote>
      <cite>[Name &amp; Role] — Placeholder</cite>
    </div>
  </div>
</section>

""" + cta_band(
    "History in the Making",
    "The best way to understand the school is to walk its corridors. Families are welcome to visit.",
    [("Plan a Visit", "{r}#contact", "btn--inverse btn--lg"),
     ("Our Campus Today", "{r}about/infrastructure.html", "btn--ghost-light btn--lg")]) + "\n"

HISTORY = HISTORY.replace(
    "{sec_timeline}",
    sec_head("Milestones", "The Story, Chapter by Chapter", split=True,
             note="Desktop shows an alternating timeline; on mobile it becomes a single vertical line. Entries fill in exactly as the school provides them."))
HISTORY = HISTORY.replace("{note_history}", editable_note("No dates or historical events are published until supplied by the school."))


INFRASTRUCTURE = """
<!-- CAMPUS FEATURE -->
<section class="hp-section page-intro" id="campus-feature">
  <div class="container">
    <div class="img-feature">
      <figure class="media media-zoom" data-reveal="image" style="aspect-ratio:16/9;margin:0;border-radius:var(--r-panel);overflow:hidden">
        <img src="{r}assets/images/mosaic-building.svg" alt="Placeholder for a wide photograph of the school building" loading="lazy" width="1600" height="1200">
        <figcaption>School Building — placeholder photograph (1600×1200 minimum recommended)</figcaption>
      </figure>
      <div class="img-feature__panel" data-reveal style="--reveal-i:2">
        <span class="card__cat">The Campus</span>
        <h3>A Place Designed for Girls to Learn</h3>
        <p>Placeholder — the school's own description of its campus goes here. Nothing about specific facilities is claimed until it is verified and supplied by the school.</p>
        <a class="card__more" href="{r}#gallery">View the campus gallery <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
      </div>
    </div>
  </div>
</section>

<!-- FACILITY CATEGORIES -->
<section class="hp-section hp-section--mist" id="facilities">
  <div class="container">
    {sec_facilities}
    <div class="cards-grid" data-reveal-group>
      """ + facility_card("mosaic-classroom.svg", 900, 675, "Classrooms", "Placeholder for a Holy Cross classroom photograph") + "\n      " + \
    facility_card("mosaic-library.svg", 900, 1125, "Library", "Placeholder for a Holy Cross library photograph") + "\n      " + \
    facility_card("mosaic-labs.svg", 900, 675, "Laboratories", "Placeholder for a Holy Cross laboratory photograph") + "\n      " + \
    facility_card("mosaic-computer.svg", 900, 675, "Computer &amp; Technology", "Placeholder for a Holy Cross computer lab photograph") + "\n      " + \
    facility_card("mosaic-sports.svg", 900, 675, "Sports", "Placeholder for a Holy Cross sports facilities photograph") + "\n      " + \
    facility_card("mosaic-activity.svg", 900, 675, "Activity Areas", "Placeholder for a Holy Cross activity spaces photograph") + """
    </div>
    {note_facilities}
  </div>
</section>

<!-- EDITORIAL COLLAGE -->
<section class="hp-section" id="spaces">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Learning Spaces</div>
        <h2 data-reveal style="--reveal-i:1">Every Space, a Teaching Space</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — a short editorial passage about how the school's spaces support learning, written and approved by the school. Corridors, courtyards and quiet corners all play a part.</p>
        <div class="split__actions" data-reveal style="--reveal-i:3">
          <a class="btn btn--primary" href="{r}#contact">Plan a Visit <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
          <a class="btn btn--text" href="{r}#campus-life"><span class="btn__label">Student life on campus</span> <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <div data-reveal="image">
          <figure class="media media-zoom" style="aspect-ratio:4/3;margin:0;border-radius:var(--r-panel);overflow:hidden">
            <img src="{r}assets/images/life-main.svg" alt="Placeholder for a photograph of students in a school activity space" loading="lazy" width="1400" height="1050">
          </figure>
          <figure class="media media-zoom" style="aspect-ratio:4/3;margin:-18% 0 0 auto;width:64%;border-radius:var(--r-panel);overflow:hidden;box-shadow:var(--shadow-md);position:relative">
            <img src="{r}assets/images/mosaic-library.svg" alt="Placeholder for a photograph of the school library" loading="lazy" width="900" height="1125">
          </figure>
        </div>
      </div>
    </div>
  </div>
</section>

""" + cta_band(
    "See the Campus for Yourself",
    "The strongest impression is a first-hand one. Families are welcome to visit the school.",
    [("Plan a Visit", "{r}#contact", "btn--inverse btn--lg"),
     ("Admission Enquiry", "{r}admissions/", "btn--ghost-light btn--lg")]) + "\n"

INFRASTRUCTURE = (INFRASTRUCTURE
    .replace("{sec_facilities}", sec_head("Facility Categories", "Spaces That Support Every Lesson", split=True,
        note="Each card is a labelled slot: image, name and a description that is published only after the school verifies it."))
)
INFRASTRUCTURE = INFRASTRUCTURE[0] if isinstance(INFRASTRUCTURE, tuple) else INFRASTRUCTURE
INFRASTRUCTURE = INFRASTRUCTURE.replace("{note_facilities}", editable_note("Facility descriptions are intentionally withheld until verified by the school."))


ACADEMICS_INDEX = """
<!-- ACADEMIC PHILOSOPHY -->
<section class="hp-section page-intro" id="philosophy">
  <div class="container">
    <div class="split">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Academic Philosophy</div>
        <h2 data-reveal style="--reveal-i:1">Learning With Purpose</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — the school's academic philosophy in its own words: what teaching is for, what students are expected to try, and how effort becomes understanding.</p>
        <p class="sec-head__lede" data-reveal style="--reveal-i:3; margin-top:14px">A second short paragraph can describe how the CBSE framework is adapted to girls' education at Holy Cross — with the school's approved language.</p>
        <div class="split__actions" data-reveal style="--reveal-i:4">
          <a class="btn btn--primary" href="{r}academics/cbse-curriculum.html">CBSE Curriculum <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <figure class="media media-zoom" data-reveal="image" style="aspect-ratio:4/3;margin:0">
          <img src="{r}assets/images/life-small.svg" alt="Placeholder for a photograph of students learning together" loading="lazy" width="900" height="675">
          <figcaption>Learning together — placeholder photograph</figcaption>
        </figure>
      </div>
    </div>
  </div>
</section>

<!-- CURRICULUM STAGES -->
<section class="hp-section hp-section--mist" id="curriculum">
  <div class="container">
    {sec_stages}
    <div class="stages" data-reveal-group>
      <div class="stage"><span class="stage__num">01</span><div><h3>Primary</h3><p>[Stage description — editable: joyful foundations, early literacy and numeracy.]</p></div></div>
      <div class="stage"><span class="stage__num">02</span><div><h3>Middle</h3><p>[Stage description — editable: broadening subjects, study skills and curiosity.]</p></div></div>
      <div class="stage"><span class="stage__num">03</span><div><h3>Secondary</h3><p>[Stage description — editable: CBSE readiness and steady academic discipline.]</p></div></div>
      <div class="stage"><span class="stage__num">04</span><div><h3>Senior Secondary</h3><p>[Stage description — editable: specialised study for classes XI–XII.]</p></div></div>
    </div>
    {note_stages}
  </div>
</section>

<!-- LEARNING APPROACH -->
<section class="hp-section" id="approach">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Learning Approach</div>
        <h2 data-reveal style="--reveal-i:1">How Lessons Are Taught</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — the school's description of its everyday pedagogy, supplied and approved before publication.</p>
        <ul class="check-list" data-reveal style="--reveal-i:3">
          <li>[Approach point 1 — editable placeholder]</li>
          <li>[Approach point 2 — editable placeholder]</li>
          <li>[Approach point 3 — editable placeholder]</li>
          <li>[Approach point 4 — editable placeholder]</li>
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

<!-- SUBJECT AREAS -->
<section class="hp-section hp-section--mist" id="subjects">
  <div class="container">
    {sec_subjects}
    <div class="acad-grid" data-reveal-group>
      <article class="acad-feature">
        <figure class="media media-zoom">
          <img src="{r}assets/images/mosaic-labs.svg" alt="Placeholder for a senior secondary laboratory photograph" loading="lazy" width="900" height="675">
        </figure>
        <div class="acad-feature__body">
          <span class="card__cat">Classes XI–XII</span>
          <h3 class="card__title">Senior Secondary Education</h3>
          <p class="card__excerpt">Placeholder — focused preparation for board examinations and life beyond school, with stream choices and mentored guidance.</p>
          <a class="card__more" href="{r}academics/senior-secondary.html" style="margin-top:auto">Explore senior secondary <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </article>
      <div class="acad-side">
        <article class="acad-item">
          <span class="card__cat">CBSE</span>
          <h3><a href="{r}academics/cbse-curriculum.html" style="color:inherit">CBSE Curriculum</a></h3>
          <p>Placeholder — how the CBSE curriculum is planned, taught and assessed across the school.</p>
        </article>
        <article class="acad-item">
          <span class="card__cat">Study</span>
          <h3><a href="{r}academics/departments.html" style="color:inherit">Departments</a></h3>
          <p>Placeholder — the teaching departments behind every subject area.</p>
        </article>
        <article class="acad-item">
          <span class="card__cat">People</span>
          <h3><a href="{r}academics/faculty.html" style="color:inherit">Faculty &amp; Staff</a></h3>
          <p>Placeholder — the educators who bring the curriculum to life.</p>
        </article>
      </div>
    </div>
  </div>
</section>

<!-- ASSESSMENT + SUPPORT -->
<section class="hp-section" id="assessment">
  <div class="container">
    <div class="split">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Assessment</div>
        <h2 data-reveal style="--reveal-i:1">Honest, Steady Feedback</h2>
        <div class="prose" data-reveal style="--reveal-i:2; margin-top:14px">
          <p>Placeholder — how the school assesses learning and reports progress to families, described in the school's own words. CBSE assessment patterns are explained only as far as the school confirms them.</p>
        </div>
        {note_assessment}
      </div>
      <div class="split__media">
        <div class="card" data-reveal="right" style="padding:26px 28px">
          <span class="card__cat">Academic Support</span>
          <h3 class="card__title" style="font-size:22px">Help When It's Needed</h3>
          <p class="card__excerpt">Placeholder — remedial and enrichment support, mentoring and parent communication, described as the school provides.</p>
          <ul class="check-list" style="margin-bottom:0">
            <li>[Support measure 1 — editable]</li>
            <li>[Support measure 2 — editable]</li>
            <li>[Support measure 3 — editable]</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CO-CURRICULAR -->
<section class="hp-section hp-section--mist" id="cocurricular">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Co-curricular Learning</div>
        <h2 data-reveal style="--reveal-i:1">Beyond the Syllabus</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — sport, arts, clubs and competitions as part of the academic week. Details are published from the school's verified programme.</p>
        <div class="split__actions" data-reveal style="--reveal-i:3">
          <a class="btn btn--secondary" href="{r}#campus-life">Student Life on the Homepage <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <figure class="media media-zoom" data-reveal="image" style="aspect-ratio:4/3;margin:0">
          <img src="{r}assets/images/mosaic-activity.svg" alt="Placeholder for a photograph of a school activity" loading="lazy" width="900" height="675">
        </figure>
      </div>
    </div>
  </div>
</section>

""" + cta_band(
    "Learning With Purpose, Every Day",
    "Explore the curriculum, meet the departments, or begin an admission conversation.",
    [("CBSE Curriculum", "{r}academics/cbse-curriculum.html", "btn--inverse btn--lg"),
     ("Admission Enquiry", "{r}#contact", "btn--ghost-light btn--lg")]) + "\n"

ACADEMICS_INDEX = (ACADEMICS_INDEX
    .replace("{sec_stages}", sec_head("Curriculum", "One Journey, Four Stages", split=True, note="Stage descriptions are editable placeholders until the school confirms its stage-wise structure."))
    .replace("{sec_subjects}", sec_head("Subject Areas", "Where Curiosity Finds Direction", lede="Placeholder — an overview of the school's subject areas, written from the school's own programme details.")))

ACADEMICS_INDEX = (ACADEMICS_INDEX[0] if isinstance(ACADEMICS_INDEX, tuple) else ACADEMICS_INDEX)
ACADEMICS_INDEX = (ACADEMICS_INDEX.replace("{note_stages}", editable_note())
                                 .replace("{note_assessment}", editable_note("Assessment details are published after the school confirms them.")))


CBSE_CURRICULUM = """
<!-- OVERVIEW -->
<section class="hp-section page-intro" id="overview">
  <div class="container">
    <div class="split">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>CBSE Curriculum</div>
        <h2 data-reveal style="--reveal-i:1">A National Framework,<br>Taught With Care</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — the school's overview of its CBSE-oriented academic structure: what the framework provides and how the school works within it. Written and approved by the school.</p>
        <p class="sec-head__lede" data-reveal style="--reveal-i:3; margin-top:14px">Holy Cross Girls School is CBSE affiliated (10+2). The affiliation number and formal details are published only from official records — never invented here.</p>
        <div class="split__actions" data-reveal style="--reveal-i:4">
          <a class="btn btn--primary" href="{r}academics/senior-secondary.html">Senior Secondary <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <div class="intro__media" data-reveal="image">
          <figure class="media" style="aspect-ratio:4/3;margin:0">
            <img src="{r}assets/images/mosaic-classroom.svg" alt="Placeholder for a CBSE classroom photograph" loading="lazy" width="900" height="675">
          </figure>
          <div class="intro__badge">
            <svg class="crest" aria-hidden="true"><use href="#crest"/></svg>
            <span><b>CBSE · 10+2</b><span>Affiliation No. ——— (placeholder)</span></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ACADEMIC FRAMEWORK / LEARNING AREAS -->
<section class="hp-section hp-section--mist" id="framework">
  <div class="container">
    {sec_framework}
    <div class="stages" data-reveal-group>
      <div class="stage"><span class="stage__num">01</span><div><h3>[Preparatory Stage]</h3><p>[Learning areas — editable placeholder list confirmed by the school.]</p></div></div>
      <div class="stage"><span class="stage__num">02</span><div><h3>[Middle Stage]</h3><p>[Learning areas — editable placeholder list confirmed by the school.]</p></div></div>
      <div class="stage"><span class="stage__num">03</span><div><h3>[Secondary Stage]</h3><p>[Learning areas — editable placeholder list confirmed by the school.]</p></div></div>
      <div class="stage"><span class="stage__num">04</span><div><h3>[Senior Secondary Stage]</h3><p>[Stream and subject choices — published only after confirmation.]</p></div></div>
    </div>
    {note_framework}
  </div>
</section>

<!-- ASSESSMENT -->
<section class="hp-section" id="assessment">
  <div class="container">
    <div class="split split--rev">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Assessment</div>
        <h2 data-reveal style="--reveal-i:1">How Progress Is Measured</h2>
        <div class="prose" data-reveal style="--reveal-i:2; margin-top:14px">
          <p>Placeholder — the school's approach to assessment within the CBSE framework: periodic tests, term examinations and continuous feedback, described exactly as the school practises them. Specific CBSE policies are stated only after verification.</p>
        </div>
      </div>
      <div class="split__media">
        <div class="card" data-reveal="right" style="padding:26px 28px">
          <span class="card__cat">Student Development</span>
          <h3 class="card__title" style="font-size:22px">More Than Marks</h3>
          <p class="card__excerpt">Placeholder — how academic growth is paired with character, communication and confidence across the school years.</p>
          <ul class="check-list" style="margin-bottom:0">
            <li>[Development aspect 1 — editable]</li>
            <li>[Development aspect 2 — editable]</li>
            <li>[Development aspect 3 — editable]</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- OFFICIAL DOCUMENTS -->
<section class="hp-section hp-section--mist" id="documents">
  <div class="container">
    {sec_documents}
    <div class="cards-grid cards-grid--2" id="docGrid" style="margin-top:clamp(30px,4vw,44px)">
      """ + doc_card_static(*DOCUMENTS[0]) + "\n      " + doc_card_static(*DOCUMENTS[1]) + "\n      " + doc_card_static(*DOCUMENTS[2]) + "\n      " + doc_card_static(*DOCUMENTS[3]) + """
    </div>
    <div class="empty-state" id="docEmpty" hidden style="margin-top:22px">
      <svg aria-hidden="true"><use href="#i-file"/></svg>
      <h3>No documents available.</h3>
      <p>Official documents are published here as soon as the school supplies them. Nothing is listed until it can be verified.</p>
    </div>
  </div>
</section>

<!-- IMPORTANT ACADEMIC LINKS -->
<section class="hp-section" id="links">
  <div class="container">
    {sec_links}
    <div style="margin-top:clamp(28px,4vw,40px)">
      <div class="link-row link-row--disabled" aria-disabled="true">
        <svg aria-hidden="true"><use href="#i-book"/></svg>
        <span class="link-row__body">
          <span class="link-row__title">CBSE Official Website</span>
          <span class="link-row__meta">URL to be provided by the school — the link activates when supplied.</span>
        </span>
        <span class="card__more" aria-hidden="true">External <svg><use href="#i-arrow-right"/></svg></span>
      </div>
      <div class="link-row link-row--disabled" aria-disabled="true">
        <svg aria-hidden="true"><use href="#i-calendar"/></svg>
        <span class="link-row__body">
          <span class="link-row__title">Academic Calendar</span>
          <span class="link-row__meta">To be published — dates appear only when confirmed by the school.</span>
        </span>
        <span class="card__more" aria-hidden="true">PDF <svg><use href="#i-arrow-right"/></svg></span>
      </div>
      <div class="link-row link-row--disabled" aria-disabled="true">
        <svg aria-hidden="true"><use href="#i-file"/></svg>
        <span class="link-row__body">
          <span class="link-row__title">Affiliation Documents</span>
          <span class="link-row__meta">Published from official records only — placeholder until supplied.</span>
        </span>
        <span class="card__more" aria-hidden="true">PDF <svg><use href="#i-arrow-right"/></svg></span>
      </div>
    </div>
  </div>
</section>

""" + cta_band(
    "A Framework, A Friendship",
    "Questions about the curriculum are welcome — the school office will point you to the right person.",
    [("Admission Enquiry", "{r}#contact", "btn--inverse btn--lg"),
     ("Explore Senior Secondary", "{r}academics/senior-secondary.html", "btn--ghost-light btn--lg")]) + "\n"

CBSE_CURRICULUM = (CBSE_CURRICULUM
    .replace("{sec_framework}", sec_head("Academic Framework & Learning Areas", "Stage by Stage", split=True,
        note="Stage names and learning areas are editable placeholders — confirmed against the school's CBSE structure before publication."))
    .replace("{sec_documents}", sec_head("Official Documents", "Papers Families Ask For", split=True,
        note="Download cards hold the places of real documents. Files are attached only when the school supplies them.")))

CBSE_CURRICULUM = (CBSE_CURRICULUM[0] if isinstance(CBSE_CURRICULUM, tuple) else CBSE_CURRICULUM)
CBSE_CURRICULUM = CBSE_CURRICULUM.replace("{sec_links}", sec_head("Important Academic Links", "Where to Look Next")) \
                                 .replace("{note_framework}", editable_note())


SENIOR_SECONDARY = """
<!-- OVERVIEW -->
<section class="hp-section page-intro" id="overview">
  <div class="container">
    <div class="split">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Senior Secondary · Classes XI–XII</div>
        <h2 data-reveal style="--reveal-i:1">Preparing for<br>What Comes Next</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2">Placeholder — the school's description of its senior secondary programme: focused study, steady mentoring and preparation for board examinations and higher education.</p>
        <div class="split__actions" data-reveal style="--reveal-i:3">
          <a class="btn btn--primary" href="{r}#contact">Admission Enquiry <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <figure class="media media-zoom" data-reveal="image" style="aspect-ratio:4/3;margin:0">
          <img src="{r}assets/images/mosaic-labs.svg" alt="Placeholder for a senior secondary laboratory photograph" loading="lazy" width="900" height="675">
          <figcaption>Classes XI–XII — placeholder photograph</figcaption>
        </figure>
      </div>
    </div>
  </div>
</section>

<!-- ACADEMIC PATHWAYS -->
<section class="hp-section hp-section--mist" id="pathways">
  <div class="container">
    {sec_pathways}
    <div class="pathway-grid" data-reveal-group style="margin-top:clamp(30px,4vw,44px)">
      <article class="pathway">
        <div class="pathway__head"><span class="card__cat">[Stream Placeholder]</span><h3>[Science Stream]</h3></div>
        <div class="pathway__body">
          <ul class="check-list">
            <li>[Subject options — confirmed by the school]</li>
            <li>[Subject options — confirmed by the school]</li>
            <li>[Subject options — confirmed by the school]</li>
          </ul>
          <p class="pathway__note">Streams appear here as placeholders. Actual offerings are published only after the school confirms them.</p>
        </div>
      </article>
      <article class="pathway">
        <div class="pathway__head"><span class="card__cat">[Stream Placeholder]</span><h3>[Commerce Stream]</h3></div>
        <div class="pathway__body">
          <ul class="check-list">
            <li>[Subject options — confirmed by the school]</li>
            <li>[Subject options — confirmed by the school]</li>
            <li>[Subject options — confirmed by the school]</li>
          </ul>
          <p class="pathway__note">Editable — replaced with the school's confirmed subject combinations.</p>
        </div>
      </article>
      <article class="pathway">
        <div class="pathway__head"><span class="card__cat">[Stream Placeholder]</span><h3>[Humanities Stream]</h3></div>
        <div class="pathway__body">
          <ul class="check-list">
            <li>[Subject options — confirmed by the school]</li>
            <li>[Subject options — confirmed by the school]</li>
            <li>[Subject options — confirmed by the school]</li>
          </ul>
          <p class="pathway__note">Editable — replaced with the school's confirmed subject combinations.</p>
        </div>
      </article>
    </div>
    {note_pathways}
  </div>
</section>

<!-- SUBJECT SELECTION -->
<section class="hp-section" id="selection">
  <div class="container">
    {sec_selection}
    <div class="steps-grid" data-reveal-group style="margin-top:clamp(30px,4vw,44px)">
      <div class="step-card"><span class="step-card__num">1</span><h3>Know Your Strengths</h3><p>Placeholder — how students reflect on interests and results before choosing subjects, as the school guides them.</p></div>
      <div class="step-card"><span class="step-card__num">2</span><h3>Discuss With Mentors</h3><p>Placeholder — conversations with teachers and parents that shape the final combination.</p></div>
      <div class="step-card"><span class="step-card__num">3</span><h3>Confirm the Combination</h3><p>Placeholder — how choices are finalised with the school, within the streams actually offered.</p></div>
    </div>
  </div>
</section>

<!-- SUPPORT + FUTURE -->
<section class="hp-section hp-section--mist" id="support">
  <div class="container">
    <div class="split">
      <div class="split__body">
        <div class="eyebrow eyebrow--rule" data-reveal>Learning Support</div>
        <h2 data-reveal style="--reveal-i:1">Nobody Walks Alone</h2>
        <div class="prose" data-reveal style="--reveal-i:2; margin-top:14px">
          <p>Placeholder — the support seniors can expect: mentoring, extra help where needed and honest feedback, described in the school's words.</p>
        </div>
        <ul class="check-list" data-reveal style="--reveal-i:3">
          <li>[Support measure — editable placeholder]</li>
          <li>[Support measure — editable placeholder]</li>
          <li>[Support measure — editable placeholder]</li>
        </ul>
      </div>
      <div class="split__media">
        <div class="card" data-reveal="right" style="padding:26px 28px">
          <span class="card__cat">Higher Education</span>
          <h3 class="card__title" style="font-size:22px">Preparation Beyond the Board</h3>
          <p class="card__excerpt">Placeholder — how the school prepares students for university entrance and life after school. Placement claims appear only when verified.</p>
          <ul class="check-list" style="margin-bottom:0">
            <li>[Preparation element — editable]</li>
            <li>[Preparation element — editable]</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

""" + cta_band(
    "Two Years That Shape a Future",
    "Learn more about the curriculum behind classes XI–XII, or start an admission conversation.",
    [("CBSE Curriculum", "{r}academics/cbse-curriculum.html", "btn--inverse btn--lg"),
     ("Meet the Faculty", "{r}academics/faculty.html", "btn--ghost-light btn--lg")]) + "\n"

SENIOR_SECONDARY = (SENIOR_SECONDARY
    .replace("{sec_pathways}", sec_head("Academic Pathways", "Choose a Direction", split=True,
        note="Stream names and subjects remain bracketed placeholders until the school confirms what it offers."))
)
SENIOR_SECONDARY = (SENIOR_SECONDARY[0] if isinstance(SENIOR_SECONDARY, tuple) else SENIOR_SECONDARY)
SENIOR_SECONDARY = SENIOR_SECONDARY.replace("{sec_selection}", sec_head("Subject Selection", "Three Steps to a Sensible Choice")) \
                                   .replace("{note_pathways}", editable_note())


DEPARTMENTS_PAGE = """
<!-- INTRO -->
<section class="hp-section page-intro" id="intro">
  <div class="container">
    <div class="prose" style="max-width:780px">
      <p data-reveal>Placeholder — a short introduction to the school's teaching departments: the teams behind every subject, their coordination and their role in the academic life of the school. Written from the school's own description when supplied.</p>
    </div>
    {note_intro}
  </div>
</section>

<!-- DIRECTORY -->
<section class="hp-section hp-section--mist" id="directory" style="padding-top:0">
  <div class="container">
    {sec_directory}
    <div class="cards-grid cards-grid--2" id="deptGrid" data-reveal-group style="margin-top:clamp(30px,4vw,44px)">
      #STATIC_DEPT_CARDS#
    </div>
    <div class="empty-state" id="deptEmpty" hidden style="margin-top:22px">
      <svg aria-hidden="true"><use href="#i-info"/></svg>
      <h3>No department information available.</h3>
      <p>Department details appear here once the school supplies them. Nothing is invented in the meantime.</p>
    </div>
  </div>
</section>

""" + cta_band(
    "Taught by People Who Know Their Subject",
    "Meet the educators behind the departments, or begin an admission conversation.",
    [("Faculty &amp; Staff", "{r}academics/faculty.html", "btn--inverse btn--lg"),
     ("Admission Enquiry", "{r}#contact", "btn--ghost-light btn--lg")]) + "\n"

DEPARTMENTS_PAGE = DEPARTMENTS_PAGE.replace(
    "{sec_directory}",
    sec_head("The Directory", "Eight Departments, One Purpose", split=True,
             note="Departments, descriptions and coordinators are editable placeholders — the directory fills in from the data layer as information is confirmed."))
DEPARTMENTS_PAGE = DEPARTMENTS_PAGE.replace("{note_intro}", editable_note())


def dept_detail(slug, name):
    return """
<!-- DEPARTMENT OVERVIEW -->
<section class="hp-section page-intro" id="overview">
  <div class="container">
    <div class="split">
      <div class="split__body" id="deptDetail">
        <div class="eyebrow eyebrow--rule" data-reveal>Department</div>
        <h2 data-reveal style="--reveal-i:1" id="deptName">""" + name + """</h2>
        <p class="sec-head__lede" data-reveal style="--reveal-i:2" id="deptDesc">""" + DEPT_DESC + """</p>
        <dl class="profile-facts" data-reveal style="--reveal-i:3; margin-top:22px; max-width:520px">
          <div>
            <dt>Head / Coordinator</dt>
            <dd id="deptHeadName">""" + DEPT_HEAD + """</dd>
          </div>
          <div>
            <dt>Classes</dt>
            <dd>[Classes taught — editable placeholder]</dd>
          </div>
        </dl>
        <div class="split__actions" data-reveal style="--reveal-i:4">
          <a class="btn btn--primary" href="{r}academics/faculty.html?dept=#FACULTY_FILTER#">Faculty in this department <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
      <div class="split__media">
        <figure class="media media-zoom" data-reveal="image" style="aspect-ratio:4/3;margin:0">
          <img src="{r}assets/images/mosaic-classroom.svg" alt="Placeholder for a """ + name + """ classroom photograph" loading="lazy" width="900" height="675">
          <figcaption>""" + name + """ — placeholder photograph</figcaption>
        </figure>
      </div>
    </div>
  </div>
</section>

<!-- IN THIS DEPARTMENT -->
<section class="hp-section hp-section--mist" id="in-department">
  <div class="container">
    <div class="cards-grid cards-grid--2" data-reveal-group>
      <div class="card"><div class="card__body">
        <span class="card__cat">Teaching &amp; Learning</span>
        <h3 class="card__title">How the Department Teaches</h3>
        <p class="card__excerpt">[Placeholder — the department's approach to lessons, practice and feedback, supplied by the school.]</p>
      </div></div>
      <div class="card"><div class="card__body">
        <span class="card__cat">Programme</span>
        <h3 class="card__title">Subjects &amp; Activities</h3>
        <p class="card__excerpt">[Placeholder — subjects, activities and competitions associated with the department, published as confirmed.]</p>
        <ul class="check-list" style="margin-bottom:0">
          <li>[Subject / activity — editable placeholder]</li>
          <li>[Subject / activity — editable placeholder]</li>
        </ul>
      </div></div>
    </div>
    {note_dept}
  </div>
</section>

""" + cta_band(
        "One of Eight Departments",
        "Browse the full department directory, or meet the people who teach in them.",
        [("All Departments", "{r}academics/departments.html", "btn--inverse btn--lg"),
         ("Faculty &amp; Staff", "{r}academics/faculty.html", "btn--ghost-light btn--lg")]) + "\n"


FACULTY_PAGE = """
<!-- INTRO -->
<section class="hp-section page-intro" id="intro">
  <div class="container">
    <div class="prose" style="max-width:780px">
      <p data-reveal>Placeholder — an introduction to the faculty and staff of Holy Cross Girls School, written from the school's own description. The directory below is a working placeholder: every profile is a slot awaiting verified staff information.</p>
    </div>
    {note_intro}
  </div>
</section>

<!-- DIRECTORY -->
<section class="hp-section hp-section--mist" id="directory" style="padding-top:0">
  <div class="container">
    <div class="dir-tools" data-reveal>
      <div class="field field--search">
        <label class="field__label" for="facultySearch">Search by name or subject</label>
        <input type="search" id="facultySearch" placeholder="Type a name, designation or qualification…" autocomplete="off">
      </div>
      <div class="field field--select">
        <label class="field__label" for="filterDept">Department</label>
        <select id="filterDept"><option value="">All departments</option></select>
      </div>
      <div class="field field--select">
        <label class="field__label" for="filterDesig">Designation</label>
        <select id="filterDesig"><option value="">All designations</option></select>
      </div>
      <button class="dir-reset" id="facultyReset" type="button">Reset filters</button>
    </div>
    <p class="dir-count" id="facultyCount" aria-live="polite"></p>

    <div class="cards-grid cards-grid--4" id="facultyGrid" style="margin-top:18px">
      #STATIC_FACULTY_CARDS#
    </div>

    <div class="empty-state" id="facultyEmpty" hidden style="margin-top:22px">
      <svg aria-hidden="true"><use href="#i-users"/></svg>
      <h3>No faculty profiles available.</h3>
      <p>No profiles match your filters right now. Clear the search or choose another department — or check back once verified profiles are published.</p>
    </div>
  </div>
</section>

""" + cta_band(
    "People Make the Difference",
    "Browse the departments they teach in, or begin an admission conversation.",
    [("Departments", "{r}academics/departments.html", "btn--inverse btn--lg"),
     ("Admission Enquiry", "{r}#contact", "btn--ghost-light btn--lg")]) + "\n"

FACULTY_PAGE = FACULTY_PAGE.replace("{note_intro}", editable_note("Profiles publish only after the school verifies names, designations and qualifications."))


FACULTY_PROFILE = """
<!-- PROFILE -->
<section class="hp-section page-intro" id="profilePage">
  <div class="container">
    <div class="profile-head">
      <div class="profile-photo" data-reveal="image">
        <figure class="media" style="aspect-ratio:3/4;margin:0">
          <img id="profilePhoto" src="{r}assets/images/portrait.svg" alt="Placeholder portrait photograph of a faculty member" loading="lazy" width="900" height="1200">
        </figure>
      </div>
      <div class="profile-body">
        <div class="eyebrow eyebrow--rule" data-reveal>Faculty Profile</div>
        <h2 data-reveal style="--reveal-i:1; margin-top:16px; font-size:clamp(1.7rem,1.2rem+1.6vw,2.4rem)" id="profileName">[Faculty Name]</h2>
        <div class="prose" data-reveal style="--reveal-i:2; margin-top:16px">
          <p id="profileBio">[Short professional bio — supplied by the school. Nothing about a real teacher is invented on this page.]</p>
        </div>
        <dl class="profile-facts" data-reveal style="--reveal-i:3; margin-top:26px">
          <div>
            <dt>Designation</dt>
            <dd id="profileDesig">[Designation]</dd>
          </div>
          <div>
            <dt>Department</dt>
            <dd><span id="profileDept">[Department]</span></dd>
          </div>
          <div>
            <dt>Qualification</dt>
            <dd id="profileQual">[Qualification]</dd>
          </div>
          <div>
            <dt>Experience</dt>
            <dd id="profileExp">[Experience — e.g. X years]</dd>
          </div>
          <div>
            <dt>Academic Interests</dt>
            <dd id="profileInterests">[Academic interests]</dd>
          </div>
          <div>
            <dt>Official Contact</dt>
            <dd>[Official email / extension — published only with school consent]</dd>
          </div>
        </dl>
        <div class="split__actions" data-reveal style="--reveal-i:4">
          <a class="btn btn--text" href="{r}academics/faculty.html"><span class="btn__label">Back to the directory</span> <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- RELATED -->
<section class="hp-section hp-section--mist">
  <div class="container">
    {sec_related}
    <div class="cards-grid" data-reveal-group>
      <a class="card" href="{r}academics/departments.html">
        <div class="card__body">
          <span class="card__cat">Academics</span>
          <h3 class="card__title">Teaching Departments</h3>
          <p class="card__excerpt">Placeholder — the department this colleague belongs to, alongside the others.</p>
          <span class="card__more">Explore departments <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></span>
        </div>
      </a>
      <a class="card" href="{r}academics/cbse-curriculum.html">
        <div class="card__body">
          <span class="card__cat">Academics</span>
          <h3 class="card__title">CBSE Curriculum</h3>
          <p class="card__excerpt">Placeholder — the framework that shapes teaching across the school.</p>
          <span class="card__more">Explore the curriculum <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></span>
        </div>
      </a>
      <a class="card" href="{r}#contact">
        <div class="card__body">
          <span class="card__cat">Visit</span>
          <h3 class="card__title">Meet Us in Person</h3>
          <p class="card__excerpt">Placeholder — families are welcome to visit the school and meet teachers on scheduled days.</p>
          <span class="card__more">Contact the school <svg aria-hidden="true"><use href="#i-arrow-right"/></svg></span>
        </div>
      </a>
    </div>
  </div>
</section>
"""

FACULTY_PROFILE = FACULTY_PROFILE.replace(
    "{sec_related}",
    sec_head("Elsewhere on the Site", "Keep Exploring", split=True,
             note="Profile pages hydrate from the data layer — open any profile card with <code>?id=…</code> to see it populated."))


# =============================================================
# PAGE REGISTRY
# =============================================================
def _d(slug_name):
    return slug_name

PAGES = [
    dict(route="about/index.html", depth=1, section="about", is_index=True, mega_current="about/",
         title="About Our School | Holy Cross Girls School, New Delhi",
         desc="About Holy Cross Girls School, New Delhi — a CBSE senior secondary (10+2) school for girls. Who we are, how we learn and what we value.",
         kicker="About Our School", lines=["Growing Through Knowledge,", "Character &amp; Purpose"],
         lede="Placeholder — a one-line introduction to the school, supplied and approved before publication.",
         photo=False, crumb=[("Home", "index.html"), ("About", "about/"), ("Our School", None)],
         body=ABOUT_INDEX),

    dict(route="about/principal.html", depth=1, section="about", is_index=False, mega_current="principal.html",
         title="Principal's Message | Holy Cross Girls School, New Delhi",
         desc="A message from the Principal of Holy Cross Girls School, New Delhi — published in the Principal's own words once supplied by the school.",
         kicker="Principal's Message", lines=["A Message From", "the Principal"],
         lede="Placeholder — a one-line welcome from the Principal's desk.",
         photo=False, crumb=[("Home", "index.html"), ("About", "about/"), ("Principal's Message", None)],
         body=PRINCIPAL),

    dict(route="about/vision-mission.html", depth=1, section="about", is_index=False, mega_current="vision-mission.html",
         title="Vision & Mission | Holy Cross Girls School, New Delhi",
         desc="The vision, mission and values of Holy Cross Girls School, New Delhi — presented as editable placeholders until the school confirms them.",
         kicker="Vision &amp; Mission", lines=["Guided by Purpose,", "Anchored in Values"],
         lede="Placeholder — one line on what guides the school, in its own words once supplied.",
         photo=False, crumb=[("Home", "index.html"), ("About", "about/"), ("Vision &amp; Mission", None)],
         body=VISION_MISSION),

    dict(route="about/history.html", depth=1, section="about", is_index=False, mega_current="history.html",
         title="School History | Holy Cross Girls School, New Delhi",
         desc="The story of Holy Cross Girls School, New Delhi — a timeline ready for the school's official history. No dates or events are invented.",
         kicker="Our History", lines=["The Story of", "Our School"],
         lede="Placeholder — a one-line invitation into the school's story.",
         photo=False, crumb=[("Home", "index.html"), ("About", "about/"), ("History", None)],
         body=HISTORY),

    dict(route="about/infrastructure.html", depth=1, section="about", is_index=False, mega_current="infrastructure.html",
         title="Infrastructure & Campus | Holy Cross Girls School, New Delhi",
         desc="The campus of Holy Cross Girls School, New Delhi — image-driven facility pages with verified descriptions only.",
         kicker="Our Campus", lines=["A Campus Built", "for Learning"],
         lede="Placeholder — one line on the campus and its spaces.",
         photo=True, crumb=[("Home", "index.html"), ("About", "about/"), ("Infrastructure", None)],
         body=INFRASTRUCTURE),

    dict(route="academics/index.html", depth=1, section="academics", is_index=True, mega_current="academics/",
         title="Academics | CBSE Curriculum & Senior Secondary | Holy Cross Girls School",
         desc="Academics at Holy Cross Girls School, New Delhi — CBSE curriculum, learning approach, subject areas, assessment and senior secondary education.",
         kicker="Academics", lines=["Learning", "With Purpose"],
         lede="Placeholder — one line on teaching and learning at the school.",
         photo=False, crumb=[("Home", "index.html"), ("Academics", None)],
         body=ACADEMICS_INDEX),

    dict(route="academics/cbse-curriculum.html", depth=1, section="academics", is_index=False, mega_current="cbse-curriculum.html",
         title="CBSE Curriculum | Holy Cross Girls School, New Delhi",
         desc="The CBSE curriculum at Holy Cross Girls School, New Delhi — framework, learning areas, assessment and official documents.",
         kicker="CBSE Curriculum", lines=["A National Framework,", "Taught With Care"],
         lede="Placeholder — one line on the CBSE-oriented academic structure.",
         photo=False, crumb=[("Home", "index.html"), ("Academics", "academics/"), ("CBSE Curriculum", None)],
         body=CBSE_CURRICULUM),

    dict(route="academics/senior-secondary.html", depth=1, section="academics", is_index=False, mega_current="senior-secondary.html",
         title="Senior Secondary (Classes XI–XII) | Holy Cross Girls School, New Delhi",
         desc="Senior secondary education at Holy Cross Girls School, New Delhi — academic pathways, subject selection and preparation for higher education.",
         kicker="Senior Secondary · Classes XI–XII", lines=["Preparing for", "What Comes Next"],
         lede="Placeholder — one line on the senior secondary years.",
         photo=False, crumb=[("Home", "index.html"), ("Academics", "academics/"), ("Senior Secondary", None)],
         body=SENIOR_SECONDARY),

    dict(route="academics/departments.html", depth=1, section="academics", is_index=False, mega_current="departments.html",
         title="Departments | Holy Cross Girls School, New Delhi",
         desc="The teaching departments of Holy Cross Girls School, New Delhi — an editable directory awaiting confirmed department information.",
         kicker="Departments", lines=["Teaching", "Departments"],
         lede="Placeholder — one line on the teams behind every subject.",
         photo=False, crumb=[("Home", "index.html"), ("Academics", "academics/"), ("Departments", None)],
         body=DEPARTMENTS_PAGE),

    dict(route="academics/faculty.html", depth=1, section="academics", is_index=False, mega_current="faculty.html",
         title="Faculty & Staff | Holy Cross Girls School, New Delhi",
         desc="The faculty and staff directory of Holy Cross Girls School, New Delhi — searchable and filterable, populated from verified information only.",
         kicker="Faculty &amp; Staff", lines=["The People Behind", "the Learning"],
         lede="Placeholder — one line on the educators of the school.",
         photo=False, crumb=[("Home", "index.html"), ("Academics", "academics/"), ("Faculty &amp; Staff", None)],
         body=FACULTY_PAGE),

    dict(route="academics/faculty/profile.html", depth=2, section="academics", is_index=False, mega_current="faculty.html",
         title="Faculty Profile | Holy Cross Girls School, New Delhi",
         desc="A faculty profile at Holy Cross Girls School, New Delhi — a reusable template hydrated from the directory data layer.",
         kicker="Faculty Profile", lines=["Faculty", "Profile"],
         lede="Placeholder — the profile hydrates from ?id=… on the directory data.",
         photo=False, crumb=[("Home", "index.html"), ("Academics", "academics/"), ("Faculty &amp; Staff", "academics/faculty.html"), ("[Faculty Name]", None)],
         body=FACULTY_PROFILE),

]

# Department detail pages (reusable template, one instance per slug)
for _slug, _name, _desc in DEPT_DATA:
    from urllib.parse import quote as _q
    PAGES.append(dict(
        route="academics/departments/%s.html" % _slug, depth=2, section="academics", is_index=False, mega_current="departments.html",
        title="%s Department | Holy Cross Girls School, New Delhi" % _name,
        desc="The %s department at Holy Cross Girls School, New Delhi — an editable template page awaiting confirmed department information." % _name,
        kicker="Academics · Department", lines=[_name], lede=None,
        photo=False,
        crumb=[("Home", "index.html"), ("Academics", "academics/"), ("Departments", "academics/departments.html"), (_name, None)],
        body=dept_detail(_slug, _name).replace("{note_dept}", editable_note())
                                     .replace("#FACULTY_FILTER#", _q(_name)),
    ))
