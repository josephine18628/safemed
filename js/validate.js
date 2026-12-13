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
// js/validate.js — friendly checks before a form is sent. The server checks everything again.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form.js-validate').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var message = '';
            form.querySelectorAll('input, select, textarea').forEach(function (field) {
                if (message) return;
                var label = form.querySelector('label[for="' + field.id + '"]');
                var name = label ? label.textContent.trim() : field.name;
                if (field.required && field.value.trim() === '') {
                    message = name + ' is required.';
                } else if (field.type === 'email' && field.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) {
                    message = 'Enter a valid email address.';
                } else if (field.dataset.strong && !/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/.test(field.value)) {
                    message = 'Password needs 8+ characters, including a letter, a number and a symbol.';
                } else if (field.dataset.match) {
                    var other = document.getElementById(field.dataset.match);
                    if (other && other.value !== field.value) message = 'Passwords are not the same.';
                } else if (field.minLength > 0 && field.value && field.value.trim().length < field.minLength) {
                    message = name + ' must be at least ' + field.minLength + ' characters.';
                }
            });
            if (message) {
                e.preventDefault();
                alert(message);
            }
        });
    });

    // Register page: choosing a country picks its phone code
    var country = document.getElementById('country');
    var code = document.getElementById('phone_code');
    if (country && code) {
        country.addEventListener('change', function () {
            var opt = country.options[country.selectedIndex];
            if (opt && opt.dataset.code !== undefined) code.value = opt.dataset.code;
        });
    }
});
