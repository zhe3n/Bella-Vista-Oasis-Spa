(function () {
    'use strict';
    var form = document.getElementById('pvForm');
    if (!form) { return; }
    var data = {};
    try { data = JSON.parse(document.getElementById('pvData').textContent); } catch (e) { data = {}; }

    function $(s, r) { return (r || document).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
    function peso(n) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    var step2 = $('#pvStep2'), step3 = $('#pvStep3'), spa = $('#pvSpa'), amount = $('#pvAmount'), msg = $('#pvMsg');

    function chosen(name) { var n = $('input[name="' + name + '"]:checked', form); return n ? n.value : ''; }
    function required() {
        var t = chosen('payment_type');
        if (t === 'full_payment') { return { req: data.total, rem: 0, label: 'Full Payment' }; }
        if (t === 'balance' && data.balance) { return { req: data.balance, rem: 0, label: 'Remaining Balance' }; }
        if (t === 'downpayment' && data.down) { return { req: data.down, rem: data.downRem, label: 'Downpayment' }; }
        return null;
    }
    function refresh() {
        var r = required();
        var isSpa = chosen('payment_type') === 'pay_at_spa';
        if (spa) { spa.hidden = !isSpa; }
        $('#sumOpt').textContent = isSpa ? 'Pay at Spa (Cash)' : (r ? r.label : '—');
        $('#sumReq').textContent = isSpa ? peso(0) : (r ? peso(r.req) : '—');
        $('#sumRem').textContent = isSpa ? peso(data.total) + ' (due at spa)' : (r ? peso(r.rem) : '—');
        step2.hidden = !r;
        step3.hidden = !(r && chosen('payment_method'));
        $$('.js-required').forEach(function (n) { n.textContent = r ? peso(r.req) : 'the amount shown'; });
        $$('.pv-channel').forEach(function (c) { c.hidden = c.getAttribute('data-channel') !== chosen('payment_method'); });
        if (r && !amount.value) { amount.value = r.req.toFixed(2); }
    }
    var lastReq = null;
    $$('input[name="payment_type"]').forEach(function (i) {
        i.addEventListener('change', function () {
            var r = required();
            if (r && (amount.value === '' || (lastReq !== null && Number(amount.value) === lastReq))) { amount.value = r.req.toFixed(2); }
            lastReq = r ? r.req : null;
            refresh();
        });
    });
    $$('input[name="payment_method"]').forEach(function (i) { i.addEventListener('change', refresh); });

    var shot = $('#pvShot'), prev = $('#pvPreview');
    shot.addEventListener('change', function () {
        var f = shot.files && shot.files[0];
        prev.hidden = true;
        msg.textContent = '';
        if (!f) { return; }
        if (!/\.(jpe?g|png)$/i.test(f.name) || !/^image\/(jpeg|png)$/.test(f.type)) { msg.textContent = 'Only JPG, JPEG or PNG screenshots are accepted.'; msg.className = 'bk-msg err'; shot.value = ''; return; }
        if (f.size > 5 * 1024 * 1024) { msg.textContent = 'The screenshot must be 5 MB or smaller.'; msg.className = 'bk-msg err'; shot.value = ''; return; }
        prev.src = URL.createObjectURL(f);
        prev.hidden = false;
    });

    form.addEventListener('submit', function (ev) {
        var r = required(), problem = '';
        if (chosen('payment_type') === 'pay_at_spa') { return; }
        if (!r) { problem = 'Choose how you want to pay.'; }
        else if (!chosen('payment_method')) { problem = 'Choose a payment method.'; }
        else if (!/^\d+(\.\d{1,2})?$/.test(amount.value.replace(/[,\s]/g, '')) || Math.abs(Number(amount.value.replace(/[,\s]/g, '')) - r.req) > 0.004) { problem = 'The amount must be exactly ' + peso(r.req) + '.'; }
        else if (($('#pvRef').value || '').trim().length < 5) { problem = 'Enter the transaction reference number from your receipt.'; }
        else if (!shot.files || !shot.files[0]) { problem = 'Attach a screenshot of your successful transaction.'; }
        if (problem) { ev.preventDefault(); msg.textContent = problem; msg.className = 'bk-msg err'; return; }
        $('#pvSubmit').disabled = true;
        $('#pvSubmit').textContent = 'Submitting…';
    });

    var t0 = required(); lastReq = t0 ? t0.req : null;
    refresh();
})();