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
