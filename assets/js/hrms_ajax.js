/**
 * Project AJAX saves, deletes, and toaster messages
 */
(function ($) {
    'use strict';

    if (window.HrmsAjax && window.HrmsAjax.bound) {
        return;
    }

    function showToast(type, message) {
        var text = message || (type === 'error' ? 'Something went wrong.' : 'Saved.');
        if (window.toastr) {
            toastr.options = {
                closeButton: true,
                progressBar: true,
                positionClass: 'toast-top-right',
                timeOut: 3500
            };
            if (type === 'error') {
                toastr.error(text);
            } else {
                toastr.success(text);
            }
            return;
        }
        window.alert(text);
    }

    function errorMessage(xhr, fallback) {
        if (xhr && xhr.responseJSON && xhr.responseJSON.error) {
            return xhr.responseJSON.error;
        }
        if (xhr && xhr.responseText) {
            try {
                var parsed = JSON.parse(xhr.responseText);
                if (parsed && parsed.error) {
                    return parsed.error;
                }
            } catch (err) {
                return fallback;
            }
        }
        return fallback;
    }

    function queryPayload(url) {
        var payload = { ajax: 1 };
        var query = String(url || '').split('?')[1] || '';
        query.split('&').forEach(function (part) {
            if (!part) {
                return;
            }
            var bits = part.split('=');
            var key = decodeURIComponent(bits[0] || '');
            if (!key) {
                return;
            }
            payload[key] = decodeURIComponent((bits[1] || '').replace(/\+/g, ' '));
        });
        return payload;
    }

    function reloadTables() {
        if (!$.fn.DataTable) {
            return false;
        }
        var reloaded = false;
        $('table').each(function () {
            if ($.fn.DataTable.isDataTable(this)) {
                $(this).DataTable().ajax.reload(null, false);
                reloaded = true;
            }
        });
        return reloaded;
    }

    function postForm(form) {
        var $form = $(form);
        if ($form.data('hrmsSaving')) {
            return;
        }
        $form.data('hrmsSaving', 1);
        var $btn = $form.find('[type="submit"]');
        var original = $btn.html();
        $btn.prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: new FormData(form),
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).done(function (res) {
            if (res && res.ok) {
                showToast('success', res.message || 'Saved.');
                if (res.redirect) {
                    window.setTimeout(function () {
                        window.location.href = res.redirect;
                    }, 900);
                    return;
                }
                if ($form.attr('data-reload') === '1') {
                    window.setTimeout(function () {
                        window.location.reload();
                    }, 900);
                    return;
                }
                $form.data('hrmsSaving', 0);
                $btn.prop('disabled', false).html(original);
                return;
            }
            showToast('error', (res && res.error) ? res.error : 'Save failed.');
            $form.data('hrmsSaving', 0);
            $btn.prop('disabled', false).html(original);
        }).fail(function (xhr) {
            showToast('error', errorMessage(xhr, 'Save failed.'));
            $form.data('hrmsSaving', 0);
            $btn.prop('disabled', false).html(original);
        });
    }

    function renumberRows($table) {
        $table.find('tbody tr').each(function (index) {
            var $first = $(this).children('td').first();
            if ($first.length && /^\d+$/.test($.trim($first.text()))) {
                $first.text(index + 1);
            }
        });
    }

    function deleteRecord(btn) {
        var $btn = $(btn);
        var url = $btn.attr('data-url') || $btn.attr('href');
        if (!url) {
            return;
        }
        var payload = queryPayload(url);
        if ($btn.attr('data-id')) {
            payload.id = $btn.attr('data-id');
        }
        $btn.prop('disabled', true);
        $.ajax({
            url: url.split('?')[0],
            method: 'POST',
            data: payload,
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).done(function (res) {
            if (res && res.ok) {
                showToast('success', res.message || 'Deleted.');
                if ($btn.attr('data-reload') === '1') {
                    window.setTimeout(function () {
                        window.location.reload();
                    }, 900);
                    return;
                }
                if (reloadTables()) {
                    return;
                }
                var $table = $btn.closest('table');
                $btn.closest('tr').remove();
                if ($table.length) {
                    renumberRows($table);
                    if (!$table.find('tbody tr').length) {
                        var cols = $table.find('thead th').length || 1;
                        $table.find('tbody').html(
                            '<tr><td colspan="' + cols + '" class="text-muted" style="text-align:center;padding:28px;">No records found.</td></tr>'
                        );
                    }
                }
                return;
            }
            $btn.prop('disabled', false);
            showToast('error', (res && res.error) ? res.error : 'Delete failed.');
        }).fail(function (xhr) {
            $btn.prop('disabled', false);
            showToast('error', errorMessage(xhr, 'Delete failed.'));
        });
    }

    window.HrmsAjax = {
        bound: true,
        toast: showToast,
        deleteRecord: deleteRecord
    };

    $(document).on('submit', 'form.js-ajax-form', function (e) {
        e.preventDefault();
        postForm(this);
    });

    $(document).on('click', '.js-ajax-delete', function (e) {
        if ($(this).hasClass('btn-delete')) {
            return;
        }
        e.preventDefault();
        var btn = this;
        var message = $(btn).attr('data-message') || 'Delete this record?';
        var run = function () {
            deleteRecord(btn);
        };
        if (window.ConfirmDelete && typeof window.ConfirmDelete.ask === 'function') {
            window.ConfirmDelete.ask(message, run, { title: 'Are you sure?', yesLabel: 'Yes, Delete' });
            return;
        }
        if (window.confirm(message)) {
            run();
        }
    });
})(jQuery);
