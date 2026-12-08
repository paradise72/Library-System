(function () {
  var doc = document, root = doc.documentElement;

  // Theme toggle
  var themeBtn = doc.getElementById('themeBtn');
  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      var dark = root.dataset.theme === 'dark' ||
        (!root.dataset.theme && window.matchMedia('(prefers-color-scheme: dark)').matches);
      var next = dark ? 'light' : 'dark';
      root.dataset.theme = next;
      try { localStorage.setItem('theme', next); } catch (e) {}
    });
  }

  // Mobile nav
  var menuBtn = doc.getElementById('menuBtn'), scrim = doc.getElementById('scrim');
  if (menuBtn) menuBtn.addEventListener('click', function () { doc.body.classList.toggle('nav-open'); });
  if (scrim) scrim.addEventListener('click', function () { doc.body.classList.remove('nav-open'); });

  // Confirm dialogs on forms
  doc.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // Prevent double submits
  doc.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var b = f.querySelector('button[type=submit]');
      if (b) setTimeout(function () { b.disabled = true; }, 0);
    });
  });

  // Password visibility
  doc.querySelectorAll('[data-pw]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = b.parentNode.querySelector('input');
      i.type = i.type === 'password' ? 'text' : 'password';
    });
  });

  // Live filter for <select size> lists
  doc.querySelectorAll('.mini-filter').forEach(function (inp) {
    var sel = doc.querySelector(inp.getAttribute('data-filter'));
    if (!sel) return;
    inp.addEventListener('input', function () {
      var q = inp.value.toLowerCase();
      Array.prototype.forEach.call(sel.options, function (o) {
        o.hidden = q && o.text.toLowerCase().indexOf(q) === -1;
      });
    });
    var chosen = sel.querySelector('option[selected]');
    if (chosen) chosen.scrollIntoView({ block: 'nearest' });
  });

  // Auto-dismiss success toasts
  doc.querySelectorAll('.toast-success').forEach(function (t) {
    setTimeout(function () { t.classList.add('hide'); setTimeout(function () { t.remove(); }, 450); }, 5000);
  });
})();
