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
        toast.timer = setTimeout(function () { t.hidden = true; }, 5200);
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
    function key() {
        var a = new Uint8Array(16);
        (window.crypto || window.msCrypto).getRandomValues(a);
        return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
    }

    var state = { status: 'pending_verification', kind: 'payments', rows: [], counts: {}, canDecide: false };
    var rowsEl = $('#pvRows');
    var emptyEl = $('#pvEmpty');
    var modal = $('#pvModal');
    var cashModal = $('#pvCashModal');
    var current = null;
    var cashFor = null;
    var rejecting = false;

    var EMPTY = {
        all: ['No online payments', 'There are no online payment submissions yet.'],
        pending_verification: ['No pending verifications', 'There are no payment submissions for approval.'],
        approved: ['No approved payments', 'No online payments have been approved yet.'],
        rejected: ['No rejected payments', 'No online payments have been rejected.'],
        paid_full: ['No paid-in-full appointments', 'No appointments are paid in full yet.'],
        pay_at_spa: ['No pay-at-spa appointments', 'No appointments are waiting to pay at the spa.']
    };
    var LABEL = { pending_verification: 'Pending Verification', approved: 'Approved', rejected: 'Rejected' };
    var TITLE = {
        all: 'All Online Payments',
        pending_verification: 'Pending Verification',
        approved: 'Approved Payments',
        rejected: 'Rejected Payments',
        paid_full: 'Paid in Full',
        pay_at_spa: 'Pay at Spa'
    };
    var reqSeq = 0;
    var PAY_HEAD = ['Customer', 'Appt ID', 'Service', 'Amount', 'Method', 'Reference', 'Action'];
    var PAY_HEAD_NUM = [3, 6];
    var APPT_HEAD = ['Customer', 'Appt ID', 'Service', 'Amount', 'Method', 'Reference', 'Action'];
    var APPT_HEAD_NUM = [3, 6];

    function syncHead() {
        var n = Number(state.counts[state.status]) || 0;
        var h = $('#pvTitle');
        if (h) { h.textContent = TITLE[state.status] || 'Online Payments'; }
        var b = $('#pvBadge');
        b.textContent = n;
        b.classList.toggle('is-zero', n <= 0);
        $$('#pvTabs .pay-tab').forEach(function (t) {
            var on = t.getAttribute('data-pv-status') === state.status;
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
    }

    function setCounts(c) {
        c = c || {};
        state.counts = c;
        $('#pvCntAll').textContent = c.all || 0;
        $('#pvCntPending').textContent = c.pending_verification || 0;
        $('#pvCntApproved').textContent = c.approved || 0;
        $('#pvCntRejected').textContent = c.rejected || 0;
        $('#pvCntPaid').textContent = c.paid_full || 0;
        $('#pvCntSpa').textContent = c.pay_at_spa || 0;
        syncHead();
    }

    function td(text, cls) { return el('td', cls || '', text); }
    function badge(label, cls) { return el('span', 'pay-badge ' + cls, label); }
    function stamp(host, text) {
        var m = /^(.*?)\s+(\d{1,2}:\d{2}\s?[AP]M)$/.exec(String(text || ''));
        if (!m) { host.appendChild(el('span', 'pay-sub pv-date', text || '—')); return; }
        host.appendChild(el('span', 'pay-sub pv-date', m[1]));
        host.appendChild(el('span', 'pay-sub pv-date', m[2]));
    }
    function apptLine(host, text, extra) {
        var parts = String(text || '').split(' · ');
        host.appendChild(el('span', 'pay-sub', parts.join(' · ')));
        if (extra) { host.appendChild(el('span', 'pay-sub', extra)); }
    }
    function statusText(s) { return String(s || '').replace(/_/g, ' ').replace(/^./, function (m) { return m.toUpperCase(); }); }

    function head(cols, nums) {
        var tr = $('#pvHeadRow');
        tr.innerHTML = '';
        cols.forEach(function (c, i) {
            var th = el('th', nums.indexOf(i) > -1 ? 'num' : '', c);
            tr.appendChild(th);
        });
    }

    function renderPayments() {
        head(PAY_HEAD, PAY_HEAD_NUM);
        state.rows.forEach(function (r) {
            var tr = el('tr');
            var c = el('td');
            c.appendChild(el('strong', null, r.customer));
            if (r.resubmits > 0) { c.appendChild(el('span', 'pv-resub', 'Resubmitted')); }
            tr.appendChild(c);
            tr.appendChild(td(r.code));
            c = el('td');
            c.appendChild(el('span', null, r.service));
            apptLine(c, r.appt_date);
            tr.appendChild(c);

            c = el('td', 'num' + (r.mismatch ? ' is-mismatch' : ''));
            c.appendChild(el('span', null, money(r.submitted)));
            c.appendChild(el('span', 'pay-sub', r.expected === null ? r.type_label : r.type_label + ' · expected ' + money(r.expected)));
            c.appendChild(el('span', 'pay-sub', 'Total ' + money(r.total)));
            tr.appendChild(c);

            tr.appendChild(td(r.method));

            c = el('td', 'pv-ref');
            c.appendChild(el('span', 'pv-code', r.reference));
            var sub;
            if (state.status === 'pending_verification') {
                sub = r.submitted_at;
            } else if (state.status === 'all') {
                sub = r.submitted_at;
            } else {
                sub = (r.verified_at || '—') + (r.verified_by ? ' · by ' + r.verified_by : '');
            }
            stamp(c, sub);
            if (state.status === 'all') { c.appendChild(badge(r.status_label, 'pv-' + r.status)); }
            if (!(r.has_proof && r.proof_url)) {
                c.appendChild(el('span', 'pay-sub', r.proof_url === null ? 'Screenshot restricted' : 'Screenshot missing'));
            }
            tr.appendChild(c);

            c = el('td', 'num pay-actions');
            var pending = r.status === 'pending_verification';
            var btn = el('button', pending ? 'btn btn-grad btn-sm' : 'btn btn-soft btn-sm', pending ? 'Review' : 'View');
            btn.type = 'button';
            btn.addEventListener('click', function () { openReview(r.id); });
            c.appendChild(btn);
            tr.appendChild(c);
            rowsEl.appendChild(tr);
        });
    }

    function renderAppts() {
        head(APPT_HEAD, APPT_HEAD_NUM);
        state.rows.forEach(function (r) {
            var tr = el('tr');
            var c = el('td');
            c.appendChild(el('strong', null, r.customer));
            if (r.pending_n > 0) { c.appendChild(el('span', 'pv-resub is-alert', 'Proof pending')); }
            tr.appendChild(c);
            tr.appendChild(td(r.code));
            c = el('td');
            c.appendChild(el('span', null, r.service));
            apptLine(c, r.appt_date, statusText(r.appt_status));
            tr.appendChild(c);

            c = el('td', 'num' + (r.balance > 0 ? ' is-mismatch' : ''));
            c.appendChild(el('span', null, money(r.total)));
            c.appendChild(el('span', 'pay-sub', 'Paid ' + money(r.paid)));
            c.appendChild(el('span', 'pay-sub' + (r.balance > 0 ? ' pay-due-sub' : ''), 'Balance ' + money(r.balance)));
            tr.appendChild(c);

            c = el('td');
            c.appendChild(badge(r.option, r.balance > 0 ? 'pv-pending_verification' : 'pv-approved'));
            tr.appendChild(c);

            c = el('td', 'pv-ref');
            stamp(c, r.last_paid);
            tr.appendChild(c);

            c = el('td', 'num pay-actions');
            var v = el('button', 'btn btn-soft btn-sm', 'History');
            v.type = 'button';
            v.addEventListener('click', function () { openAppt(r.id); });
            c.appendChild(v);
            if (r.balance > 0) {
                var cash = el('button', 'btn btn-grad btn-sm', 'Record Cash');
                cash.type = 'button';
                if (r.can_cash) {
                    cash.addEventListener('click', function () { openCash(r); });
                } else {
                    cash.disabled = true;
                    cash.title = r.cash_note || 'You cannot record cash for this appointment.';
                }
                c.appendChild(cash);
            }
            tr.appendChild(c);
            rowsEl.appendChild(tr);
            if (r.balance > 0 && !r.can_cash && r.cash_note) {
                var note = el('tr', 'pv-note-row');
                var nt = el('td', 'pv-note', r.cash_note);
                nt.colSpan = APPT_HEAD.length;
                note.appendChild(nt);
                rowsEl.appendChild(note);
            }
        });
    }

    function render() {
        rowsEl.innerHTML = '';
        var msg = EMPTY[state.status] || ['Nothing to show', ''];
        emptyEl.innerHTML = '';
        emptyEl.appendChild(el('strong', null, msg[0]));
        emptyEl.appendChild(el('span', 'pay-empty-msg', msg[1]));
        emptyEl.hidden = state.rows.length > 0;
        if (state.kind === 'appts') { renderAppts(); } else { renderPayments(); }
    }

    function load(status) {
        if (status && status !== state.status) {
            rowsEl.innerHTML = '';
            emptyEl.hidden = true;
        }
        if (status) { state.status = status; }
        var my = ++reqSeq;
        var wrap = $('#pvWrap');
        syncHead();
        wrap.classList.add('is-loading');
        return api('/payments.php?action=pv_list&status=' + encodeURIComponent(state.status)).then(function (d) {
            if (my !== reqSeq) { return; }
            wrap.classList.remove('is-loading');
            if (!d.ok) { toast(d.error || 'Unable to load payment submissions.'); return; }
            state.rows = d.rows;
            state.kind = d.kind;
            state.canDecide = !!d.can_decide;
            setCounts(d.counts);
            render();
        }).catch(function () {
            if (my === reqSeq) { wrap.classList.remove('is-loading'); }
            toast('Network error. Please try again.');
        });
    }

    $$('#pvTabs .pay-tab').forEach(function (t) {
        t.addEventListener('click', function () { load(t.getAttribute('data-pv-status')); });
    });

    /* ---- review / appointment history modal ---- */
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

    function resetModal() {
        current = null;
        $('#pvmFacts').innerHTML = '';
        $('#pvmHistory').hidden = true;
        $('#pvmSummary').hidden = true;
        $('#pvmDecision').hidden = true;
        $('#pvmBlocked').hidden = true;
        $('#pvmMismatch').hidden = true;
        $('#pvmActions').hidden = true;
        $('#pvmVerified').checked = false;
        $('#pvmReason').value = '';
        $('#pvmTitle').textContent = 'Loading…';
        setRejecting(false);
        showError('');
    }

    function openReview(id) {
        resetModal();
        $('#pvmShotBox').hidden = false;
        modal.hidden = false;
        api('/payments.php?action=pv_detail&id=' + encodeURIComponent(id)).then(function (d) {
            if (!d.ok) { modal.hidden = true; toast(d.error || 'Unable to load that payment.'); return; }
            fill(d.payment, d.summary, d.timeline, d.can_decide);
        }).catch(function () { modal.hidden = true; toast('Network error. Please try again.'); });
    }

    function openAppt(id) {
        resetModal();
        $('#pvmShotBox').hidden = true;
        modal.hidden = false;
        api('/payments.php?action=pv_appt&id=' + encodeURIComponent(id)).then(function (d) {
            if (!d.ok) { modal.hidden = true; toast(d.error || 'Unable to load that appointment.'); return; }
            $('#pvmTitle').textContent = d.summary.code + ' · payment history';
            $('#pvmKicker').textContent = 'Appointment payments';
            summary(d.summary);
            timeline(d.timeline);
        }).catch(function () { modal.hidden = true; toast('Network error. Please try again.'); });
    }

    function summary(s) {
        var box = $('#pvmSummary');
        box.hidden = false;
        box.innerHTML = '';
        box.appendChild(el('h3', null, 'Appointment payment status'));
        var g = el('div', 'pv-sum-grid');
        [['Total amount', money(s.total)], ['Total paid', money(s.paid)], ['Outstanding balance', money(s.balance)]].forEach(function (x, i) {
            var c = el('div', 'pv-sum-cell' + (i === 2 && s.balance > 0 ? ' is-due' : ''));
            c.appendChild(el('span', null, x[0]));
            c.appendChild(el('strong', null, x[1]));
            g.appendChild(c);
        });
        box.appendChild(g);
        var meta = 'Booking: ' + statusText(s.appt_status) + ' · Payment: ' + (s.payment_status === 'paid' ? 'Paid in Full' : statusText(s.payment_status)) + (s.choice === 'pay_at_spa' ? ' · Customer chose Pay at Spa' : '');
        box.appendChild(el('p', 'pv-sum-meta', meta));
    }

    function timeline(items) {
        var h = $('#pvmHistory');
        h.hidden = false;
        h.innerHTML = '';
        h.appendChild(el('h3', null, 'Payment history'));
        if (!items || !items.length) { h.appendChild(el('p', 'pv-sum-meta', 'No payments or submissions yet.')); return; }
        var ol = el('ol');
        items.slice().reverse().forEach(function (x) {
            var li = el('li', 'pv-tl-' + x.status_key);
            var top = el('div', 'pv-tl-top');
            top.appendChild(el('b', null, x.kind + (x.resubmission ? ' (resubmission)' : '')));
            var cls = x.status_key === 'approved' || x.status_key === 'paid' ? 'pv-approved' : (x.status_key === 'rejected' ? 'pv-rejected' : 'pv-pending_verification');
            top.appendChild(badge(x.status, cls));
            li.appendChild(top);
            var line = [];
            if (x.amount > 0) { line.push(money(x.amount)); }
            if (x.method && x.method !== '—') { line.push(x.method); }
            if (x.reference) { line.push('Ref ' + x.reference); }
            if (line.length) { li.appendChild(el('div', null, line.join(' · '))); }
            li.appendChild(el('span', null, x.at + (x.by ? ' · by ' + x.by : '') + (x.decided_at && x.status_key !== 'pending_verification' ? ' · decided ' + x.decided_at : '')));
            if (x.reason) { li.appendChild(el('span', 'pv-tl-reason', 'Reason: ' + x.reason)); }
            if (x.balance_before !== null && x.balance_after !== null) {
                li.appendChild(el('span', null, 'Balance ' + money(x.balance_before) + ' → ' + money(x.balance_after)));
            }
            if (x.proof_url) {
                var a = el('a', null, 'View screenshot');
                a.href = x.proof_url;
                a.target = '_blank';
                a.rel = 'noopener';
                li.appendChild(a);
            }
            ol.appendChild(li);
        });
        h.appendChild(ol);
    }

    function fill(p, sum, tl, canDecide) {
        current = p;
        $('#pvmTitle').textContent = p.customer + ' · ' + p.code;
        $('#pvmKicker').textContent = LABEL[p.status] || 'Payment verification';

        var facts = el('div', 'pv-facts');
        kv(facts, 'First Name', p.customer_first || '—');
        kv(facts, 'Last Name', p.customer_last || '—');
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
        $('#pvmFacts').appendChild(facts);

        var shot = $('#pvmShot');
        var hasShot = p.has_proof && p.proof_url;
        $('#pvmShotMissing').hidden = !!hasShot;
        $('#pvmShotMissing').textContent = p.proof_url === null ? 'Your account is not permitted to view payment screenshots.' : 'The screenshot file is missing from storage.';
        $('#pvmShotLink').hidden = !hasShot;
        $('#pvmShotCap').hidden = !hasShot;
        if (hasShot) {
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
        if (!hasShot && p.status === 'pending_verification' && p.proof_url !== null) {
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
                dec.appendChild(el('div', null, (p.remaining > 0 ? 'Remaining balance: ' + money(p.remaining) : 'Paid in full.') + (p.balance_before !== null ? ' (balance ' + money(p.balance_before) + ' → ' + money(p.balance_after) + ')' : '')));
            } else if (p.reason) {
                dec.appendChild(el('div', null, 'Reason: ' + p.reason));
            }
        }

        if (sum) { summary(sum); }
        timeline(tl);

        var actions = $('#pvmActions');
        actions.hidden = !(p.status === 'pending_verification' && canDecide);
        if (p.status === 'pending_verification' && !canDecide) {
            bl.hidden = false;
            bl.textContent = 'Your account can view this payment but is not permitted to approve or reject it.';
        }
        syncApprove();
    }

    function refreshAll() {
        load();
        var active = $('.pay-tab.is-active:not([data-pv-status])');
        if (active && active.hasAttribute('data-tab')) { active.click(); }
    }

    function finish(res, okMsg) {
        if (!res.ok) { showError(res.error || 'Unable to complete that action.'); return; }
        modal.hidden = true;
        toast(res.message || okMsg);
        refreshAll();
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

    /* ---- record cash received at the spa (uses the existing settlement engine) ---- */
    function cashError(msg) {
        var e = $('#pvcError');
        e.textContent = msg || '';
        e.hidden = !msg;
    }
    function openCash(r) {
        cashFor = r;
        cashError('');
        $('#pvcTitle').textContent = 'Record cash · ' + r.code;
        var f = $('#pvcFacts');
        f.innerHTML = '';
        kv(f, 'Customer', r.customer);
        kv(f, 'Service', r.service + ' · ' + r.appt_date);
        kv(f, 'Total amount', money(r.total));
        kv(f, 'Already paid', money(r.paid));
        kv(f, 'Outstanding balance', money(r.balance), 'is-key');
        $('#pvcAmount').value = Number(r.balance).toFixed(2);
        $('#pvcNotes').value = '';
        $('#pvcSave').disabled = false;
        cashModal.hidden = false;
        $('#pvcAmount').focus();
        $('#pvcAmount').select();
    }
    $('#pvcSave').addEventListener('click', function () {
        if (!cashFor) { return; }
        var raw = $('#pvcAmount').value.replace(/[,\s₱]/g, '');
        var amt = Number(raw);
        if (!/^\d+(\.\d{1,2})?$/.test(raw) || !(amt > 0)) { cashError('Enter the amount actually received.'); return; }
        if (amt > cashFor.balance + 0.004) { cashError('The amount cannot exceed the outstanding balance of ' + money(cashFor.balance) + '.'); return; }
        var b = $('#pvcSave');
        b.disabled = true;
        cashError('');
        post({ action: 'settle', appointment_id: cashFor.id, payment_method: 'Cash', quick: '1', amount: amt.toFixed(2), notes: $('#pvcNotes').value.trim(), idempotency_key: key() })
            .then(function (res) {
                if (!res.ok) { cashError(res.error || 'Unable to record the payment.'); b.disabled = false; return; }
                cashModal.hidden = true;
                toast(res.message || 'Cash payment recorded.');
                refreshAll();
            }).catch(function () { cashError('Network error. Please try again.'); b.disabled = false; });
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape') { return; }
        if (!modal.hidden) { modal.hidden = true; }
        if (!cashModal.hidden) { cashModal.hidden = true; }
    });

    load();
})();