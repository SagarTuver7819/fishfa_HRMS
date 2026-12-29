/**
 * Role assign — Department filter + Select2 employee + auto username
 */
(function ($) {
    'use strict';

    var allEmpOptionsHtml = '';

    function rebuildEmployeeOptions(deptId, selectedId) {
        var $emp = $('#assignEmpId');
        if (!$emp.length || $emp.prop('disabled')) {
            return;
        }
        deptId = String(deptId || '');
        selectedId = String(selectedId || '');

        var $tmp = $('<select/>').html(allEmpOptionsHtml);
        var html = '<option value="">Select Employee</option>';
        $tmp.find('option').each(function () {
            var $opt = $(this);
            var val = String($opt.attr('value') || '');
            if (val === '') {
                return;
            }
            var optDept = String($opt.attr('data-dept') || $opt.data('dept') || '');
            if (deptId !== '' && optDept !== deptId) {
                return;
            }
            var selected = (val === selectedId) ? ' selected' : '';
            html += '<option value="' + val + '"'
                + ' data-code="' + ($opt.attr('data-code') || '') + '"'
                + ' data-dept="' + optDept + '"'
                + ' data-unit="' + ($opt.attr('data-unit') || '0') + '"'
                + ' data-company="' + ($opt.attr('data-company') || '0') + '"'
                + selected + '>'
                + $opt.text()
                + '</option>';
        });

        if ($.fn.select2 && $emp.hasClass('select2-hidden-accessible')) {
            $emp.select2('destroy');
        }
        $emp.html(html);
        if ($.fn.select2) {
            $emp.select2({ width: '100%', placeholder: 'Select Employee' });
        }
    }

    function syncUnitField(useEmployeeUnit) {
        var $group = $('#assignUnitGroup');
        var $unit = $('#assignUnitId');
        if (!$group.length || !$unit.length) {
            return;
        }
        var ownUnit = $('#assignRoleId option:selected').attr('data-own-unit') === '1';
        $group.toggle(ownUnit);
        $unit.prop('disabled', !ownUnit).prop('required', ownUnit);

        var $opt = $('#assignEmpId option:selected');
        var company = String($opt.attr('data-company') || $unit.attr('data-company') || '0');
        $unit.find('option').each(function () {
            var $o = $(this);
            if (!$o.attr('value')) {
                return;
            }
            var hide = company !== '0' && String($o.attr('data-company')) !== company;
            $o.prop('hidden', hide).prop('disabled', hide);
            if (hide && $o.prop('selected')) {
                $unit.val('');
            }
        });

        if (useEmployeeUnit) {
            var empUnit = String($opt.attr('data-unit') || '0');
            $unit.val(empUnit !== '0' ? empUnit : '');
        }
    }

    var assignLoginPage = 1;
    var assignLoginPageSize = 25;

    function matchedAssignedLogins() {
        var term = String($('#assignLoginSearch').val() || '').toLowerCase().replace(/\s+/g, ' ').trim();
        return $('#assignLoginTable tbody tr.assign-login-row').filter(function () {
            var hay = String($(this).attr('data-search') || '');
            return term === '' || hay.indexOf(term) !== -1;
        });
    }

    function renderAssignedLoginPager(total) {
        var pages = Math.max(1, Math.ceil(total / assignLoginPageSize));
        if (assignLoginPage > pages) {
            assignLoginPage = pages;
        }
        var start = total === 0 ? 0 : ((assignLoginPage - 1) * assignLoginPageSize) + 1;
        var end = Math.min(total, assignLoginPage * assignLoginPageSize);
        $('#assignLoginPageInfo').text('Showing ' + start + ' to ' + end + ' of ' + total);
        var $links = $('#assignLoginPageLinks');
        if (!$links.length) {
            return;
        }
        var html = '';
        html += '<button type="button" class="btn-secondary assign-login-page" data-page="' + (assignLoginPage - 1) + '"' + (assignLoginPage <= 1 ? ' disabled' : '') + '>Prev</button>';
        var from = Math.max(1, assignLoginPage - 2);
        var to = Math.min(pages, from + 4);
        from = Math.max(1, to - 4);
        for (var p = from; p <= to; p++) {
            html += '<button type="button" class="btn-secondary assign-login-page' + (p === assignLoginPage ? ' is-active' : '') + '" data-page="' + p + '">' + p + '</button>';
        }
        html += '<button type="button" class="btn-secondary assign-login-page" data-page="' + (assignLoginPage + 1) + '"' + (assignLoginPage >= pages ? ' disabled' : '') + '>Next</button>';
        $links.html(html);
        $('#assignLoginPager').toggle(total > 0);
    }

    function renderAssignedLogins() {
        var $rows = $('#assignLoginTable tbody tr.assign-login-row');
        if (!$rows.length) {
            return;
        }
        var $matched = matchedAssignedLogins();
        var total = $matched.length;
        var pages = Math.max(1, Math.ceil(total / assignLoginPageSize) || 1);
        if (assignLoginPage > pages) {
            assignLoginPage = pages;
        }
        if (assignLoginPage < 1) {
            assignLoginPage = 1;
        }
        var start = (assignLoginPage - 1) * assignLoginPageSize;
        var end = start + assignLoginPageSize;
        $rows.prop('hidden', true);
        $matched.each(function (index) {
            var onPage = index >= start && index < end;
            $(this).prop('hidden', !onPage);
            if (onPage) {
                $(this).find('.assign-login-sr').text(index + 1);
            }
        });
        $('#assignLoginCount').text(total);
        $('#assignLoginNoMatch').prop('hidden', total !== 0);
        renderAssignedLoginPager(total);
    }

    $(function () {
        renderAssignedLogins();
        $('#assignLoginSearch').on('input', function () {
            assignLoginPage = 1;
            renderAssignedLogins();
        });
        $(document).on('click', '.assign-login-page', function () {
            if (this.disabled) {
                return;
            }
            assignLoginPage = parseInt($(this).attr('data-page'), 10) || 1;
            renderAssignedLogins();
        });
        var tableBody = document.querySelector('#assignLoginTable tbody');
        if (tableBody && window.MutationObserver) {
            var loginObserver = new MutationObserver(function () {
                renderAssignedLogins();
            });
            loginObserver.observe(tableBody, { childList: true });
        }

        if (!$('#roleAssignForm').length) {
            return;
        }

        var $emp = $('#assignEmpId');
        allEmpOptionsHtml = $emp.html();

        if ($.fn.select2) {
            $('#assignRoleId').select2({ width: '100%', minimumResultsForSearch: 8 });
            $('#assignDeptId').select2({ width: '100%', placeholder: 'Select Department' });
        }

        var initialDept = $('#assignDeptId').val() || '';
        var initialEmp = $emp.val() || '';
        rebuildEmployeeOptions(initialDept, initialEmp);

        $('#assignDeptId').on('change', function () {
            rebuildEmployeeOptions($(this).val() || '', '');
            $('#assignUsername').val('').data('auto', 1);
            syncUnitField(true);
        });

        $('#assignRoleId').on('change', function () {
            syncUnitField(false);
        });
        syncUnitField(!$('#assignUnitId').val());
        $('#assignEmpId').on('change', function (e, keepUnit) {
            syncUnitField(!keepUnit);
        });

        $(document).on('change', '#assignEmpId', function () {
            var $opt = $(this).find('option:selected');
            var code = $opt.data('code') || $opt.attr('data-code') || '';
            var $user = $('#assignUsername');
            if ($user.length && (!$user.val() || $user.data('auto') === 1)) {
                $user.val(String(code || '').toUpperCase()).data('auto', 1);
            }
            var already = ($opt.text() || '').indexOf('already has login') !== -1;
            var $pass = $('#assignPassword');
            var $req = $('#assignPassReq');
            var $hint = $('#assignPassHint');
            if ($pass.length && !$pass.closest('form').find('input[name="user_id"]').val()) {
                if (already) {
                    $pass.prop('required', false);
                    if ($req.length) $req.hide();
                    if ($hint.length) {
                        $hint.text('Employee already has login — password optional; role will be updated on save');
                    }
                } else {
                    $pass.prop('required', true);
                    if ($req.length) $req.show();
                    if ($hint.length) {
                        $hint.text('Required for new login');
                    }
                }
            }
        });

        $('#assignUsername').on('input', function () {
            $(this).data('auto', 0);
        });

        // Prefill username when employee already selected (e.g. ?employee_id=)
        if (initialEmp) {
            $emp.trigger('change', [true]);
        }
    });
})(jQuery);
