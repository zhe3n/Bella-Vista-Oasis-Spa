(function () {
    'use strict';

    var app = document.getElementById('payApp');
    if (!app || app.getAttribute('data-pv-ready') !== '1') { return; }

    var apiBase = document.body.getAttribute('data-api') || '';
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';

    function $(sel, root) { return (root || document).querySelector(sel); }
    function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) { n.className = cls; }
        if (text !== undefined && text !== null) { n.textContent = text; }
        return n;
    }
    function money(v) {
        return '₱' + (Number(v) || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function toast(msg) {
        var t = $('#toast');
        if (!t) { return; }
        t.textContent = msg;
        t.hidden = false;
        clearTimeout(toast.timer);
        toast.timer = setTimeout(function () { t.hidden = true; }, 4800);
    }
    function api(path, options) {
        return fetch(apiBase + path, Object.assign({ credentials: 'same-origin', headers: { 'Accept': 'application/json' } }, options || {}))
            .then(function (res) {
                if (res.status === 401) { window.location.reload(); throw new Error('unauthorized'); }
                return res.json().catch(function () { return { ok: false, error: 'Unexpected server response.' }; });
            });
    }
    function post(data) {
        var fd = new FormData();
        Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
        fd.append('csrf', csrf);
        return api('/payments.php', { method: 'POST', body: fd });
    }

    var state = { status: 'pending_verification', rows: [], counts: {}, canDecide: false };
    var rowsEl = $('#pvRows');
    var emptyEl = $('#pvEmpty');
    var modal = $('#pvModal');
    var current = null;
    var rejecting = false;

    var EMPTY = {
        pending_verification: 'No payments are waiting for verification.',
        approved: 'No approved online payments yet.',
        rejected: 'No rejected online payments.'
    };
    var LABEL = { pending_verification: 'Pending Verification', approved: 'Approved', rejected: 'Rejected' };

    function setCounts(c) {
        state.counts = c || {};
        $('#pvCntPending').textContent = c.pending_verification || 0;
        $('#pvCntApproved').textContent = c.approved || 0;
        $('#pvCntRejected').textContent = c.rejected || 0;
        var b = $('#pvBadge');
        b.textContent = c.pending_verification || 0;
        b.classList.toggle('is-zero', !(c.pending_verification > 0));
    }

    function td(text, cls) { return el('td', cls || '', text); }

    function render() {
        rowsEl.innerHTML = '';
        $('#pvDateHead').textContent = state.status === 'pending_verification' ? 'Submitted' : (state.status === 'approved' ? 'Approved' : 'Rejected');
        emptyEl.textContent = EMPTY[state.status];
        emptyEl.hidden = state.rows.length > 0;
        state.rows.forEach(function (r) {
            var tr = el('tr');
            var c = el('td');
            c.appendChild(el('strong', null, r.customer));
            if (r.resubmits > 0) { c.appendChild(el('span', 'pv-resub', 'Resubmitted')); }
            tr.appendChild(c);
            tr.appendChild(td(r.code));
            c = el('td');
            c.appendChild(el('span', null, r.service));
            c.appendChild(el('span', 'pay-sub', r.appt_date));
            tr.appendChild(c);
            tr.appendChild(td(money(r.total), 'num'));
            tr.appendChild(td(r.type_label));
            tr.appendChild(td(r.expected === null ? '—' : money(r.expected), 'num'));
            tr.appendChild(td(money(r.submitted), 'num' + (r.mismatch ? ' is-mismatch' : '')));
            tr.appendChild(td(r.method));
            tr.appendChild(td(r.reference, 'pv-ref'));

            c = el('td');
            if (r.has_proof) {
                var a = el('a', 'pv-thumb');
                a.href = r.proof_url;
                a.target = '_blank';
                a.rel = 'noopener';
                var img = el('img');
                img.src = r.proof_url;
                img.alt = 'Screenshot for ' + r.code;
                img.loading = 'lazy';
                a.appendChild(img);
                a.appendChild(el('span', null, 'View'));
                c.appendChild(a);
            } else {
                c.appendChild(el('span', 'pv-thumb is-missing', 'Missing'));
            }
            tr.appendChild(c);

            c = el('td');
            if (state.status === 'pending_verification') {
                c.appendChild(el('span', null, r.submitted_at));
            } else {
                c.appendChild(el('span', null, r.verified_at || '—'));
                c.appendChild(el('span', 'pay-sub', r.verified_by ? 'by ' + r.verified_by : ''));
            }
            tr.appendChild(c);

            c = el('td', 'num pay-actions');
            var btn = el('button', state.status === 'pending_verification' ? 'btn btn-grad btn-sm' : 'btn btn-soft btn-sm', state.status === 'pending_verification' ? 'Review' : 'View');
            btn.type = 'button';
            btn.addEventListener('click', function () { openReview(r.id); });
            c.appendChild(btn);
            tr.appendChild(c);
            rowsEl.appendChild(tr);
        });
    }

    function load(status) {
        if (status) { state.status = status; }
        $$('#pvTabs .pay-tab').forEach(function (t) { t.classList.toggle('is-active', t.getAttribute('data-pv-status') === state.status); });
        return api('/payments.php?action=pv_list&status=' + encodeURIComponent(state.status)).then(function (d) {
            if (!d.ok) { toast(d.error || 'Unable to load payment submissions.'); return; }
            state.rows = d.rows;
            state.canDecide = !!d.can_decide;
            setCounts(d.counts);
            render();
        }).catch(function () { toast('Network error. Please try again.'); });
    }

    $$('#pvTabs .pay-tab').forEach(function (t) {
        t.addEventListener('click', function () { load(t.getAttribute('data-pv-status')); });
    });

    /* ---- review modal ---- */
    function kv(host, k, v, cls) {
        var d = el('div', 'pay-kv' + (cls ? ' ' + cls : ''));
        d.appendChild(el('span', null, k));
        d.appendChild(el('strong', null, v));
        host.appendChild(d);
    }
    function showError(msg) {
        var e = $('#pvmError');
        e.textContent = msg || '';
        e.hidden = !msg;
    }
    function setRejecting(on) {
        rejecting = on;
        $('#pvmRejectBox').hidden = !on;
        $('#pvmCancelReject').hidden = !on;
        $('#pvmApprove').hidden = on;
        $('#pvmReject').textContent = on ? 'Confirm Rejection' : 'Reject Payment';
        $('.pv-check', modal).hidden = on;
        showError('');
        if (on) { $('#pvmReason').focus(); }
    }
    function syncApprove() {
        var blocked = !!(current && current.blocked);
        $('#pvmApprove').disabled = blocked || !$('#pvmVerified').checked;
    }
    $('#pvmVerified').addEventListener('change', syncApprove);

    function openReview(id) {
        current = null;
        $('#pvmFacts').innerHTML = '';
        $('#pvmHistory').hidden = true;
        $('#pvmDecision').hidden = true;
        $('#pvmBlocked').hidden = true;
        $('#pvmMismatch').hidden = true;
        $('#pvmActions').hidden = true;
        $('#pvmVerified').checked = false;
        $('#pvmReason').value = '';
        $('#pvmTitle').textContent = 'Loading…';
        setRejecting(false);
        modal.hidden = false;
        api('/payments.php?action=pv_detail&id=' + encodeURIComponent(id)).then(function (d) {
            if (!d.ok) { modal.hidden = true; toast(d.error || 'Unable to load that payment.'); return; }
            fill(d.payment, d.history, d.can_decide);
        }).catch(function () { modal.hidden = true; toast('Network error. Please try again.'); });
    }

    function fill(p, history, canDecide) {
        current = p;
        $('#pvmTitle').textContent = p.customer + ' · ' + p.code;
        $('#pvmKicker').textContent = LABEL[p.status] || 'Payment verification';

        var facts = el('div', 'pv-facts');
        kv(facts, 'Customer', p.customer);
        kv(facts, 'Appointment ID', p.code);
        kv(facts, 'Service booked', p.service + ' · ' + p.appt_date);
        kv(facts, 'Total appointment amount', money(p.total));
        kv(facts, 'Selected payment option', p.type_label);
        kv(facts, 'Expected payment amount', p.expected === null ? '—' : money(p.expected), 'is-key');
        kv(facts, 'Submitted payment amount', money(p.submitted), 'is-key' + (p.mismatch ? ' is-warn' : ''));
        if (p.type === 'downpayment') { kv(facts, 'Balance after this payment', money(Math.max(0, p.total - p.submitted))); }
        kv(facts, 'Payment method', p.method);
        kv(facts, 'Transaction reference number', p.reference, 'is-key');
        kv(facts, 'Submission date', p.submitted_at);
        $('#pvmFacts').innerHTML = '';
        $('#pvmFacts').appendChild(facts);

        var shot = $('#pvmShot');
        $('#pvmShotMissing').hidden = p.has_proof;
        $('#pvmShotLink').hidden = !p.has_proof;
        $('#pvmShotCap').hidden = !p.has_proof;
        if (p.has_proof) {
            shot.src = p.proof_url;
            $('#pvmShotLink').href = p.proof_url;
        } else {
            shot.removeAttribute('src');
        }

        var bl = $('#pvmBlocked');
        bl.hidden = !p.blocked;
        bl.textContent = p.blocked || '';
        var mm = $('#pvmMismatch');
        mm.hidden = true;
        if (!p.has_proof && p.status === 'pending_verification') {
            mm.hidden = false;
            mm.textContent = 'There is no screenshot on file for this submission. Reject it so the customer can upload a new one.';
        }

        var dec = $('#pvmDecision');
        if (p.status !== 'pending_verification') {
            dec.hidden = false;
            dec.className = 'pv-decision' + (p.status === 'rejected' ? ' is-rejected' : '');
            dec.innerHTML = '';
            dec.appendChild(el('strong', null, (p.status === 'approved' ? 'Approved' : 'Rejected') + (p.verified_by ? ' by ' + p.verified_by : '')));
            dec.appendChild(el('span', null, p.verified_at || ''));
            if (p.status === 'approved') {
                dec.appendChild(el('div', null, p.remaining > 0 ? 'Remaining balance: ' + money(p.remaining) : 'Balance fully paid.'));
            } else if (p.reason) {
                dec.appendChild(el('div', null, 'Reason: ' + p.reason));
            }
        }

        if (history && history.length) {
            var h = $('#pvmHistory');
            h.hidden = false;
            h.innerHTML = '';
            h.appendChild(el('h3', null, 'History'));
            var ol = el('ol');
            history.forEach(function (x) {
                var li = el('li');
                li.appendChild(el('b', null, x.action));
                li.appendChild(document.createTextNode(' · ' + money(x.amount) + ' · ' + x.by));
                li.appendChild(el('span', null, x.at + (x.reason ? ' — ' + x.reason : '')));
                ol.appendChild(li);
            });
            h.appendChild(ol);
        }

        var actions = $('#pvmActions');
        actions.hidden = !(p.status === 'pending_verification' && canDecide);
        if (p.status === 'pending_verification' && !canDecide) {
            bl.hidden = false;
            bl.textContent = 'Your account can view this payment but is not permitted to approve or reject it.';
        }
        syncApprove();
    }

    function finish(res, okMsg) {
        if (!res.ok) { showError(res.error || 'Unable to complete that action.'); return; }
        modal.hidden = true;
        toast(res.message || okMsg);
        load();
        var active = $('.pay-tab.is-active');
        if (active && active.hasAttribute('data-tab')) { active.click(); }
    }

    $('#pvmApprove').addEventListener('click', function () {
        if (!current || $('#pvmApprove').disabled) { return; }
        var b = $('#pvmApprove');
        b.disabled = true;
        showError('');
        post({ action: 'pv_approve', id: current.id }).then(function (res) { finish(res, 'Payment approved.'); })
            .catch(function () { showError('Network error. Please try again.'); })
            .then(function () { syncApprove(); });
    });

    $('#pvmReject').addEventListener('click', function () {
        if (!current) { return; }
        if (!rejecting) { setRejecting(true); return; }
        var reason = $('#pvmReason').value.trim();
        if (reason.length < 5) { showError('Enter a rejection reason of at least 5 characters. The customer will see it.'); return; }
        var b = $('#pvmReject');
        b.disabled = true;
        post({ action: 'pv_reject', id: current.id, reason: reason }).then(function (res) { finish(res, 'Payment rejected.'); })
            .catch(function () { showError('Network error. Please try again.'); })
            .then(function () { b.disabled = false; });
    });
    $('#pvmCancelReject').addEventListener('click', function () { setRejecting(false); });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && !modal.hidden) { modal.hidden = true; }
    });

    load();
})();