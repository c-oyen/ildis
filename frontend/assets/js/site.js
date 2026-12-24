// Public site: menus, filter panel, display settings. No dependencies.

// Safari 13 knows only the older name for listening to a media query
if (window.MediaQueryList && !MediaQueryList.prototype.addEventListener) {
    MediaQueryList.prototype.addEventListener = function (type, listener) { this.addListener(listener); };
}

// ---- Statistics page: values on hover and with arrow keys, series on and off. Statistics and document lists:
// filters without a reload.
// Everything is also on the page without this: tables under the charts, and the filter form submits normally.
(function () {
    'use strict';

    var form = document.querySelector('form[data-hasil]');
    if (!document.querySelector('[data-chart]') && !form) {
        return;
    }
    var live = form && document.getElementById(form.dataset.status);
    var active = null; // the mark whose values the tooltip shows

    function marks(chart) {
        return Array.from(chart.querySelectorAll('[data-tip]'));
    }
    function hiddenSeries(chart, index) {
        var figure = chart.closest('.viz');
        return figure !== null && figure.classList.contains('viz--off-' + index);
    }

    // Values come from the server's JSON in data-tip and go in as text only
    function show(mark, announce) {
        var chart = mark.closest('[data-chart]');
        var data;
        try {
            data = JSON.parse(mark.dataset.tip);
        } catch (e) {
            return;
        }
        hide();
        active = mark;
        mark.classList.add('is-active');

        var tip = chart.querySelector('.viz-tip');
        if (!tip) {
            tip = document.createElement('div');
            tip.className = 'viz-tip';
            tip.setAttribute('aria-hidden', 'true'); // the live region below speaks for it
            chart.appendChild(tip);
        }
        tip.textContent = '';
        var title = document.createElement('span');
        title.className = 'viz-tip__title';
        title.textContent = String(data.t);
        tip.appendChild(title);
        var spoken = [String(data.t)];
        (Array.isArray(data.r) ? data.r : []).forEach(function (row, index) {
            if (hiddenSeries(chart, index)) {
                return;
            }
            var line = document.createElement('span');
            line.className = 'viz-tip__row';
            var key = document.createElement('span');
            key.className = 'viz-key viz-key--line viz-s' + Math.min(8, Math.max(1, parseInt(row[2], 10) || 1));
            var value = document.createElement('strong');
            value.textContent = String(row[1]);
            var name = document.createElement('span');
            name.textContent = String(row[0]);
            line.append(key, value, name);
            tip.appendChild(line);
            spoken.push(String(row[0]) + ' ' + String(row[1]));
        });
        tip.hidden = false;

        var box = chart.getBoundingClientRect();
        var spot = mark.getBoundingClientRect();
        var bar = mark.querySelector('.viz-bar');
        var center = spot.left + spot.width / 2 - box.left;
        var half = tip.offsetWidth / 2;
        tip.style.left = Math.min(Math.max(center, half), Math.max(half, box.width - half)) + 'px';
        tip.style.top = ((bar || mark).getBoundingClientRect().top - box.top) + 'px';
        var cross = chart.querySelector('.viz-cross');
        if (cross) {
            cross.style.left = center + 'px';
            cross.hidden = false;
        }
        if (announce && live) {
            live.textContent = spoken.join(', ');
        }
    }

    function hide() {
        if (!active) {
            return;
        }
        var chart = active.closest('[data-chart]');
        active.classList.remove('is-active');
        active = null;
        if (chart) {
            chart.querySelectorAll('.viz-tip, .viz-cross').forEach(function (el) { el.hidden = true; });
        }
    }

    document.addEventListener('pointerover', function (e) {
        var mark = e.target.closest ? e.target.closest('[data-chart] [data-tip]') : null;
        if (mark && mark !== active) {
            show(mark, false);
        } else if (!mark && active && !e.target.closest('[data-chart]')) {
            hide();
        }
    });
    document.addEventListener('keydown', function (e) {
        var chart = e.target.matches && e.target.matches('[data-chart]') ? e.target : null;
        if (!chart) {
            return;
        }
        var list = marks(chart);
        var at = list.indexOf(active);
        var next = { ArrowRight: at + 1, ArrowDown: at + 1, ArrowLeft: at - 1, ArrowUp: at - 1, Home: 0, End: list.length - 1 }[e.key];
        if (e.key === 'Escape') {
            hide();
        } else if (next !== undefined && list.length) {
            e.preventDefault();
            show(list[Math.min(Math.max(next, 0), list.length - 1)], true);
        }
    });
    document.addEventListener('focusout', function (e) {
        if (active && e.target.matches && e.target.matches('[data-chart]')) {
            hide();
        }
    });

    // Charts become one tab stop each; a legend of two or more lines turns into on/off buttons
    function enhance(root) {
        root.querySelectorAll('[data-chart]').forEach(function (chart) {
            chart.tabIndex = 0;
            chart.setAttribute('aria-keyshortcuts', 'ArrowLeft ArrowRight Home End Escape');
        });
        root.querySelectorAll('.viz-legend li[data-series]').forEach(function (item) {
            var figure = item.closest('.viz');
            var button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('aria-pressed', 'true');
            button.append.apply(button, Array.from(item.childNodes));
            item.appendChild(button);
            button.addEventListener('click', function () {
                var on = button.getAttribute('aria-pressed') !== 'true';
                button.setAttribute('aria-pressed', String(on));
                figure.classList.toggle('viz--off-' + parseInt(item.dataset.series, 10), !on);
                hide();
            });
        });
    }
    enhance(document);

    // ---- Filters: a change refreshes the results in place and the address keeps the filter, to share it
    if (!form || !window.fetch || !window.DOMParser || !window.URLSearchParams || !window.history.replaceState) {
        return;
    }
    var note = form.querySelector('[data-auto-note]');
    if (note) {
        note.hidden = false;
    }
    var request = 0;
    var timer = 0;

    function address() {
        var params = new URLSearchParams();
        new FormData(form).forEach(function (value, key) {
            if (value !== '') {
                params.append(key, value);
            }
        });
        var query = params.toString();
        return form.action + (query ? '?' + query : '');
    }

    // Choices and their counts follow the results; a field the visitor is typing in is left alone
    function sync(fresh) {
        Array.from(form.elements).forEach(function (field) {
            if (field.type === 'radio') {
                field.checked = fresh.querySelector('#' + field.id).checked;
                return;
            }
            var source = field.name && fresh.elements[field.name];
            if (!source) {
                return;
            }
            if (field.options) {
                field.replaceChildren.apply(field, Array.from(source.options).map(function (option) { return document.importNode(option, true); }));
            }
            if (field.options || field !== document.activeElement) {
                field.value = source.value;
            }
            var error = field.id && document.getElementById(field.id + '-salah');
            if (error) {
                error.remove();
            }
            error = source.parentElement.querySelector('.field__error');
            if (error) {
                field.parentElement.appendChild(document.importNode(error, true));
            }
            ['aria-invalid', 'aria-describedby'].forEach(function (name) {
                if (source.hasAttribute(name)) {
                    field.setAttribute(name, source.getAttribute(name));
                } else {
                    field.removeAttribute(name);
                }
            });
        });
    }

    function refresh(link, done) {
        var url = link || address();
        var results = document.getElementById(form.dataset.hasil);
        var mine = ++request;
        hide();
        results.setAttribute('aria-busy', 'true');
        fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }
                return response.text();
            })
            .then(function (html) {
                if (mine !== request) {
                    return; // a newer choice is on its way
                }
                // Parsed as an inert document: its scripts never run
                var page = new DOMParser().parseFromString(html, 'text/html');
                var fresh = page.getElementById(form.dataset.hasil);
                if (!fresh) {
                    throw new Error('no results');
                }
                sync(page.getElementById(form.id));
                if (form.dataset.ikut) {
                    document.getElementById(form.dataset.ikut).replaceWith(document.adoptNode(page.getElementById(form.dataset.ikut)));
                }
                fresh = document.adoptNode(fresh);
                results.replaceWith(fresh);
                enhance(fresh);
                window.history.replaceState(null, '', url);
                var summary = fresh.querySelector('[data-ringkasan]');
                if (live) {
                    live.textContent = Array.from(form.querySelectorAll('.field__error')).map(function (error) { return error.textContent + ' '; }).join('')
                        + (form.dataset.updated || (summary ? summary.textContent : ''));
                }
                if (done) {
                    done(fresh);
                }
            })
            .catch(function () {
                window.location.assign(url); // the plain page load gives the same result
            });
    }

    function showResults(results) {
        var wrong = form.querySelector('[aria-invalid]');
        if (wrong) {
            wrong.focus();
            return;
        }
        results.focus({ preventScroll: true });
        if (results.getBoundingClientRect().top < 0 || results.getBoundingClientRect().top > window.innerHeight / 2) {
            results.parentElement.scrollIntoView();
        }
    }

    // On the document: the sort list belongs to the form but stands outside it
    document.addEventListener('change', function (e) {
        if (e.target.form !== form) {
            return;
        }
        var child = e.target.dataset.kosongkan && document.getElementById(e.target.dataset.kosongkan);
        if (child) {
            child.value = ''; // a kind of the previous type would match nothing
        }
        window.clearTimeout(timer);
        timer = window.setTimeout(function () { refresh(); }, 250); // arrowing through a closed list fires change on every step
    });
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        window.clearTimeout(timer);
        refresh(null, form.dataset.updated ? null : showResults);
    });
    // The tag of an active filter removes it
    document.addEventListener('click', function (e) {
        var tag = e.target.closest('a[data-saring]');
        if (tag && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey) {
            e.preventDefault();
            window.clearTimeout(timer);
            refresh(tag.href, showResults);
        }
    });
})();

