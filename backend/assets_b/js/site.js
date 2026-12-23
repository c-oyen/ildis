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

// Files picked for upload, listed before they are sent: name, type, size, and the PDF JDIHN will get (Berkas::picker)
(function () {
    'use strict';

    var kinds = {
        pdf: ['PDF', 'fa-file-pdf-o'], jpg: ['Gambar', 'fa-file-image-o'], jpeg: ['Gambar', 'fa-file-image-o'],
        png: ['Gambar', 'fa-file-image-o'], webp: ['Gambar', 'fa-file-image-o'], docx: ['Word', 'fa-file-word-o'],
        odt: ['Dokumen ODT', 'fa-file-word-o'], xlsx: ['Excel', 'fa-file-excel-o'], ods: ['Lembar ODS', 'fa-file-excel-o'],
        pptx: ['PowerPoint', 'fa-file-powerpoint-o']
    };

    function size(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function tag(name, className, text) {
        var el = document.createElement(name);
        if (className) {
            el.className = className;
        }
        if (text) {
            el.textContent = text; // file names come from the user's disk: never as HTML
        }
        return el;
    }

    document.querySelectorAll('input[type=file][data-pratinjau]').forEach(function (input) {
        var accepted = input.getAttribute('data-pratinjau').split(',');
        var max = Number(input.getAttribute('data-maks')) || Infinity;
        var maxTotal = Number(input.getAttribute('data-maks-total')) || Infinity;
        var toJdihn = input.getAttribute('data-jdihn') === '1';
        // Present before anything is picked, so screen readers announce the list when it appears
        var box = tag('div', 'berkas-pilihan');
        box.setAttribute('role', 'status');
        box.setAttribute('aria-live', 'polite');
        (input.closest('.form-group') || input.parentNode).appendChild(box);

        function render() {
            box.textContent = '';
            var files = Array.prototype.slice.call(input.files || []);
            if (!files.length) {
                return;
            }
            var list = tag('ul', 'berkas-pilihan-list');
            var total = 0;
            var jdihnMarked = !toJdihn;
            var refused = 0;
            files.forEach(function (file) {
                var dot = file.name.lastIndexOf('.');
                var ext = dot > 0 ? file.name.slice(dot + 1).toLowerCase() : '';
                var kind = accepted.indexOf(ext) >= 0 ? kinds[ext] || [ext.toUpperCase(), 'fa-file-o'] : null;
                var item = tag('li');
                var icon = tag('i', 'fa ' + (kind ? kind[1] : 'fa-file-o'));
                icon.setAttribute('aria-hidden', 'true');
                item.appendChild(icon);
                item.appendChild(tag('span', 'berkas-pilihan-nama', file.name));
                item.appendChild(tag('span', 'doc-meta', (kind ? kind[0] : 'Jenis tidak dikenal') + ' · ' + size(file.size)));
                total += file.size;
                if (!kind) {
                    refused++;
                    item.appendChild(tag('span', 'label label-danger', 'Jenis tidak diterima'));
                } else if (file.size > max) {
                    refused++;
                    item.appendChild(tag('span', 'label label-danger', 'Terlalu besar, maksimal ' + size(max)));
                } else if (!jdihnMarked && ext === 'pdf') {
                    jdihnMarked = true;
                    item.appendChild(tag('span', 'label label-success', 'Akan dikirim ke JDIHN'));
                }
                list.appendChild(item);
            });
            box.appendChild(tag('p', 'berkas-pilihan-judul', files.length + ' berkas dipilih, total ' + size(total) + '. Periksa daftar ini, lalu klik Simpan.'));
            box.appendChild(list);
            if (refused) {
                box.appendChild(tag('p', 'text-danger', 'Berkas bertanda merah tidak dapat diunggah. Hapus pilihan, lalu pilih ulang tanpa berkas itu.'));
            }
            if (total > maxTotal) {
                box.appendChild(tag('p', 'text-danger', 'Total melebihi batas sekali kirim (' + size(maxTotal) + '). Unggah sebagian dulu, sisanya setelah tersimpan.'));
            }
        }

        // jQuery: the kartik widget announces a cleared selection only as a jQuery event
        jQuery(input).on('change filecleared', render);
    });
})();

// First-visit tips on the dashboard; closing them is remembered in this browser
(function () {
    'use strict';

    var panel = document.querySelector('[data-petunjuk]');
    var opener = document.querySelector('[data-petunjuk-buka]');
    if (!panel || !opener) {
        return;
    }
    var key = 'petunjuk-dashboard';

    function show(visible) {
        panel.hidden = !visible;
        opener.setAttribute('aria-expanded', String(visible));
        try {
            if (visible) {
                localStorage.removeItem(key);
            } else {
                localStorage.setItem(key, 'tutup');
            }
        } catch (e) { /* storage blocked: the tips come back on the next visit */ }
    }

    var closed = false;
    try { closed = localStorage.getItem(key) === 'tutup'; } catch (e) { /* storage blocked */ }
    opener.hidden = false;
    panel.hidden = closed;
    opener.setAttribute('aria-expanded', String(!closed));

    opener.addEventListener('click', function () {
        var visible = panel.hidden;
        show(visible);
        if (visible) {
            document.getElementById('petunjuk-judul').focus();
        }
    });
    panel.querySelector('[data-petunjuk-tutup]').addEventListener('click', function () {
        show(false);
        opener.focus();
    });
})();

// Translation review: text boxes grow with their text, and one button ticks "Setujui" on the whole page
(function () {
    'use strict';

    var grow = function (box) {
        box.style.height = 'auto';
        box.style.height = Math.min(box.scrollHeight + 2, 480) + 'px';
    };
    document.querySelectorAll('textarea[data-autosize]').forEach(function (box) {
        grow(box);
        box.addEventListener('input', function () { grow(box); });
    });
    document.querySelectorAll('[data-setujui-semua]').forEach(function (button) {
        button.addEventListener('click', function () {
            var form = button.closest('form');
            form.querySelectorAll('input[name="setuju[]"]').forEach(function (box) {
                box.checked = true;
                box.closest('.tinjau-item').classList.add('is-ok');
            });
            // The page warns before leaving with unsaved changes; a tick is a change
            form.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
    document.querySelectorAll('.tinjau-setuju input').forEach(function (box) {
        box.addEventListener('change', function () { box.closest('.tinjau-item').classList.toggle('is-ok', box.checked); });
    });
})();
