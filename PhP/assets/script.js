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
      var hue = 185 + Math.random() * 15;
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

/* ── Confirm before submitting destructive forms (event delete, etc.) ─ */
(function confirmDeleteForms() {
  document.addEventListener('submit', function(e) {
    var form = e.target;
    if (form.classList && form.classList.contains('js-confirm')) {
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    }
  });
})();

/* ── Manage page tabs: links work with plain reloads, JS makes them instant ─ */
(function manageTabs() {
  var root = document.querySelector('.manage-tabs');
  if (!root) return;
  var links = root.querySelectorAll('.manage-tab-btn');
  var panels = root.querySelectorAll('.manage-tab-panel');

  links.forEach(function(link) {
    link.addEventListener('click', function(e) {
      var target = link.getAttribute('data-tab-target');
      if (!target) return;
      e.preventDefault();
      links.forEach(function(l) { l.classList.toggle('active', l === link); });
      panels.forEach(function(p) { p.classList.toggle('active', p.getAttribute('data-tab-panel') === target); });
      if (window.history && window.history.replaceState) {
        window.history.replaceState(null, '', link.getAttribute('href'));
      }
    });
  });
})();

/* ── Temporary password box (Members tab): shown once, gone on X, tab switch or leaving the page ─ */
(function tempPasswordBox() {
  var box = document.getElementById('temp-password-box');
  if (!box) return;
  function removeBox() {
    if (box && box.parentNode) box.parentNode.removeChild(box);
    box = null;
  }
  var closeBtn = box.querySelector('.js-temp-password-close');
  if (closeBtn) closeBtn.addEventListener('click', removeBox);
  document.querySelectorAll('.manage-tab-btn').forEach(function(link) {
    link.addEventListener('click', removeBox);
  });
  // Removing it before the page is left also keeps it out of the back/forward cache.
  window.addEventListener('pagehide', removeBox);
})();

/* ── Library search: instant filter as you type; the plain GET form still
   works without JS (submit/Enter reloads with server-side filtering) ─ */
(function librarySearch() {
  // Live filtering for every search form marked .js-library-filter (public library + manage catalog).
  // Each filtered element carries data-type / data-genre and contains .card-title / .card-text.
  document.querySelectorAll('.js-library-filter').forEach(function(form) {
    var input = form.querySelector('.js-filter-q');
    var typeSelect = form.querySelector('.js-filter-type');
    var genreSelect = form.querySelector('.js-filter-genre');
    var items = document.querySelectorAll(form.getAttribute('data-items'));
    var noResults = document.getElementById(form.getAttribute('data-no-results'));
    if (!input || !items.length) return;

    function filter() {
      var q = input.value.trim().toLowerCase();
      var type = typeSelect ? typeSelect.value : '';
      var genre = genreSelect ? genreSelect.value : '';
      var visibleCount = 0;
      items.forEach(function(item) {
        var title = item.querySelector('.card-title');
        var text = item.querySelector('.card-text');
        var haystack = ((title ? title.textContent : '') + ' ' + (text ? text.textContent : '')).toLowerCase();
        var match = (q === '' || haystack.indexOf(q) !== -1)
          && (type === '' || item.getAttribute('data-type') === type)
          && (genre === '' || item.getAttribute('data-genre') === genre);
        item.style.display = match ? '' : 'none';
        if (match) visibleCount++;
      });
      if (noResults) {
        noResults.style.display = visibleCount === 0 ? '' : 'none';
      }
      syncUrl();
    }

    // Mirror the live filters in the address bar, so a reload — or the POST of a
    // Reserve / Save button below — comes back to the same filtered list.
    function syncUrl() {
      if (!window.history || !window.history.replaceState || !window.URLSearchParams || !window.FormData) return;
      var params = new URLSearchParams();
      new FormData(form).forEach(function(value, key) {
        if (value !== '') params.append(key, value);
      });
      window.history.replaceState(null, '', 'index.php?' + params.toString());
    }

    items.forEach(function(item) {
      item.querySelectorAll('form[method="post"]').forEach(function(itemForm) {
        itemForm.addEventListener('submit', function() {
          itemForm.action = window.location.href;
        });
      });
    });

    input.addEventListener('input', filter);
    if (typeSelect) typeSelect.addEventListener('change', filter);
    if (genreSelect) genreSelect.addEventListener('change', filter);
  });
})();

