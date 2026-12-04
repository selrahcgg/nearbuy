/*
 * NearBuy shared browser behaviour.
 *
 * This file only improves the experience: the same rules are enforced on the
 * server. Turning JavaScript off must never let invalid data through.
 */
(function () {
    'use strict';

    var WARN_SECONDS = 60;

    function byId(id) {
        return document.getElementById(id);
    }

    function formOf(el) {
        return el ? el.form : null;
    }

    function errorNode(name) {
        return document.querySelector('[data-error-for="' + name + '"]');
    }

    function setErrorByName(name, message) {
        var node = errorNode(name);
        if (!node) {
            return;
        }
        node.textContent = message || '';
        node.hidden = !message;
        var wrap = node.closest('.field, .checkbox-field, fieldset');
        if (wrap) {
            wrap.classList.toggle('has-error', !!message);
        }
        var control = document.querySelector('[name="' + name + '"]');
        if (control) {
            if (message) {
                control.setAttribute('aria-invalid', 'true');
            } else {
                control.removeAttribute('aria-invalid');
            }
        }
    }

    function setError(el, message) {
        if (!el || !el.name) {
            return;
        }
        setErrorByName(el.name, message);
        el.classList.toggle('is-invalid', !!message);
    }

    function clearOnInput(el) {
        if (!el) {
            return;
        }
        el.addEventListener('input', function () {
            el.classList.remove('is-invalid');
            setError(el, '');
        });
    }

    /* ---------------- Show / hide password ---------------- */

    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = byId(button.getAttribute('data-toggle-password'));
            if (!input) {
                return;
            }
            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.textContent = showing ? 'Show Password' : 'Hide Password';
            button.setAttribute('aria-pressed', showing ? 'false' : 'true');
        });
    });

    /* ---------------- Name extension "Other" ---------------- */

    var extensionSelect = document.querySelector('[data-extension-select]');
    var extensionWrap = document.querySelector('[data-extension-other-wrap]');
    function syncExtension() {
        if (!extensionSelect || !extensionWrap) {
            return;
        }
        extensionWrap.hidden = extensionSelect.value !== 'Other';
    }
    if (extensionSelect) {
        extensionSelect.addEventListener('change', syncExtension);
        syncExtension();
    }

    /* ---------------- Age from birthdate ---------------- */

    var birthdate = byId('field-birthdate');
    var ageOutput = document.querySelector('[data-age-output]');
    function calculateAge(value) {
        if (!value) {
            return '';
        }
        var parts = value.split('-').map(Number);
        if (parts.length !== 3) {
            return '';
        }
        var today = new Date();
        var age = today.getFullYear() - parts[0];
        var m = today.getMonth() + 1;
        var d = today.getDate();
        if (m < parts[1] || (m === parts[1] && d < parts[2])) {
            age -= 1;
        }
        return age >= 0 ? String(age) : '';
    }
    if (birthdate && ageOutput) {
        birthdate.addEventListener('input', function () {
            ageOutput.value = calculateAge(birthdate.value);
        });
        birthdate.addEventListener('change', function () {
            ageOutput.value = calculateAge(birthdate.value);
        });
    }

    /* ---------------- Password strength ---------------- */

    function passwordStrength(value, minLength) {
        var length = value.length;
        var classes = 0;
        if (/[a-z]/.test(value)) { classes += 1; }
        if (/[A-Z]/.test(value)) { classes += 1; }
        if (/\d/.test(value)) { classes += 1; }
        if (/[^A-Za-z0-9]/.test(value)) { classes += 1; }
        if (length < minLength || classes < 2) {
            return { label: 'Weak', score: 0 };
        }
        if (length >= minLength + 4 && classes >= 3) {
            return { label: 'Strong', score: 3 };
        }
        return { label: 'Medium', score: 2 };
    }

    document.querySelectorAll('[data-strength-for]').forEach(function (meter) {
        var input = byId(meter.getAttribute('data-strength-for'));
        if (!input) {
            return;
        }
        var form = formOf(input);
        var minLength = parseInt((form && form.dataset.passwordMin) || '10', 10);
        var label = meter.querySelector('.strength-label strong');
        input.addEventListener('input', function () {
            var result = passwordStrength(input.value, minLength);
            meter.setAttribute('data-strength', result.label);
            if (label) {
                label.textContent = result.label;
            }
        });
    });

    /* ---------------- CAPTCHA refresh ---------------- */

    document.querySelectorAll('.captcha-refresh').forEach(function (button) {
        button.addEventListener('click', function () {
            var image = byId(button.getAttribute('data-captcha-target'));
            if (image) {
                image.src = 'captcha_image.php?t=' + Date.now();
            }
            var captcha = byId('field-captcha');
            if (captcha) {
                captcha.value = '';
                captcha.focus();
            }
        });
    });

    /* ---------------- Username availability ---------------- */

    var usernameInput = byId('field-username');
    var usernameStatus = byId('username-status');
    if (usernameInput && usernameStatus) {
        var usernameTimer = null;
        var usernameRequest = 0;
        usernameInput.addEventListener('input', function () {
            if (usernameTimer) {
                window.clearTimeout(usernameTimer);
            }
            usernameStatus.textContent = '';
            usernameStatus.className = 'field-help field-help--standalone';
            var form = formOf(usernameInput);
            var min = parseInt((form && form.dataset.usernameMin) || '8', 10);
            var max = parseInt((form && form.dataset.usernameMax) || '17', 10);
            var value = usernameInput.value.trim();
            if (!value) {
                return;
            }
            if (!/^[A-Za-z][A-Za-z0-9]*$/.test(value) || value.length < min || value.length > max) {
                return;
            }
            usernameTimer = window.setTimeout(function () {
                var ticket = ++usernameRequest;
                fetch('ajax_username_check.php?username=' + encodeURIComponent(value), {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                }).then(function (r) { return r.json(); }).then(function (data) {
                    if (ticket !== usernameRequest) {
                        return;
                    }
                    usernameStatus.textContent = data.message || '';
                    usernameStatus.className = 'field-help field-help--standalone '
                        + (data.available ? 'field-help--ok' : 'field-help--bad');
                }).catch(function () {
                    if (ticket === usernameRequest) {
                        usernameStatus.textContent = '';
                    }
                });
            }, 420);
        });
    }

    /* ---------------- Lockout countdown ---------------- */

    var lockNotice = document.querySelector('.lock-notice[data-lock-seconds]');
    var lockForm = document.querySelector('form[data-lock-seconds]');
    var lockSeconds = 0;
    if (lockNotice) {
        lockSeconds = parseInt(lockNotice.getAttribute('data-lock-seconds') || '0', 10);
    }
    if (lockForm) {
        lockSeconds = Math.max(lockSeconds, parseInt(lockForm.getAttribute('data-lock-seconds') || '0', 10));
    }
    if (lockSeconds > 0) {
        var countdowns = document.querySelectorAll('[data-lock-countdown]');
        var disableTargets = document.querySelectorAll('form[data-lock-seconds] input, form[data-lock-seconds] select, form[data-lock-seconds] textarea, form[data-lock-seconds] button[type="submit"], [data-lock-disable]');
        disableTargets.forEach(function (el) {
            if (el.matches('a')) {
                el.classList.add('disabled-link');
                el.setAttribute('aria-disabled', 'true');
                el.addEventListener('click', function (event) { event.preventDefault(); });
            } else {
                el.disabled = true;
            }
        });
        var remaining = lockSeconds;
        var lockTimer = window.setInterval(function () {
            remaining -= 1;
            if (remaining < 0) {
                remaining = 0;
            }
            countdowns.forEach(function (node) { node.textContent = String(remaining); });
            if (remaining === 0) {
                window.clearInterval(lockTimer);
                window.location.reload();
            }
        }, 1000);
    }

    /* ---------------- OTP expiry and resend cooldown ---------------- */

    var otpCard = document.querySelector('[data-otp-expires]');
    if (otpCard) {
        var otpLeft = parseInt(otpCard.getAttribute('data-otp-expires') || '0', 10);
        var otpNodes = document.querySelectorAll('[data-otp-countdown]');
        function drawOtp() {
            var minutes = Math.floor(Math.max(0, otpLeft) / 60);
            var seconds = Math.max(0, otpLeft) % 60;
            otpNodes.forEach(function (node) {
                node.textContent = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
            });
            if (otpLeft <= 0) {
                var wrap = document.querySelector('[data-otp-countdown-wrap]');
                if (wrap) {
                    wrap.textContent = 'This code has expired. Request a new one.';
                }
            }
        }
        drawOtp();
        if (otpLeft > 0) {
            var otpTimer = window.setInterval(function () {
                otpLeft -= 1;
                drawOtp();
                if (otpLeft <= 0) {
                    window.clearInterval(otpTimer);
                }
            }, 1000);
        }
    }

    var resendButton = document.querySelector('[data-resend-button]');
    if (resendButton) {
        var resendLeft = parseInt(resendButton.getAttribute('data-resend-remaining') || '0', 10);
        var resendLimit = resendButton.getAttribute('data-resend-limit') === '1';
        var resendCountdown = document.querySelector('[data-resend-countdown]');
        var resendNote = document.querySelector('[data-resend-note]');
        function drawResend() {
            if (resendLimit) {
                return;
            }
            if (resendLeft > 0) {
                resendButton.disabled = true;
                if (resendCountdown) {
                    resendCountdown.textContent = String(resendLeft);
                }
            } else {
                resendButton.disabled = false;
                if (resendNote) {
                    resendNote.textContent = 'You can request a new code now. Requesting one cancels the previous code.';
                }
            }
        }
        drawResend();
        if (!resendLimit && resendLeft > 0) {
            var resendTimer = window.setInterval(function () {
                resendLeft -= 1;
                drawResend();
                if (resendLeft <= 0) {
                    window.clearInterval(resendTimer);
                }
            }, 1000);
        }
    }

    /* ---------------- Idle timeout ---------------- */

    var body = document.body;
    var idleSeconds = parseInt(body.getAttribute('data-idle-seconds') || '0', 10);
    var idleForm = byId('idle-logout-form');
    var idleWarning = byId('idle-warning');
    if (idleSeconds > 0 && idleForm) {
        var lastActivity = Date.now();
        var warningVisible = false;
        var logoutSubmitted = false;
        var idleCount = byId('idle-count');

        function markActive() {
            lastActivity = Date.now();
            if (warningVisible && idleWarning) {
                idleWarning.hidden = true;
                warningVisible = false;
            }
        }

        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (eventName) {
            document.addEventListener(eventName, markActive, { passive: true });
        });
        var stay = byId('idle-stay');
        if (stay) {
            stay.addEventListener('click', function () {
                markActive();
                // Tell the server too: the countdown alone does not extend the session.
                var pingUrl = document.body.getAttribute('data-ping-url') || 'session_ping.php';
                var tokenInput = idleForm ? idleForm.querySelector('input[name="csrf_token"]') : null;
                var token = tokenInput ? tokenInput.value : '';
                if (!pingUrl || !token) {
                    return;
                }
                fetch(pingUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'Accept': 'application/json'
                    },
                    body: 'csrf_token=' + encodeURIComponent(token)
                }).catch(function () { /* keep the local timer running regardless */ });
            });
        }

        window.setInterval(function () {
            var idle = Math.floor((Date.now() - lastActivity) / 1000);
            var remaining = idleSeconds - idle;
            if (remaining <= WARN_SECONDS && remaining > 0) {
                if (!warningVisible && idleWarning) {
                    idleWarning.hidden = false;
                    warningVisible = true;
                }
                if (idleCount) {
                    idleCount.textContent = String(remaining);
                }
            }
            if (remaining <= 0 && !logoutSubmitted) {
                logoutSubmitted = true;
                idleForm.submit();
            }
        }, 1000);
    }

    /* ---------------- Client-side validation ---------------- */

    function fieldValue(name) {
        var el = document.querySelector('[name="' + name + '"]');
        return el ? el.value.trim() : '';
    }

    function requiredMessage(label) {
        return label + ' is required.';
    }

    function validateName(el) {
        var value = el.value.trim();
        var label = el.getAttribute('data-label') || 'Name';
        var form = formOf(el);
        var max = parseInt((form && form.dataset.nameMax) || '26', 10);
        var required = el.hasAttribute('required');
        if (!value) {
            return required ? requiredMessage(label) : '';
        }
        if (/[A-Za-z]/.test(value) && value === value.toUpperCase()) {
            return 'Do not use all capital letters.';
        }
        if (/\d/.test(value)) {
            return 'Numbers are not allowed in ' + label + '.';
        }
        if (/[^A-Za-z ]/.test(value)) {
            return 'Special characters are not allowed in ' + label + '.';
        }
        if (value.indexOf('  ') !== -1) {
            return 'Double space is not allowed.';
        }
        if (/([A-Za-z])\1\1/i.test(value)) {
            return 'Three consecutive identical letters are not allowed.';
        }
        if (value.length < 2) {
            return label + ' must be at least 2 characters.';
        }
        if (value.length > max) {
            return label + ' must not exceed ' + max + ' characters.';
        }
        if (/^[a-z]/.test(value)) {
            return 'First letter of your name must be capital.';
        }
        var words = value.split(' ');
        for (var i = 0; i < words.length; i += 1) {
            if (words[i] && !/^[A-Z][a-z]*$/.test(words[i])) {
                return 'Each word must start with a capital letter and the rest must be in lowercase.';
            }
        }
        return '';
    }

    function validateId(el) {
        var value = el.value.trim();
        if (!value) {
            return 'ID Number is required.';
        }
        if (!/^\d{4}-\d{4}$/.test(value)) {
            return 'ID Number must follow the format xxxx-xxxx.';
        }
        return '';
    }

    function validateEmail(el) {
        var value = el.value.trim();
        if (!value) {
            return 'Email is required.';
        }
        if (/\s/.test(value)) {
            return 'Email must not contain spaces.';
        }
        if (value.length > 100) {
            return 'Email must not exceed 100 characters.';
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            return 'Please enter a valid email address.';
        }
        return '';
    }

    function validateUsername(el) {
        var value = el.value.trim();
        var form = formOf(el);
        var min = parseInt((form && form.dataset.usernameMin) || '8', 10);
        var max = parseInt((form && form.dataset.usernameMax) || '17', 10);
        if (!value) {
            return 'Username is required.';
        }
        if (!/^[A-Za-z][A-Za-z0-9]*$/.test(value)) {
            return 'Username must use letters and numbers only and start with a letter.';
        }
        if (value.length < min) {
            return 'Username must be at least ' + min + ' characters.';
        }
        if (value.length > max) {
            return 'Username must not exceed ' + max + ' characters.';
        }
        return '';
    }

    function validatePassword(el, strong) {
        var value = el.value;
        var form = formOf(el);
        var min = parseInt((form && form.dataset.passwordMin) || '10', 10);
        if (!value) {
            return 'Password is required.';
        }
        if (value.length < min) {
            return 'Password must be at least ' + min + ' characters.';
        }
        if (value.length > 64) {
            return 'Password must not exceed 64 characters.';
        }
        if (strong && passwordStrength(value, min).label === 'Weak') {
            return 'Your password is too weak. Use at least ' + min + ' characters with upper case, lower case, numbers or symbols.';
        }
        return '';
    }

    function validateBirthdate(el) {
        var value = el.value;
        if (!value) {
            return 'Birthdate is required.';
        }
        var parts = value.split('-').map(Number);
        if (parts.length !== 3) {
            return 'Please enter a valid birthdate (YYYY-MM-DD).';
        }
        var birth = new Date(parts[0], parts[1] - 1, parts[2]);
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        if (birth > today) {
            return 'Birthdate cannot be in the future.';
        }
        var age = today.getFullYear() - birth.getFullYear();
        if (today.getMonth() + 1 < parts[1] || (today.getMonth() + 1 === parts[1] && today.getDate() < parts[2])) {
            age -= 1;
        }
        if (age < 18) {
            return 'You must be at least 18 years old to register.';
        }
        return '';
    }

    function validateStreet(el) {
        var value = el.value.trim();
        if (!value) {
            return 'Purok / Street is required.';
        }
        if (value.indexOf('  ') !== -1) {
            return 'Double space is not allowed.';
        }
        if (!/^[A-Za-z0-9 ]+$/.test(value)) {
            return 'Purok / Street may contain letters, numbers and spaces only.';
        }
        if (value.length < 3 || value.length > 50) {
            return 'Purok / Street must be 3 to 50 characters.';
        }
        return '';
    }

    function validatePlace(el) {
        var value = el.value.trim();
        var label = el.getAttribute('data-label') || 'Field';
        if (!value) {
            return label + ' is required.';
        }
        if (value.indexOf('  ') !== -1) {
            return 'Double space is not allowed.';
        }
        if (!/^[A-Za-z. -]+$/.test(value)) {
            return label + ' may contain letters and spaces only.';
        }
        if (/^[A-Z]{2,}$/.test(value)) {
            return label + ' must be in Title Case, not all capital letters.';
        }
        var words = value.split(' ');
        for (var i = 0; i < words.length; i += 1) {
            if (words[i] && !/^[A-Z][a-z]*$/.test(words[i])) {
                return label + ' must be in Title Case (for example, Butuan City).';
            }
        }
        if (value.length < 2 || value.length > 50) {
            return label + ' must be 2 to 50 characters.';
        }
        return '';
    }

    function validateZip(el) {
        var value = el.value.trim();
        if (!value) {
            return 'ZIP Code is required.';
        }
        if (!/^\d{4}$/.test(value)) {
            return 'ZIP Code must be exactly 4 digits.';
        }
        return '';
    }

    function validateMobile(el) {
        var digits = el.value.replace(/\D/g, '');
        if (!digits) {
            return 'Mobile Number is required.';
        }
        if (!/^09\d{9}$/.test(digits)) {
            return 'Mobile Number must be 11 digits and start with 09.';
        }
        return '';
    }

    function verifyBusiness(el) {
        var value = el.value.trim();
        if (!value) {
            return '';
        }
        if (value.indexOf('  ') !== -1) {
            return 'Double space is not allowed.';
        }
        if (!/^[A-Za-z0-9 .,&'\-]+$/.test(value)) {
            return 'Business Name may contain letters, numbers, spaces and . , & \' - only.';
        }
        if (value.length < 2 || value.length > 60) {
            return 'Business Name must be 2 to 60 characters.';
        }
        return '';
    }

    function verifyTin(el) {
        var value = el.value.trim();
        if (!value) {
            return '';
        }
        var digits = value.replace(/\D/g, '');
        if (digits.length !== 12 && digits.length !== 14) {
            return 'TIN must follow the format 000-000-000-000.';
        }
        return '';
    }

    function verifyAnswer(el) {
        var value = el.value.trim();
        var label = el.getAttribute('data-label') || 'Your Answer';
        if (!value) {
            return requiredMessage(label);
        }
        if (value.indexOf('  ') !== -1) {
            return 'Double space is not allowed in ' + label + '.';
        }
        if (!/^[A-Za-z ]+$/.test(value)) {
            return label + ' may contain letters and spaces only.';
        }
        if (value.length < 2 || value.length > 50) {
            return label + ' must be 2 to 50 characters.';
        }
        return '';
    }

    function verifyAnswerConfirm(el) {
        var confirmFor = el.getAttribute('data-confirm-for');
        var target = confirmFor ? document.querySelector('[name="' + confirmFor + '"]') : null;
        var value = el.value.trim();
        if (!value) {
            return 'Re-enter Answer is required.';
        }
        if (target && value !== target.value.trim()) {
            return 'Answers do not match.';
        }
        return '';
    }

    function runValidations(form) {
        var mode = form.getAttribute('data-validate');
        var firstBad = null;
        var hasError = false;

        function check(selector, fn) {
            document.querySelectorAll(selector).forEach(function (el) {
                var message = fn(el);
                setError(el, message);
                if (message) {
                    hasError = true;
                    if (!firstBad) {
                        firstBad = el;
                    }
                }
            });
        }

        function checkCaptcha() {
            var captcha = byId('field-captcha');
            if (!captcha) {
                return;
            }
            var message = captcha.value.trim() ? '' : 'Please type the CAPTCHA code.';
            setError(captcha, message);
            if (message) {
                hasError = true;
                if (!firstBad) {
                    firstBad = captcha;
                }
            }
        }

        if (mode === 'register') {
            check('[name="id_number"]', validateId);
            check('[name="first_name"], [name="middle_name"], [name="last_name"]', validateName);
            check('[name="birthdate"]', validateBirthdate);
            check('[name="email"]', validateEmail);
            check('[name="mobile_number"]', validateMobile);
            check('[name="street"]', validateStreet);
            check('[name="barangay"], [name="city"], [name="province"], [name="country"]', validatePlace);
            check('[name="zip_code"]', validateZip);
            check('[name="business_name"]', verifyBusiness);
            check('[name="tin"]', verifyTin);
            check('[name="username"]', validateUsername);
            check('[name="password"]', function (el) { return validatePassword(el, true); });
            check('[name="password_confirm"]', function (el) {
                if (!el.value) {
                    return 'Re-enter Password is required.';
                }
                if (el.value !== fieldValue('password')) {
                    return 'Passwords do not match.';
                }
                return '';
            });
            check('[name="answer_a"], [name="answer_b"], [name="answer_c"]', verifyAnswer);
            check('[name="answer_a_confirm"], [name="answer_b_confirm"], [name="answer_c_confirm"]', verifyAnswerConfirm);
            var extension = fieldValue('name_extension');
            if (extension === 'Other') {
                var other = document.querySelector('[name="name_extension_other"]');
                var otherMessage = '';
                if (!other || !other.value.trim()) {
                    otherMessage = 'Please enter your name extension or choose "Other" only if you have one.';
                } else if (!/^[IVX]+\.?$/.test(other.value.trim())) {
                    otherMessage = 'Name Extension must be a Roman numeral such as I, II, III, IV, IX or X.';
                }
                if (other) {
                    setError(other, otherMessage);
                } else {
                    setErrorByName('name_extension_other', otherMessage);
                }
                if (otherMessage) {
                    hasError = true;
                    if (!firstBad) {
                        firstBad = other;
                    }
                }
            }
            if (!fieldValue('account_type')) {
                setErrorByName('account_type', 'Please select a valid account type.');
                hasError = true;
            } else {
                setErrorByName('account_type', '');
            }
            var consent = byId('field-privacy_consent');
            if (consent && !consent.checked) {
                setError(consent, 'You must agree to the Privacy Notice to register.');
                hasError = true;
                if (!firstBad) {
                    firstBad = consent;
                }
            } else if (consent) {
                setError(consent, '');
            }
            checkCaptcha();
        }

        if (mode === 'login') {
            var loginUser = document.querySelector('[name="username"]');
            var loginPass = document.querySelector('[name="password"]');
            setError(loginUser, loginUser && loginUser.value.trim() ? '' : 'Username is required.');
            setError(loginPass, loginPass && loginPass.value ? '' : 'Password is required.');
            if ((loginUser && !loginUser.value.trim()) || (loginPass && !loginPass.value)) {
                hasError = true;
                firstBad = loginUser && !loginUser.value.trim() ? loginUser : loginPass;
            }
            checkCaptcha();
        }

        if (mode === 'forgot') {
            var forgotUser = document.querySelector('[name="username"]');
            setError(forgotUser, forgotUser && forgotUser.value.trim() ? '' : 'Username is required.');
            if (forgotUser && !forgotUser.value.trim()) {
                hasError = true;
                firstBad = forgotUser;
            }
            checkCaptcha();
        }

        if (mode === 'forgot-answer') {
            var chosen = document.querySelector('[name="question_id"]:checked');
            setErrorByName('question_id', chosen ? '' : 'Please choose one of your security questions.');
            if (!chosen) {
                hasError = true;
                firstBad = document.querySelector('[name="question_id"]');
            }
            check('[name="answer"]', verifyAnswer);
            check('[name="answer_confirm"]', verifyAnswerConfirm);
        }

        if (mode === 'change') {
            check('[name="password"]', function (el) { return validatePassword(el, true); });
            check('[name="password_confirm"]', function (el) {
                if (!el.value) {
                    return 'Re-enter Password is required.';
                }
                if (el.value !== fieldValue('password')) {
                    return 'Mismatch Password.';
                }
                return '';
            });
        }

        if (mode === 'otp') {
            var otp = document.querySelector('[name="otp"]');
            var otpOk = otp && /^\d{6}$/.test(otp.value.trim());
            setError(otp, otpOk ? '' : 'Please enter the 6-digit code from your e-mail.');
            if (!otpOk) {
                hasError = true;
                firstBad = otp;
            }
        }

        if (firstBad) {
            if (typeof firstBad.focus === 'function') {
                firstBad.focus();
            }
            if (typeof firstBad.scrollIntoView === 'function') {
                firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
        return !hasError;
    }

    var forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(function (form) {
        var fields = form.querySelectorAll('input:not([type="hidden"]), select, textarea');
        fields.forEach(function (el) {
            clearOnInput(el);
            el.addEventListener('blur', function () {
                // Only run a whole check on submit; blur is a gentle single-field pass.
                if (form.getAttribute('data-validate') === 'register' && el.name === 'mobile_number') {
                    var digits = el.value.replace(/\D/g, '');
                    if (/^09\d{9}$/.test(digits)) {
                        el.value = digits.slice(0, 4) + '-' + digits.slice(4, 7) + '-' + digits.slice(7);
                    }
                }
                if (form.getAttribute('data-validate') === 'register' && el.name === 'tin') {
                    var tinDigits = el.value.replace(/\D/g, '');
                    if (tinDigits.length === 12 || tinDigits.length === 14) {
                        el.value = tinDigits.length === 12
                            ? tinDigits.slice(0, 3) + '-' + tinDigits.slice(3, 6) + '-' + tinDigits.slice(6, 9) + '-' + tinDigits.slice(9, 12)
                            : tinDigits.slice(0, 3) + '-' + tinDigits.slice(3, 6) + '-' + tinDigits.slice(6, 9) + '-' + tinDigits.slice(9, 14);
                    }
                }
            });
        });

        form.addEventListener('submit', function (event) {
            var actionButton = event.submitter;
            if (form.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }
            // OTP resend/cancel share the form but must not require the code.
            if (actionButton && actionButton.name === 'action' && actionButton.value !== 'verify') {
                form.dataset.submitting = '1';
                return;
            }
            var ok = runValidations(form);
            if (!ok) {
                event.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                button.classList.add('is-loading');
            });
        });
    });
}());