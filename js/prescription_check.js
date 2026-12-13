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
// Runs the automatic prescription check for waiting orders in the background, so pages
// never freeze while the AI reads a prescription. Used by the order page, My orders and
// the admin Orders page. Each element with data-check-order="<id>" is checked; when an
// order is finished the page reloads to show the result.
(function () {
    var items = document.querySelectorAll('[data-check-order]');
    if (!items.length) { return; }
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var url = document.querySelector('meta[name="check-url"]').getAttribute('content');
    var watching = document.body.hasAttribute('data-watching-order');
    var pending = items.length;
    var changed = false;

    function check(el, tries) {
        var body = new URLSearchParams();
        body.append('csrf_token', token);
        body.append('order_id', el.getAttribute('data-check-order'));
        if (watching) { body.append('watching', '1'); }
        fetch(url, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.done) {
                    changed = true;
                    finish();
                } else {
                    slow(el);
                    // AI busy or another request is already checking it: try again shortly
                    if (tries < 20) { setTimeout(function () { check(el, tries + 1); }, 15000); } else { finish(); }
                }
            })
            .catch(function () {
                slow(el);
                if (tries < 20) { setTimeout(function () { check(el, tries + 1); }, 15000); } else { finish(); }
            });
    }
    // Tell the customer the truth when the check is slow, instead of a spinner that never ends
    function slow(el) {
        var note = el.querySelector('[data-slow-note]');
        if (note) { note.hidden = false; }
    }
    function finish() {
        pending -= 1;
        if (pending === 0 && changed) { window.location.reload(); }
    }
    items.forEach(function (el) { check(el, 0); });
})();
