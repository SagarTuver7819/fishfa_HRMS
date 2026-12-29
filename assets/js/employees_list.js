/**
 * employees/index.php - Server-side DataTable
 */
(function () {
    if (window.toastr) {
        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3500
        };
        if (window.EMP_TOAST_MSG) {
            if (window.EMP_TOAST_TYPE === 'error') {
                toastr.error(window.EMP_TOAST_MSG);
            } else {
                toastr.success(window.EMP_TOAST_MSG);
            }
        }
    }

    if (!(window.jQuery && jQuery.fn.DataTable && document.getElementById('employeesTable'))) {
        return;
    }

    var isAll = !!window.EMP_IS_ALL;
    // Column indexes for non-orderable PDF/Action (dynamically configured for active vs exit lists)
    var actionCols = window.EMP_ACTION_COLS || (isAll ? [9, 10] : [8, 9]);

    var applied = { company: '', department: '', designation: '' };

    var table = jQuery('#employeesTable').DataTable({
        processing: true,
        serverSide: true,
        dom: 'lrtip',
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[1, 'desc']],
        ajax: {
            url: window.EMP_AJAX_URL,
            type: 'POST',
            data: function (d) {
                d.f_company = applied.company;
                d.f_department = applied.department;
                d.f_designation = applied.designation;
            }
        },
        columnDefs: [
            { orderable: false, targets: actionCols },
            { searchable: false, targets: [0].concat(actionCols) }
        ],
        language: {
            processing: '<div class="dt-loading"><i class="fa-solid fa-spinner fa-spin"></i> Loading employees...</div>',
            search: 'Search:',
            lengthMenu: 'Show _MENU_',
            info: 'Showing _START_ to _END_ of _TOTAL_ employees',
            infoEmpty: 'No employees',
            zeroRecords: 'No matching employees found',
            paginate: { previous: 'Prev', next: 'Next' }
        },
        createdRow: function (row) {
            jQuery(row).addClass('emp-row');
            if (jQuery(row).find('[data-incomplete]').length) {
                jQuery(row).addClass('emp-incomplete');
            }
            var href = jQuery(row).find('.emp-name-link').attr('href');
            if (href) {
                jQuery(row).attr('data-href', href);
            }
        }
    });

    function syncDeptFilterByCompany() {
        var cid = String(jQuery('#empFilterCompany').val() || '');
        var $dept = jQuery('#empFilterDept');
        if (!$dept.length) {
            return;
        }
        $dept.find('option').each(function () {
            var $opt = jQuery(this);
            if (!$opt.val() || $opt.val() === '-1') {
                $opt.prop('disabled', false).show();
                return;
            }
            var oc = String($opt.attr('data-company-id') || '0');
            var show = !cid || oc === '0' || oc === cid;
            $opt.prop('disabled', !show);
            if (show) { $opt.show(); } else { $opt.hide(); }
        });
        var cur = String($dept.val() || '');
        if (cur && $dept.find('option[value="' + cur + '"]:disabled').length) {
            $dept.val('');
        }
        if ($dept.hasClass('select2-hidden-accessible')) {
            $dept.trigger('change.select2');
        }
    }

    function applyFilters() {
        applied = {
            company: jQuery('#empFilterCompany').val() || '',
            department: jQuery('#empFilterDept').val() || '',
            designation: jQuery('#empFilterDesig').val() || ''
        };
        var term = jQuery.trim(jQuery('#empFilterSearch').val() || '');
        var count = [term, applied.company, applied.department, applied.designation].filter(Boolean).length;
        jQuery('#empFilterCount').text(count).prop('hidden', count === 0);
        table.search(term).draw();
    }

    jQuery('#empFilterToggle').on('click', function () {
        var $form = jQuery('#empFilterForm');
        var open = $form.prop('hidden');
        $form.prop('hidden', !open);
        jQuery(this).attr('aria-expanded', open ? 'true' : 'false').toggleClass('is-open', open);
        if (open) {
            jQuery('#empFilterSearch').trigger('focus');
        }
    });

    jQuery('#empFilterCompany').on('change', syncDeptFilterByCompany);
    syncDeptFilterByCompany();
    jQuery('#empFilterForm').on('submit', function (e) {
        e.preventDefault();
        applyFilters();
    });
    jQuery('#empFilterClear').on('click', function () {
        jQuery('#empFilterCompany, #empFilterDept, #empFilterDesig').val('').trigger('change.select2');
        jQuery('#empFilterSearch').val('');
        syncDeptFilterByCompany();
        applyFilters();
    });

    jQuery('#employeesTable tbody').on('click', 'tr.emp-row', function (e) {
        if (jQuery(e.target).closest('a, button').length) return;
        var href = jQuery(this).attr('data-href');
        if (href) window.location.href = href;
    });
})();
    