(function () {
    'use strict';

    var phone = window.matchMedia('(max-width: 1079px)');
    var nav = document.getElementById('site-nav');
    var navToggle = document.getElementById('nav-toggle');

    function setOpen(button, open) {
        button.setAttribute('aria-expanded', String(open));
    }
    function isOpen(button) {
        return button.getAttribute('aria-expanded') === 'true';
    }

    // ---- Menus: a button opens the list next to it; only one is open at a time
    var menuButtons = Array.from(document.querySelectorAll('[data-toggle-menu]'));
    function closeMenus(except) {
        menuButtons.forEach(function (button) {
            if (button !== except) {
                setOpen(button, false);
            }
        });
    }
    var pointedAt = 0; // when a panel last opened by pointing: the click that follows must not close it again
    menuButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            if (isOpen(button) && Date.now() - pointedAt < 600) {
                return;
            }
            var open = !isOpen(button);
            closeMenus(button);
            setOpen(button, open);
        });
        button.parentElement.addEventListener('focusout', function (e) {
            // On phones the menu list is an accordion and stays open
            if (!(phone.matches && nav.contains(button)) && e.relatedTarget && !button.parentElement.contains(e.relatedTarget)) {
                setOpen(button, false);
            }
        });
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.dropdown') && !e.target.closest('#site-nav')) {
            closeMenus();
        }
    });

    // With one panel open, pointing at another name shows that one; nothing opens from pointing alone.
    // Left and right arrows walk along the names, down goes into the open panel.
    var bar = menuButtons.filter(function (button) { return nav.contains(button); });
    bar.forEach(function (button, i) {
        button.addEventListener('pointerenter', function (e) {
            if (e.pointerType === 'mouse' && !phone.matches && bar.some(isOpen) && !isOpen(button)) {
                closeMenus(button);
                setOpen(button, true);
                pointedAt = Date.now();
            }
        });
        button.addEventListener('keydown', function (e) {
            var step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
            if (phone.matches || (!step && e.key !== 'ArrowDown')) {
                return;
            }
            e.preventDefault();
            if (step) {
                bar[(i + step + bar.length) % bar.length].focus();
            } else {
                closeMenus(button);
                setOpen(button, true);
                document.getElementById(button.getAttribute('aria-controls')).querySelector('a').focus();
            }
        });
    });

    // ---- Phone menu
    function setNav(open) {
        setOpen(navToggle, open);
        document.body.classList.toggle('nav-open', open);
        // The page behind the open menu cannot be reached with Tab or a screen reader
        document.getElementById('main-content').inert = open;
        document.querySelector('.site-footer').inert = open;
        navToggle.firstElementChild.className = open ? 'bi bi-x-lg' : 'bi bi-list';
        if (open) {
            closeMenus();
            nav.querySelector('a, button').focus({ preventScroll: true }); // the menu stands before its button in the page
        }
    }
    navToggle.addEventListener('click', function () {
        setNav(!isOpen(navToggle));
    });
    phone.addEventListener('change', function () {
        setNav(false);
        closeMenus();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') {
            return;
        }
        var open = menuButtons.find(isOpen);
        if (open) {
            setOpen(open, false);
            open.focus();
        } else if (isOpen(navToggle)) {
            setNav(false);
            navToggle.focus();
        }
    });

    // ---- Search filters on small screens
    document.querySelectorAll('[data-toggle-panel]').forEach(function (button) {
        button.addEventListener('click', function () {
            setOpen(button, !isOpen(button));
        });
    });

    // ---- PDF preview: without a built-in viewer (Android) the browser puts an error box in the iframe
    if (navigator.pdfViewerEnabled === false) {
        document.querySelectorAll('.preview iframe').forEach(function (frame) { frame.remove(); });
    }

    // ---- Cookie consent: statistics are off until the visitor allows them
    var banner = document.getElementById('consent-banner');
    var dialog = document.getElementById('consent-dialog');
    var analytics = document.getElementById('consent-analytics');
    var gaMeta = document.querySelector('meta[name="jdih-ga-id"]');
    var gaId = gaMeta ? gaMeta.content : '';
    var gaLoaded = false;

    function readConsent() {
        var match = document.cookie.match(/(?:^|; )jdih_consent=([^;]*)/);
        try {
            return { decided: true, analytics: JSON.parse(decodeURIComponent(match[1])).analytics === true && !navigator.globalPrivacyControl };
        } catch (e) {
            return { decided: false, analytics: false }; // no choice yet, or an unreadable cookie
        }
    }

    function applyConsent(consent) {
        banner.hidden = consent.decided;
        analytics.checked = consent.analytics;
        if (!gaId) {
            return;
        }
        window['ga-disable-' + gaId] = !consent.analytics;
        if (!consent.analytics) {
            document.cookie.split('; ').forEach(function (part) {
                if (/^_(ga|gid)/.test(part)) {
                    document.cookie = part.split('=')[0] + '=; Path=/; Max-Age=0';
                }
            });
        } else if (!gaLoaded) {
            gaLoaded = true;
            window.dataLayer = window.dataLayer || [];
            window.gtag = function () { window.dataLayer.push(arguments); };
            window.gtag('consent', 'default', {
                analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied'
            });
            window.gtag('js', new Date());
            // cookie_domain none: on this host only, so the code above can delete it. Expires as the privacy page says.
            window.gtag('config', gaId, { cookie_domain: 'none', cookie_expires: 15552000 });
            var script = document.createElement('script');
            script.async = true;
            script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(gaId);
            document.head.appendChild(script);
        }
    }

    function saveConsent(allowed) {
        document.cookie = 'jdih_consent=' + encodeURIComponent(JSON.stringify({ v: 1, analytics: allowed }))
            + '; Path=/; Max-Age=15552000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        var asked = !banner.hidden;
        applyConsent(readConsent());
        dialog.close();
        if (asked) {
            // The pressed button is gone with the banner: focus goes to the page instead of nowhere
            document.getElementById('main-content').focus({ preventScroll: true });
        }
    }

    function onClick(selector, action) {
        document.querySelectorAll(selector).forEach(function (button) { button.addEventListener('click', action); });
    }
    onClick('[data-consent-accept]', function () { saveConsent(true); });
    onClick('[data-consent-reject]', function () { saveConsent(false); });
    onClick('[data-consent-manage]', function () {
        analytics.checked = readConsent().analytics;
        dialog.showModal();
    });
    onClick('[data-consent-close]', function () { dialog.close(); });
    dialog.addEventListener('click', function (e) {
        // The dialog's own area is covered by .consent-dialog__body, so this is the backdrop
        if (e.target === dialog) {
            dialog.close();
        }
    });
    document.getElementById('consent-form').addEventListener('submit', function (e) {
        e.preventDefault();
        saveConsent(analytics.checked);
    });
    applyConsent(readConsent());

    // ---- Display settings; <head> applies the saved classes before the first paint
    var root = document.documentElement;
    var status = document.getElementById('a11y-status');
    var settings = Array.from(document.querySelectorAll('[data-a11y]'));
    function announce(text) {
        // A new text node is announced even when the same words come twice
        status.textContent = '';
        window.setTimeout(function () { status.textContent = text; }, 50);
    }
    function saveSettings() {
        try {
            localStorage.setItem('jdih-a11y', JSON.stringify(Array.from(root.classList).filter(function (name) { return name.indexOf('a11y-') === 0; })));
        } catch (e) { /* storage blocked: the setting lasts for this page only */ }
    }
    settings.forEach(function (button) {
        var name = button.dataset.a11y;
        button.setAttribute('aria-pressed', String(root.classList.contains(name)));
        button.addEventListener('click', function () {
            var on = root.classList.toggle(name);
            button.setAttribute('aria-pressed', String(on));
            saveSettings();
            announce(button.textContent.trim() + ': ' + (on ? status.dataset.on : status.dataset.off));
        });
    });

    // Links that open another tab say so (menu links to other sites already do)
    document.querySelectorAll('a[target=_blank]').forEach(function (link) {
        var text = ' (' + status.dataset.tab + ')';
        if (link.hasAttribute('aria-label')) {
            link.setAttribute('aria-label', link.getAttribute('aria-label') + text);
        } else {
            var note = document.createElement('span');
            note.className = 'visually-hidden';
            note.textContent = text;
            link.appendChild(note);
        }
    });

    // ---- Theme: light, dark, or as the device; <head> sets it before the first paint
    var themes = Array.from(document.querySelectorAll('[data-tema]'));
    var deviceDark = window.matchMedia('(prefers-color-scheme: dark)');
    var themeColor = document.querySelector('meta[name="theme-color"]');
    function savedTheme() {
        try {
            return localStorage.getItem('jdih-tema') || 'sistem';
        } catch (e) {
            return 'sistem';
        }
    }
    function applyTheme(theme) {
        root.classList.toggle('dark', theme === 'gelap' || (theme === 'sistem' && deviceDark.matches));
        themes.forEach(function (button) { button.setAttribute('aria-pressed', String(button.dataset.tema === theme)); });
        themeColor.content = getComputedStyle(root).getPropertyValue('--page').trim();
    }
    function chooseTheme(theme) {
        try {
            if (theme === 'sistem') {
                localStorage.removeItem('jdih-tema');
            } else {
                localStorage.setItem('jdih-tema', theme);
            }
        } catch (e) { /* storage blocked: the theme lasts for this page only */ }
        applyTheme(theme);
    }
    themes.forEach(function (button) {
        button.addEventListener('click', function () {
            if (document.startViewTransition && !root.classList.contains('a11y-still') && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                // The new theme opens as a circle from the button; the CSS is under html.ganti-tema
                var box = button.closest('.dropdown, .pilihan').getBoundingClientRect();
                root.style.setProperty('--dari', (box.left + box.width / 2) + 'px ' + (box.top + box.height / 2) + 'px');
                root.classList.add('ganti-tema');
                var selesai = function () { root.classList.remove('ganti-tema'); };
                document.startViewTransition(function () { chooseTheme(button.dataset.tema); }).finished.then(selesai, selesai);
            } else {
                chooseTheme(button.dataset.tema);
            }
            announce(button.textContent.trim() + ': ' + status.dataset.on);
        });
    });
    deviceDark.addEventListener('change', function () { applyTheme(savedTheme()); });
    applyTheme(savedTheme());

    document.querySelector('[data-a11y-reset]').addEventListener('click', function () {
        chooseTheme('sistem');
        settings.forEach(function (button) {
            root.classList.remove(button.dataset.a11y);
            button.setAttribute('aria-pressed', 'false');
        });
        saveSettings();
        announce(status.dataset.reset);
    });

    // ---- Filter panel: always open on wide screens, so its button is out of the way there
    var wide = window.matchMedia('(min-width: 992px)');
    function fitPanels() {
        document.querySelectorAll('[data-toggle-panel]').forEach(function (button) {
            button.disabled = wide.matches;
            if (wide.matches) {
                setOpen(button, true);
            }
        });
    }
    wide.addEventListener('change', fitPanels);
    fitPanels();

    // ---- Read aloud: the whole page from the menu, a document's details from its "Listen" button
    var speech = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;
    var turn = 0;
    function speak(text, lang, done) {
        var mine = ++turn;
        speechSynthesis.cancel();
        speechSynthesis.resume(); // Chrome stays paused after cancel() otherwise
        var prefix = lang.slice(0, 2);
        var voice = speechSynthesis.getVoices().find(function (v) { return v.lang.replace('_', '-').indexOf(prefix) === 0; });
        // shortcut: lines and sentences as separate parts, because Chrome stops long texts after about 15 seconds
        var parts = text.replace(/([.!?;:])\s+/g, '$1\n').split(/\n+/).map(function (part) { return part.trim(); }).filter(Boolean);
        parts.forEach(function (part, index) {
            var utterance = new SpeechSynthesisUtterance(part);
            utterance.lang = lang;
            if (voice) {
                utterance.voice = voice;
            }
            utterance.onerror = function () { if (mine === turn) { done(); } };
            if (index === parts.length - 1) {
                utterance.onend = utterance.onerror;
            }
            speechSynthesis.speak(utterance);
        });
    }
    function speechLang(code) {
        return { id: 'id-ID', en: 'en-US', 'zh-CN': 'zh-CN' }[code] || code;
    }
    document.querySelectorAll('[data-speech]').forEach(function (item) { item.hidden = !speech; });

    var reader = document.querySelector('[data-read-aloud]');
    var listen = document.querySelector('[data-listen]');
    var play, pause, stop;
    function listenState(state) {
        if (!listen) {
            return;
        }
        pause.disabled = state !== 'playing';
        stop.disabled = state === 'idle';
    }
    function stopAll() {
        turn++;
        speechSynthesis.cancel();
        reader.setAttribute('aria-pressed', 'false');
        listenState('idle');
    }
    if (speech) {
        reader.addEventListener('click', function () {
            var reading = reader.getAttribute('aria-pressed') === 'true';
            stopAll();
            if (!reading) {
                reader.setAttribute('aria-pressed', 'true');
                speak(document.getElementById('main-content').innerText, speechLang(root.lang), stopAll);
            }
        });
        window.addEventListener('pagehide', function () { speechSynthesis.cancel(); });
    }
    if (listen) {
        play = listen.querySelector('[data-listen-play]');
        pause = listen.querySelector('[data-listen-pause]');
        stop = listen.querySelector('[data-listen-stop]');
        listen.hidden = !speech;
        document.querySelector('[data-listen-none]').hidden = speech;
        if (speech) {
            play.addEventListener('click', function () {
                if (speechSynthesis.paused && !stop.disabled) {
                    speechSynthesis.resume();
                } else {
                    stopAll();
                    var text = Array.from(document.querySelectorAll('[data-listen-text]')).map(function (part) { return part.innerText; }).join('\n');
                    // Documents are written in Indonesian, whatever the language of the menus
                    speak(text, 'id-ID', stopAll);
                }
                listenState('playing');
            });
            pause.addEventListener('click', function () {
                speechSynthesis.pause();
                listenState('paused');
                play.focus(); // the pause button is now disabled
            });
            stop.addEventListener('click', function () {
                stopAll();
                play.focus();
            });
        }
    }

    // ---- Offline page: try the address again
    onClick('[data-reload]', function () { location.reload(); });

    // ---- Installable app: the service worker keeps the theme and an offline page
    var swMeta = document.querySelector('meta[name="jdih-sw"]');
    if (swMeta && 'serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register(swMeta.content).catch(function () { /* the site works without it */ });
    }
    var install = document.querySelector('[data-install]');
    var installButton = install.querySelector('button');
    var installHelp = document.getElementById('install-ios');
    var installPrompt = null;
    var standalone = window.matchMedia('(display-mode: standalone), (display-mode: minimal-ui)').matches || navigator.standalone === true;
    var ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    install.hidden = standalone || !ios;
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault(); // our own button instead of the browser's banner
        installPrompt = e;
        install.hidden = false;
    });
    window.addEventListener('appinstalled', function () { install.hidden = true; });
    installButton.addEventListener('click', function () {
        if (installPrompt) {
            installPrompt.prompt();
            installPrompt = null;
            install.hidden = true;
        } else {
            // iOS has no install prompt: explain the Share menu
            installHelp.hidden = !installHelp.hidden;
            setOpen(installButton, !installHelp.hidden);
        }
    });
})();

