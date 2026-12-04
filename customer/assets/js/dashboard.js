(function () {
  'use strict';

  var dataEl = document.getElementById('cdData');
  var data = dataEl ? JSON.parse(dataEl.textContent) : {};
  var modal = document.getElementById('cdModal');
  var title = document.getElementById('cdModalTitle');
  var body = document.getElementById('cdModalBody');

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }
  function open(t) { title.textContent = t; body.innerHTML = ''; modal.hidden = false; document.body.classList.add('cd-lock'); }
  function close() { modal.hidden = true; document.body.classList.remove('cd-lock'); }

  function find(id) {
    var all = (data.history || []).slice();
    if (data.next) all.push(data.next);
    for (var i = 0; i < all.length; i++) if (all[i].id === id) return all[i];
    return null;
  }

  function hidden(form, name, value) {
    var i = document.createElement('input');
    i.type = 'hidden'; i.name = name; i.value = value;
    form.appendChild(i);
  }
  function actionForm(action, id) {
    var f = document.createElement('form');
    f.method = 'post'; f.action = data.action;
    hidden(f, 'csrf', data.csrf); hidden(f, 'action', action); hidden(f, 'appointment_id', String(id));
    return f;
  }
  function buttons(form, items) {
    var row = el('div', 'cd-modal-actions');
    items.forEach(function (it) { row.appendChild(it); });
    form.appendChild(row);
  }
  function btn(cls, text, type) { var b = el('button', 'lp-btn ' + cls, text); b.type = type || 'button'; return b; }

  function showDetails(a) {
    open(a.service + ' · ' + a.code);
    var dl = el('dl', 'cd-dl');
    [['Date', a.date], ['Time', a.time], ['Therapist', a.therapist], ['Room', a.room], ['Status', a.status], ['Payment', a.payment],
     ['Guests', String(a.guests)], ['Total', a.total], ['Paid', a.paid], ['Balance', a.balance]].forEach(function (r) {
      var d = el('div'); d.appendChild(el('dt', null, r[0])); d.appendChild(el('dd', null, r[1])); dl.appendChild(d);
    });
    body.appendChild(dl);
    if (a.description) body.appendChild(el('p', null, a.description));
    var row = el('div', 'cd-modal-actions');
    var c = btn('lp-btn-line', 'Close'); c.addEventListener('click', close); row.appendChild(c);
    body.appendChild(row);
  }

  function showCancel(a) {
    open('Cancel Reservation');
    body.appendChild(el('p', null, 'Cancel ' + a.service + ' on ' + a.date + ' at ' + a.time + '?'));
    if (data.cancelMsg) body.appendChild(el('div', 'cd-note', data.cancelMsg));
    var f = actionForm('cancel', a.id);
    var keep = btn('lp-btn-line', 'Keep Reservation');
    keep.addEventListener('click', close);
    var go = btn('lp-btn-danger', 'Yes, Cancel', 'submit');
    f.addEventListener('submit', function () { go.disabled = true; });
    buttons(f, [keep, go]);
    body.appendChild(f);
  }

  function showReschedule(a) {
    open('Reschedule Appointment');
    body.appendChild(el('p', null, a.service + ' · currently ' + a.date + ', ' + a.time + '. Choose a new date to see the open times.'));
    if (data.reschedMsg) body.appendChild(el('div', 'cd-note', data.reschedMsg));
    var f = actionForm('reschedule', a.id);
    var wrap1 = el('div', 'cd-field'); wrap1.appendChild(el('label', null, 'New date'));
    var date = document.createElement('input'); date.type = 'date'; date.name = 'date'; date.min = data.today; date.required = true;
    wrap1.appendChild(date);
    var wrap2 = el('div', 'cd-field'); wrap2.appendChild(el('label', null, 'Available times'));
    var sel = document.createElement('select'); sel.name = 'start'; sel.required = true; sel.disabled = true;
    var ph = document.createElement('option'); ph.value = ''; ph.textContent = 'Choose a date first'; sel.appendChild(ph);
    wrap2.appendChild(sel);
    var msg = el('p', 'cd-slot-msg');
    f.appendChild(wrap1); f.appendChild(wrap2); f.appendChild(msg);
    var cancel = btn('lp-btn-line', 'Close'); cancel.addEventListener('click', close);
    var ok = btn('lp-btn-purple', 'Confirm New Time', 'submit'); ok.disabled = true;
    buttons(f, [cancel, ok]);
    body.appendChild(f);

    date.addEventListener('change', function () {
      sel.innerHTML = ''; sel.disabled = true; ok.disabled = true; msg.textContent = '';
      if (!date.value) return;
      var o = document.createElement('option'); o.textContent = 'Checking availability…'; sel.appendChild(o);
      fetch(data.slots + '?appointment_id=' + a.id + '&date=' + encodeURIComponent(date.value), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          sel.innerHTML = '';
          if (!d.ok || !d.slots.length) {
            var n = document.createElement('option'); n.value = ''; n.textContent = 'No open times'; sel.appendChild(n);
            msg.textContent = d.error || d.message || 'No open times on that date.';
            return;
          }
          var first = document.createElement('option'); first.value = ''; first.textContent = 'Select a time'; sel.appendChild(first);
          d.slots.forEach(function (s) { var x = document.createElement('option'); x.value = s.start; x.textContent = s.label; sel.appendChild(x); });
          sel.disabled = false;
        })
        .catch(function () { sel.innerHTML = ''; msg.textContent = 'Could not load times. Please try again.'; });
    });
    sel.addEventListener('change', function () { ok.disabled = !sel.value; });
    f.addEventListener('submit', function (e) { if (!date.value || !sel.value) { e.preventDefault(); return; } ok.disabled = true; });
  }

  function field(label, name, type, value, attrs) {
    var w = el('div', 'cd-field');
    var l = el('label', null, label); l.setAttribute('for', 'pf_' + name); w.appendChild(l);
    var i;
    if (type === 'select') {
      i = document.createElement('select');
      ['', 'Female', 'Male', 'Non-binary', 'Prefer not to say'].forEach(function (g) {
        var o = document.createElement('option'); o.value = g; o.textContent = g || 'Prefer not to answer';
        if (g === value) o.selected = true; i.appendChild(o);
      });
    } else {
      i = document.createElement('input'); i.type = type; i.value = value || '';
    }
    i.id = 'pf_' + name; i.name = name;
    Object.keys(attrs || {}).forEach(function (k) { i.setAttribute(k, attrs[k]); });
    w.appendChild(i);
    return w;
  }

  function showProfile() {
    var p = data.profile || {};
    open('Update Profile');
    var f = document.createElement('form');
    f.method = 'post'; f.action = data.profileAction; f.noValidate = true; f.enctype = 'multipart/form-data';
    hidden(f, 'csrf', data.csrf);
    var pw = el('div', 'cd-photo');
    var prev = el('span', 'cd-photo-prev');
    function showPrev(src) {
      prev.innerHTML = '';
      if (src) { var im = document.createElement('img'); im.src = src; im.alt = ''; prev.appendChild(im); }
      else prev.textContent = p.initials || '';
    }
    showPrev(p.photo);
    var pf = field('Profile picture (JPG, PNG or WebP, up to 2 MB)', 'profile_photo', 'file', '', { accept: 'image/jpeg,image/png,image/webp' });
    pw.appendChild(prev); pw.appendChild(pf);
    f.appendChild(pw);
    var removeBox = null;
    if (p.photo) {
      var rl = el('label', 'cd-check');
      removeBox = document.createElement('input'); removeBox.type = 'checkbox'; removeBox.name = 'remove_photo'; removeBox.value = '1';
      rl.appendChild(removeBox); rl.appendChild(document.createTextNode(' Remove my current picture'));
      f.appendChild(rl);
    }
    var photoInput = pf.querySelector('input');
    photoInput.addEventListener('change', function () {
      var file = photoInput.files && photoInput.files[0];
      if (!file) { showPrev(p.photo); return; }
      if (removeBox) removeBox.checked = false;
      var r = new FileReader(); r.onload = function () { showPrev(r.result); }; r.readAsDataURL(file);
    });
    f.appendChild(field('First name', 'first_name', 'text', p.first_name, { required: 'required', maxlength: '80', autocomplete: 'given-name' }));
    f.appendChild(field('Last name', 'last_name', 'text', p.last_name, { required: 'required', maxlength: '80', autocomplete: 'family-name' }));
    f.appendChild(field('Email address', 'email', 'email', p.email, { required: 'required', maxlength: '150', autocomplete: 'email' }));
    f.appendChild(field('Contact telephone', 'phone', 'tel', p.phone, { required: 'required', maxlength: '30', autocomplete: 'tel' }));
    f.appendChild(field('Date of birth', 'date_of_birth', 'date', p.date_of_birth, { max: data.today }));
    f.appendChild(field('Gender', 'gender', 'select', p.gender));
    f.appendChild(field('Address', 'address', 'text', p.address, { maxlength: '255', autocomplete: 'street-address' }));
    var msg = el('p', 'cd-slot-msg'); f.appendChild(msg);
    var cancel = btn('lp-btn-line', 'Close'); cancel.addEventListener('click', close);
    var save = btn('lp-btn-purple', 'Save Changes', 'submit');
    buttons(f, [cancel, save]);
    body.appendChild(f);
    f.addEventListener('submit', function (e) {
      var v = window.CuValidate, err = '';
      if (!f.first_name.value.trim()) err = 'Enter your first name.';
      else if (!f.last_name.value.trim()) err = 'Enter your last name.';
      else if (v && !v.email(f.email.value.trim())) err = 'Enter a valid email address.';
      else if (v && !v.phone(f.phone.value.trim())) err = 'Enter a valid phone number.';
      else if (f.date_of_birth.value && f.date_of_birth.value > data.today) err = 'Date of birth cannot be in the future.';
      else if (photoInput.files && photoInput.files[0]) {
        var pfile = photoInput.files[0];
        if (['image/jpeg', 'image/png', 'image/webp'].indexOf(pfile.type) === -1) err = 'Photo must be a JPG, PNG or WebP image.';
        else if (pfile.size > 2097152) err = 'The photo must be 2 MB or smaller.';
      }
      if (err) { e.preventDefault(); msg.textContent = err; return; }
      save.disabled = true;
    });
  }

  document.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('[data-profile]'))) showProfile();
    else if ((t = e.target.closest('[data-view]'))) { var a = find(parseInt(t.getAttribute('data-view'), 10)); if (a) showDetails(a); }
    else if ((t = e.target.closest('[data-cancel]'))) { if (data.next) showCancel(data.next); }
    else if ((t = e.target.closest('[data-reschedule]'))) { if (data.next) showReschedule(data.next); }
    else if (e.target.closest('[data-close]') || e.target === modal) close();
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });

  /* Visit history: latest 5 by default, "View All Visits" reveals everything in pages of 10. Filters apply first. */
  var filters = document.querySelectorAll('.cd-filters button');
  var rows = Array.prototype.slice.call(document.querySelectorAll('.cd-table tbody tr'));
  var none = document.querySelector('.cd-none');
  var foot = document.querySelector('.cd-history-foot');
  var viewAll = document.querySelector('[data-viewall]');
  var pager = document.querySelector('.cd-pager');
  var count = document.querySelector('.cd-count');
  var RECENT = 5, PER_PAGE = 10;
  var state = { filter: 'all', all: false, page: 1 };

  function pagerBtn(label, page, opts) {
    var b = document.createElement('button');
    b.type = 'button';
    b.textContent = label;
    opts = opts || {};
    if (opts.disabled) b.disabled = true;
    if (opts.active) { b.classList.add('active'); b.setAttribute('aria-current', 'page'); }
    if (opts.aria) b.setAttribute('aria-label', opts.aria);
    if (opts.cls) b.className += (b.className ? ' ' : '') + opts.cls;
    b.addEventListener('click', function () {
      if (opts.recent) { state.all = false; state.page = 1; } else { state.page = page; }
      render(true);
    });
    return b;
  }

  function render(scroll) {
    var matches = rows.filter(function (r) { return state.filter === 'all' || r.getAttribute('data-status') === state.filter; });
    var total = matches.length;
    var pages = Math.max(1, Math.ceil(total / PER_PAGE));
    if (state.page > pages) state.page = pages;
    var start = 0, end = Math.min(total, RECENT);
    if (state.all) { start = (state.page - 1) * PER_PAGE; end = Math.min(total, start + PER_PAGE); }
    rows.forEach(function (r) { r.hidden = true; });
    matches.forEach(function (r, i) { r.hidden = !(i >= start && i < end); });
    if (none) none.hidden = total !== 0;
    if (!foot) return;
    foot.hidden = total <= RECENT;
    viewAll.hidden = state.all;
    pager.hidden = !state.all;
    count.textContent = total > RECENT ? ('Showing ' + (start + 1) + '–' + end + ' of ' + total + ' visit' + (total === 1 ? '' : 's')) : '';
    pager.innerHTML = '';
    if (state.all) {
      pager.appendChild(pagerBtn('‹ Prev', state.page - 1, { disabled: state.page === 1, aria: 'Previous page' }));
      for (var p = 1; p <= pages; p++) pager.appendChild(pagerBtn(String(p), p, { active: p === state.page, aria: 'Page ' + p }));
      pager.appendChild(pagerBtn('Next ›', state.page + 1, { disabled: state.page === pages, aria: 'Next page' }));
      pager.appendChild(pagerBtn('Show Recent Only', 1, { recent: true, cls: 'cd-pager-recent' }));
    }
    if (scroll) {
      var head = document.querySelector('.cd-history-head');
      if (head) head.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  filters.forEach(function (b) {
    b.addEventListener('click', function () {
      filters.forEach(function (x) { x.classList.toggle('active', x === b); });
      state.filter = b.getAttribute('data-filter');
      state.page = 1;
      render(false);
    });
  });
  if (viewAll) viewAll.addEventListener('click', function () { state.all = true; state.page = 1; render(false); });
  if (rows.length) render(false);
})();