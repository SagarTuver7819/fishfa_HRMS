/**
 * Login page — Admin / Employee
 * Admin: no company select (sees both companies)
 * Employee: company Select2 required
 */
(function () {
    var form = document.getElementById('loginForm');
    var btn = document.getElementById('btnLogin');
    var username = document.getElementById('username');
    var companyField = document.getElementById('companyField');
    var companySelect = document.getElementById('company_id');
    var roleInputs = document.querySelectorAll('input[name="login_as"]');

    function syncCompanyVisibility() {
        var admin = document.querySelector('input[name="login_as"][value="admin"]');
        var isAdmin = admin && admin.checked;
        if (companyField) {
            companyField.hidden = !!isAdmin;
        }
        if (companySelect) {
            if (isAdmin) {
                companySelect.removeAttribute('required');
            } else {
                companySelect.setAttribute('required', 'required');
            }
        }
    }

    if (window.jQuery && jQuery.fn.select2 && companySelect) {
        jQuery(companySelect).select2({
            placeholder: 'Select Company',
            allowClear: false,
            width: '100%',
            minimumResultsForSearch: 0
        });
    }

    roleInputs.forEach(function (el) {
        el.addEventListener('change', syncCompanyVisibility);
    });
    syncCompanyVisibility();

    if (form && btn) {
        form.addEventListener('submit', function () {
            btn.classList.add('is-loading');
            var text = btn.querySelector('.login-btn-text');
            var load = btn.querySelector('.login-btn-load');
            if (text) text.hidden = true;
            if (load) load.hidden = false;
        });
    }

    if (username && !username.value) {
        setTimeout(function () { username.focus(); }, 500);
    }
})();
