/*
 * AI Contribution: 21%
 * Independent Contribution: 79%
 *
 * I, Josephine Allan, did 79% of the work and I used Claude for 21% of the work.
 *
 * AI-assisted sections:
 * - Mostly helping to ensure that users could receive emails when an order was not approved.
 * - Suggestions on the right tools to help my web application.
 *
 * Independently developed:
 * - Code and the structure of the code files taken from my previous labs.
 * - Building and integrating the rest of the web application.
 */
// js/pay.js — delivery / pickup choice on an approved order: shows the address fields
// and updates the total. (The server works out the real amount again before Paystack.)
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('pay-form');
    if (!form) return;
    var fields = document.getElementById('delivery-fields');
    var total = document.getElementById('pay-total');
    var subtotal = parseFloat(total.dataset.subtotal);

    function refresh() {
        var chosen = form.querySelector('input[name="fulfilment"]:checked');
        var isDelivery = chosen && chosen.value === 'delivery';
        fields.hidden = !isDelivery;
        fields.querySelectorAll('input').forEach(function (i) { i.required = isDelivery; });
        var fee = chosen ? parseFloat(chosen.dataset.fee) : 0;
        total.textContent = 'GH₵ ' + (subtotal + fee).toFixed(2);
    }
    form.querySelectorAll('input[name="fulfilment"]').forEach(function (r) { r.addEventListener('change', refresh); });
    refresh();

    form.addEventListener('submit', function (e) {
        var chosen = form.querySelector('input[name="fulfilment"]:checked');
        if (chosen.value === 'delivery') {
            var address = document.getElementById('delivery_address').value.trim();
            var phone = document.getElementById('delivery_phone').value.replace(/[\s-]/g, '');
            if (address.length < 5) { e.preventDefault(); alert('Enter your delivery address.'); return; }
            if (!/^\+?[0-9]{9,15}$/.test(phone)) { e.preventDefault(); alert('Enter a phone number the rider can call.'); return; }
        }
        form.querySelector('button[type="submit"]').disabled = true;
    });
});
