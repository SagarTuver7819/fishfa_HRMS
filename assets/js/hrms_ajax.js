/**
 * AJAX form save + toaster for Roles pages
 */
(function ($) {
    'use strict';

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

    function postForm(form) {
        var $form = $(form);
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
                $btn.prop('disabled', false).html(original);
                return;
            }
            showToast('error', (res && res.error) ? res.error : 'Save failed.');
            $btn.prop('disabled', false).html(original);
        }).fail(function (xhr) {
            showToast('error', errorMessage(xhr, 'Save failed.'));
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

    $(document).on('submit', 'form.js-ajax-form', function (e) {
        e.preventDefault();
        postForm(this);
    });

    $(document).on('click', '.js-ajax-delete', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var url = $btn.attr('data-url');
        var id = $btn.attr('data-id');
        var message = $btn.attr('data-message') || 'Delete this record?';
        if (!url) {
            return;
        }

        var run = function () {
            $btn.prop('disabled', true);
            $.ajax({
                url: url,
                method: 'POST',
                data: { id: id, ajax: 1 },
                dataType: 'json',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).done(function (res) {
                if (res && res.ok) {
                    if ($btn.attr('data-reload') === '1') {
                        showToast('success', res.message || 'Deleted.');
                        window.setTimeout(function () {
                            window.location.reload();
                        }, 900);
                        return;
                    }
                    var $table = $btn.closest('table');
                    var $row = $btn.closest('tr');
                    $row.remove();
                    if ($table.length) {
                        renumberRows($table);
                        if (!$table.find('tbody tr').length) {
                            var cols = $table.find('thead th').length || 1;
                            $table.find('tbody').html(
                                '<tr><td colspan="' + cols + '" class="text-muted" style="text-align:center;padding:28px;">No records found.</td></tr>'
                            );
                        }
                    }
                    showToast('success', res.message || 'Deleted.');
                    return;
                }
                $btn.prop('disabled', false);
                showToast('error', (res && res.error) ? res.error : 'Delete failed.');
            }).fail(function (xhr) {
                $btn.prop('disabled', false);
                showToast('error', errorMessage(xhr, 'Delete failed.'));
            });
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
