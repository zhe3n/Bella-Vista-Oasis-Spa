(function () {
  'use strict';
  var BV = window.BV = window.BV || {};
  function $(id) { return document.getElementById(id); }
  var pick = $('bkPick'), list = $('bkSvcList'), search = $('bkSvcSearch'), empty = $('bkSvcEmpty');
  var card = $('bkSelCard'), guests = $('bkGuests'), room = $('bkRoom');
  if (!pick || !list || !card) return;

  function peso(n) { return BV.peso ? BV.peso(n) : '₱' + Number(n).toFixed(2); }

  function renderCard() {
    var r = document.querySelector('input[name="service_id"]:checked');
    pick.classList.toggle('is-chosen', !!r);
    card.hidden = !r;
    if (!r) return;
    var row = r.closest('.bk-svc');
    $('bkSelName').textContent = r.dataset.name;
    $('bkSelPrice').textContent = peso(parseFloat(r.dataset.price) || 0);
    var d = row.querySelector('.bk-svc-desc');
    $('bkSelDesc').textContent = d ? d.textContent : '';
    $('bkSelDesc').hidden = !$('bkSelDesc').textContent;
    $('bkSelMeta').textContent = row.querySelector('.bk-svc-meta').textContent;
  }

  function guestNote() {
    var note = $('bkGuestNote'), r = document.querySelector('input[name="service_id"]:checked');
    if (!note) return;
    if (!r) { note.hidden = true; return; }
    var base = parseInt(r.dataset.base, 10) || 1, extra = parseFloat(r.dataset.extra) || 0, g = parseInt(guests.value, 10) || base;
    var txt = 'Allowed: ' + r.dataset.min + (r.dataset.min === r.dataset.max ? '' : '–' + r.dataset.max) + ' guest(s).';
    if (extra > 0) {
      txt += ' Includes ' + base + '; ' + peso(extra) + ' per extra guest.';
      if (g > base) txt += ' Extra charge now: ' + peso((g - base) * extra) + '.';
    }
    note.textContent = txt;
    note.hidden = false;
  }

  function filterList() {
    var q = search.value.trim().toLowerCase(), shown = 0;
    [].slice.call(list.querySelectorAll('.bk-svc')).forEach(function (l) {
      var ok = !q || l.getAttribute('data-search').indexOf(q) !== -1;
      l.hidden = !ok;
      if (ok) shown++;
    });
    empty.hidden = shown > 0;
  }

  search.addEventListener('input', filterList);
  list.addEventListener('change', function () { renderCard(); guestNote(); });
  guests.addEventListener('change', guestNote);
  $('bkSelChange').addEventListener('click', function () {
    pick.classList.remove('is-chosen');
    search.value = ''; filterList(); search.focus();
  });

  /* Searchable chamber list: a filter box appears only when there are many chambers. */
  var shownRooms = function () { return [].slice.call(room.options).filter(function (o) { return o.value && !o.hidden; }); };
  var rs = document.createElement('input');
  rs.type = 'search'; rs.className = 'bk-room-search'; rs.placeholder = 'Search chambers…'; rs.setAttribute('aria-label', 'Search chambers'); rs.hidden = true;
  room.parentNode.insertBefore(rs, room);
  rs.addEventListener('input', function () {
    var q = rs.value.trim().toLowerCase();
    [].slice.call(room.options).forEach(function (o) {
      if (!o.value) return;
      var base = o.getAttribute('data-fit') !== 'no';
      o.hidden = !base || (q && o.textContent.toLowerCase().indexOf(q) === -1);
    });
  });
  function syncRoomSearch() {
    [].slice.call(room.options).forEach(function (o) { if (o.value) o.setAttribute('data-fit', o.hidden ? 'no' : 'yes'); });
    rs.hidden = shownRooms().length <= 8;
    if (rs.hidden) rs.value = '';
  }
  [guests, room].forEach(function (el) { el.addEventListener('change', function () { setTimeout(syncRoomSearch, 0); }); });
  list.addEventListener('change', function () { setTimeout(syncRoomSearch, 0); });

  renderCard(); guestNote(); syncRoomSearch();
})();