// ---- Home: depth lines of the sea in the hero, as on a nautical chart. Our own WebGL shader: no library, no
// texture, no data from the page. It eases to rest within five seconds (WCAG 2.2.2) and moves again with the pointer.
(function () {
    'use strict';

    var canvas = document.querySelector('[data-laut]');
    // A device that would draw this without its graphics chip keeps the photo alone
    var gl = canvas && !document.documentElement.classList.contains('hemat') && window.ResizeObserver && window.IntersectionObserver && canvas.getContext('webgl2', { antialias: false, depth: false, failIfMajorPerformanceCaveat: true, powerPreference: 'low-power' });
    if (!gl) {
        return;
    }
    var root = document.documentElement;
    var hero = canvas.parentElement;
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var VERTEX = '#version 300 es\nvoid main() { gl_Position = vec4(vec2(gl_VertexID << 1 & 2, gl_VertexID & 2) * 2. - 1., 0., 1.); }';
    var FRAGMENT = [
        '#version 300 es',
        'precision highp float;',
        'uniform vec2 size; uniform vec2 mouse; uniform float time; uniform float scale;',
        'out vec4 color;',
        'vec2 slope(vec2 p) { float a = fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453) * 6.2832; return vec2(cos(a), sin(a)); }',
        'float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * f * (f * (f * 6. - 15.) + 10.);',
        '  vec2 g = fract(p), r = vec2(1, 0);',
        '  return mix(mix(dot(slope(i), g), dot(slope(i + r), g - r), f.x), mix(dot(slope(i + r.yx), g - r.yx), dot(slope(i + 1.), g - 1.), f.x), f.y); }',
        'void main() {',
        '  vec2 p = gl_FragCoord.xy / (scale * 300.);',
        '  vec2 drift = vec2(time * .035, time * -.02);',
        '  float depth = noise(p + drift) * .8 + noise(p * 2.1 - drift * 1.6 + 7.) * .22 + 1.;',
        '  vec2 m = (gl_FragCoord.xy - mouse) / (scale * 170.);',
        '  depth += exp(-dot(m, m)) * .16;',
        '  float d = depth * 15.;',
        '  float line = 1. - smoothstep(.5, 1.6, abs(fract(d - .5) - .5) / max(fwidth(d), 1e-4));',
        '  float fifth = step(abs(mod(floor(d + .5), 5.)), .5);',
        '  vec3 tint = mix(vec3(.62, .75, 1.), vec3(.98, .76, .22), fifth);',
        '  float alpha = line * mix(.22, .5, fifth) * smoothstep(.12, .75, gl_FragCoord.x / size.x);', // quiet behind the title
        '  color = vec4(tint * alpha, alpha);',
        '}'
    ].join('\n');

    var uniforms;
    function setUp() {
        var program = gl.createProgram();
        [[gl.VERTEX_SHADER, VERTEX], [gl.FRAGMENT_SHADER, FRAGMENT]].forEach(function (part) {
            var shader = gl.createShader(part[0]);
            gl.shaderSource(shader, part[1]);
            gl.compileShader(shader);
            gl.attachShader(program, shader);
        });
        gl.linkProgram(program);
        if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
            return false;
        }
        gl.useProgram(program);
        uniforms = {};
        ['size', 'mouse', 'time', 'scale'].forEach(function (name) { uniforms[name] = gl.getUniformLocation(program, name); });
        return true;
    }
    if (!setUp()) {
        return;
    }

    var REST = 4500; // ms after the last movement
    var clock = 20;
    var last = 0;
    var until = 0;
    var frame = 0;
    var visible = true;
    var scale = 1;
    var target = [-9999, -9999];
    var mouse = [-9999, -9999];

    function draw() {
        gl.uniform2f(uniforms.size, canvas.width, canvas.height);
        gl.uniform2f(uniforms.mouse, mouse[0], mouse[1]);
        gl.uniform1f(uniforms.time, clock);
        gl.uniform1f(uniforms.scale, scale);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
    }
    function step(now) {
        frame = 0;
        if (now - last > 30) { // about 30 frames a second is enough for slow water
            var left = Math.min(Math.max((until - now) / 1500, 0), 1);
            clock += Math.min(now - last, 60) / 1000 * left * 1.6;
            last = now;
            mouse[0] += (target[0] - mouse[0]) * .12;
            mouse[1] += (target[1] - mouse[1]) * .12;
            draw();
        }
        if (now < until && visible && !still()) {
            frame = requestAnimationFrame(step);
        }
    }
    function still() {
        return reduced.matches || root.classList.contains('a11y-still');
    }
    function wake() {
        if (!still() && visible) {
            until = performance.now() + REST;
            frame = frame || requestAnimationFrame(step);
        }
    }

    new ResizeObserver(function () {
        scale = Math.min(window.devicePixelRatio || 1, 1.5);
        canvas.width = Math.round(hero.clientWidth * scale);
        canvas.height = Math.round(hero.clientHeight * scale);
        gl.viewport(0, 0, canvas.width, canvas.height);
        draw();
    }).observe(hero);
    new IntersectionObserver(function (entries) {
        visible = entries[0].isIntersecting;
        wake();
    }).observe(hero);
    hero.addEventListener('pointermove', function (e) {
        var box = canvas.getBoundingClientRect();
        target = [(e.clientX - box.left) * scale, (box.bottom - e.clientY) * scale];
        if (mouse[0] < -999) {
            mouse = target.slice(); // no sweep in from the corner on the first move
        }
        wake();
    });
    canvas.addEventListener('webglcontextlost', function (e) {
        e.preventDefault();
        visible = false;
    });
    canvas.addEventListener('webglcontextrestored', function () {
        visible = setUp();
        wake();
    });
})();

