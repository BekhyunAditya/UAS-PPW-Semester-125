// Toggle Show / Hide Password
document.addEventListener('click', (e) => {
    const toggleBtn = e.target.closest('.toggle-password');
    if (!toggleBtn) return;

    const targetId = toggleBtn.dataset.target;
    const input = document.getElementById(targetId);
    const icon = toggleBtn.querySelector('.material-symbols-outlined');

    if (!input || !icon) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = 'visibility';
    } else {
        input.type = 'password';
        icon.textContent = 'visibility_off';
    }
});

document.addEventListener('DOMContentLoaded', () => {
    function setFieldError(group, errorTextEl, message, isHtml = false) {
        if (!group || !errorTextEl) return true;

        if (message) {
            group.classList.add('has-error');
            if (isHtml) {
                errorTextEl.innerHTML = message;
            } else {
                errorTextEl.textContent = message;
            }
            return false;
        } else {
            group.classList.remove('has-error');
            errorTextEl.textContent = '';
            return true;
        }
    }

    // ================= 1. VALIDASI FORM LOGIN =================
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const emailGroup = document.getElementById('emailGroup');
        const passwordGroup = document.getElementById('passwordGroup');
        const emailErrorText = document.querySelector('#emailError .error-text');
        const passwordErrorText = document.querySelector('#passwordError .error-text');
        const loginAlert = document.getElementById('loginAlert');

        function hideLoginAlert() {
            if (loginAlert) loginAlert.classList.add('is-hidden');
        }

        if (emailInput.value.trim() === '' && passwordInput.value.trim() === '') {
            hideLoginAlert();
        }

        function validateLoginEmail() {
            const val = emailInput.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (val === '') {
                return setFieldError(emailGroup, emailErrorText, 'Email wajib diisi.');
            }
            if (!emailRegex.test(val)) {
                return setFieldError(emailGroup, emailErrorText, 'Format email tidak valid');
            }
            return setFieldError(emailGroup, emailErrorText, '');
        }

        function validateLoginPassword() {
            const val = passwordInput.value.trim();
            if (val === '') {
                return setFieldError(passwordGroup, passwordErrorText, 'Password wajib diisi.');
            }
            return setFieldError(passwordGroup, passwordErrorText, '');
        }

        emailInput.addEventListener('input', () => {
            hideLoginAlert();
            if (emailGroup.classList.contains('has-error')) validateLoginEmail();
        });
        emailInput.addEventListener('blur', validateLoginEmail);

        passwordInput.addEventListener('input', () => {
            hideLoginAlert();
            if (passwordGroup.classList.contains('has-error')) validateLoginPassword();
        });
        passwordInput.addEventListener('blur', validateLoginPassword);

        loginForm.addEventListener('submit', (e) => {
            const isEmailValid = validateLoginEmail();
            const isPasswordValid = validateLoginPassword();

            if (!isEmailValid || !isPasswordValid) {
                e.preventDefault();
                hideLoginAlert();
            }
        });
    }

    // ================= 2. VALIDASI FORM SIGNUP / DAFTAR =================
    const signupForm = document.getElementById('signupForm');
    if (signupForm) {
        const nameInput = document.getElementById('name');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const termsInput = document.getElementById('terms');

        const nameGroup = document.getElementById('nameGroup');
        const emailGroup = document.getElementById('emailGroup');
        const passwordGroup = document.getElementById('passwordGroup');
        const termsGroup = document.getElementById('termsGroup');

        const nameErrorText = document.querySelector('#nameError .error-text');
        const emailErrorText = document.querySelector('#emailError .error-text');
        const passwordErrorText = document.querySelector('#passwordError .error-text');
        const termsErrorText = document.querySelector('#termsError .error-text');

        // Contoh daftar email yang sudah terdaftar untuk simulasi frontend
        const registeredEmails = ['nazwa@email.com'];

        function validateName() {
            const val = nameInput.value.trim();
            if (val === '') {
                return setFieldError(nameGroup, nameErrorText, 'Nama wajib diisi.');
            }
            return setFieldError(nameGroup, nameErrorText, '');
        }

        function validateSignupEmail() {
            const val = emailInput.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (val === '') {
                return setFieldError(emailGroup, emailErrorText, 'Email wajib diisi.');
            }
            if (!emailRegex.test(val)) {
                return setFieldError(emailGroup, emailErrorText, 'Format email tidak valid');
            }
            if (registeredEmails.includes(val.toLowerCase())) {
                return setFieldError(
                    emailGroup,
                    emailErrorText,
                    'Email ini sudah terdaftar, silakan <a href="/login" class="error-login-link">login</a>',
                    true
                );
            }
            return setFieldError(emailGroup, emailErrorText, '');
        }

        function validateSignupPassword() {
            const val = passwordInput.value;
            if (val.trim() === '') {
                return setFieldError(passwordGroup, passwordErrorText, 'Password wajib diisi.');
            }
            if (val.length < 8) {
                return setFieldError(passwordGroup, passwordErrorText, 'Password minimal 8 karakter');
            }
            return setFieldError(passwordGroup, passwordErrorText, '');
        }

        function validateTerms() {
            if (!termsInput.checked) {
                return setFieldError(termsGroup, termsErrorText, 'Kamu harus menyetujui syarat dan ketentuan.');
            }
            return setFieldError(termsGroup, termsErrorText, '');
        }

        nameInput.addEventListener('input', () => {
            if (nameGroup.classList.contains('has-error')) validateName();
        });
        nameInput.addEventListener('blur', validateName);

        emailInput.addEventListener('input', () => {
            if (emailGroup.classList.contains('has-error')) validateSignupEmail();
        });
        emailInput.addEventListener('blur', validateSignupEmail);

        passwordInput.addEventListener('input', () => {
            if (passwordGroup.classList.contains('has-error')) validateSignupPassword();
        });
        passwordInput.addEventListener('blur', validateSignupPassword);

        termsInput.addEventListener('change', validateTerms);

        signupForm.addEventListener('submit', (e) => {
            const isNameValid = validateName();
            const isEmailValid = validateSignupEmail();
            const isPasswordValid = validateSignupPassword();
            const isTermsValid = validateTerms();

            if (!isNameValid || !isEmailValid || !isPasswordValid || !isTermsValid) {
                e.preventDefault();
            }
        });
    }
});