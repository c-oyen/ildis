// Summernote's id-ID file misses a few labels; it loads before this file and the editor starts after it.
if (window.jQuery && jQuery.summernote && jQuery.summernote.lang['id-ID']) {
    jQuery.extend(true, jQuery.summernote.lang['id-ID'], {
        color: { cpSelect: 'Pilih' },
        link: { edit: 'Ubah tautan', useProtocol: 'Lengkapi https:// bila belum ditulis' },
        style: { p: 'Paragraf', blockquote: 'Kutipan', pre: 'Teks apa adanya', h2: 'Judul bagian', h3: 'Subjudul', h4: 'Subjudul kecil' },
        image: { resizeNone: 'Ukuran asli', original: 'Asli' },
        help: { italic: 'Huruf miring', underline: 'Garis bawah' }
    });
    jQuery.summernote.options.styleTags = ['p', 'blockquote', 'pre', 'h2', 'h3', 'h4']; // the page title is the h1
}

// One live region: what a screen reader should hear without the focus moving
var announce = (function () {
    'use strict';

    var region = document.createElement('div');
    region.className = 'sr-only';
    region.setAttribute('role', 'status');
    document.body.appendChild(region);

    return function (text) {
        region.textContent = '';
        setTimeout(function () { region.textContent = text; }, 150);
    };
})();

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

    // On a phone the menu covers the page: the focus goes into it, and the page behind it is out of reach
    function setMobile(open) {
        body.classList.toggle('sidebar-open', open);
        document.querySelector('.app-main').inert = open;
        sync();
        setTimeout(function () { (open ? sidebar.querySelector('a') : toggle).focus(); }, 60); // after "visibility" changed
    }

    function closeMobile() {
        if (body.classList.contains('sidebar-open')) {
            setMobile(false);
        }
    }

    toggle.addEventListener('click', function () {
        if (mobile.matches) {
            setMobile(true);
            return;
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
    mobile.addEventListener('change', function () {
        body.classList.remove('sidebar-open');
        document.querySelector('.app-main').inert = false;
        sync();
    });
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

    // A mouse or touch choice applies at once. With the keyboard every arrow key can be a "change",
    // so the page waits for the search button.
    document.querySelectorAll('[data-autosubmit]').forEach(function (select) {
        var keyboard = false;
        select.addEventListener('keydown', function () { keyboard = true; });
        select.addEventListener('pointerdown', function () { keyboard = false; });
        select.addEventListener('change', function () {
            if (keyboard) {
                announce('Filter dipilih. Tekan tombol Cari untuk menerapkan.');
            } else {
                select.form.submit();
            }
        });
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

    // Tabs: named and announced as tabs, arrow keys move between them, and the same tab of the same document
    // opens again after adding an author, file or status
    var key = 'tab:' + location.pathname + location.search;
    var saved = null;
    try { saved = sessionStorage.getItem(key); } catch (e) { /* storage blocked */ }
    document.querySelectorAll('.nav-tabs-custom > .nav-tabs').forEach(function (list) {
        var tabs = Array.prototype.slice.call(list.querySelectorAll('a[data-toggle=tab]'));

        function select() {
            tabs.forEach(function (tab) {
                var on = tab.parentElement.classList.contains('active');
                tab.setAttribute('aria-selected', String(on));
                tab.tabIndex = on ? 0 : -1;
            });
        }

        list.setAttribute('role', 'tablist');
        list.setAttribute('aria-label', 'Bagian halaman');
        tabs.forEach(function (tab, i) {
            var href = tab.getAttribute('href');
            var pane = document.getElementById(href.slice(1));
            tab.parentElement.setAttribute('role', 'presentation');
            tab.setAttribute('role', 'tab');
            tab.id = tab.id || 'tab-' + href.slice(1);
            if (pane) {
                tab.setAttribute('aria-controls', pane.id);
                pane.setAttribute('role', 'tabpanel');
                pane.setAttribute('aria-labelledby', tab.id);
                pane.tabIndex = 0;
            }
            // A link such as /peraturan/view?id=1#tab_6 opens that tab
            if (href === (location.hash || saved)) {
                jQuery(tab).tab('show');
            }
            tab.addEventListener('keydown', function (e) {
                var to = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1, ' ': i }[e.key];
                if (to !== undefined) {
                    e.preventDefault();
                    to = tabs[(to + tabs.length) % tabs.length];
                    jQuery(to).tab('show');
                    to.focus();
                }
            });
        });
        select();
        jQuery(list).on('shown.bs.tab', function (e) {
            select();
            try { sessionStorage.setItem(key, e.target.getAttribute('href')); } catch (x) { /* storage blocked */ }
        });
    });

    // Warn before typed data is lost
    var typed = document.querySelector('.app-content form[method=post] .has-error') !== null; // sent back by the server
    var dirty = typed;
    document.querySelectorAll('.app-content form[method=post]').forEach(function (form) {
        form.addEventListener('input', function () { typed = dirty = true; });
        form.addEventListener('submit', function () { dirty = false; });
        // jQuery plugins submit without the event above
        jQuery(form).on('submit beforeSubmit', function () { dirty = false; });
        // Refused by the check in the browser: nothing was sent, so there is still something to lose
        jQuery(form).on('afterValidate', function (e, messages, errors) { dirty = errors.length ? typed : dirty; });
    });
    window.addEventListener('beforeunload', function (e) {
        if (dirty) {
            e.preventDefault();
        }
    });
})();

// The name of a table row: its title, or the first cell that is more than a number
function rowName(row) {
    'use strict';

    var cells = Array.prototype.filter.call(row.cells, function (cell) {
        return !cell.classList.contains('row-actions') && /[A-Za-z]/.test(cell.textContent);
    });
    if (!cells.length) {
        return '';
    }
    var parts = Array.prototype.filter.call(cells[0].querySelectorAll('a, strong, label'), function (el) {
        return el.textContent.trim() !== '';
    });
    var name = (parts[0] || cells[0]).textContent.trim().replace(/\s+/g, ' ');

    return name.length > 150 ? name.slice(0, 149) + '…' : name;
}

// Tables: a name, sort order, labelled filters, and row buttons that say which row they act on
(function () {
    'use strict';

    function text(el) {
        return el ? el.textContent.trim().replace(/\s+/g, ' ') : '';
    }

    function describe() {
        document.querySelectorAll('.app-content table').forEach(function (table) {
            if (table.closest('.note-editor')) {
                return;
            }
            if (!table.caption && !table.hasAttribute('aria-label') && !table.hasAttribute('aria-labelledby')) {
                var box = table.closest('.pratinjau, .panel, .tab-pane, .box');
                var tab = box && box.getAttribute('aria-labelledby');
                var name = text(box && box.querySelector('summary, .panel-title, .box-title')) || text(tab && document.getElementById(tab))
                    || text(document.querySelector('.page-title'));
                if (name) {
                    table.setAttribute('aria-label', name);
                }
            }
            table.querySelectorAll('thead th:not([scope])').forEach(function (th) { th.scope = 'col'; });
            table.querySelectorAll('th a.asc, th a.desc').forEach(function (link) {
                link.closest('th').setAttribute('aria-sort', link.classList.contains('asc') ? 'ascending' : 'descending');
            });
            table.querySelectorAll('.filters input, .filters select').forEach(function (field) {
                if (!field.hasAttribute('aria-label')) {
                    field.setAttribute('aria-label', 'Saring ' + text(table.tHead.rows[0].cells[field.closest('td, th').cellIndex]));
                }
            });
            table.querySelectorAll('tbody > tr').forEach(function (row) {
                var name = rowName(row);
                row.querySelectorAll('a, button').forEach(function (action) {
                    var words = text(action);
                    // A link with words of its own, such as the title, needs nothing
                    if (!name || action.hasAttribute('data-row') || (words && !action.classList.contains('btn'))) {
                        return;
                    }
                    var label = action.getAttribute('aria-label') || words || action.title;
                    if (label) {
                        action.setAttribute('data-row', '');
                        action.setAttribute('aria-label', label.indexOf(name) < 0 ? label + ': ' + name : label);
                    }
                });
            });
            // A wide table scrolls sideways in its box: the keyboard must be able to do that too
            var box2 = table.parentElement;
            if (box2.scrollWidth > box2.clientWidth && getComputedStyle(box2).overflowX !== 'visible') {
                box2.tabIndex = 0;
                box2.setAttribute('role', 'region');
                box2.setAttribute('aria-label', table.getAttribute('aria-label') || 'Tabel');
            }
        });
    }

    describe();
    jQuery(document).on('pjax:end', describe);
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
    dialog.setAttribute('aria-describedby', 'ask-about');
    dialog.innerHTML = '<form method="dialog"><p id="ask-text"></p><p id="ask-about"></p><div class="ask-actions">'
        + '<button class="btn btn-default" value="no">Batal</button><button class="btn" value="yes">Ya, lanjutkan</button></div></form>';
    document.body.appendChild(dialog);
    var text = dialog.querySelector('#ask-text');
    var about = dialog.querySelector('#ask-about');
    var yes = dialog.querySelector('[value=yes]');

    yii.confirm = function (message, ok, cancel) {
        text.textContent = message;
        // Which row of the list the question is about
        var row = this && this.closest && this.closest('tr');
        about.textContent = row && message.indexOf(rowName(row)) < 0 ? rowName(row) : '';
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

    // Does a PDF hold text? true: it names a font; false: only pictures, a scan without OCR;
    // null: cannot tell (encrypted, damaged, or an old browser). Read here, never on the server.
    function pdfHasText(file) {
        if (!file.arrayBuffer || !window.TextDecoder) {
            return Promise.resolve(null);
        }
        return file.arrayBuffer().then(function (buffer) {
            var raw = new TextDecoder('latin1').decode(buffer); // one character per byte
            if (raw.slice(0, 1024).indexOf('%PDF') < 0 || raw.indexOf('/Encrypt') >= 0) {
                return null;
            }
            if (raw.indexOf('/Font') >= 0) {
                return true;
            }
            // Since PDF 1.5 the objects that name fonts may sit in compressed object streams
            var at = -1;
            function next() {
                at = raw.indexOf('/ObjStm', at + 1);
                if (at < 0) {
                    return /\/Subtype\s*\/Image/.test(raw) ? false : null;
                }
                var begin = raw.indexOf('stream', at);
                var length = /\/Length\s+(\d+)(?!\s+\d+\s+R)/.exec(raw.slice(raw.lastIndexOf('obj', at), begin));
                if (begin < 0 || !length || !window.DecompressionStream) {
                    return null;
                }
                begin += raw.charAt(begin + 6) === '\r' ? 8 : 7;
                var packed = new Blob([buffer.slice(begin, begin + Number(length[1]))]);
                return new Response(packed.stream().pipeThrough(new DecompressionStream('deflate'))).text().then(function (part) {
                    return part.indexOf('/Font') >= 0 || next();
                });
            }
            return next();
        }).catch(function () { return null; });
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
            var scanNote = null;

            // A warning, not a refusal: sometimes the scan is all there is
            function warnScan(item) {
                item.appendChild(tag('span', 'label label-warning', 'Tampaknya hasil pindai tanpa teks'));
                if (!scanNote) {
                    scanNote = tag('p', 'berkas-pilihan-saran', 'PDF hasil pindai tanpa teks tidak dapat dicari isinya dan tidak terbaca oleh pembaca layar.'
                        + ' Bila ada, pilih PDF yang disimpan langsung dari Word, atau pindai ulang dengan pengenalan teks (OCR). Berkas ini tetap dapat disimpan.');
                    box.appendChild(scanNote);
                }
            }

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
                } else if (ext === 'pdf') {
                    if (!jdihnMarked) {
                        jdihnMarked = true;
                        item.appendChild(tag('span', 'label label-success', 'Akan dikirim ke JDIHN'));
                    }
                    pdfHasText(file).then(function (found) {
                        if (found === false && list.isConnected) {
                            warnScan(item);
                        }
                    });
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
            announce('Semua segmen di halaman ini dicentang setuju. Klik Simpan halaman ini untuk menyimpan.');
            // The page warns before leaving with unsaved changes; a tick is a change
            form.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
    document.querySelectorAll('.tinjau-setuju input').forEach(function (box) {
        box.addEventListener('change', function () { box.closest('.tinjau-item').classList.toggle('is-ok', box.checked); });
    });
})();

// Fields and errors: the label, help and error of a field reach a screen reader, also for Select2, the editor and
// the file picker, and after a refused form the focus goes to what must be corrected
(function () {
    'use strict';

    var PROXY = '.select2-selection, .note-editable'; // stand in for the real field
    var FIELD = 'input:not([type=hidden]):not(.file-caption-name):not(.select2-search__field), select, textarea:not(.note-codable):not(.select2-search__field)';
    var count = 0;

    function all(root, selector) {
        return Array.prototype.slice.call(root.querySelectorAll(selector));
    }

    function idOf(el) {
        el.id = el.id || 'bidang-' + (++count);
        return el.id;
    }

    function own(group, selector) {
        return all(group, selector).filter(function (el) { return el.closest('.form-group') === group; });
    }

    function markProxies(group) {
        own(group, PROXY).forEach(function (el) {
            el.setAttribute('aria-invalid', String(group.classList.contains('has-error')));
        });
    }

    function connect(group) {
        var label = own(group, 'label')[0];
        var notes = own(group, '.help-block, .hint-block').map(idOf).join(' ');
        var fields = own(group, FIELD);
        own(group, PROXY).forEach(function (el) {
            if (label) {
                // Select2 names itself after the chosen value only
                el.setAttribute('aria-labelledby', (idOf(label) + ' ' + (el.getAttribute('aria-labelledby') || '')).trim());
            }
            if (group.classList.contains('required')) {
                el.setAttribute('aria-required', 'true');
            }
            fields.push(el);
        });
        // Several fields in one group, such as a list of choices, explain themselves
        if (notes && own(group, FIELD).length === 1) {
            fields.forEach(function (el) {
                if (!el.hasAttribute('aria-describedby')) {
                    el.setAttribute('aria-describedby', notes);
                }
            });
        }
        markProxies(group);
    }

    function focusGroup(group) {
        var field = own(group, PROXY)[0] || own(group, FIELD).filter(function (el) { return el.offsetParent; })[0];
        if (field) {
            field.focus();
        }
    }

    // With a summary: the focus goes to it, and each error in it is a link to its field. Without: to the first field
    function showErrors(form) {
        var groups = all(form, '.form-group.has-error');
        var summary = form.querySelector('.error-summary');
        if (!summary || !summary.offsetParent) {
            if (groups.length) {
                focusGroup(groups[0]);
            }
            return;
        }
        all(summary, 'li').forEach(function (item) {
            var group = groups.filter(function (g) {
                return own(g, '.help-block').some(function (note) { return note.textContent.trim() === item.textContent.trim(); });
            })[0];
            if (group && !item.firstElementChild) {
                var link = document.createElement('a');
                link.href = '#';
                link.textContent = item.textContent;
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    focusGroup(group);
                });
                item.textContent = '';
                item.appendChild(link);
            }
        });
        summary.setAttribute('role', 'group');
        summary.setAttribute('aria-label', 'Kesalahan isian');
        summary.tabIndex = -1;
        summary.focus();
    }

    // The picker's own box is a second, unnamed copy of the file field, and its buttons came last in the tab order
    function filePickers() {
        all(document, '.file-caption-name').forEach(function (box) {
            box.tabIndex = -1;
            box.setAttribute('aria-hidden', 'true');
        });
        all(document, '.file-input [tabindex="500"]').forEach(function (el) { el.removeAttribute('tabindex'); });
        all(document, '.fileinput-remove.close').forEach(function (el) { el.setAttribute('aria-label', 'Hapus berkas terpilih'); });
        all(document, '.kv-fileinput-error').forEach(function (el) { el.setAttribute('role', 'alert'); });
    }

    // One Tab stop for the editor's buttons, arrow keys between them
    function toolbar(bar) {
        function buttons() {
            return all(bar, '.note-btn').filter(function (b) { return b.offsetParent && !b.closest('.note-dropdown-menu'); });
        }
        bar.setAttribute('role', 'toolbar');
        bar.setAttribute('aria-label', 'Format teks');
        // "Inter" and "14" on a button: say what they are, and keep the visible words in the name
        all(bar, '.note-current-fontname, .note-current-fontsize').forEach(function (value) {
            var button = value.closest('button');
            var what = document.createElement('span');
            what.className = 'sr-only';
            what.textContent = button.getAttribute('aria-label') + ' ';
            button.removeAttribute('aria-label');
            button.insertBefore(what, button.firstChild);
        });
        buttons().slice(0, 1).forEach(function (b) { b.tabIndex = 0; });
        // Inside an open colour menu, which only the mouse could reach
        all(bar, '.note-dropdown-menu button').forEach(function (b) { b.tabIndex = 0; });
        bar.addEventListener('keydown', function (e) {
            var list = buttons();
            var i = list.indexOf(document.activeElement);
            var move = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
            if (i >= 0 && move) {
                var to = list[(i + move + list.length) % list.length];
                e.preventDefault();
                list[i].tabIndex = -1;
                to.tabIndex = 0;
                to.focus();
            }
        });
    }

    // Every picture in the editor gets a field for its text alternative; the editor itself has none
    function pictureTexts(editor) {
        var area = editor.querySelector('.note-editable');
        var source = jQuery(editor).prev('textarea');
        var box = document.createElement('fieldset');
        box.className = 'gambar-teks';
        box.hidden = true;
        editor.parentNode.insertBefore(box, editor.nextSibling);
        var shown = [];

        function render() {
            var pictures = all(area, 'img');
            if (pictures.length === shown.length && pictures.every(function (img, i) { return img === shown[i]; })) {
                return; // keep the field staff are typing in
            }
            shown = pictures;
            box.hidden = !pictures.length;
            box.innerHTML = '<legend>Teks alternatif gambar</legend><p class="help-block">Jelaskan isi tiap gambar dalam satu kalimat untuk'
                + ' pengunjung yang memakai pembaca layar. Kosongkan hanya bila gambar sekadar hiasan.</p>';
            pictures.forEach(function (img, i) {
                var id = idOf(box.appendChild(document.createElement('div')));
                var row = document.getElementById(id);
                var label = row.appendChild(document.createElement('label'));
                var thumb = row.appendChild(document.createElement('img'));
                var input = row.appendChild(document.createElement('input'));
                var state = row.appendChild(document.createElement('span'));
                input.id = id + '-teks';
                input.type = 'text';
                input.maxLength = 250;
                input.className = 'form-control';
                input.value = img.alt;
                label.htmlFor = input.id;
                label.textContent = 'Gambar ' + (i + 1) + (img.dataset.filename ? ' (' + img.dataset.filename + ')' : '');
                thumb.src = img.src;
                thumb.alt = '';
                state.id = id + '-status';
                input.setAttribute('aria-describedby', state.id);

                function check() {
                    state.className = 'label ' + (input.value.trim() ? 'label-success' : 'label-warning');
                    state.textContent = input.value.trim() ? 'Sudah ada teks' : 'Belum ada teks';
                }
                input.addEventListener('input', check);
                input.addEventListener('change', function () {
                    img.alt = input.value.trim();
                    source.summernote('editor.afterCommand'); // copies the text to the field that is sent
                });
                check();
            });
        }
        render();
        source.on('summernote.change', render);
    }

    // jQuery starts the widgets after "load" on a fast page: queue behind them
    window.addEventListener('load', function () { jQuery(start); });

    function start() {
        all(document, '.form-group').forEach(connect);
        filePickers();
        all(document, '.note-toolbar').forEach(toolbar);
        all(document, '.note-statusbar').forEach(function (bar) { bar.setAttribute('aria-hidden', 'true'); });
        all(document, '.note-editor').forEach(pictureTexts);
        all(document, '[data-dismiss=alert]').forEach(function (button) {
            button.removeAttribute('aria-hidden');
            button.setAttribute('aria-label', 'Tutup pesan');
        });
        all(document, '.app-content form').forEach(function (form) {
            if (form.querySelector('.required > .control-label')) {
                var note = document.createElement('p');
                note.className = 'doc-meta wajib';
                note.textContent = 'Isian bertanda * wajib diisi.';
                form.insertBefore(note, form.firstChild);
            }
        });

        var refused = all(document, 'form').filter(function (form) { return form.querySelector('.form-group.has-error'); })[0];
        if (refused) {
            // A browser never keeps chosen files after a round trip
            if (refused.querySelector('input[type=file]')) {
                var summary = refused.querySelector('.error-summary');
                var lost = document.createElement('p');
                lost.textContent = 'Bila tadi Anda memilih berkas, pilih lagi: berkas tidak ikut terbawa.';
                (summary || refused).insertBefore(lost, summary ? null : refused.firstChild);
            }
            showErrors(refused);
        } else {
            // Messages of the last action, and how many rows a search found
            var news = all(document, '.app-content > .alert').map(function (el) { return el.textContent.replace('×', ''); });
            var found = document.querySelector('.list-info');
            if (found && location.search) {
                news.push(found.firstChild.textContent); // "Menampilkan 1–20 dari 46 data"
            }
            announce(news.join(' ').replace(/\s+/g, ' ').trim());
        }
    }

    jQuery(document)
        .on('afterValidate', 'form', function () {
            var form = this;
            var state = jQuery(form).data('yiiActiveForm');
            var submitting = state && state.submitting;
            setTimeout(function () { // Yii marks the fields and fills the summary after this event
                all(form, '.form-group').forEach(markProxies);
                if (submitting && form.querySelector('.form-group.has-error')) {
                    showErrors(form);
                }
            });
        })
        .on('select2:open', function (e) {
            var label = e.target.labels && e.target.labels[0];
            var search = document.querySelector('.select2-container--open .select2-search__field');
            if (label && search) {
                search.setAttribute('aria-label', 'Cari ' + label.textContent.trim());
            }
        });
})();

// The sign-in ends after a time without requests, also while a long form is being filled in: ask in time
(function () {
    'use strict';

    var limit = Number(document.body.getAttribute('data-sesi')) * 1000;
    if (!limit || !window.HTMLDialogElement || !window.fetch) {
        return;
    }
    var key = 'sesi-terakhir'; // shared, because another tab keeps the same sign-in alive
    var last = Date.now();
    var dialog = document.createElement('dialog');
    dialog.className = 'ask';
    dialog.setAttribute('aria-labelledby', 'sesi-teks');
    dialog.innerHTML = '<form method="dialog"><p id="sesi-teks"></p><div class="ask-actions"><button class="btn btn-primary">Tetap masuk</button></div></form>';
    document.body.appendChild(dialog);
    var text = dialog.querySelector('p');
    var button = dialog.querySelector('button');
    var ended = false;

    function active() {
        last = Date.now();
        try { localStorage.setItem(key, String(last)); } catch (e) { /* storage blocked: this tab only */ }
    }

    function end() {
        ended = true;
        text.textContent = 'Sesi sudah berakhir. Salin dulu isian yang belum disimpan, lalu masuk lagi.';
        button.textContent = 'Tutup';
        if (!dialog.open) {
            dialog.showModal();
        }
    }

    active();
    setInterval(function () {
        var latest = last;
        try { latest = Math.max(last, Number(localStorage.getItem(key)) || 0); } catch (e) { /* storage blocked */ }
        var left = limit - (Date.now() - latest);
        if (ended) {
            return;
        }
        if (left <= 0) {
            end();
        } else if (left <= 300000 && !dialog.open) {
            text.textContent = 'Sesi akan berakhir dalam ' + Math.ceil(left / 60000) + ' menit karena tidak ada aktivitas. Isian yang belum disimpan akan hilang. Tetap masuk?';
            dialog.showModal();
        } else if (left > 300000 && dialog.open) {
            dialog.close('lain'); // renewed in another tab
        }
    }, 15000);
    dialog.addEventListener('close', function () {
        if (ended || dialog.returnValue === 'lain') {
            dialog.returnValue = '';
            return;
        }
        fetch(document.body.getAttribute('data-sesi-url'), { credentials: 'same-origin', redirect: 'manual' }).then(function (response) {
            if (response.ok) {
                active();
                announce('Sesi diperpanjang.');
            } else {
                end();
            }
        }).catch(function () { /* offline: the question returns at the next check */ });
    });
})();

// Form of a regulation: a field of law and subjects suggested from the title. A click fills the field; saving stays with staff
(function () {
    'use strict';

    var box = document.querySelector('[data-saran]');
    var title = document.getElementById('peraturan-judul');
    var field = document.getElementById('peraturan-bidang_hukum');
    var subjects = document.getElementById('subyek-baru');
    if (!box || !title || !window.fetch) {
        return;
    }
    var list = box.querySelector('.saran__isi');
    var timer = 0;
    var request = 0;

    function lines() {
        return subjects.value.split(/\r?\n/).map(function (line) { return line.trim(); }).filter(Boolean);
    }

    function has(name) {
        return lines().some(function (line) { return line.toLowerCase() === name.toLowerCase(); });
    }

    function changed(el, type) {
        el.dispatchEvent(new Event(type, { bubbles: true })); // the "unsaved changes" warning listens to this
    }

    function chip(kind, name, reason, chosen, toggle) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'saran__pilih';
        var words = [[kind + ': ', ''], [name, 'saran__nama'], [reason, 'saran__alasan']].map(function (part) {
            var span = document.createElement('span');
            span.className = part[1];
            span.textContent = part[0];
            return span;
        });
        words.forEach(function (span) {
            button.appendChild(span);
            button.appendChild(document.createTextNode(' '));
        });
        function draw() {
            button.setAttribute('aria-pressed', String(chosen()));
        }
        button.addEventListener('click', toggle);
        button.redraw = draw;
        draw();
        list.appendChild(button);
    }

    function redraw() {
        Array.prototype.forEach.call(list.children, function (button) { button.redraw(); });
    }

    function show(data) {
        list.textContent = '';
        if (data.bidang) {
            chip('Bidang hukum', data.bidang, data.alasan, function () { return field.value === data.bidang; }, function () {
                field.value = field.value === data.bidang ? '' : data.bidang;
                changed(field, 'input');
                changed(field, 'change');
                redraw();
            });
        }
        data.subyek.forEach(function (item) {
            chip('Subjek', item.subyek, item.alasan, function () { return has(item.subyek); }, function () {
                subjects.value = (has(item.subyek)
                    ? lines().filter(function (line) { return line.toLowerCase() !== item.subyek.toLowerCase(); })
                    : lines().concat(item.subyek)).join('\n');
                changed(subjects, 'input');
                redraw();
            });
        });
        box.hidden = !list.children.length;
    }

    function ask(quiet) {
        var text = title.value.trim();
        var mine = ++request;
        if (text.length < 15) {
            box.hidden = true;
            return;
        }
        fetch(box.dataset.saran + (box.dataset.saran.indexOf('?') < 0 ? '?' : '&') + 'judul=' + encodeURIComponent(text), { credentials: 'same-origin' })
            .then(function (response) { return response.ok ? response.json() : Promise.reject(); })
            .then(function (data) {
                if (mine !== request) {
                    return; // the title changed meanwhile
                }
                show(data);
                if (!quiet && !box.hidden) {
                    announce(list.children.length + ' saran bidang hukum dan subjek tersedia di bagian Klasifikasi.');
                }
            })
            .catch(function () { box.hidden = true; }); // only a help: the form works without it
    }

    title.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(ask, 700);
    });
    subjects.addEventListener('input', redraw);
    field.addEventListener('change', redraw);
    ask(true);
})();
