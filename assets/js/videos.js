/* Video library (public): loads approved videos and plays them in a native dialog. */
(function () {
  'use strict';
  var grid = document.getElementById('vidGrid');
  var status = document.getElementById('vidStatus');
  var dlg = document.getElementById('vidDialog');
  var player = document.getElementById('vidPlayer');
  if (!grid || !dlg || !player) return;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  function open(v, opener) {
    document.getElementById('vidDialogTitle').textContent = v.title;
    document.getElementById('vidDialogMeta').textContent = [v.date, v.category].filter(Boolean).join(' · ');
    document.getElementById('vidDialogDesc').textContent = v.description || '';
    player.poster = v.thumb || '';
    player.src = v.url;
    dlg.showModal();
    dlg._opener = opener;
  }

  function close() {
    if (dlg.open) dlg.close();
  }

  dlg.addEventListener('close', function () {
    player.pause();
    player.removeAttribute('src');
    player.load();
    if (dlg._opener && dlg._opener.focus) dlg._opener.focus();
  });
  dlg.addEventListener('click', function (e) {
    if (e.target === dlg) close();
  });
  dlg.querySelectorAll('[data-vid-close]').forEach(function (b) {
    b.addEventListener('click', close);
  });

  function render(list) {
    grid.textContent = '';
    if (!list.length) {
      status.textContent = 'No videos have been published yet. Approved videos appear here.';
      return;
    }
    status.textContent = '';
    list.forEach(function (v) {
      var card = el('button', 'vid-card');
      card.type = 'button';
      card.setAttribute('aria-haspopup', 'dialog');
      var media = el('span', 'vid-card__media');
      if (v.thumb) {
        var img = document.createElement('img');
        img.src = v.thumb; img.alt = ''; img.loading = 'lazy'; img.width = 640; img.height = 360;
        media.appendChild(img);
      } else {
        var preview = document.createElement('video');
        preview.muted = true; preview.preload = 'metadata'; preview.playsInline = true;
        preview.src = v.url + '#t=0.5';
        preview.setAttribute('aria-hidden', 'true');
        media.appendChild(preview);
      }
      if (v.category) media.appendChild(el('span', 'vid-card__chip', v.category));
      media.appendChild(el('span', 'vid-card__play'));
      var body = el('span', 'vid-card__body');
      body.appendChild(el('span', 'vid-card__title', v.title));
      if (v.description) body.appendChild(el('span', 'vid-card__desc', v.description));
      body.appendChild(el('span', 'vid-card__meta', [v.date, v.size].filter(Boolean).join(' · ')));
      card.appendChild(media);
      card.appendChild(body);
      card.addEventListener('click', function () { open(v, card); });
      grid.appendChild(card);
    });
  }

  fetch('/api/public/videos-data.php', { headers: { Accept: 'application/json' } })
    .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
    .then(function (d) { render(d.videos || []); })
    .catch(function () { status.textContent = 'The video library could not be loaded. Please try again later.'; });
})();
