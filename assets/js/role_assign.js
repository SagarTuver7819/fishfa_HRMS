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

    function filterAssignedLogins() {
        var $input = $('#assignLoginSearch');
        var $rows = $('#assignLoginTable tbody tr.assign-login-row');
        if (!$input.length || !$rows.length) {
            return;
        }
        var term = String($input.val() || '').toLowerCase().replace(/\s+/g, ' ').trim();
        var shown = 0;
        $rows.each(function () {
            var hay = String($(this).attr('data-search') || '');
            var match = term === '' || hay.indexOf(term) !== -1;
            $(this).toggle(match);
            if (match) {
                shown += 1;
                $(this).find('.assign-login-sr').text(shown);
            }
        });
        $('#assignLoginCount').text(shown);
        $('#assignLoginNoMatch').prop('hidden', shown !== 0);
    }

    $(function () {
        $('#assignLoginSearch').on('input', filterAssignedLogins);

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
