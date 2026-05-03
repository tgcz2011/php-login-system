$(document).ready(function() {
    const passwordField = $('#new_password');
    const passwordStrengthBar = $('#passwordStrengthBar');
    const confirmPasswordField = $('#confirm_password');
    const form = $('#changePasswordForm');
    const submitBtn = $('#submitBtn');

    passwordField.on('input', function() {
        const password = $(this).val();
        updatePasswordStrength(password);
    });

    function updatePasswordStrength(password) {
        let strength = 0;
        let strengthClass = '';

        if (password.length >= 8) strength += 1;
        if (password.length >= 12) strength += 1;
        if (/[a-z]/.test(password)) strength += 1;
        if (/[A-Z]/.test(password)) strength += 1;
        if (/[0-9]/.test(password)) strength += 1;
        if (/[^a-zA-Z0-9]/.test(password)) strength += 1;

        if (strength <= 2) {
            strengthClass = 'strength-weak';
        } else if (strength <= 3) {
            strengthClass = 'strength-fair';
        } else if (strength <= 4) {
            strengthClass = 'strength-good';
        } else {
            strengthClass = 'strength-strong';
        }

        passwordStrengthBar.removeClass('strength-weak strength-fair strength-good strength-strong')
                           .addClass(strengthClass);
    }

    confirmPasswordField.on('input', function() {
        const password = passwordField.val();
        const confirmPassword = $(this).val();

        if (confirmPassword.length > 0) {
            if (password !== confirmPassword) {
                $(this).addClass('is-invalid');
                if (!$(this).next('.invalid-feedback').length) {
                    $(this).after('<div class="invalid-feedback">两次输入的密码不一致</div>');
                }
            } else {
                $(this).removeClass('is-invalid');
                $(this).next('.invalid-feedback').remove();
            }
        }
    });

    form.on('submit', function() {
        const currentPassword = $('#current_password').val();
        const newPassword = passwordField.val();
        const confirmPassword = confirmPasswordField.val();

        if (currentPassword.length === 0) {
            alert('请输入当前密码');
            return false;
        }

        if (!validatePassword(newPassword)) {
            alert('新密码必须至少8位，包含大小写字母和数字');
            return false;
        }

        if (newPassword !== confirmPassword) {
            alert('两次输入的密码不一致');
            return false;
        }

        if (currentPassword === newPassword) {
            alert('新密码不能与当前密码相同');
            return false;
        }

        submitBtn.find('.btn-text').html('<span class="loading"></span> 修改中...');
        submitBtn.prop('disabled', true);

        return true;
    });

    function validatePassword(password) {
        if (password.length < 8) return false;
        if (!/[a-z]/.test(password)) return false;
        if (!/[A-Z]/.test(password)) return false;
        if (!/[0-9]/.test(password)) return false;
        return true;
    }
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
