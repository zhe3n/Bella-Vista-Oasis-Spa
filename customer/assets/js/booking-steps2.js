(function () {
  'use strict';
  var BV = window.BV = window.BV || {};
  function $(id) { return document.getElementById(id); }
  var pick = $('bkPick'), list = $('bkSvcList'), search = $('bkSvcSearch'), empty = $('bkSvcEmpty');
  var card = $('bkSelCard'), room = $('bkRoom');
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
    var note1 = $('bkGuestNote'), note2 = $('bkGuestNoteStep4'), r = document.querySelector('input[name="service_id"]:checked');
    if (!r) {
        if (note1) note1.hidden = true;
        if (note2) note2.hidden = true;
        return;
    }
    var base = parseInt(r.dataset.base, 10) || 1, extra = parseFloat(r.dataset.extra) || 0;
    var txt = 'This treatment is for ' + base + ' guest' + (base === 1 ? '' : 's') + '.';
    if (extra > 0) {
      txt += ' Additional guests at ' + peso(extra) + ' each (maximum ' + r.dataset.max + ' total).';
    }
    if (note1) { note1.textContent = txt; note1.hidden = false; }
    if (note2) { note2.textContent = txt; note2.hidden = false; }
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
  room.addEventListener('change', function () { setTimeout(syncRoomSearch, 0); });
  list.addEventListener('change', function () { setTimeout(syncRoomSearch, 0); });

  renderCard(); guestNote(); syncRoomSearch();
})();