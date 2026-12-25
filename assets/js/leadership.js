/* About page: "Read Full Message" dialogs (native <dialog>: Esc closes,
   focus is trapped while open). Focus returns to the button that opened it. */
(function () {
  'use strict';
  var openers = new Map();
  document.querySelectorAll('[data-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var dlg = document.getElementById(btn.getAttribute('data-open'));
      if (!dlg) return;
      openers.set(dlg, btn);
      if (typeof dlg.showModal === 'function') dlg.showModal();
      else dlg.setAttribute('open', '');
    });
  });
  document.querySelectorAll('dialog.ed-dialog').forEach(function (dlg) {
    dlg.querySelectorAll('[data-close]').forEach(function (c) {
      c.addEventListener('click', function () { dlg.close(); });
    });
    dlg.addEventListener('click', function (e) {
      if (e.target === dlg) dlg.close();   /* click on the backdrop */
    });
    dlg.addEventListener('close', function () {
      var b = openers.get(dlg);
      if (b) b.focus();
    });
  });
})();