// ---- Quick search (Ctrl+K): suggestions while typing. Enter without a chosen suggestion opens the full list.
(function () {
    'use strict';

    var dialog = document.getElementById('cari-cepat');
    if (!dialog || !dialog.showModal) {
        return; // the button stays a link to the search page
    }
    var input = dialog.querySelector('input');
    var list = document.getElementById('cari-hasil');
    var first = dialog.querySelector('[data-cari-awal]');
    var info = dialog.querySelector('[data-cari-info]');
    var form = dialog.querySelector('form');
    var timer, request;
    var chosen = -1;

    function choose(index) {
        var options = list.children;
        if (options[chosen]) {
            options[chosen].setAttribute('aria-selected', 'false');
        }
        chosen = options.length ? (index + options.length + 1) % (options.length + 1) : options.length;
        if (options[chosen]) { // one step past the ends is the text box itself
            options[chosen].setAttribute('aria-selected', 'true');
            options[chosen].scrollIntoView({ block: 'nearest' });
            input.setAttribute('aria-activedescendant', options[chosen].id);
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }
    // Text from the server goes in as text, never as HTML
    function option(index, url, title, detail) {
        var link = document.createElement('a');
        link.href = url;
        link.id = 'cari-opsi-' + index;
        link.tabIndex = -1;
        link.setAttribute('role', 'option');
        link.setAttribute('aria-selected', 'false');
        var name = document.createElement('span');
        name.className = detail ? 'cari__judul' : '';
        name.textContent = title;
        link.appendChild(name);
        if (detail) {
            var small = document.createElement('small');
            small.textContent = detail;
            link.appendChild(small);
        }
        return link;
    }
    function show(data) {
        list.textContent = '';
        input.removeAttribute('aria-activedescendant');
        chosen = -1;
        info.textContent = data ? data.ringkasan : '';
        if (data) {
            data.dokumen.forEach(function (d, i) { list.appendChild(option(i, d.url, d.judul, d.info)); });
            if (data.jumlah > data.dokumen.length) {
                list.appendChild(option(data.dokumen.length, form.action + '?' + new URLSearchParams(new FormData(form)), dialog.dataset.semua, ''));
            }
        }
        chosen = list.children.length;
        list.hidden = !list.children.length;
        first.hidden = Boolean(data);
        input.setAttribute('aria-expanded', String(!list.hidden));
    }
    function search() {
        if (request) {
            request.abort();
        }
        var text = input.value.trim();
        if (text.length < 2) {
            show(null);
            return;
        }
        var mine = request = new AbortController();
        fetch(dialog.dataset.url + '?q=' + encodeURIComponent(text), {
            credentials: 'same-origin', signal: mine.signal, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error(response.status);
            }
            return response.json();
        }).then(function (data) {
            if (!mine.signal.aborted) {
                show(data);
            }
        }).catch(function () {
            if (!mine.signal.aborted) {
                show(null);
                info.textContent = dialog.dataset.gagal;
            }
        });
    }
    function open(e) {
        e.preventDefault();
        if (!dialog.open && !document.querySelector('dialog[open]')) {
            dialog.showModal();
            input.focus();
            input.select();
        }
    }

    input.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(search, 200);
    });
    input.addEventListener('keydown', function (e) {
        if (e.isComposing) {
            return;
        }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            choose(chosen === list.children.length && e.key === 'ArrowDown' ? 0 : chosen + (e.key === 'ArrowDown' ? 1 : -1));
        } else if (e.key === 'Enter' && list.children[chosen]) {
            e.preventDefault();
            list.children[chosen].click();
        }
    });
    document.querySelectorAll('[data-cari-buka]').forEach(function (button) {
        if (/Mac|iPhone|iPad/.test(navigator.platform)) {
            button.querySelector('kbd').textContent = '\u2318 K';
        }
        button.setAttribute('role', 'button');
        button.setAttribute('aria-haspopup', 'dialog');
        button.addEventListener('click', function (e) {
            if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                open(e);
            }
        });
        button.addEventListener('keydown', function (e) {
            if (e.key === ' ') {
                open(e);
            }
        });
    });
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'k') {
            open(e);
        }
    });
    dialog.querySelector('[data-cari-tutup]').addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) {
            dialog.close();
        }
    });
})();

