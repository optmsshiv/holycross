/* Video library (public): films + shorts, featured film, filters, search, sort, grid/list,
   and a centred player with Up next, Prev / Next and Share link.
   Data: /api/public/videos-data.php (approved videos only). */
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var grid = $('vlGrid'), status = $('vlStatus'), toolbar = $('vlToolbar'), chipsBox = $('vlChips');
  var featWrap = $('vlFeaturedWrap'), feat = $('vlFeatured'), count = $('vlCount');
  var search = $('vlSearch'), sort = $('vlSort'), viewGrid = $('vlViewGrid'), viewList = $('vlViewList');
  var shortsWrap = $('vlShortsWrap'), shortsBox = $('vlShorts');
  var dlg = $('vidDialog'), player = $('vidPlayer');
  if (!grid || !dlg || !player) return;

  var films = [], shorts = [];
  var state = { cat: 'all', q: '', sort: 'new', view: 'grid' };
  var SVG = 'http://www.w3.org/2000/svg';

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function crest(cls) {
    var s = document.createElementNS(SVG, 'svg');
    s.setAttribute('class', cls); s.setAttribute('aria-hidden', 'true'); s.setAttribute('viewBox', '0 0 512 511');
    var u = document.createElementNS(SVG, 'use'); u.setAttribute('href', '#crest'); s.appendChild(u);
    return s;
  }
  function media(v, cls) {
    var m = el('span', cls);
    if (v.thumb) {
      var img = document.createElement('img');
      img.src = v.thumb; img.alt = ''; img.loading = 'lazy';
      m.appendChild(img);
    } else {
      var f = el('span', 'vl-fallback');
      f.appendChild(crest('vl-fallback__crest'));
      m.appendChild(f);
    }
    return m;
  }
  function fmtDur(s) {
    if (!isFinite(s) || s <= 0) return '';
    var m = Math.floor(s / 60), r = Math.floor(s % 60);
    return m + ':' + (r < 10 ? '0' : '') + r;
  }
  function byNewest(a, b) { return a.iso < b.iso ? 1 : a.iso > b.iso ? -1 : b.id - a.id; }

  /* Date line with calendar icon (no file size anywhere on the page) */
  function calIcon() {
    var s = document.createElementNS(SVG, 'svg');
    s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('aria-hidden', 'true'); s.setAttribute('class', 'vl-cal');
    var r = document.createElementNS(SVG, 'rect');
    [['x', 3], ['y', 4], ['width', 18], ['height', 17], ['rx', 2]].forEach(function (a) { r.setAttribute(a[0], a[1]); });
    var p = document.createElementNS(SVG, 'path'); p.setAttribute('d', 'M16 2v4M8 2v4M3 10h18');
    s.appendChild(r); s.appendChild(p);
    return s;
  }
  function setMetaDate(node, v) {
    node.textContent = '';
    if (!v.date) return;
    node.appendChild(calIcon());
    node.appendChild(document.createTextNode(v.date));
  }

  /* Duration: not stored in the database, so read it from each file's metadata in the browser */
  var durNodes = {}, durKnown = {}, durBusy = {};
  function durBadge(v) {
    var s = el('span', 'vl-dur');
    s.setAttribute('aria-hidden', 'true');
    (durNodes[v.url] = durNodes[v.url] || []).push(s);
    if (durKnown[v.url]) s.textContent = durKnown[v.url];
    return s;
  }
  function probeAll(list) {
    list.forEach(function (v) {
      if (!v.url || durKnown[v.url] || durBusy[v.url]) return;
      durBusy[v.url] = true;
      var pv = document.createElement('video');
      pv.preload = 'metadata'; pv.muted = true;
      pv.addEventListener('loadedmetadata', function () {
        var t = fmtDur(pv.duration);
        if (t) {
          durKnown[v.url] = t;
          (durNodes[v.url] || []).forEach(function (n) { n.textContent = t; });
        }
        pv.removeAttribute('src'); pv.load();
      });
      pv.addEventListener('error', function () { pv.removeAttribute('src'); pv.load(); });
      pv.src = v.url;
    });
  }

  /* ---------- player dialog ---------- */
  var ctx = [], idx = 0, opener = null;

  function renderUpNext() {
    var list = $('vidList');
    list.textContent = '';
    ctx.forEach(function (v, i) {
      var li = el('li');
      var b = el('button', 'vid-dialog__item');
      b.type = 'button';
      if (i === idx) { b.setAttribute('aria-current', 'true'); b.classList.add('is-active'); }
      b.appendChild(media(v, 'vid-dialog__thumb'));
      var t = el('span', 'vid-dialog__ititle');
      t.appendChild(el('span', 'vid-dialog__iname', v.title));
      t.appendChild(el('span', 'vid-dialog__imeta', [v.category, v.date].filter(Boolean).join(' · ')));
      b.appendChild(t);
      b.addEventListener('click', function () { showAt(i); });
      li.appendChild(b);
      list.appendChild(li);
    });
  }

  function showAt(i) {
    if (i < 0 || i >= ctx.length) return;
    idx = i;
    var v = ctx[i];
    $('vidDialogTag').textContent = v.category || (v.kind === 'short' ? 'Short' : 'Campus film');
    $('vidDialogTitle').textContent = v.title;
    setMetaDate($('vidDialogMeta'), v);
    $('vidDialogDesc').textContent = v.description || '';
    player.poster = v.thumb || '';
    player.src = v.url;
    var p = player.play(); if (p && p.catch) p.catch(function () {});
    $('vidPrev').disabled = i === 0;
    $('vidNext').disabled = i === ctx.length - 1;
    renderUpNext();
    var active = dlg.querySelector('.vid-dialog__item.is-active');
    if (active && active.scrollIntoView) active.scrollIntoView({ block: 'nearest' });
  }

  function openPlayer(list, i, from) {
    ctx = list; opener = from || null;
    if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', '');
    showAt(i);
  }
  function closePlayer() { if (dlg.open) dlg.close(); }

  $('vidPrev').addEventListener('click', function () { showAt(idx - 1); });
  $('vidNext').addEventListener('click', function () { showAt(idx + 1); });
  $('vidShare').addEventListener('click', function (e) {
    var btn = e.currentTarget, v = ctx[idx];
    if (!v) return;
    var url = location.origin + v.url;
    var done = function (ok) {
      btn.textContent = ok ? 'Link copied' : 'Copy failed';
      setTimeout(function () { btn.textContent = 'Share link'; }, 2000);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function () { done(true); }, function () { done(false); });
    } else done(false);
  });

  dlg.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight' && e.target.tagName !== 'INPUT') showAt(idx + 1);
    if (e.key === 'ArrowLeft' && e.target.tagName !== 'INPUT') showAt(idx - 1);
  });
  dlg.addEventListener('close', function () {
    player.pause(); player.removeAttribute('src'); player.load();
    if (opener && opener.focus) opener.focus();
  });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) closePlayer(); });
  dlg.querySelectorAll('[data-vid-close]').forEach(function (b) { b.addEventListener('click', closePlayer); });

  /* ---------- featured ---------- */
  function renderFeatured(v) {
    if (!v) { featWrap.hidden = true; return; }
    featWrap.hidden = false;
    feat.textContent = '';
    var m = el('div', 'vl-feature__media');
    m.appendChild(media(v, 'vl-feature__frame'));
    m.appendChild(el('span', 'vl-feature__badge', 'Featured film'));
    var play = el('button', 'vl-feature__play');
    play.type = 'button'; play.setAttribute('aria-label', 'Play ' + v.title);
    play.addEventListener('click', function () { openPlayer(films, films.indexOf(v), play); });
    m.appendChild(play);
    m.appendChild(durBadge(v));
    var b = el('div', 'vl-feature__body');
    b.appendChild(el('p', 'vl-feature__kicker', 'Campus film · ' + v.category));
    var h = el('h3', 'vl-feature__title', v.title); h.id = 'vlFeatTitle';
    b.appendChild(h);
    if (v.description) b.appendChild(el('p', 'vl-feature__desc', v.description));
    var fm = el('p', 'vl-feature__meta'); setMetaDate(fm, v); b.appendChild(fm);
    var acts = el('div', 'vl-feature__actions');
    var watch = el('button', 'vl-btn vl-btn--solid', 'Watch film');
    watch.type = 'button';
    watch.addEventListener('click', function () { openPlayer(films, films.indexOf(v), watch); });
    acts.appendChild(watch);
    b.appendChild(acts);
    feat.appendChild(m); feat.appendChild(b);
  }

  /* ---------- filters ---------- */
  function categories() {
    var map = {};
    films.forEach(function (v) { map[v.category] = (map[v.category] || 0) + 1; });
    return Object.keys(map).sort().map(function (k) { return { name: k, n: map[k] }; });
  }
  function renderChips() {
    chipsBox.textContent = '';
    var mk = function (key, label, n) {
      var b = el('button', 'vl-chip', label);
      b.type = 'button';
      b.setAttribute('aria-pressed', String(state.cat === key));
      b.appendChild(el('span', null, String(n)));
      b.addEventListener('click', function () { state.cat = key; renderChips(); render(); });
      chipsBox.appendChild(b);
    };
    mk('all', 'All videos', films.length);
    categories().forEach(function (c) { mk(c.name, c.name, c.n); });
  }
  function visible() {
    var q = state.q.trim().toLowerCase();
    var list = films.filter(function (v) {
      if (state.cat !== 'all' && v.category !== state.cat) return false;
      if (!q) return true;
      return [v.title, v.description, v.category, v.date].join(' ').toLowerCase().indexOf(q) !== -1;
    });
    if (state.sort === 'new') list.sort(byNewest);
    else if (state.sort === 'old') list.sort(function (a, b) { return -byNewest(a, b); });
    else list.sort(function (a, b) { return a.title.localeCompare(b.title); });
    return list;
  }

  /* ---------- grid ---------- */
  function card(v, list) {
    var c = el('button', 'vl-card');
    c.type = 'button';
    c.setAttribute('aria-haspopup', 'dialog');
    c.setAttribute('aria-label', 'Play ' + v.title);
    var m = media(v, 'vl-card__media');
    m.appendChild(el('span', 'vl-card__play'));
    m.appendChild(durBadge(v));
    var b = el('span', 'vl-card__body');
    b.appendChild(el('span', 'vl-card__kicker', v.category));
    b.appendChild(el('span', 'vl-card__title', v.title));
    if (v.description) b.appendChild(el('span', 'vl-card__desc', v.description));
    var cm = el('span', 'vl-card__meta'); setMetaDate(cm, v); b.appendChild(cm);
    c.appendChild(m); c.appendChild(b);
    c.addEventListener('click', function () { openPlayer(list, list.indexOf(v), c); });
    return c;
  }
  function render() {
    var list = visible();
    grid.textContent = '';
    grid.classList.toggle('is-list', state.view === 'list');
    count.textContent = list.length === films.length
      ? 'Showing ' + films.length + ' video' + (films.length === 1 ? '' : 's')
      : 'Showing ' + list.length + ' of ' + films.length;
    if (!list.length) {
      status.textContent = 'No videos match your search. Try another category or word.';
      return;
    }
    status.textContent = '';
    list.forEach(function (v) { grid.appendChild(card(v, list)); });
  }

  /* ---------- shorts ---------- */
  function renderShorts() {
    if (!shorts.length) { shortsWrap.hidden = true; return; }
    shortsWrap.hidden = false;
    shortsBox.textContent = '';
    shorts.forEach(function (v) {
      var c = el('button', 'vl-short');
      c.type = 'button';
      c.setAttribute('aria-haspopup', 'dialog');
      c.setAttribute('aria-label', 'Play short: ' + v.title);
      c.appendChild(media(v, 'vl-short__media'));
      c.appendChild(el('span', 'vl-short__badge', 'Short'));
      c.appendChild(el('span', 'vl-short__play'));
      var b = el('span', 'vl-short__body');
      if (v.category) b.appendChild(el('span', 'vl-short__kicker', v.category));
      b.appendChild(el('span', 'vl-short__title', v.title));
      var row = el('span', 'vl-short__row');
      var sm = el('span', 'vl-short__meta'); setMetaDate(sm, v); row.appendChild(sm);
      row.appendChild(durBadge(v));
      b.appendChild(row);
      c.appendChild(b);
      c.addEventListener('click', function () { openPlayer(shorts, shorts.indexOf(v), c); });
      shortsBox.appendChild(c);
    });
  }

  /* ---------- controls ---------- */
  var t = null;
  search.addEventListener('input', function () {
    clearTimeout(t);
    t = setTimeout(function () { state.q = search.value; render(); }, 150);
  });
  sort.addEventListener('change', function () { state.sort = sort.value; render(); });
  function setView(v) {
    state.view = v;
    viewGrid.setAttribute('aria-pressed', String(v === 'grid'));
    viewList.setAttribute('aria-pressed', String(v === 'list'));
    render();
  }
  viewGrid.addEventListener('click', function () { setView('grid'); });
  viewList.addEventListener('click', function () { setView('list'); });

  /* ---------- load ---------- */
  fetch('/api/public/videos-data.php', { headers: { Accept: 'application/json' } })
    .then(function (r) { if (!r.ok) throw new Error(String(r.status)); return r.json(); })
    .then(function (d) {
      var all = d.videos || [];
      films = all.filter(function (v) { return v.kind !== 'short'; });
      shorts = all.filter(function (v) { return v.kind === 'short'; }).sort(byNewest);
      $('vlStatFilms').textContent = String(films.length);
      $('vlStatShorts').textContent = String(shorts.length);
      $('vlStatCats').textContent = String(categories().length);
      renderShorts();
      probeAll(all);
      if (!films.length) {
        status.textContent = 'No films have been published yet. Approved videos appear here.';
        renderFeatured(null);
        return;
      }
      renderFeatured(films.slice().sort(byNewest)[0]);
      toolbar.hidden = false;
      renderChips();
      render();
    })
    .catch(function () {
      status.textContent = 'The video library could not be loaded. Please try again later.';
      ['vlStatFilms', 'vlStatShorts', 'vlStatCats'].forEach(function (id) { $(id).textContent = '0'; });
    });
})();
