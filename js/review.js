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
// js/review.js — pharmacist decision: a rejection needs a reason, and both choices are confirmed
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('review-form');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        var decision = e.submitter ? e.submitter.value : '';
        var note = document.getElementById('review_note').value.trim();
        if (decision === 'reject' && note.length < 5) {
            e.preventDefault();
            alert('Tell the customer why the order is rejected.');
            return;
        }
        if (!confirm(decision === 'approve' ? 'Approve this order?' : 'Reject this order?')) e.preventDefault();
    });
});
