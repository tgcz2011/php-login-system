$(document).ready(function() {
    const passwordField = $('#password');
    const passwordStrengthBar = $('#passwordStrengthBar');
    const confirmPasswordField = $('#confirm_password');
    const registerForm = $('#registerForm');
    const submitBtn = $('#submitBtn');

    passwordField.on('input', function() {
        const password = $(this).val();
        updatePasswordStrength(password);
    });

    function updatePasswordStrength(password) {
        let strength = 0;
        let strengthClass = '';
        let strengthText = '';

        if (password.length >= 8) strength += 1;
        if (password.length >= 12) strength += 1;
        if (/[a-z]/.test(password)) strength += 1;
        if (/[A-Z]/.test(password)) strength += 1;
        if (/[0-9]/.test(password)) strength += 1;
        if (/[^a-zA-Z0-9]/.test(password)) strength += 1;

        if (strength <= 2) {
            strengthClass = 'strength-weak';
            strengthText = '弱';
        } else if (strength <= 3) {
            strengthClass = 'strength-fair';
            strengthText = '一般';
        } else if (strength <= 4) {
            strengthClass = 'strength-good';
            strengthText = '良好';
        } else {
            strengthClass = 'strength-strong';
            strengthText = '强';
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
                const feedback = $(this).next('.invalid-feedback');
                if (feedback.length) {
                    feedback.remove();
                }
            }
        }
    });

    registerForm.on('submit', function(e) {
        const password = passwordField.val();
        const confirmPassword = confirmPasswordField.val();

        if (!validatePassword(password)) {
            e.preventDefault();
            alert('密码必须至少8位，包含大小写字母和数字');
            return false;
        }

        if (password !== confirmPassword) {
            e.preventDefault();
            alert('两次输入的密码不一致');
            return false;
        }

        if (!$('#agree_terms').is(':checked')) {
            e.preventDefault();
            alert('请同意服务条款和隐私政策');
            return false;
        }

        submitBtn.find('.btn-text').text('注册中...');
        submitBtn.find('.loading').removeClass('hidden');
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
    const icon = field.nextElementSibling.querySelector('i');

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
