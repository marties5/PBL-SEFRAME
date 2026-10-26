<!-- SEFRAME Universal Standard Dialog & Toast System (DESIGN.md: Anytype Minimalist Architecture) -->
<div id="seframe-dialog-root" class="relative z-[9999]" style="display: none;" aria-live="assertive">
    <!-- Backdrop Overlay -->
    <div id="seframe-dialog-backdrop" class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity duration-150"></div>

    <!-- Modal Outer Centering Wrapper -->
    <div class="fixed inset-0 overflow-y-auto flex items-center justify-center p-4">
        <!-- Dialog Window Card -->
        <div id="seframe-dialog-card" class="relative w-full max-w-md bg-white border border-black rounded-none shadow-none z-10 animate-modal-in overflow-hidden" role="dialog" aria-modal="true">
            <!-- Header Bar -->
            <div class="px-5 py-3.5 border-b border-black flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <span id="seframe-dialog-badge" class="badge-mono text-[9px] uppercase tracking-wider">KONFIRMASI</span>
                    <h3 id="seframe-dialog-title" class="font-medium text-black text-sm tracking-tight font-sans leading-none">
                        Konfirmasi Tindakan
                    </h3>
                </div>
                <button
                    type="button"
                    id="seframe-dialog-close-btn"
                    class="w-6 h-6 rounded-full border border-neutral-300 flex items-center justify-center text-neutral-400 hover:text-black hover:border-black transition"
                    aria-label="Tutup Dialog"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- Body Content -->
            <div class="p-5 flex items-start gap-4 bg-white">
                <div id="seframe-dialog-icon-wrapper" class="w-10 h-10 rounded-full border border-black flex items-center justify-center flex-shrink-0 bg-neutral-50 text-black">
                    <!-- Dynamic SVG will be injected here -->
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <p id="seframe-dialog-message" class="text-xs text-neutral-700 leading-relaxed font-sans whitespace-pre-line"></p>
                </div>
            </div>

            <!-- Footer Action Controls -->
            <div class="px-5 py-3 border-t border-black bg-neutral-50 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    id="seframe-dialog-cancel-btn"
                    class="btn-secondary btn-sm text-xs px-4"
                >
                    Batal
                </button>
                <button
                    type="button"
                    id="seframe-dialog-confirm-btn"
                    class="btn-primary btn-sm text-xs px-4"
                >
                    Lanjutkan
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Floating Toast Container -->
<div id="seframe-toast-container" class="fixed bottom-5 right-5 z-[10000] flex flex-col gap-2.5 pointer-events-none max-w-sm w-full px-4 sm:px-0"></div>

