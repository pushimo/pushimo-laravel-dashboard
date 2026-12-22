/* Pushimo dashboard. No dependencies; every page also works without this file. */
(function () {
    'use strict';
    var root = document.documentElement;
    var app = document.querySelector('.pushimo-app');
    var token = document.querySelector('meta[name="csrf-token"]').content;
    root.classList.remove('no-js');

    // On a small screen the menu scrolls sideways: show the current page.
    var nav = document.querySelector('.pm-nav');
    var current = nav && nav.querySelector('.is-active');
    if (current) { nav.scrollLeft = current.offsetLeft - (nav.clientWidth - current.offsetWidth) / 2; }

    function post(url, data) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(data)
        }).then(function (r) {
            if (!r.ok) { throw new Error(String(r.status)); }
            return r;
        });
    }

    function fade(el) {
        setTimeout(function () {
            el.classList.add('is-hidden');
            setTimeout(function () { el.remove(); }, 450);
        }, 5000);
    }

    function toast(text) {
        var old = document.querySelector('[data-toast]');
        if (old) { old.remove(); }
        var el = document.createElement('div');
        el.className = 'pm-toast pm-toast--danger';
        el.setAttribute('role', 'status');
        el.setAttribute('data-toast', '');
        el.textContent = text;
        document.querySelector('.pm-main').prepend(el);
    }

    document.querySelectorAll('.pm-toast--success[data-toast]').forEach(fade);

    document.addEventListener('submit', function (e) {
        var question = e.target.getAttribute('data-confirm');
        if (question && !window.confirm(question)) { e.preventDefault(); return; }
        // One click, one push.
        var button = e.target.querySelector('button[type="submit"]');
        if (e.target.method === 'post' && button && !e.target.hasAttribute('data-theme-form')) {
            setTimeout(function () { button.disabled = true; }, 0);
        }
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('button[type="submit"]:disabled').forEach(function (b) { b.disabled = false; });
    });

    // Light and dark without a page load.
    var themeForm = document.querySelector('[data-theme-form]');
    themeForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var field = themeForm.querySelector('[name="theme"]');
        var button = themeForm.querySelector('button');
        var theme = field.value;
        var next = theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = app.dataset.theme = theme;
        field.value = next;
        button.title = 'Switch to ' + next + ' mode';
        button.setAttribute('aria-label', button.title);
        post(themeForm.action, { theme: theme }).catch(function () {});
    });

    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var code = button.parentNode.querySelector('code');
            var done = function () {
                button.textContent = 'Copied';
                setTimeout(function () { button.textContent = 'Copy'; }, 1600);
            };
            var select = function () { window.getSelection().selectAllChildren(code); };
            if (navigator.clipboard) { navigator.clipboard.writeText(code.textContent).then(done, select); } else { select(); }
        });
    });

    // Events page.
    var form = document.querySelector('[data-events]');
    if (!form) { return; }
    var groups = Array.prototype.slice.call(form.querySelectorAll('[data-group]'));
    var all = form.querySelector('[data-all]');

    function open(group, on) {
        group.classList.toggle('is-expanded', on);
        group.querySelector('[data-toggle]').setAttribute('aria-expanded', on ? 'true' : 'false');
        all.textContent = groups.every(function (g) { return g.classList.contains('is-expanded'); }) ? 'Hide all' : 'Show all';
    }

    function count(group) {
        var boxes = group.querySelectorAll('input[name="events[]"]');
        if (!boxes.length) { return; }
        var on = group.querySelectorAll('input[name="events[]"]:checked').length;
        group.classList.toggle('has-on', on > 0);
        group.querySelector('[data-count]').textContent = on + ' of ' + boxes.length + ' on';
    }

    groups.forEach(function (group) {
        group.querySelector('[data-head]').addEventListener('click', function () {
            open(group, !group.classList.contains('is-expanded'));
        });
    });
    all.addEventListener('click', function () {
        var show = !groups.every(function (g) { return g.classList.contains('is-expanded'); });
        groups.forEach(function (g) { open(g, show); });
    });
    form.addEventListener('change', function (e) {
        var box = e.target;
        if (box.name !== 'events[]') { return; }
        var group = box.closest('[data-group]');
        count(group);
        post(form.action, { event: box.value, on: box.checked }).catch(function () {
            box.checked = !box.checked;
            count(group);
            toast('This change was not saved. Reload the page and try again.');
        });
    });
}());
