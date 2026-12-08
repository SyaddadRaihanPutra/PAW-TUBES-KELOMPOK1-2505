<!doctype html>
<html lang="id" data-bs-theme="light" data-bs-theme-primary="teal">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · StockLedger {{ $storeName }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <link href="{{ asset('vendor/tabler/tabler.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/tabler/tabler-themes.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/tabler/tabler-vendors.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/toastr/toastr.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/toastr/toastr-teal.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/select2/select2.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/select2/select2-bootstrap-5-theme.min.css') }}" rel="stylesheet">
    @include('partials.toastr')
    <script src="{{ asset('vendor/select2/select2.min.js') }}"></script>
    <script src="{{ asset('vendor/select2/i18n/id.js') }}"></script>
    <style>
        .navbar-brand-text { font-weight: 700; letter-spacing: .02em; }
        .navbar-brand-text small { display: block; font-weight: 400; font-size: .7rem; opacity: .65; }
        .table td, .table th { vertical-align: middle; }
        .money { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .filter-bar .form-control, .filter-bar .form-select { min-width: 140px; }
        :root { color-scheme: light; }
        /* Konfirmasi di dalam modal formulir (menggantikan modal bertumpuk) */
        .inline-confirm { position: absolute; inset: 0; z-index: 10; display: flex; align-items: center; justify-content: center;
            padding: 1rem; border-radius: inherit; background: rgba(var(--tblr-body-bg-rgb, 248, 250, 252), .8); backdrop-filter: blur(3px); }
        .inline-confirm-box { position: relative; width: 100%; max-width: 22rem; overflow: hidden; background: var(--tblr-bg-surface, #fff);
            border: 1px solid var(--tblr-border-color); border-radius: var(--tblr-border-radius-lg, 8px); box-shadow: var(--tblr-box-shadow-lg, 0 1rem 3rem rgba(0,0,0,.175)); }
        /* ---- Kemudahan penggunaan ---- */
        .kbd-hint { font-size: .75rem; color: var(--tblr-secondary); }
        .kbd-hint kbd { padding: .05rem .35rem; font-size: .7rem; }
        .stock-warn { font-size: .75rem; }
        @media print {
            html, body { background: #fff !important; color: #000; }
            .page, .page-wrapper, .page-body, .card { background: #fff !important; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
        /* Select2 di dalam modal Bootstrap */
        .select2-container--open { z-index: 1065; }
        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options { max-height: 260px; }
        .select2-product-option { display: flex; justify-content: space-between; gap: .75rem; }
        .select2-product-option small { color: var(--tblr-secondary); white-space: nowrap; }
    </style>
    @stack('styles')
</head>
<body>
<a href="#content" class="visually-hidden-focusable skip-link">Lewati ke konten utama</a>

{{-- Skrip tema Tabler: memaksa light + primary teal sesuai atribut <html> --}}
<script src="{{ asset('vendor/tabler/tabler-theme.min.js') }}"></script>
<script>
    /* Kunci tema terang. Skrip tema Tabler ikut berpindah ke dark saat
       prefers-color-scheme berubah (mis. ketika dialog cetak/Save as PDF dibuka
       pada perangkat yang memakai mode gelap). */
    (function () {
        var root = document.documentElement;
        function forceLight() {
            if (root.getAttribute('data-bs-theme') !== 'light') root.setAttribute('data-bs-theme', 'light');
        }
        try { localStorage.setItem('tabler-theme', 'light'); } catch (e) {}
        forceLight();
        new MutationObserver(forceLight).observe(root, { attributes: true, attributeFilter: ['data-bs-theme'] });
        window.addEventListener('beforeprint', forceLight);
    })();
</script>

<div class="page">
    <header class="navbar navbar-expand-md navbar-light d-print-none">
        <div class="container-xl">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar-menu" aria-controls="navbar-menu" aria-expanded="false" aria-label="Buka navigasi utama">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="navbar-brand navbar-brand-autodark pe-0 pe-md-3">
                <a href="{{ route('dashboard') }}" class="navbar-brand-text text-reset text-decoration-none">
                    <img src="{{ asset('assets/img/logo-batik-bimi.svg') }}" alt="Logo Batik bimi" class="navbar-brand-image" style="height: 2.5rem;">
                </a>
            </div>
            <div class="d-none d-lg-block ms-3 text-secondary small">
                {{ now()->translatedFormat('l, d F Y') }}
            </div>
            <div class="navbar-nav flex-row order-md-last ms-auto">
                @include('partials.user-menu')
            </div>
        </div>
    </header>

    @include('partials.navbar')

    <div class="page-wrapper">
        <main id="content" class="d-flex flex-column flex-fill">
            <div class="page-header d-print-none">
                <div class="container-xl">
                    <div class="row g-2 align-items-center">
                        <div class="col">
                            @hasSection('pretitle')<div class="page-pretitle">@yield('pretitle')</div>@endif
                            <h1 class="page-title">@yield('title', 'Dashboard')</h1>
                        </div>
                        @hasSection('actions')
                            <div class="col-auto ms-auto d-print-none"><div class="btn-list">@yield('actions')</div></div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="page-body">
                <div class="container-xl">
                    @include('partials.flash')
                    @yield('content')
                </div>
            </div>
            <footer class="footer footer-transparent d-print-none">
                <div class="container-xl text-secondary small">
                    StockLedger &mdash; Sistem Inventaris dan Keuangan {{ $storeName }} &middot; Tugas Besar PAW Kelompok 1
                </div>
            </footer>
        </main>
    </div>
</div>

{{-- Modal konfirmasi untuk aksi hapus/batal --}}
<div class="modal modal-blur fade" id="confirm-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-status bg-danger"></div>
            <div class="modal-body text-center py-4">
                <x-icon name="alert-triangle" class="mb-2 text-danger icon-lg" />
                <h3>Anda yakin?</h3>
                <div class="text-secondary" id="confirm-message">Tindakan ini tidak dapat dibatalkan.</div>
            </div>
            <div class="modal-footer">
                <div class="w-100">
                    <div class="row">
                        <div class="col"><button type="button" class="btn w-100" data-bs-dismiss="modal">Batal</button></div>
                        <div class="col"><button type="button" class="btn btn-danger w-100" id="confirm-ok">Ya, lanjutkan</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal umum untuk formulir create/edit yang dimuat lewat AJAX --}}
<div class="modal modal-blur fade" id="form-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content"></div>
    </div>
</div>

{{-- Modal create produk dan restock tersedia langsung di halaman --}}
@can('manage-products')@include('products.create-modal')@endcan

<script src="{{ asset('vendor/tabler/tabler.min.js') }}"></script>
<script>
(function () {
    'use strict';

    // Tabler membundel Bootstrap di namespace `tabler.bootstrap`.
    const bs = window.bootstrap || (window.tabler && window.tabler.bootstrap);

    /* ------------------------------------------------------------------ *
     * Konfirmasi aksi: <form data-confirm="pesan">
     * ------------------------------------------------------------------ */
    const confirmEl = document.getElementById('confirm-modal');
    const confirmModal = new bs.Modal(confirmEl);
    let pendingForm = null;

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.confirm && form.dataset.confirmed !== '1') {
            e.preventDefault();
            // Form di dalam modal yang sedang terbuka: konfirmasi ditampilkan di dalam
            // modal itu sendiri agar tidak menumpuk dua modal sekaligus.
            const host = form.closest('.modal.show .modal-content');
            if (host) { showInlineConfirm(host, form); return; }
            pendingForm = form;
            document.getElementById('confirm-message').textContent = form.dataset.confirm;
            confirmModal.show();
        }
    });

    function showInlineConfirm(host, form) {
        const prev = host.querySelector('.inline-confirm');
        if (prev) prev.remove();

        const overlay = document.createElement('div');
        overlay.className = 'inline-confirm';
        overlay.setAttribute('role', 'alertdialog');
        overlay.setAttribute('aria-modal', 'true');
        const box = document.createElement('div');
        box.className = 'inline-confirm-box';
        box.innerHTML = confirmEl.querySelector('.modal-content').innerHTML;
        box.querySelectorAll('[id]').forEach(function (el) { el.removeAttribute('id'); });
        box.querySelectorAll('[data-bs-dismiss]').forEach(function (el) {
            el.removeAttribute('data-bs-dismiss');
            el.dataset.inlineCancel = '1';
        });
        box.querySelector('.text-secondary').textContent = form.dataset.confirm;
        overlay.appendChild(box);
        host.appendChild(overlay);

        const okBtn = box.querySelector('.btn-danger');
        const cancelBtn = box.querySelector('[data-inline-cancel]');
        function close() { overlay.remove(); }

        cancelBtn.addEventListener('click', function () {
            close();
            const submit = form.querySelector('[type="submit"]');
            if (submit) submit.focus();
        });
        okBtn.addEventListener('click', function () {
            close();
            form.dataset.confirmed = '1';
            if (form.requestSubmit) form.requestSubmit(); else form.submit();
        });
        overlay.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); cancelBtn.click(); }
        });
        okBtn.focus();
    }

    document.getElementById('confirm-ok').addEventListener('click', function () {
        if (!pendingForm) return;
        const form = pendingForm;
        pendingForm = null;
        form.dataset.confirmed = '1';
        confirmModal.hide();
        if (form.requestSubmit) form.requestSubmit(); else form.submit();
    });

    confirmEl.addEventListener('hidden.bs.modal', function () {
        if (pendingForm) {
            delete pendingForm.dataset.confirmed;
            pendingForm = null;
        }
    });

    /* ------------------------------------------------------------------ *
     * Modal formulir (create/edit) yang dimuat lewat AJAX
     * ------------------------------------------------------------------ */
    const modalEl = document.getElementById('form-modal');
    const modal = new bs.Modal(modalEl);
    const dialog = modalEl.querySelector('.modal-dialog');
    const content = modalEl.querySelector('.modal-content');

    function runFragmentScripts(root) {
        root.querySelectorAll('script:not([src])').forEach(function (old) {
            const script = document.createElement('script');
            Array.from(old.attributes).forEach(function (attr) {
                script.setAttribute(attr.name, attr.value);
            });
            script.textContent = old.textContent;
            old.replaceWith(script);
        });
    }

    function clearErrors(form) {
        form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
        form.querySelectorAll('.invalid-feedback[data-server-error]').forEach(function (el) { el.remove(); });
    }

    function showErrors(form, errors) {
        const unmatched = [];
        Object.keys(errors || {}).forEach(function (name) {
            const message = Array.isArray(errors[name]) ? errors[name][0] : errors[name];
            const inputs = form.querySelectorAll('[name="' + name + '"]');
            if (!inputs.length) {
                unmatched.push(message);
                return;
            }
            inputs.forEach(function (input) { input.classList.add('is-invalid'); });
            let target = inputs[inputs.length - 1];
            // Dropdown Select2: pesan ditaruh setelah kotak Select2 agar tampil di bawahnya.
            if (target.classList.contains('select2-hidden-accessible') && target.nextElementSibling
                && target.nextElementSibling.classList.contains('select2-container')) {
                target = target.nextElementSibling;
            }
            const feedback = document.createElement('div');
            feedback.className = 'invalid-feedback d-block';
            feedback.dataset.serverError = '1';
            feedback.textContent = message;
            target.insertAdjacentElement('afterend', feedback);
        });
        return unmatched;
    }

    function bindForm(form) {
        if (!form || form.dataset.bound === '1') return;
        form.dataset.bound = '1';

        form.addEventListener('submit', async function (e) {
            // Form dengan data-confirm diproses lebih dulu oleh modal konfirmasi.
            if (form.dataset.confirm && form.dataset.confirmed !== '1') return;

            e.preventDefault();
            const submitter = e.submitter && e.submitter.tagName === 'BUTTON' ? e.submitter : null;
            const button = submitter || form.querySelector('[type="submit"]');
            const original = button ? button.innerHTML : null;
            if (button) { button.disabled = true; button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...'; }

            clearErrors(form);
            try {
                const response = await fetch(form.action, {
                    method: (form.getAttribute('method') || 'POST').toUpperCase(),
                    body: new FormData(form, submitter),
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });

                if (response.status === 422) {
                    const data = await response.json().catch(function () { return {}; });
                    const unmatched = showErrors(form, data.errors || {});
                    const message = unmatched.length ? unmatched.join('\n') : (data.message || 'Periksa kembali isian Anda.');
                    toastr.error(message, 'Validasi gagal');
                    const first = form.querySelector('.is-invalid');
                    if (first) first.focus();
                } else if (response.ok) {
                    const data = await response.json().catch(function () { return {}; });
                    window.location.assign(data.redirect || response.url || window.location.href);
                    return;
                } else {
                    toastr.error('Terjadi kesalahan saat menyimpan. Silakan coba lagi.', 'Gagal');
                }
            } catch (err) {
                toastr.error('Tidak dapat terhubung ke server. Silakan coba lagi.', 'Gagal');
            } finally {
                delete form.dataset.confirmed;
                if (button) { button.disabled = false; button.innerHTML = original; }
            }
        });
    }

    // Formulir modal yang sudah disertakan di halaman (create produk, restock).
    document.querySelectorAll('form.modal-form').forEach(bindForm);

    /* ------------------------------------------------------------------ *
     * Pratinjau foto produk. Memakai delegasi agar bekerja baik pada form
     * yang ada di halaman maupun fragmen modal yang dimuat lewat AJAX.
     * ------------------------------------------------------------------ */
    const photoHint = 'Belum ada foto dipilih. JPG, PNG, atau WebP, maksimal 2 MB.';

    function rememberPreview(frame) {
        if (frame.dataset.initialHtml === undefined) frame.dataset.initialHtml = frame.innerHTML;
        return frame.dataset.initialHtml;
    }

    document.addEventListener('change', function (e) {
        const el = e.target;
        if (!el.matches) return;

        if (el.matches('[data-photo-input]')) {
            const form = el.closest('form');
            const frame = form && form.querySelector('[data-photo-preview]');
            if (!frame) return;
            const initial = rememberPreview(frame);
            const note = form.querySelector('[data-photo-filename]');
            const remove = form.querySelector('[data-photo-remove]');
            const file = el.files && el.files[0];

            if (!file) {
                frame.innerHTML = initial;
                if (note) note.textContent = photoHint;
                return;
            }
            if (remove) remove.checked = false;

            const reader = new FileReader();
            reader.onload = function () {
                frame.innerHTML = '<img src="' + reader.result + '" alt="Pratinjau foto produk" class="w-100 h-100" style="object-fit: cover">';
            };
            reader.readAsDataURL(file);
            if (note) note.textContent = file.name + ' · ' + Math.max(1, Math.round(file.size / 1024)) + ' KB · pratinjau sebelum disimpan';
            return;
        }

        if (el.matches('[data-photo-remove]')) {
            const form = el.closest('form');
            const frame = form && form.querySelector('[data-photo-preview]');
            if (!frame) return;
            const initial = rememberPreview(frame);
            const input = form.querySelector('[data-photo-input]');
            const note = form.querySelector('[data-photo-filename]');

            if (el.checked) {
                if (input) input.value = '';
                frame.innerHTML = '<span class="text-secondary small">Foto akan dihapus</span>';
                if (note) note.textContent = 'Foto tersimpan akan dihapus saat data disimpan.';
            } else {
                frame.innerHTML = initial;
                if (note) note.textContent = photoHint;
            }
        }
    });

    @can('view-stock')
    /* Pratinjau perhitungan restock. */
    document.addEventListener('input', function (e) {
        const el = e.target;
        if (!el.matches || !el.matches('[data-restock-quantity], [data-restock-price]')) return;
        const form = el.closest('form[data-restock-preview]');
        if (!form) return;
        const q = form.querySelector('[data-restock-quantity]');
        const p = form.querySelector('[data-restock-price]');
        const out = form.querySelector('[data-restock-output]');
        if (!q || !p || !out) return;

        const qty = parseInt(q.value, 10) || 0;
        const price = parseFloat(p.value) || 0;
        if (qty <= 0 || price <= 0) {
            out.textContent = 'Isi jumlah dan harga beli untuk melihat perhitungan.';
            return;
        }
        const stock = Number(form.dataset.stock || 0);
        const cost = Number(form.dataset.cost || 0);
        const hpp = (stock * cost + qty * price) / (stock + qty);
        const rp = v => 'Rp ' + Math.round(v).toLocaleString('id-ID');
        out.innerHTML = 'Total pembelian: <strong>' + rp(qty * price) + '</strong> · Stok baru: <strong>' + (stock + qty) + '</strong> · HPP rata-rata baru: <strong>' + rp(hpp) + '</strong>';
    });
    @endcan

    window.openFormModal = function (url, options) {
        options = options || {};
        dialog.className = 'modal-dialog modal-dialog-centered ' + (options.size || 'modal-lg');
        content.innerHTML = '<div class="modal-body text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Memuat...</span></div></div>';
        modal.show();

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                content.innerHTML = html;
                runFragmentScripts(content);
                bindForm(content.querySelector('form.modal-form'));
                const focusable = content.querySelector('[autofocus], input:not([type="hidden"]), select, textarea');
                if (focusable) focusable.focus();
            })
            .catch(function () {
                modal.hide();
                toastr.error('Gagal memuat formulir. Silakan coba lagi.', 'Gagal');
            });
    };

    window.closeFormModal = function () { modal.hide(); };

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-modal-open]');
        if (!trigger) return;
        e.preventDefault();
        const url = trigger.getAttribute('href') || trigger.dataset.url;
        if (url) window.openFormModal(url, { size: trigger.dataset.modalSize || 'modal-lg' });
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        content.innerHTML = '';
    });

    /* ------------------------------------------------------------------ *
     * Kemudahan penggunaan
     * ------------------------------------------------------------------ */

    // Cegah klik ganda: tombol kirim dinonaktifkan saat formulir biasa (non-modal) dikirim.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
        if (form.classList.contains('modal-form') || (form.getAttribute('method') || 'get').toLowerCase() === 'get') return;
        form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (btn) {
            if (btn.disabled) return;
            btn.dataset.loading = '1';
            btn.dataset.original = btn.innerHTML;
            // Ditunda satu tick agar nilai tombol (name/value) tetap ikut terkirim.
            setTimeout(function () {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Memproses...';
            }, 0);
        });
    });
    // Pulihkan tombol bila pengguna kembali ke halaman ini lewat tombol Back peramban.
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        document.querySelectorAll('button[data-loading="1"]').forEach(function (btn) {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.original;
            delete btn.dataset.loading;
        });
    });
})();
</script>
@stack('scripts')
</body>
</html>
