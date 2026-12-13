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
// js/cart.js — the − / + buttons on the cart page.
// Each click changes the quantity by one and submits the update form, so the server
// (update_qty_action.php) checks the safety limit, saves it and the totals refresh.
document.addEventListener('DOMContentLoaded', function () {
    var updateForm = document.getElementById('update-form');
    var removeForm = document.getElementById('remove-form');
    var MIN = 1;

    document.querySelectorAll('.qty-control').forEach(function (control) {
        var input = control.querySelector('.qty-input');
        var max = parseInt(input.dataset.max, 10);   // this medicine's safety limit (never above 4)

        control.querySelectorAll('.qty-btn').forEach(function (button) {
            button.addEventListener('click', function () {
                var current = parseInt(input.value, 10);
                if (isNaN(current)) current = MIN;
                var next = current + parseInt(button.dataset.step, 10);
                if (next < MIN || next > max) return;
                input.value = next;
                control.querySelectorAll('.qty-btn').forEach(function (b) { b.disabled = true; });
                updateForm.submit();
            });
        });

        // Typing a number then pressing Enter saves it too
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (validQty(input)) updateForm.submit();
                else alert('For your safety the most you can buy of this medicine is ' + max + '.');
            }
        });
    });

    // Block the Update button if any quantity is outside 1..limit
    updateForm.addEventListener('submit', function (e) {
        var bad = Array.prototype.some.call(document.querySelectorAll('.qty-input'), function (input) {
            return !validQty(input);
        });
        if (bad) {
            e.preventDefault();
            alert('Each quantity must be a whole number from 1 up to that medicine\'s safety limit (shown under the box).');
        }
    });

    // Confirm before removing anything
    removeForm.addEventListener('submit', function (e) {
        var clicked = e.submitter && e.submitter.name === 'remove[]';
        var ticked = document.querySelectorAll('input[name="remove[]"]:checked').length;
        if (!clicked && ticked === 0) {
            e.preventDefault();
            alert('Tick at least one item to remove.');
            return;
        }
        if (!confirm('Remove from your cart?')) e.preventDefault();
    });

    function validQty(input) {
        var max = parseInt(input.dataset.max, 10);
        return /^[0-9]+$/.test(input.value) && parseInt(input.value, 10) >= MIN && parseInt(input.value, 10) <= max;
    }
});
