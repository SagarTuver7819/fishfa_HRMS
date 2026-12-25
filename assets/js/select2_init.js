/**
 * Global Select2 with search on every dropdown
 * (excludes DataTables length + Flatpickr controls)
 */
(function ($) {
    if (!($ && $.fn && $.fn.select2)) {
        return;
    }

    function placeholderOf($el) {
        var blank = $el.find('option[value=""]').first().text();
        if (blank) {
            return blank.replace(/^--\s*/, '').replace(/\s*--$/, '').trim() || 'Select';
        }
        return 'Search & select';
    }

    function focusOpenSearch() {
        var field = document.querySelector('.select2-container--open .select2-search__field');
        if (!field) return;
        field.setAttribute('placeholder', 'Type to search…');
        try {
            field.focus({ preventScroll: true });
        } catch (e) {
            field.focus();
        }
    }

    /** DataTables "Show entries" / page-length — never use Select2 */
    function isDataTablesLengthSelect($el) {
        if (!$el || !$el.length) return false;
        if ($el.closest('.dataTables_length, .dt-length').length) return true;
        if ($el.hasClass('dt-input') && $el.closest('.dataTables_wrapper, .dt-container').length) return true;
        var name = String($el.attr('name') || '');
        if (/_length$/i.test(name)) return true;
        return false;
    }

    function stripSelect2FromLength(root) {
        var $root = root ? $(root) : $(document);
        $root.find('.dataTables_length select, .dt-length select, select[name$="_length"]').each(function () {
            var $sel = $(this);
            if ($sel.data('select2')) {
                try { $sel.select2('destroy'); } catch (err) { /* ignore */ }
            }
            $sel.addClass('no-select2').removeClass('select2-hidden-accessible');
            $sel.removeAttr('data-select2-id aria-hidden tabindex');
            // Remove orphaned Select2 UI next to length menu
            $sel.next('.select2-container').remove();
            $sel.closest('.dataTables_length, .dt-length').find('> .select2-container').remove();
        });
    }

    function bindSelect2($el) {
        if (!$el.length || $el.hasClass('no-select2') || $el.data('select2')) {
            return;
        }
        // Never wrap Flatpickr month/year controls — Select2 breaks month selection
        if ($el.hasClass('flatpickr-monthDropdown-months') || $el.closest('.flatpickr-calendar').length) {
            $el.addClass('no-select2');
            return;
        }
        // Never wrap DataTables "Show entries" length — Select2 overlaps native options
        if (isDataTablesLengthSelect($el)) {
            stripSelect2FromLength($el.closest('.dataTables_wrapper, .dt-container, body'));
            $el.addClass('no-select2');
            return;
        }

        var hasBlank = $el.find('option[value=""]').length > 0;
        var isMulti = !!$el.prop('multiple');
        $el.select2({
            width: '100%',
            placeholder: placeholderOf($el) || (isMulti ? 'Select departments…' : 'Search & select'),
            allowClear: hasBlank && !$el.prop('required') && !isMulti,
            closeOnSelect: !isMulti,
            minimumResultsForSearch: 0,
            dropdownParent: $(document.body),
            language: {
                noResults: function () { return 'No matching option'; },
                searching: function () { return 'Searching…'; }
            }
        });
    }

    // Select2 hides the native <select> with aria-hidden; never leave focus on it
    $(document).on('select2:opening select2:open', function (e) {
        var el = e.target;
        if (el && el.blur && document.activeElement === el) {
            el.blur();
        }
        focusOpenSearch();
        setTimeout(focusOpenSearch, 0);
    });

    $(document).on('focusin', 'select.select2-hidden-accessible', function (e) {
        var $sel = $(this);
        var data = $sel.data('select2');
        if (!data) return;
        e.preventDefault();
        this.blur();
        if (data.isOpen && data.isOpen()) {
            focusOpenSearch();
        } else if (data.$selection && data.$selection.length) {
            data.$selection.trigger('focus');
        }
    });

    /**
     * Label click must not open the hidden native <select> (ugly OS dropdown).
     * Clicking a label fires both mousedown and click; blocking only mousedown
     * still lets the click activate the native select. Capture phase, all pages.
     */
    function selectForLabel(label) {
        if (!label) return null;
        if (label.htmlFor) {
            var byId = document.getElementById(label.htmlFor);
            if (byId && byId.tagName === 'SELECT') return byId;
        }
        return label.querySelector('select');
    }

    function select2FromLabel(label) {
        var sel = selectForLabel(label);
        if (!sel || sel.disabled || sel.classList.contains('no-select2')) return null;
        var $sel = $(sel);
        if (isDataTablesLengthSelect($sel)) return null;
        if (!$sel.data('select2')) {
            bindSelect2($sel);
        }
        if (!$sel.data('select2')) return null;
        return $sel;
    }

    function openSelect2($sel) {
        var data = $sel.data('select2');
        if (data && data.isOpen && data.isOpen()) {
            focusOpenSearch();
            return;
        }
        $sel.select2('open');
    }

    function guardSelect2Label(e) {
        var node = e.target;
        if (node && node.nodeType === 3) node = node.parentElement;
        if (!node || !node.closest) return;
        var label = node.closest('label');
        if (!label) return;
        var $sel = select2FromLabel(label);
        if (!$sel) return;
        e.preventDefault();
        e.stopPropagation();
        if (e.type === 'click') {
            openSelect2($sel);
        }
    }

    function guardHiddenNativeSelect(e) {
        var sel = e.target;
        if (!sel || sel.tagName !== 'SELECT') return;
        if (!sel.classList.contains('select2-hidden-accessible')) return;
        var $sel = $(sel);
        if (!$sel.data('select2')) return;
        e.preventDefault();
        e.stopPropagation();
        if (sel.blur) sel.blur();
        if (e.type === 'mousedown' && !sel.disabled) {
            openSelect2($sel);
        }
    }

    document.addEventListener('mousedown', guardSelect2Label, true);
    document.addEventListener('click', guardSelect2Label, true);
    document.addEventListener('mousedown', guardHiddenNativeSelect, true);
    document.addEventListener('click', guardHiddenNativeSelect, true);

    function initAllSelects(root) {
        stripSelect2FromLength(root);
        $(root).find('select').each(function () {
            bindSelect2($(this));
        });
    }

    $(function () {
        initAllSelects(document);
        // Extra pass after page scripts / DataTables finish
        setTimeout(function () { stripSelect2FromLength(document); }, 0);
        setTimeout(function () { stripSelect2FromLength(document); }, 300);

        if ($.fn.DataTable) {
            $(document).on('init.dt draw.dt', function (e) {
                var $wrap = $(e.target).closest('.dataTables_wrapper, .dt-container');
                stripSelect2FromLength($wrap.length ? $wrap : document);
            });
        }

        if (window.MutationObserver && document.body) {
            var mo = new MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    var nodes = mutations[i].addedNodes;
                    if (!nodes) continue;
                    for (var j = 0; j < nodes.length; j++) {
                        var node = nodes[j];
                        if (!node || node.nodeType !== 1) continue;
                        if (node.tagName === 'SELECT') {
                            bindSelect2($(node));
                        } else if (node.querySelectorAll) {
                            $(node).find('select').each(function () {
                                bindSelect2($(this));
                            });
                        }
                    }
                }
            });
            mo.observe(document.body, { childList: true, subtree: true });
        }
    });
})(window.jQuery);
