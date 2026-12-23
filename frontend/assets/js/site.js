// Public site: menus, filter panel, display settings. No dependencies.

// ---- Statistics page: values on hover and with arrow keys, series on and off, filters without a reload.
// Everything is also on the page without this: tables under the charts, and the filter form submits normally.
(function () {
    'use strict';

    if (!document.querySelector('[data-chart]') && !document.getElementById('statistik-filter')) {
        return;
    }
    var live = document.getElementById('statistik-status');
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

    // ---- Filters: a change refreshes the figures in place and the address keeps the filter, to share it
    var form = document.getElementById('statistik-filter');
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

    function refresh() {
        var url = address();
        var results = document.getElementById('statistik-hasil');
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
                var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('statistik-hasil');
                if (!fresh) {
                    throw new Error('no results');
                }
                fresh = document.adoptNode(fresh);
                results.replaceWith(fresh);
                enhance(fresh);
                window.history.replaceState(null, '', url);
                if (live) {
                    live.textContent = form.dataset.updated || '';
                }
            })
            .catch(function () {
                window.location.assign(url); // the plain page load gives the same result
            });
    }

    form.addEventListener('change', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(refresh, 250); // arrowing through a closed list fires change on every step
    });
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        window.clearTimeout(timer);
        refresh();
    });
})();

(function () {
    'use strict';

    var phone = window.matchMedia('(max-width: 1099px)');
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
    menuButtons.forEach(function (button) {
        button.addEventListener('click', function () {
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
    var type = document.querySelector('[data-jenis-url]');
    if (type) {
        var kind = document.getElementById('dokumensearch-jenis_peraturan');
        type.addEventListener('change', function () {
            fetch(type.dataset.jenisUrl + '?id=' + encodeURIComponent(type.value || 0))
                .then(function (response) { return response.json(); })
                .then(function (rows) {
                    kind.length = 1; // keeps the "all" option
                    rows.forEach(function (row) { kind.add(new Option(row.name, row.name)); });
                });
        });
    }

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
        applyConsent(readConsent());
        dialog.close();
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
    document.querySelector('[data-a11y-reset]').addEventListener('click', function () {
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
