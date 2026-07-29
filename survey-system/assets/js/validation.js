/* ============================================================
   assets/js/validation.js
   Basic client-side validation. PHP always re-validates on the
   server too - this file is just for a faster, friendlier UX.
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    /* ---- Change password form validation ---- */
    const pwForm = document.getElementById('changePasswordForm');
    if (pwForm) {
        pwForm.addEventListener('submit', function (e) {
            const newPw = document.getElementById('new_password').value;
            const confirmPw = document.getElementById('confirm_password').value;
            const errorBox = document.getElementById('pwError');
            errorBox.textContent = '';

            if (newPw.length < 6) {
                e.preventDefault();
                errorBox.textContent = 'Password must be at least 6 characters long.';
                return;
            }
            if (newPw !== confirmPw) {
                e.preventDefault();
                errorBox.textContent = 'Passwords do not match.';
            }
        });
    }

    /* ---- Login form: prevent empty submits ---- */
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            const user = loginForm.querySelector('[name=username]');
            const pass = loginForm.querySelector('[name=password]');
            if (!user.value.trim() || !pass.value.trim()) {
                e.preventDefault();
                alert('Please enter both username and password.');
            }
        });
    }

    /* ---- Survey answer form: make sure required questions are answered ---- */
    const surveyForm = document.getElementById('surveyForm');
    if (surveyForm) {
        surveyForm.addEventListener('submit', function (e) {
            let valid = true;
            const requiredGroups = surveyForm.querySelectorAll('[data-required="1"]');

            requiredGroups.forEach(function (group) {
                const qId = group.dataset.question;
                const type = group.dataset.type;
                let answered = false;

                if (type === 'short_answer') {
                    const textarea = group.querySelector('textarea');
                    answered = textarea && textarea.value.trim().length > 0;
                } else {
                    const checked = group.querySelector('input[type=radio]:checked');
                    answered = !!checked;
                }

                const errorEl = group.querySelector('.form-error');
                if (!answered) {
                    valid = false;
                    if (errorEl) errorEl.textContent = 'This question is required.';
                } else if (errorEl) {
                    errorEl.textContent = '';
                }
            });

            if (!valid) {
                e.preventDefault();
                alert('Please answer all required questions before submitting.');
            }
        });
    }

    /* ---- Survey question builder (staff side): show/hide choice inputs ---- */
    const typeSelect = document.getElementById('question_type');
    if (typeSelect) {
        toggleChoiceFields(typeSelect.value);
        typeSelect.addEventListener('change', function () {
            toggleChoiceFields(this.value);
        });
    }
});

function toggleChoiceFields(type) {
    const choiceBox = document.getElementById('choicesBox');
    if (!choiceBox) return;
    choiceBox.style.display = (type === 'multiple_choice') ? 'block' : 'none';
}

/* Add another choice input row when building a multiple-choice question */
function addChoiceRow() {
    const container = document.getElementById('choiceRows');
    const index = container.querySelectorAll('.choice-row').length + 1;
    const row = document.createElement('div');
    row.className = 'choice-row';
    row.style.marginTop = '8px';
    row.innerHTML = '<input type="text" name="choice_text[]" placeholder="Choice ' + index + '">';
    container.appendChild(row);
}