<script>
(function() {
    // Icons SVG dictionary
    const DIALOG_ICONS = {
        warning: `
            <svg class="w-5 h-5 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                <line x1="12" y1="9" x2="12" y2="13"></line>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
        `,
        danger: `
            <svg class="w-5 h-5 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="3 6 5 6 21 6"></polyline>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                <line x1="10" y1="11" x2="10" y2="17"></line>
                <line x1="14" y1="11" x2="14" y2="17"></line>
            </svg>
        `,
        error: `
            <svg class="w-5 h-5 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
            </svg>
        `,
        success: `
            <svg class="w-5 h-5 text-teal-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        `,
        info: `
            <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
        `
    };

    let activeResolver = null;

    const rootEl = document.getElementById('seframe-dialog-root');
    const titleEl = document.getElementById('seframe-dialog-title');
    const badgeEl = document.getElementById('seframe-dialog-badge');
    const messageEl = document.getElementById('seframe-dialog-message');
    const iconWrapperEl = document.getElementById('seframe-dialog-icon-wrapper');
    const cancelBtn = document.getElementById('seframe-dialog-cancel-btn');
    const confirmBtn = document.getElementById('seframe-dialog-confirm-btn');
    const closeBtn = document.getElementById('seframe-dialog-close-btn');
    const backdropEl = document.getElementById('seframe-dialog-backdrop');

    function closeDialog(result) {
        if (!rootEl) return;
        rootEl.style.display = 'none';
        document.body.classList.remove('overflow-hidden');
        if (typeof activeResolver === 'function') {
            const resolver = activeResolver;
            activeResolver = null;
            resolver(result);
        }
    }

    if (cancelBtn) cancelBtn.addEventListener('click', () => closeDialog(false));
    if (closeBtn) closeBtn.addEventListener('click', () => closeDialog(false));
    if (confirmBtn) confirmBtn.addEventListener('click', () => closeDialog(true));
    if (backdropEl) backdropEl.addEventListener('click', () => closeDialog(false));

    window.addEventListener('keydown', (e) => {
        if (!rootEl || rootEl.style.display === 'none') return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeDialog(false);
        } else if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            closeDialog(true);
        }
    });

    /**
     * Standard Alert Modal (replaces browser alert())
     */
    window.modalAlert = function(options) {
        if (typeof options === 'string') {
            options = { message: options };
        }
        options = options || {};

        return new Promise((resolve) => {
            activeResolver = resolve;

            titleEl.textContent = options.title || 'Pemberitahuan';
            messageEl.textContent = options.message || '';
            badgeEl.textContent = options.badge || (options.type ? options.type.toUpperCase() : 'INFO');

            // Style Icon
            const type = options.type || 'info';
            iconWrapperEl.innerHTML = DIALOG_ICONS[type] || DIALOG_ICONS.info;
            if (type === 'error') {
                iconWrapperEl.className = 'w-10 h-10 rounded-full border border-rose-300 bg-rose-50 flex items-center justify-center flex-shrink-0';
            } else if (type === 'warning') {
                iconWrapperEl.className = 'w-10 h-10 rounded-full border border-amber-300 bg-amber-50 flex items-center justify-center flex-shrink-0';
            } else if (type === 'success') {
                iconWrapperEl.className = 'w-10 h-10 rounded-full border border-[#3cd9b3] bg-emerald-50 flex items-center justify-center flex-shrink-0';
            } else {
                iconWrapperEl.className = 'w-10 h-10 rounded-full border border-black bg-neutral-100 flex items-center justify-center flex-shrink-0 text-black';
            }

            // Hide Cancel button for alerts
            cancelBtn.style.display = 'none';
            confirmBtn.textContent = options.confirmText || 'Mengerti';
            confirmBtn.className = 'btn-primary btn-sm text-xs px-5';

            rootEl.style.display = 'block';
            document.body.classList.add('overflow-hidden');
            confirmBtn.focus();
        });
    };

    /**
     * Standard Confirm Modal (replaces browser confirm())
     */
    window.modalConfirm = function(options) {
        if (typeof options === 'string') {
            options = { message: options };
        }
        options = options || {};

        return new Promise((resolve) => {
            activeResolver = resolve;

            titleEl.textContent = options.title || 'Konfirmasi';
            messageEl.textContent = options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            badgeEl.textContent = options.badge || (options.isDanger ? 'PERINGATAN' : 'KONFIRMASI');

            const type = options.isDanger ? 'danger' : (options.type || 'warning');
            iconWrapperEl.innerHTML = DIALOG_ICONS[type] || DIALOG_ICONS.warning;

            if (options.isDanger) {
                iconWrapperEl.className = 'w-10 h-10 rounded-full border border-rose-300 bg-rose-50 flex items-center justify-center flex-shrink-0';
                confirmBtn.className = 'inline-flex items-center justify-center bg-rose-600 hover:bg-rose-700 text-white font-medium text-xs rounded-full px-5 h-[34px] border border-rose-600 transition cursor-pointer';
            } else {
                iconWrapperEl.className = 'w-10 h-10 rounded-full border border-black bg-neutral-100 flex items-center justify-center flex-shrink-0';
                confirmBtn.className = 'btn-primary btn-sm text-xs px-5';
            }

            cancelBtn.style.display = 'inline-flex';
            cancelBtn.textContent = options.cancelText || 'Batal';
            confirmBtn.textContent = options.confirmText || 'Lanjutkan';

            rootEl.style.display = 'block';
            document.body.classList.add('overflow-hidden');
            cancelBtn.focus();
        });
    };

    /**
     * Floating Toast Notification
     */
    window.showToast = function(message, type = 'info', duration = 3200) {
        const container = document.getElementById('seframe-toast-container');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = 'pointer-events-auto bg-white border border-black p-3.5 flex items-center justify-between gap-3 text-xs font-sans shadow-none transition-all duration-200 transform translate-y-2 opacity-0 animate-modal-in';

        let dotColor = '#000000';
        if (type === 'success') dotColor = '#3cd9b3';
        if (type === 'error') dotColor = '#e11d48';
        if (type === 'warning') dotColor = '#f59e0b';

        toast.innerHTML = `
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: ${dotColor};"></span>
                <span class="text-neutral-800 leading-snug break-words">${message}</span>
            </div>
            <button type="button" class="text-neutral-400 hover:text-black transition flex-shrink-0 ml-2" aria-label="Tutup">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        `;

        const closeBtn = toast.querySelector('button');
        const removeToast = () => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(4px)';
            setTimeout(() => {
                if (toast.parentElement) toast.parentElement.removeChild(toast);
            }, 200);
        };

        closeBtn.addEventListener('click', removeToast);
        container.appendChild(toast);

        // Entrance
        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
        });

        // Auto remove
        setTimeout(removeToast, duration);
    };

    // Global Aliases
    window.showAlert = window.modalAlert;
    window.showConfirm = window.modalConfirm;

    // Safety fallback: Override default window.alert so even legacy/unhandled calls look standard!
    window.alert = function(msg) {
        return window.modalAlert({
            title: 'Pemberitahuan',
            message: String(msg)
        });
    };

    // Auto-intercept forms with data-confirm
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (form && form.dataset && form.dataset.confirm && !form.dataset.confirmed) {
            e.preventDefault();
            window.modalConfirm({
                title: form.dataset.confirmTitle || 'Konfirmasi',
                message: form.dataset.confirm,
                isDanger: form.dataset.confirmDanger === 'true',
                confirmText: form.dataset.confirmButton || 'Ya, Lanjutkan',
                cancelText: form.dataset.cancelButton || 'Batal',
                type: form.dataset.confirmType || (form.dataset.confirmDanger === 'true' ? 'danger' : 'warning')
            }).then((confirmed) => {
                if (confirmed) {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
            });
        }
    });
})();
</script>
