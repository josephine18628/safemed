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
// js/sidebar.js — opens/closes the categories sidebar on small screens
document.addEventListener('DOMContentLoaded', function () {
    var sidebar = document.getElementById('sidebar');
    var toggleBtn = document.getElementById('sidebar-toggle');
    var closeBtn = document.getElementById('sidebar-close');
    var overlay = document.getElementById('sidebar-overlay');
    if (!sidebar || !toggleBtn) return;

    function setOpen(open) {
        [sidebar, toggleBtn, overlay].forEach(function (el) {
            if (el) el.classList.toggle('sidebar-open', open);
        });
    }
    toggleBtn.addEventListener('click', function () { setOpen(!sidebar.classList.contains('sidebar-open')); });
    if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
    if (overlay) overlay.addEventListener('click', function () { setOpen(false); });
});
