(() => {
    for (const button of document.querySelectorAll('[data-toggle-password]')) {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Sembunyikan' : 'Tampilkan';
            button.setAttribute('aria-pressed', String(show));
        });
    }

    for (const form of document.querySelectorAll('[data-auth-form]')) {
        const submit = form.querySelector('[type="submit"]');
        if (!submit) continue;

        const profile = form.dataset.authForm === 'profile-password';

        function clearFeedback() {
            for (const error of form.querySelectorAll('[data-error-for]')) {
                error.textContent = '';
            }
            for (const field of form.querySelectorAll('[aria-invalid]')) {
                field.setAttribute('aria-invalid', 'false');
            }
            for (const field of form.querySelectorAll('.is-invalid')) {
                field.classList.remove('is-invalid');
            }
        }

        form.addEventListener('input', clearFeedback);
        form.addEventListener('change', clearFeedback);

        form.addEventListener('submit', (event) => {
            clearFeedback();
            const fields = Array.from(form.querySelectorAll('input[required], select[required]'));
            let firstInvalid = null;

            for (const field of fields) {
                let message = '';
                const value = (field.value || '').trim();

                if (!value) {
                    if (field.name === 'npm') {
                        message = 'Isi NPM.';
                    } else if (field.name === 'password') {
                        message = profile ? 'Isi kata sandi baru.' : 'Isi kata sandi.';
                    } else if (field.name === 'current_password') {
                        message = 'Isi kata sandi saat ini.';
                    } else if (field.name === 'password_confirmation' && profile) {
                        message = 'Ulangi kata sandi baru.';
                    } else if (field.tagName === 'SELECT') {
                        message = 'Pilih salah satu pilihan.';
                    } else {
                        message = 'Lengkapi isian ini.';
                    }
                } else if (field.type === 'email' && field.validity.typeMismatch) {
                    message = 'Masukkan alamat email yang valid.';
                } else if (field.name === 'npm' && !/^\d{9}$/.test(value)) {
                    message = 'NPM harus 9 digit angka.';
                } else if (
                    field.name === 'password' &&
                    field.autocomplete === 'new-password' &&
                    field.value.length < 8
                ) {
                    message = 'Gunakan minimal 8 karakter.';
                } else if (
                    field.name === 'password_confirmation' &&
                    field.value !== form.elements.password.value
                ) {
                    message = profile
                        ? 'Konfirmasi kata sandi baru belum sama.'
                        : 'Konfirmasi kata sandi belum sama.';
                }

                if (message) {
                    const errorTarget = form.querySelector('[data-error-for="' + field.name + '"]');
                    if (errorTarget) errorTarget.textContent = message;
                    field.setAttribute('aria-invalid', 'true');
                    field.classList.add('is-invalid');
                    firstInvalid ??= field;
                }
            }

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
                return;
            }

            submit.textContent = 'Memproses…';
            submit.setAttribute('aria-busy', 'true');
        });

        submit.disabled = false;
    }
})();