/* ── Calendar day click → create-event popup; card/pill click → edit popup ─ */
(function eventCreateModal() {
  var modal = document.getElementById('event-create-modal');
  var grid = document.querySelector('.cal-grid');
  if (!modal) return;

  var form = document.getElementById('popup-event-form');
  var dateInput = document.getElementById('popup-event-date');
  var nameInput = document.getElementById('popup-event-name');
  var hourInput = document.getElementById('popup-event-hour');
  var tableSelect = document.getElementById('popup-event-table');
  var gameSelect = document.getElementById('popup-event-game');
  var descriptionInput = document.getElementById('popup-event-description');
  var maxPlayersSelect = document.getElementById('popup-event-max-players');
  var isPublicCheckbox = document.getElementById('popup-event-is-public');
  var signupRow = document.getElementById('popup-event-signup-row');
  var actionInput = document.getElementById('popup-event-action');
  var indexInput = document.getElementById('popup-event-index');
  var heading = document.getElementById('event-create-heading');
  var submitBtn = document.getElementById('popup-event-submit-btn');
  var closeBtn = document.getElementById('event-create-close');

  var createTitle = heading ? heading.textContent : '';
  var createLabel = submitBtn ? submitBtn.textContent : '';

  function showModal() {
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
  }
  function closeModal() {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  function openModal(dateStr) {
    if (form) form.reset();
    if (signupRow) signupRow.style.display = '';
    if (heading) heading.textContent = createTitle;
    if (submitBtn) submitBtn.textContent = createLabel;
    if (dateInput && dateStr) dateInput.value = dateStr;
    showModal();
  }

  function readEventData(el) {
    return {
      index: el.getAttribute('data-event-index'),
      date: el.getAttribute('data-event-date'),
      name: el.getAttribute('data-event-name'),
      hour: el.getAttribute('data-event-hour'),
      table: el.getAttribute('data-event-table'),
      description: el.getAttribute('data-event-description'),
      maxPlayers: el.getAttribute('data-event-max-players'),
      isPublic: el.getAttribute('data-event-is-public'),
      game: el.getAttribute('data-event-game')
    };
  }

  function openEditModal(data) {
    if (form) form.reset();
    if (actionInput) actionInput.value = 'edit_event';
    if (indexInput) indexInput.value = data.index || '';
    if (dateInput) dateInput.value = data.date || '';
    if (nameInput) nameInput.value = data.name || '';
    if (hourInput) hourInput.value = data.hour || '';
    if (tableSelect) tableSelect.value = data.table || '1';
    if (descriptionInput) descriptionInput.value = data.description || '';
    if (maxPlayersSelect) maxPlayersSelect.value = data.maxPlayers || '';
    if (isPublicCheckbox) isPublicCheckbox.checked = data.isPublic !== '0';
    if (gameSelect) {
      gameSelect.value = '';
      Array.prototype.forEach.call(gameSelect.options, function(opt) {
        if (data.game && opt.textContent === data.game) gameSelect.value = opt.value;
      });
    }
    if (signupRow) signupRow.style.display = 'none';
    if (heading) heading.textContent = heading.getAttribute('data-title-edit') || createTitle;
    if (submitBtn) submitBtn.textContent = submitBtn.getAttribute('data-label-edit') || createLabel;
    showModal();
  }

  if (grid) {
    grid.querySelectorAll('.cal-cell[data-date]').forEach(function(cell) {
      cell.classList.add('cal-cell-clickable');
    });

    grid.addEventListener('click', function(e) {
      var pill = e.target.closest('.cal-event-pill');
      if (pill) {
        if (pill.classList.contains('cal-event-pill-editable')) {
          e.preventDefault();
          openEditModal(readEventData(pill));
        }
        return; // otherwise let the pill link navigate normally
      }
      var cell = e.target.closest('.cal-cell[data-date]');
      if (!cell) return;
      openModal(cell.getAttribute('data-date'));
    });
  }

  document.querySelectorAll('.event-detail-card-editable').forEach(function(card) {
    card.addEventListener('click', function(e) {
      if (e.target.closest('button, form, a')) return;
      openEditModal(readEventData(card));
    });
  });

  if (closeBtn) closeBtn.addEventListener('click', closeModal);

  // Only close on a press-and-release that both start on the overlay itself —
  // otherwise dragging to select text/options inside the modal (mouseup can
  // land on the overlay) would close the popup mid-interaction.
  var overlayMouseDown = false;
  modal.addEventListener('mousedown', function(e) {
    overlayMouseDown = e.target === modal;
  });
  modal.addEventListener('click', function(e) {
    if (e.target === modal && overlayMouseDown) closeModal();
    overlayMouseDown = false;
  });
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
  });
})();

