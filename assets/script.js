/* ── Ember particle generator ───────────────────────────────── */
(function spawnEmbers() {
  // Dash re-renders, so wait for the DOM element to exist
  function init() {
    var container = document.getElementById('embers');
    if (!container) { setTimeout(init, 200); return; }

    var count = 28;
    for (var i = 0; i < count; i++) {
      var el = document.createElement('div');
      el.className = 'ember';
      var side = Math.random() < 0.5;
      el.style.left = side
        ? (Math.random() * 18) + '%'
        : (78 + Math.random() * 18) + '%';
      el.style.animationDuration = (6 + Math.random() * 8) + 's';
      el.style.animationDelay    = (Math.random() * 10) + 's';
      var size = (2 + Math.random() * 3) + 'px';
      el.style.width  = size;
      el.style.height = size;
      var hue = 10 + Math.random() * 40;
      var lit = 55 + Math.random() * 20;
      el.style.background  = 'hsl(' + hue + ',100%,' + lit + '%)';
      el.style.boxShadow   = '0 0 6px 2px hsl(' + hue + ',100%,60%)';
      container.appendChild(el);
    }
  }
  init();
})();

/* ── Nav active link on scroll ──────────────────────────────── */
(function navScroll() {
  function init() {
    var sections = document.querySelectorAll('section[id]');
    var navLinks = document.querySelectorAll('#main-nav a[href^="#"]');
    if (!sections.length || !navLinks.length) { setTimeout(init, 300); return; }

    var observer = new IntersectionObserver(function(entries) {
      entries.forEach(function(entry) {
        if (entry.isIntersecting) {
          navLinks.forEach(function(a) { a.classList.remove('active'); });
          var active = document.querySelector('#main-nav a[href="#' + entry.target.id + '"]');
          if (active) active.classList.add('active');
        }
      });
    }, { threshold: 0.35 });

    sections.forEach(function(s) { observer.observe(s); });
  }
  init();
})();