// ---- Home: sheets, tabs, years. Document page: copy the citation, share.
(function () {
    'use strict';

    document.querySelectorAll('[data-lembaran]').forEach(function (stack) {
        var sheets = Array.from(stack.querySelectorAll('.lembar'));
        var status = stack.querySelector('[role=status]');
        var front = 0;
        stack.querySelectorAll('[data-lembar]').forEach(function (button) {
            button.addEventListener('click', function () {
                var step = Number(button.dataset.lembar);
                var leaving = sheets[front];
                front = (front + step + sheets.length) % sheets.length;
                sheets.forEach(function (sheet, i) {
                    var pos = (i - front + sheets.length) % sheets.length;
                    sheet.dataset.pos = pos;
                    sheet.inert = pos !== 0;
                    sheet.style.animation = 'none'; // the entrance plays once
                });
                if (step > 0) {
                    leaving.classList.add('is-pergi');
                    window.setTimeout(function () { leaving.classList.remove('is-pergi'); }, 200);
                }
                stack.querySelector('[data-lembar-ke]').textContent = (front + 1) + ' / ' + sheets.length;
                status.textContent = sheets[front].textContent.replace(/\s+/g, ' ').trim();
            });
        });
    });

    document.querySelectorAll('[data-tab]').forEach(function (box) {
        var tabs = Array.from(box.querySelectorAll('[role=tab]'));
        function select(tab) {
            tabs.forEach(function (other) {
                var on = other === tab;
                other.setAttribute('aria-selected', String(on));
                other.tabIndex = on ? 0 : -1;
                document.getElementById(other.getAttribute('aria-controls')).toggleAttribute('data-tutup', !on);
            });
        }
        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { select(tab); });
            tab.addEventListener('keydown', function (e) {
                var to = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
                if (to !== undefined) {
                    e.preventDefault();
                    to = tabs[(to + tabs.length) % tabs.length];
                    select(to);
                    to.focus();
                }
            });
        });
    });

    // The latest years first where they do not all fit
    document.querySelectorAll('[data-tahun]').forEach(function (years) { years.scrollLeft = years.scrollWidth; });

    var copyable = Boolean(navigator.clipboard);
    var buttons = document.querySelectorAll('[data-salin], [data-bagikan]');
    if (!buttons.length) {
        return;
    }
    var message = document.createElement('p');
    message.className = 'pesan';
    message.setAttribute('role', 'status');
    document.body.appendChild(message);
    var timer;
    function copy(button, text) {
        navigator.clipboard.writeText(text).then(function () {
            message.textContent = '';
            window.setTimeout(function () { message.textContent = button.dataset.pesan; message.classList.add('is-tampil'); }, 50);
            window.clearTimeout(timer);
            timer = window.setTimeout(function () { message.classList.remove('is-tampil'); }, 3000);
        }).catch(function () { window.prompt('', text); }); // copying refused: show the text to copy by hand
    }
    buttons.forEach(function (button) {
        var link = button.dataset.bagikan;
        button.hidden = !(copyable || (link && navigator.share));
        button.addEventListener('click', function () {
            if (link && navigator.share) {
                navigator.share({ title: button.dataset.judul, url: link }).catch(function () { /* closed by the visitor */ });
            } else {
                copy(button, link || button.dataset.salin);
            }
        });
    });
})();