/* ── Date inputs: open the picker no matter where the field is clicked ─ */
(function dateInputFullClick() {
  document.addEventListener('click', function(e) {
    var input = e.target.closest && e.target.closest('input[type="date"]');
    if (input && typeof input.showPicker === 'function') {
      try { input.showPicker(); } catch (err) { /* picker already open, etc. */ }
    }
  });
})();

/* ── Keep the scroll position across a POST (Reserve, Approve, Save …) ──────
   The page still reloads (so every count and status is fresh), but comes back
   to where you were. Only restores when the response is the same page
   (?page=…), so e.g. logging in still lands at the top of Manage. Messages
   marked .js-flash, normally at the top of the page, are then also shown as a
   short floating notice, since you would not see them otherwise. */
(function keepScrollAcrossPost() {
  var KEY = 'portal-scroll-restore';
  function pageOf(url) {
    var m = /[?&]page=([a-z]+)/.exec(url || '');
    return m ? m[1] : 'home';
  }

  // On window (bubble phase) so it runs after the document-level confirm() handler:
  // a cancelled confirm leaves defaultPrevented set and nothing is stored.
  window.addEventListener('submit', function(e) {
    var form = e.target;
    if (e.defaultPrevented || !form || (form.getAttribute('method') || '').toLowerCase() !== 'post') return;
    try {
      sessionStorage.setItem(KEY, JSON.stringify({
        page: pageOf(form.getAttribute('action') || window.location.href),
        y: window.scrollY,
        at: Date.now()
      }));
    } catch (err) { /* storage unavailable — just reload at the top */ }
  });

  var saved = null;
  try {
    saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
    sessionStorage.removeItem(KEY);
  } catch (err) { saved = null; }
  if (!saved || Date.now() - saved.at > 15000 || saved.page !== pageOf(window.location.href)) return;

  if ('scrollRestoration' in window.history) window.history.scrollRestoration = 'manual';
  window.scrollTo(0, saved.y);

  if (saved.y < 200) return; // near the top the message is visible anyway
  var flash = document.querySelector('.js-flash');
  if (!flash || !flash.textContent.trim()) return;
  var note = document.createElement('div');
  note.className = 'flash-floating';
  note.setAttribute('role', 'status');
  note.textContent = flash.textContent.trim();
  document.body.appendChild(note);
  setTimeout(function() { note.classList.add('flash-hide'); }, 3500);
  setTimeout(function() { if (note.parentNode) note.parentNode.removeChild(note); }, 4200);
})();

/* ── Navigation alerts: the X on GM/Admin alerts only hides them ─────────────
   Remembered per browser tab (sessionStorage) under the alert's key, which
   includes the count — so the alert returns as soon as something new arrives,
   and in a new session. (Members' own notices are cleared on the server.) */
(function navAlertHide() {
  var KEY = 'portal-hidden-alerts';
  var hidden = [];
  try { hidden = JSON.parse(sessionStorage.getItem(KEY) || '[]'); } catch (err) { hidden = []; }
  document.querySelectorAll('.nav-bell-item[data-alert-key]').forEach(function(item) {
    var key = item.getAttribute('data-alert-key');
    if (hidden.indexOf(key) !== -1) { item.hidden = true; return; }
    var btn = item.querySelector('.js-alert-hide');
    if (!btn) return;
    btn.addEventListener('click', function() {
      item.hidden = true;
      hidden.push(key);
      try { sessionStorage.setItem(KEY, JSON.stringify(hidden)); } catch (err) { /* hide just for now */ }
    });
  });
})();
