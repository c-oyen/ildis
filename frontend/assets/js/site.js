// Public site: menus, filter panel, display settings. No dependencies.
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
    document.querySelectorAll('[data-a11y]').forEach(function (button) {
        var name = button.dataset.a11y;
        button.setAttribute('aria-pressed', String(root.classList.contains(name)));
        button.addEventListener('click', function () {
            button.setAttribute('aria-pressed', String(root.classList.toggle(name)));
            try {
                localStorage.setItem('jdih-a11y', JSON.stringify(Array.from(root.classList)));
            } catch (e) { /* storage blocked: the setting lasts for this page only */ }
        });
    });

    var reader = document.querySelector('[data-read-aloud]');
    if (!('speechSynthesis' in window)) {
        reader.parentElement.remove();
        return;
    }
    reader.addEventListener('click', function () {
        var reading = reader.getAttribute('aria-pressed') === 'true';
        speechSynthesis.cancel();
        reader.setAttribute('aria-pressed', String(!reading));
        if (!reading) {
            var speech = new SpeechSynthesisUtterance(document.getElementById('main-content').innerText);
            speech.lang = root.lang;
            speech.onend = function () { reader.setAttribute('aria-pressed', 'false'); };
            speechSynthesis.speak(speech);
        }
    });
    window.addEventListener('pagehide', function () { speechSynthesis.cancel(); });
})();
