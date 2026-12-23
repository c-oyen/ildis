// Summernote's id-ID file misses a few labels; it loads before this file and the editor starts after it.
if (window.jQuery && jQuery.summernote && jQuery.summernote.lang['id-ID']) {
    jQuery.extend(true, jQuery.summernote.lang['id-ID'], {
        color: { cpSelect: 'Pilih' },
        link: { edit: 'Ubah tautan' },
        image: { resizeNone: 'Ukuran asli', original: 'Asli' },
        help: { italic: 'Huruf miring', underline: 'Garis bawah' }
    });
}

// Admin shell: sidebar toggle and sub-menus. No dependencies.
(function () {
    'use strict';

    var sidebar = document.getElementById('sidebar');
    var toggle = document.getElementById('sidebar-toggle');
    if (!sidebar || !toggle) {
        return;
    }

    var body = document.body;
    var mobile = window.matchMedia('(max-width: 991px)');

    function sync() {
        var open = mobile.matches ? body.classList.contains('sidebar-open') : !body.classList.contains('sidebar-closed');
        toggle.setAttribute('aria-expanded', String(open));
    }

    function closeMobile() {
        if (body.classList.contains('sidebar-open')) {
            body.classList.remove('sidebar-open');
            toggle.focus();
            sync();
        }
    }

    toggle.addEventListener('click', function () {
        if (mobile.matches) {
            body.classList.toggle('sidebar-open');
        } else {
            var closed = body.classList.toggle('sidebar-closed');
            try {
                localStorage.setItem('sidebar', closed ? 'closed' : 'open');
            } catch (e) { /* storage blocked: the choice lasts for this page only */ }
        }
        sync();
    });
    document.getElementById('sidebar-backdrop').addEventListener('click', closeMobile);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeMobile();
        }
    });
    mobile.addEventListener('change', sync);
    sync();

    // A menu link with children opens its sub-menu instead of navigating
    sidebar.querySelectorAll('.treeview-menu').forEach(function (menu) {
        var item = menu.parentElement;
        var link = item.querySelector('a');
        link.setAttribute('role', 'button');
        link.setAttribute('aria-expanded', String(item.classList.contains('active')));
        item.classList.toggle('open', item.classList.contains('active'));

        function flip(e) {
            e.preventDefault();
            link.setAttribute('aria-expanded', String(item.classList.toggle('open')));
        }
        link.addEventListener('click', flip);
        link.addEventListener('keydown', function (e) {
            if (e.key === ' ') {
                flip(e);
            }
        });
    });

    var current = sidebar.querySelectorAll('li.active > a');
    if (current.length) {
        var last = current[current.length - 1];
        last.setAttribute('aria-current', 'page');
        last.scrollIntoView({ block: 'nearest' });
    }
})();

// Page helpers: filters, tabs, search key and unsaved changes
(function () {
    'use strict';

    document.querySelectorAll('[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () { select.form.submit(); });
    });

    // "/" jumps to the search box
    var search = document.getElementById('app-search');
    document.addEventListener('keydown', function (e) {
        if (e.key === '/' && search && !e.ctrlKey && !e.metaKey && !e.altKey
            && !e.target.closest('input, textarea, select, [contenteditable=true]')) {
            e.preventDefault();
            search.focus();
        }
    });

    // Stay on the same tab of the same document after adding an author, file or status
    var key = 'tab:' + location.pathname + location.search;
    var tabs = document.querySelectorAll('.nav-tabs-custom > .nav-tabs a[data-toggle=tab]');
    var saved = null;
    try { saved = sessionStorage.getItem(key); } catch (e) { /* storage blocked */ }
    tabs.forEach(function (tab) {
        // A link such as /peraturan/view?id=1#tab_6 opens that tab
        if (tab.getAttribute('href') === (location.hash || saved)) {
            jQuery(tab).tab('show');
            try { sessionStorage.setItem(key, tab.getAttribute('href')); } catch (e) { /* storage blocked */ }
        }
        tab.addEventListener('click', function () {
            try { sessionStorage.setItem(key, tab.getAttribute('href')); } catch (e) { /* storage blocked */ }
        });
    });

    // Warn before typed data is lost
    var dirty = false;
    document.querySelectorAll('.app-content form[method=post]').forEach(function (form) {
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('submit', function () { dirty = false; });
        // jQuery plugins submit without the event above
        jQuery(form).on('submit beforeSubmit', function () { dirty = false; });
    });
    window.addEventListener('beforeunload', function (e) {
        if (dirty) {
            e.preventDefault();
        }
    });
})();

// Every question ("data-confirm") in one dialog, instead of the browser's own window
(function () {
    'use strict';

    if (!window.yii || !window.HTMLDialogElement) {
        return;
    }
    var dialog = document.createElement('dialog');
    dialog.className = 'ask';
    dialog.setAttribute('aria-labelledby', 'ask-text');
    dialog.innerHTML = '<form method="dialog"><p id="ask-text"></p><div class="ask-actions">'
        + '<button class="btn btn-default" value="no">Batal</button><button class="btn" value="yes">Ya, lanjutkan</button></div></form>';
    document.body.appendChild(dialog);
    var text = dialog.querySelector('p');
    var yes = dialog.querySelector('[value=yes]');

    yii.confirm = function (message, ok, cancel) {
        text.textContent = message;
        yes.className = 'btn ' + (/hapus|hilang|nonaktif|tidak berlaku|tidak dapat|matikan|tanpa|hanya dengan/i.test(message) ? 'btn-destructive' : 'btn-primary');
        dialog.returnValue = '';
        dialog.onclose = function () {
            var action = dialog.returnValue === 'yes' ? ok : cancel;
            if (action) {
                action();
            }
        };
        dialog.showModal();
        dialog.querySelector('[value=no]').focus();
    };
})();