// ---- Between pages: the title of a document moves from the list to its page and back (cross-document view transition).
// Browsers without it load the page as always.
(function () {
    'use strict';

    // Names the visible link to that address for the length of one transition
    function nameTitle(url, transition) {
        var link = Array.from(document.querySelectorAll('main a[href]')).find(function (a) {
            var box = a.getBoundingClientRect();
            return a.href === url && a.closest('h2, h3') && box.bottom > 0 && box.top < window.innerHeight;
        });
        if (!link || document.querySelector('.page-header--doc')) {
            return;
        }
        link.style.viewTransitionName = 'judul';
        var clear = function () { link.style.viewTransitionName = ''; };
        transition.finished.then(clear, clear);
    }
    window.addEventListener('pageswap', function (e) {
        if (e.viewTransition && e.activation && e.activation.entry) {
            nameTitle(e.activation.entry.url, e.viewTransition);
        }
    });
    window.addEventListener('pagereveal', function (e) {
        var from = e.viewTransition && window.navigation && navigation.activation && navigation.activation.from;
        if (from) {
            nameTitle(from.url, e.viewTransition);
        }
    });

    // Tentang JDIH on small screens: bring the current page into view in the row, without moving the page itself
    var row = document.querySelector('.tentang__nav');
    var current = row && row.querySelector('[aria-current]');
    if (current && row.scrollWidth > row.clientWidth) {
        row.scrollLeft += current.getBoundingClientRect().left - row.getBoundingClientRect().left - 16;
    }
})();

