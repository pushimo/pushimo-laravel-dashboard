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
        if (e.target.method === 'post' && !e.target.hasAttribute('data-theme-form')) {
            var buttons = e.target.querySelectorAll('button[type="submit"]');
            setTimeout(function () { buttons.forEach(function (b) { b.disabled = true; }); }, 0);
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

    // Website Health Check card. It is drawn again after each change, so everything listens on the document.
    function health(el) { return el.closest('[data-health]'); }

    function expand(card) {
        var button = card.querySelector('[data-toggle-more]');
        var on = card.classList.toggle('is-expanded');
        button.setAttribute('aria-expanded', on ? 'true' : 'false');
        button.querySelector('span').textContent = on ? 'Show less' : 'Show more';
    }

    document.addEventListener('click', function (e) {
        var more = e.target.closest('[data-toggle-more]');
        if (more) { expand(more.closest('[data-collapsible]')); return; }
        var dialog = e.target.closest('[data-upgrade]');
        if (dialog) {
            var box = dialog.getBoundingClientRect();
            var outside = e.target === dialog && (e.clientX < box.left || e.clientX > box.right || e.clientY < box.top || e.clientY > box.bottom);
            if (outside || e.target.closest('[data-upgrade-close]')) { dialog.close(); }
            return;
        }
        if (e.target.closest('[data-upgrade-open]')) { health(e.target).querySelector('[data-upgrade]').showModal(); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.target.matches('section[data-upgrade-open]') && (e.key === 'Enter' || e.key === ' ')) {
            e.preventDefault();
            health(e.target).querySelector('[data-upgrade]').showModal();
        }
    });
    function draw(card, html) {
        var open = card.querySelector('.is-expanded');
        var next = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-health]');
        card.replaceWith(next);
        if (open) { expand(next.querySelector('[data-collapsible]')); }
    }

    // The first result comes within a minute or two: look for it a few times.
    var looks = 5;
    setInterval(function () {
        if (!looks || document.hidden || !document.querySelector('.pm-health__status .pm-beat--unknown')) { return; }
        looks--;
        fetch(location.href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
            var card = document.querySelector('[data-health]');
            if (html.indexOf('data-health') > 0) { draw(card, html); }
        }).catch(function () {});
    }, 45000);
    document.addEventListener('change', function (e) {
        var box = e.target;
        if (box.name !== 'checks[]') { return; }
        var card = health(box);
        var on = box.checked;
        box.disabled = true;
        post(card.querySelector('form').action, { check: box.value, on: on }).then(function (r) { return r.json(); }).then(function (answer) {
            draw(card, answer.html);
            if (answer.error) { toast(answer.error); }
        }).catch(function () {
            box.disabled = false;
            box.checked = !on;
            toast('This change was not saved. Reload the page and try again.');
        });
    });

    // Phone: the example notifications arrive one by one and go round. At least one is always there.
    document.querySelectorAll('[data-live]').forEach(function (list) {
        var items = Array.prototype.slice.call(list.children);
        var times = list.getAttribute('data-times').split('|');
        var next = 1;
        items.slice(1).forEach(function (li) {
            li.classList.remove('is-in');
            li.remove();
        });
        setInterval(function () {
            // Only while somebody can see it.
            if (document.hidden || !list.offsetParent) { return; }
            var li = items[next].cloneNode(true);
            next = (next + 1) % items.length;
            li.classList.remove('is-in');
            list.insertBefore(li, list.firstChild);
            li.getBoundingClientRect(); // The closed state is drawn first, so it slides open.
            li.classList.add('is-in');
            Array.prototype.slice.call(list.querySelectorAll('.pm-live:not(.is-out)')).forEach(function (row, i) {
                if (i > 2) {
                    row.classList.add('is-out');
                    row.classList.remove('is-in');
                    setTimeout(function () { row.remove(); }, 700);
                } else {
                    row.querySelector('.pm-notif__time').textContent = times[i];
                }
            });
        }, 2800);
    });

    // Send a push: the phone shows the text while you write; nothing leaves the page before you send.
    var send = document.querySelector('[data-send]');
    if (send) {
        var preview = document.querySelector('[data-preview]');
        [['source', 'app', 'example.com'], ['title', 'title', 'Your title'], ['message', 'text', 'Your message']].forEach(function (part) {
            var field = send.querySelector('#pm-push-' + part[0]);
            var out = preview.querySelector('.pm-notif__' + part[1]);
            var draw = function () { out.textContent = field.value.trim() || part[2]; };
            field.addEventListener('input', draw);
            draw();
        });
        var every = send.querySelector('[data-to] input[data-all]');
        var phones = Array.prototype.slice.call(send.querySelectorAll('[data-to] input[name]'));
        every.addEventListener('change', function () {
            every.checked = true;
            phones.forEach(function (box) { box.checked = false; });
        });
        phones.forEach(function (box) {
            box.addEventListener('change', function () {
                every.checked = !phones.some(function (b) { return b.checked; });
            });
        });
    }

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
