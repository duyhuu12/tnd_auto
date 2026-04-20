document.addEventListener('DOMContentLoaded', function () {
    var toggleButtons = document.querySelectorAll('.toggle-password');

    if (!toggleButtons.length) {
        return;
    }

    toggleButtons.forEach(function (toggleButton) {
        var targetId = toggleButton.getAttribute('data-target');
        var passwordInput = targetId ? document.getElementById(targetId) : toggleButton.parentElement.querySelector('input');
        var toggleText = toggleButton.querySelector('span');

        if (!passwordInput) {
            return;
        }

        toggleButton.addEventListener('click', function () {
            var isHidden = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isHidden ? 'text' : 'password');

            if (toggleText) {
                toggleText.textContent = isHidden
                    ? toggleText.getAttribute('data-show-text') || 'An'
                    : toggleText.getAttribute('data-hide-text') || 'Hien';
            }

            toggleButton.setAttribute('aria-label', isHidden ? 'An mat khau' : 'Hien thi mat khau');
        });
    });
});