// ---- Documents kept in this browser: title and address only, nothing is sent
(function () {
    'use strict';

    var KEY = 'jdih-simpan';
    var LIMIT = 200;
    var button = document.querySelector('[data-simpan]');
    var page = document.querySelector('[data-tersimpan]');
    var status;

    // Storage can be edited by hand: only addresses of documents on this site are kept
    function read() {
        var list = JSON.parse(localStorage.getItem(KEY) || '[]');
        return (Array.isArray(list) ? list : []).filter(function (item) {
            return item && typeof item.u === 'string' && typeof item.t === 'string' && /^\/dokumen\/[\w\/-]+$/.test(item.u);
        });
    }
    function write(list) {
        localStorage.setItem(KEY, JSON.stringify(list.slice(0, LIMIT)));
    }
    if (!button && !page) {
        return;
    }
    try {
        write(read()); // blocked or damaged storage: the button stays away
    } catch (e) {
        try { localStorage.removeItem(KEY); } catch (blocked) { return; }
    }
    status = document.createElement('p');
    status.className = 'pesan';
    status.setAttribute('role', 'status');
    document.body.appendChild(status);
    function say(text) {
        status.textContent = '';
        window.setTimeout(function () { status.textContent = text; status.classList.add('is-tampil'); }, 50);
        window.setTimeout(function () { status.classList.remove('is-tampil'); }, 3000);
    }

    if (button) {
        var address = button.dataset.simpan;
        var isSaved = function () { return read().some(function (item) { return item.u === address; }); };
        var show = function () {
            button.setAttribute('aria-pressed', String(isSaved()));
            button.querySelector('.bi').className = 'bi ' + (isSaved() ? 'bi-bookmark-fill' : 'bi-bookmark');
        };
        button.hidden = false;
        show();
        button.addEventListener('click', function () {
            var rest = read().filter(function (item) { return item.u !== address; });
            var add = !isSaved();
            try {
                write(add ? [{ u: address, t: button.dataset.judul }].concat(rest) : rest);
            } catch (e) {
                return; // storage full
            }
            show();
            say(add ? button.dataset.on : button.dataset.off);
        });
    }

    if (page) {
        var ul = page.querySelector('ul');
        var all = page.querySelector('[data-hapus-semua]');
        var allText = all.textContent;
        var removed = null;
        var draw = function () {
            var list = read();
            ul.textContent = '';
            list.forEach(function (item, i) {
                var li = document.createElement('li');
                var a = document.createElement('a');
                var remove = document.createElement('button');
                a.href = item.u;
                a.lang = 'id';
                a.textContent = item.t;
                remove.type = 'button';
                remove.className = 'btn btn--small';
                remove.textContent = page.dataset.hapus;
                remove.setAttribute('aria-label', page.dataset.hapus + ': ' + item.t);
                remove.addEventListener('click', function () {
                    write(read().filter(function (other) { return other.u !== item.u; }));
                    draw();
                    say(page.dataset.dihapus);
                    // Focus stays in the list, or goes to the heading of the page when it is empty
                    var next = ul.querySelectorAll('button')[Math.min(i, list.length - 2)];
                    (next || document.getElementById('main-content')).focus();
                });
                li.appendChild(a);
                li.appendChild(remove);
                ul.appendChild(li);
            });
            page.querySelector('[data-kosong]').hidden = list.length > 0;
            page.querySelector('[data-ada]').hidden = list.length === 0;
            all.hidden = list.length === 0 && !removed;
            all.textContent = removed ? page.dataset.urungkan : allText;
        };
        all.addEventListener('click', function () {
            // The same button brings the list back, so a slip of the hand loses nothing
            var undo = removed;
            removed = undo ? null : read();
            write(undo || []);
            draw();
            say(undo ? page.dataset.kembali : page.dataset.dihapus);
        });
        draw();
    }
})();

window.jdihSiap = true; // last line on purpose: <head> takes class "js" away when this file did not get here
