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
// js/checkout.js — prescription photo preview + checks before sending the order
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('checkout-form');
    var file = document.getElementById('prescription_image');
    var preview = document.getElementById('prescription-preview');
    var MAX_BYTES = 4 * 1024 * 1024;

    if (file && preview) {
        file.addEventListener('change', function () {
            var f = file.files[0];
            if (!f) { preview.hidden = true; return; }
            if (!/^image\/(jpeg|png|webp|gif)$/.test(f.type)) {
                alert('The prescription must be a photo (JPG, PNG or WEBP).');
                file.value = ''; preview.hidden = true; return;
            }
            if (f.size > MAX_BYTES) {
                alert('The photo is larger than 4 MB. Take a smaller photo or reduce its size.');
                file.value = ''; preview.hidden = true; return;
            }
            preview.src = URL.createObjectURL(f);
            preview.hidden = false;
        });
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            var doctor = document.getElementById('doctor_name');
            if (file && !file.files.length) {
                e.preventDefault(); alert('Upload a photo of your signed prescription.'); return;
            }
            if (doctor && doctor.value.trim().length < 3) {
                e.preventDefault(); alert('Enter the name of the doctor who signed the prescription.'); return;
            }
            if (!form.querySelector('input[name="confirm_truth"]').checked) {
                e.preventDefault(); alert('Please tick the box to confirm your information is true.'); return;
            }
            var btn = form.querySelector('button[type="submit"]');
            btn.disabled = true;   // stops double orders
            if (file) btn.textContent = 'Checking your prescription… please wait';
        });
    }
});
