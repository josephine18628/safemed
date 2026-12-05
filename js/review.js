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
