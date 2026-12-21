/* =============================================================
   HOLY CROSS GIRLS SCHOOL — HOMEPAGE DATA LAYER (mock)
   ----------------------------------------------------------
   This file is the single source of truth for the dynamic
   homepage sections: news · events · notices · achievements.

   Stage 2 ships identical static fallbacks inside index.html,
   so the page renders fully without JavaScript (SEO-safe).
   This module re-renders those regions from data on load —
   demonstrating the exact pipeline the future backend uses.

   Stage 5 (backend): replace this file's contents with a
   fetch() call, e.g.
     fetch('/api/home.php?section=news')
       .then(r => r.json())
       .then(data => { window.HCGS_DATA.news = data; });
   No other code needs to change.

   ⚠ ALL ITEMS BELOW ARE PLACEHOLDER SAMPLE CONTENT.
   ============================================================= */
window.HCGS_DATA = {

  news: [
    {
      featured: true,
      category: "Campus",
      date: "DD Mon 2026",
      title: "[News headline placeholder — replace with approved school story]",
      excerpt: "Placeholder excerpt. One or two calm, factual sentences summarising the story will sit here once the school supplies approved copy.",
      image: "assets/images/news-feature.svg",
      alt: "Placeholder — news photograph to be replaced with school photography",
      url: "news/article.html?id=n-01"
    },
    {
      category: "Academics",
      date: "DD Mon 2026",
      title: "[Academic news headline placeholder]",
      excerpt: "Placeholder excerpt for an academic update.",
      image: "assets/images/news-2.svg",
      alt: "Placeholder — academic news photograph",
      url: "news/article.html?id=n-02"
    },
    {
      category: "Sports",
      date: "DD Mon 2026",
      title: "[Sports news headline placeholder]",
      excerpt: "Placeholder excerpt for a sports update.",
      image: "assets/images/news-3.svg",
      alt: "Placeholder — sports news photograph",
      url: "news/article.html?id=n-03"
    },
    {
      category: "Cultural",
      date: "DD Mon 2026",
      title: "[Cultural news headline placeholder]",
      excerpt: "Placeholder excerpt for a cultural update.",
      image: "assets/images/news-4.svg",
      alt: "Placeholder — cultural news photograph",
      url: "news/article.html?id=n-04"
    }
  ],

  events: [
    {
      day: "DD", month: "Mon", year: "2026",
      category: "Cultural",
      title: "Annual Function",
      time: "Time TBA",
      venue: "School Premises",
      desc: "Placeholder description — the school's annual cultural programme. Replace date, time and venue with confirmed details.",
      url: "events/event.html?id=e-01"
    },
    {
      day: "DD", month: "Mon", year: "2026",
      category: "Sports",
      title: "Sports Day",
      time: "Time TBA",
      venue: "School Grounds",
      desc: "Placeholder description — the annual sports day. Replace with the school's confirmed schedule.",
      url: "events/event.html?id=e-02"
    },
    {
      day: "DD", month: "Mon", year: "2026",
      category: "Parents",
      title: "Parent Interaction",
      time: "Time TBA",
      venue: "School Campus",
      desc: "Placeholder description — a parent–teacher interaction session. Replace with confirmed details.",
      url: "events/event.html?id=e-03"
    }
  ],

  notices: [
    {
      title: "[Notice title placeholder — e.g. examination schedule or circular]",
      date: "DD Mon 2026",
      category: "Examination",
      isNew: true,
      type: "PDF",
      url: "notices/notice.html?id=no-01"
    },
    {
      title: "[Notice title placeholder — admission-related announcement]",
      date: "DD Mon 2026",
      category: "Admission",
      isNew: true,
      type: "PDF",
      url: "notices/notice.html?id=no-02"
    },
    {
      title: "[Notice title placeholder — academic circular]",
      date: "DD Mon 2026",
      category: "Academic",
      isNew: false,
      type: "PDF",
      url: "notices/notice.html?id=no-03"
    },
    {
      title: "[Notice title placeholder — general announcement]",
      date: "DD Mon 2026",
      category: "General",
      isNew: false,
      type: "PDF",
      url: "notices/notice.html?id=no-04"
    }
  ],

  achievements: [
    {
      category: "Academic",
      year: "20XX",
      title: "[Achievement title placeholder]",
      people: "[Student / Team name] — placeholder description of the accomplishment."
    },
    {
      category: "Sports",
      year: "20XX",
      title: "[Achievement title placeholder]",
      people: "[Student / Team name] — placeholder description of the accomplishment."
    },
    {
      category: "Cultural",
      year: "20XX",
      title: "[Achievement title placeholder]",
      people: "[Student / Team name] — placeholder description of the accomplishment."
    },
    {
      category: "Competitions",
      year: "20XX",
      title: "[Achievement title placeholder]",
      people: "[Student / Team name] — placeholder description of the accomplishment."
    }
  ]
};
