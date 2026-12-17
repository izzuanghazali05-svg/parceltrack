/* ParcelTrack shared UI behaviour - used by ALL modules.
   Everything here is an extra: every page must still work with JavaScript off.
   Features are switched on with data-* attributes; see docs/DESIGN.md. */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

    function $(sel, root) { return (root || document).querySelector(sel); }
    function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    function hideAlert(alert) {
        alert.classList.add('is-hiding');
        setTimeout(function () { alert.remove(); }, 300);
    }

    /* 1. Alerts: close button, and data-autohide fades success messages after 5 s */
    $all('.alert').forEach(function (alert) {
        var close = $('.alert-close', alert);
        if (close) {
            close.addEventListener('click', function () { hideAlert(alert); });
        }
        if (alert.hasAttribute('data-autohide')) {
            setTimeout(function () { hideAlert(alert); }, 5000);
        }
    });

    /* 2. Conditional fields
          data-show-when="status=Delivered"            -> only visible for that value
          data-required-when="status=Failed"  -> inputs inside become required
          Several values: "status=A|B" */
    function currentValue(form, name) {
        var checked = form.querySelector('[name="' + CSS.escape(name) + '"]:checked');
        if (checked) { return checked.value; }
        var el = form.elements[name];
        return el && el.value !== undefined && el.type !== 'radio' ? el.value : '';
    }
    function matches(form, rule) {
        var i = rule.indexOf('=');
        return rule.slice(i + 1).split('|').indexOf(currentValue(form, rule.slice(0, i))) !== -1;
    }
    function updateConditionals() {
        $all('[data-show-when]').forEach(function (el) {
            var form = el.closest('form');
            if (!form) { return; }
            var show = matches(form, el.getAttribute('data-show-when'));
            el.hidden = !show;
            // Hidden inputs are disabled so they are not sent or validated
            $all('input, select, textarea', el).forEach(function (input) { input.disabled = !show; });
        });
        $all('[data-required-when]').forEach(function (el) {
            var form = el.closest('form');
            if (!form) { return; }
            var required = matches(form, el.getAttribute('data-required-when'));
            el.classList.toggle('is-required', required);
            $all('input, select, textarea', el).forEach(function (input) { input.required = required; });
        });
    }
    document.addEventListener('change', updateConditionals);
    updateConditionals();

    /* 3. Image preview + size/type check
          <input type="file" data-preview="#box" data-max-bytes="5242880" data-error="#msg"> */
    $all('input[type="file"][data-preview]').forEach(function (input) {
        var box = $(input.getAttribute('data-preview'));
        var img = box ? $('img', box) : null;
        var error = $(input.getAttribute('data-error') || '#none');
        var max = parseInt(input.getAttribute('data-max-bytes') || '0', 10);
        var lastUrl = null;

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (error) { error.hidden = true; }
            if (box) { box.hidden = true; }
            if (lastUrl) { URL.revokeObjectURL(lastUrl); lastUrl = null; }
            if (!file) { return; }

            var problem = '';
            if (!/^image\/(jpeg|png)$/.test(file.type)) {
                problem = 'Please choose a JPEG or PNG photo.';
            } else if (max && file.size > max) {
                problem = 'This photo is ' + (file.size / 1048576).toFixed(1) + ' MB. The maximum is '
                    + Math.round(max / 1048576) + ' MB.';
            }
            if (problem) {
                input.value = '';
                if (error) { error.textContent = problem; error.hidden = false; }
                return;
            }
            if (img) {
                lastUrl = URL.createObjectURL(file);
                img.src = lastUrl;
                box.hidden = false;
            }
        });
    });

    /* 4. Live search: <input data-filter="#table-id"> filters the rows of that table/list.
          Optional <p data-filter-empty="#table-id" hidden>No matches</p> */
    $all('input[data-filter]').forEach(function (input) {
        var target = input.getAttribute('data-filter');
        var container = $(target);
        if (!container) { return; }
        var empty = $('[data-filter-empty="' + target + '"]');
        var rows = $all('tbody tr, .list > li', container);

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var shown = 0;
            rows.forEach(function (row) {
                var hit = row.textContent.toLowerCase().indexOf(q) !== -1;
                row.hidden = !hit;
                if (hit) { shown++; }
            });
            if (empty) { empty.hidden = shown !== 0; }
        });
    });

    /* 5. Forms: confirmation popups, "Saving..." spinner, no double submits
          <form data-confirm="Are you sure?">  or  <input type="radio" data-confirm="..."> */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.hasAttribute('data-submitting')) {
            e.preventDefault();
            return;
        }

        var message = form.getAttribute('data-confirm');
        var checked = form.querySelector('input:checked[data-confirm]');
        if (checked) { message = checked.getAttribute('data-confirm'); }
        if (message && !window.confirm(message)) {
            e.preventDefault();
            return;
        }

        form.setAttribute('data-submitting', '');
        var button = e.submitter || form.querySelector('[type="submit"]');
        if (button) {
            button.classList.add('is-loading');
            if (button.hasAttribute('data-loading-text')) {
                button.setAttribute('data-original-html', button.innerHTML);
                button.textContent = button.getAttribute('data-loading-text');
            }
        }
    });

    /* Countdown: <strong data-countdown="900">15:00</strong> ticks down once a second */
    $all('[data-countdown]').forEach(function (el) {
        var left = parseInt(el.getAttribute('data-countdown'), 10) || 0;
        function show() { el.textContent = Math.floor(left / 60) + ':' + ('0' + (left % 60)).slice(-2); }
        var timer = setInterval(function () {
            left -= 1;
            if (left <= 0) {
                clearInterval(timer);
                var box = el.closest('.alert');
                if (box) { box.textContent = 'You can try signing in again now.'; }
                return;
            }
            show();
        }, 1000);
    });

    // Undo the spinner if the user comes back with the browser's Back button
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) { return; }
        $all('form[data-submitting]').forEach(function (f) { f.removeAttribute('data-submitting'); });
        $all('.is-loading').forEach(function (b) {
            b.classList.remove('is-loading');
            if (b.hasAttribute('data-original-html')) { b.innerHTML = b.getAttribute('data-original-html'); }
        });
    });
})();
