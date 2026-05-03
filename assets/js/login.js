$(document).ready(function() {
    const loginForm = $('#loginForm');
    const submitBtn = $('#submitBtn');
    const loginField = $('#login');
    const passwordField = $('#password');

    loginForm.on('submit', function() {
        const login = loginField.val().trim();
        const password = passwordField.val();

        if (login.length === 0) {
            showError(loginField, '请输入用户名或邮箱');
            return false;
        }

        if (password.length === 0) {
            showError(passwordField, '请输入密码');
            return false;
        }

        submitBtn.find('.btn-text').text('登录中...');
        submitBtn.find('.loading').removeClass('hidden');
        submitBtn.prop('disabled', true);

        return true;
    });

    function showError(field, message) {
        field.addClass('is-invalid');
        if (!field.next('.invalid-feedback').length) {
            field.after('<div class="invalid-feedback">' + message + '</div>');
        }
    }

    loginField.on('input', function() {
        $(this).removeClass('is-invalid');
        $(this).next('.invalid-feedback').remove();
    });

    passwordField.on('input', function() {
        $(this).removeClass('is-invalid');
        $(this).closest('.password-wrapper').next('.invalid-feedback').remove();
    });
});

function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const button = field.nextElementSibling;
    const icon = button.querySelector('i');

    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
