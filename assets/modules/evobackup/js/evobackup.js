/* EvoBackup 2.1.0 */
(function () {
    'use strict';
    var $ = function (id) { return document.getElementById(id); };
    var all = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    // the manager can switch between light and dark while the module is open
    function theme() {
        var modes = ['', 'lightness', 'light', 'dark', 'darkness'];
        var m = document.cookie.match(/(?:EVO|MODX)_themeMode=(\d)/);
        if (m && modes[m[1]]) {
            [document.documentElement, document.body].forEach(function (el) {
                modes.slice(1).forEach(function (c) { el.classList.toggle(c, c === modes[m[1]]); });
            });
        }
    }
    theme();
    window.addEventListener('focus', theme);
    window.addEventListener('storage', theme);

    // help on the page: open until closed, the choice is remembered
    var helpCheck = $('evbHelpCheck'), icon = $('evbHelpIcon'), root = document.documentElement;
    var toggles = [$('evbHelpToggle'), icon].filter(Boolean);
    function helpState() {
        var open = !root.classList.contains('evb-nohelp');
        toggles.forEach(function (t) { t.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        if (icon) { icon.setAttribute('aria-label', icon.getAttribute(open ? 'data-close' : 'data-open')); }
    }
    function showHelp(open) {
        root.classList.toggle('evb-nohelp', !open);
        try { localStorage.setItem('evobackup_help', open ? '1' : '0'); } catch (e) {}
        helpState();
    }
    helpState();
    toggles.forEach(function (t) {
        t.addEventListener('click', function () { showHelp(root.classList.contains('evb-nohelp')); });
    });
    // same tooltip as the help icons of the manager (its style, but not its script, is on this page)
    if (icon) {
        var tip = document.createElement('div');
        tip.className = 'evo-tooltip';
        tip.setAttribute('aria-hidden', 'true');
        document.body.appendChild(tip);
        var showTip = function () {
            tip.textContent = icon.getAttribute('aria-label');
            var r = icon.getBoundingClientRect();
            tip.style.left = Math.max(0, Math.min(r.right - 8, root.clientWidth - tip.offsetWidth - 32)) + 'px';
            tip.style.top = (r.bottom - 8) + 'px';
            tip.classList.add('show');
        };
        var hideTip = function () { tip.classList.remove('show'); };
        icon.addEventListener('mouseenter', showTip);
        icon.addEventListener('focus', showTip);
        ['mouseleave', 'blur', 'click'].forEach(function (e) { icon.addEventListener(e, hideTip); });
        window.addEventListener('scroll', hideTip);
    }
    if (helpCheck) {
        helpCheck.checked = !root.classList.contains('evb-nohelp');
        helpCheck.addEventListener('change', function () { showHelp(helpCheck.checked); });
    }

    // one action at a time: question, busy message, no double click
    var busy = false;
    all('#evbForm, #evbList').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var b = e.submitter;
            if (busy || !b) { e.preventDefault(); return; }
            var ask = b.getAttribute('data-ask');
            if (ask && !window.confirm(ask.replace('[+n+]', all('.evb-tick:checked').length))) { e.preventDefault(); return; }
            if (form.elements.filename) { form.elements.filename.value = b.getAttribute('data-file') || ''; }
            if (form.elements.tables_ok) { form.elements.tables_ok.value = b.getAttribute('data-tables') || ''; }
            busy = true;
            $('evbMessages').hidden = true;
            $('evbBusy').hidden = false;
            window.scrollTo(0, 0);
            // after the submit: a disabled button would not send its value
            setTimeout(function () { all('button[type=submit]', form).forEach(function (x) { x.classList.add('disabled'); }); }, 0);
        });
        // Enter in the note must not start a backup
        all('input[type=text]', form).forEach(function (i) {
            i.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
        });
    });
    // page shown again with the back button
    window.addEventListener('pageshow', function (e) { if (e.persisted) { window.location.reload(); } });

    if ($('evbForm')) { backupPage(); }
    if ($('evbTable')) { listPage(); }

    function backupPage() {
        var form = $('evbForm'), items = all('.evb-item'), sizes = null, partial = false, total = $('evbTotal');

        function human(n) {
            var u = ['B', 'KB', 'MB', 'GB', 'TB'], i = 0;
            while (n >= 1024 && i < u.length - 1) { n /= 1024; i++; }
            return Math.round(n * (i ? 10 : 1)) / (i ? 10 : 1) + ' ' + u[i];
        }
        // an item inside another selected one is not counted twice
        function inside(i) {
            return items.some(function (o) { return o !== i && o.checked && i.value.indexOf(o.value + '/') === 0; });
        }
        function draw() {
            var bytes = 0, files = 0, tables = 0, any = false;
            all('.evb-cat').forEach(function (cat) {
                var list = all('.evb-item, .evb-table-item', cat), on = list.filter(function (i) { return i.checked; }), sum = 0;
                on.forEach(function (i) {
                    // tables: like the rest of the database, not counted in the files
                    if (i.hasAttribute('data-size')) { tables += +i.getAttribute('data-size'); return; }
                    any = true;
                    if (sizes && sizes[i.value] && !inside(i)) { sum += sizes[i.value][0]; files += sizes[i.value][1]; }
                });
                bytes += sum;
                var c = cat.querySelector('.evb-cat-check');
                c.checked = list.length > 0 && on.length === list.length;
                c.indeterminate = on.length > 0 && on.length < list.length;
                c.disabled = !list.length;
                cat.classList.toggle('evb-has-sel', on.length > 0);
                cat.querySelector('.evb-cat-n').textContent = on.length + '/' + list.length;
                cat.querySelector('.evb-cat-size').textContent = !on.length ? '' : cat.getAttribute('data-group') === 'tables' ? human(tables) : sizes ? human(sum) : '';
            });
            if (sizes) {
                total.textContent = (partial ? '> ' : '') + human(bytes);
                $('evbTotalInfo').textContent = '(' + total.getAttribute('data-files').replace('[+n+]', files) + ', ' + total.getAttribute('data-before') + ')';
            }
            if (!$('evbGo').hasAttribute('data-off')) { $('evbGo').disabled = !any; }
            // the preset stays marked only while the selection is the same
            all('[name=evb_preset]').forEach(function (r) {
                r.checked = any && items.every(function (i) { return i.checked === has(i, r.value); });
            });
        }
        function has(i, preset) { return i.getAttribute('data-presets').split(' ').indexOf(preset) !== -1; }

        all('[name=evb_preset]').forEach(function (r) {
            r.addEventListener('change', function () {
                items.forEach(function (i) { i.checked = has(i, r.value); });
                draw();
            });
        });
        items.concat(all('.evb-table-item')).forEach(function (i) { i.addEventListener('change', draw); });
        all('.evb-cat').forEach(function (cat) {
            var arrow = cat.querySelector('.evb-arrow'), check = cat.querySelector('.evb-cat-check');
            check.addEventListener('change', function () {
                all('.evb-item, .evb-table-item', cat).forEach(function (i) { i.checked = check.checked; });
                draw();
            });
            cat.querySelector('.evb-cat-head').addEventListener('click', function (e) {
                if (e.target === check) { return; }
                arrow.setAttribute('aria-expanded', cat.classList.toggle('evb-closed') ? 'false' : 'true');
            });
        });
        draw();

        fetch(form.getAttribute('data-sizes'), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (data) {
            sizes = data;
            items.forEach(function (i) {
                if (data[i.value]) { i.closest('li').querySelector('.evb-size').textContent = data[i.value][2]; } else { partial = true; }
            });
            draw();
        }).catch(function () { total.textContent = '-'; });
    }

    function listPage() {
        var ticks = all('.evb-tick'), del = $('evbDelete'), head = $('evbAll'), body = $('evbTable').tBodies[0];
        function draw() {
            var n = ticks.filter(function (t) { return t.checked; }).length;
            $('evbSelected').textContent = n;
            del.disabled = !n;
            head.checked = n === ticks.length;
            head.indeterminate = n > 0 && n < ticks.length;
            ticks.forEach(function (t) { t.closest('tr').classList.toggle('evb-sel', t.checked); });
        }
        head.addEventListener('change', function () { ticks.forEach(function (t) { t.checked = head.checked; }); draw(); });
        ticks.forEach(function (t) { t.addEventListener('change', draw); });
        draw();
        all('.evb-sort').forEach(function (b) {
            b.addEventListener('click', function () {
                var th = b.closest('th'), col = th.cellIndex, desc = th.getAttribute('aria-sort') === 'none' ? col > 1 : th.getAttribute('aria-sort') === 'ascending';
                all('th[aria-sort]').forEach(function (x) { x.setAttribute('aria-sort', 'none'); });
                th.setAttribute('aria-sort', desc ? 'descending' : 'ascending');
                Array.prototype.slice.call(body.rows).sort(function (a, c) {
                    var x = a.cells[col].getAttribute('data-v'), y = c.cells[col].getAttribute('data-v');
                    return (col > 1 ? x - y : x.localeCompare(y)) * (desc ? -1 : 1);
                }).forEach(function (r) { body.appendChild(r); });
            });
        });
    }
})();
