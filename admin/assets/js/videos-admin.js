/* Video library admin: upload progress bar, auto thumbnail, thumbnail preview.
   External file on purpose: the admin CSP blocks inline scripts. */
(function () {
  'use strict';
  var form = document.querySelector('[data-vd-form]');
  if (!form) return;

  var fileInput = form.querySelector('[data-vd-video]');
  var thumbInput = form.querySelector('[data-vd-thumb]');
  var preview = form.querySelector('[data-vd-preview]');
  var progress = form.querySelector('[data-vd-progress]');
  var fill = form.querySelector('[data-vd-fill]');
  var text = form.querySelector('[data-vd-progress-text]');
  var buttons = form.querySelectorAll('button[name="action"]');
  var customThumb = false;
  var nameOut = form.querySelector('[data-vd-name]');
  var thumbNameOut = form.querySelector('[data-vd-thumb-name]');
  function showName(input, out, fallback) {
    if (!input || !out) return;
    input.addEventListener('change', function () {
      var f = input.files && input.files[0];
      out.textContent = f ? f.name : fallback;
      out.classList.toggle('is-chosen', !!f);
    });
  }
  showName(fileInput, nameOut, nameOut ? nameOut.textContent : 'No file chosen');
  showName(thumbInput, thumbNameOut, 'No image chosen');
  var previewUrl = null;

  function setPreview(src) {
    if (!preview) return;
    preview.textContent = '';
    if (src) {
      var img = document.createElement('img');
      img.alt = 'Thumbnail preview';
      img.src = src;
      preview.appendChild(img);
    } else {
      preview.appendChild(document.createTextNode('No thumbnail yet'));
    }
  }

  if (thumbInput) {
    thumbInput.addEventListener('change', function () {
      var f = thumbInput.files && thumbInput.files[0];
      customThumb = !!f;
      if (f) {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(f);
        setPreview(previewUrl);
      }
    });
  }

  // Capture a frame from the chosen video as the default thumbnail.
  if (fileInput) {
    fileInput.addEventListener('change', function () {
      var f = fileInput.files && fileInput.files[0];
      if (!f || customThumb || !thumbInput || typeof DataTransfer === 'undefined') return;
      var url = URL.createObjectURL(f);
      var v = document.createElement('video');
      v.muted = true; v.preload = 'auto'; v.playsInline = true;
      v.src = url;
      var done = function () { URL.revokeObjectURL(url); };
      v.addEventListener('error', done);
      v.addEventListener('loadeddata', function () {
        var t = Math.min(1, (v.duration || 1) / 2);
        v.currentTime = t;
      });
      v.addEventListener('seeked', function () {
        try {
          var c = document.createElement('canvas');
          var w = Math.min(960, v.videoWidth || 640);
          c.width = w; c.height = Math.round(w * (v.videoHeight || 360) / (v.videoWidth || 640));
          c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
          c.toBlob(function (blob) {
            done();
            if (!blob || customThumb) return;
            var dt = new DataTransfer();
            dt.items.add(new File([blob], 'frame.jpg', { type: 'image/jpeg' }));
            thumbInput.files = dt.files;
            if (thumbNameOut) { thumbNameOut.textContent = 'Frame captured from the video'; thumbNameOut.classList.add('is-chosen'); }
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(blob);
            setPreview(previewUrl);
          }, 'image/jpeg', 0.86);
        } catch (e) { done(); }
      });
    });
  }

  function setBusy(on) {
    buttons.forEach(function (b) { b.disabled = on; });
  }

  function showProgress(pct, label) {
    if (!progress) return;
    progress.classList.add('is-active');
    fill.style.width = pct + '%';
    text.textContent = label;
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var submitter = ev.submitter || null;
    var fd;
    try { fd = new FormData(form, submitter); } catch (e) { fd = new FormData(form); }
    if (submitter && submitter.name && !fd.has(submitter.name)) fd.append(submitter.name, submitter.value);

    var hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
    if (fileInput && fileInput.hasAttribute('required') && !hasFile) {
      alert('Choose a video file first.');
      return;
    }
    setBusy(true);
    showProgress(0, 'Uploading… 0%');

    var xhr = new XMLHttpRequest();
    xhr.open('POST', form.getAttribute('action') || window.location.href, true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.upload.onprogress = function (e) {
      if (!e.lengthComputable) return;
      var pct = Math.round((e.loaded / e.total) * 100);
      if (pct < 100) showProgress(pct, 'Uploading… ' + pct + '%');
      else showProgress(100, 'Upload complete. Saving on the server…');
    };
    xhr.upload.onload = function () { showProgress(100, 'Saving on the server…'); };
    xhr.onload = function () {
      var finalUrl = xhr.responseURL || '';
      if (xhr.status >= 200 && xhr.status < 400 && finalUrl && finalUrl.indexOf('/admin/videos/') !== -1 && finalUrl.indexOf('/create') === -1 && finalUrl.indexOf('/edit') === -1) {
        window.location.href = finalUrl;
        return;
      }
      // Validation errors come back as a full page: show it in place.
      if (xhr.responseText) {
        document.open();
        document.write(xhr.responseText);
        document.close();
        return;
      }
      setBusy(false);
      showProgress(0, 'Something went wrong. Please try again.');
    };
    xhr.onerror = function () {
      setBusy(false);
      showProgress(0, 'The upload was interrupted. Check your connection and try again.');
    };
    xhr.ontimeout = xhr.onerror;
    xhr.timeout = 0;
    xhr.send(fd);
  });
})();
