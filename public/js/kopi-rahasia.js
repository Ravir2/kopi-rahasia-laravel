/* Kopi Rahasia Admin Lightweight JS (fast operational UX, no heavy animation) */
document.addEventListener('DOMContentLoaded', () => {
    // Auto-show Bootstrap toasts
    document.querySelectorAll('.toast').forEach((el) => {
        if (window.bootstrap && bootstrap.Toast) {
            const toast = new bootstrap.Toast(el, { delay: 4500 });
            toast.show();
        }
    });

    // Global confirmation modal for forms marked with data-confirm
    const confirmModalEl = document.getElementById('krConfirmModal');
    if (confirmModalEl && window.bootstrap) {
        const confirmModal = new bootstrap.Modal(confirmModalEl);
        const confirmMsgEl = document.getElementById('krConfirmMessage');
        const confirmTitleEl = document.getElementById('krConfirmTitle');
        const confirmBtnEl = document.getElementById('krConfirmSubmit');
        let targetForm = null;

        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!form.matches('form[data-confirm]')) return;
            if (form.dataset.confirmed === 'true') return;

            e.preventDefault();
            targetForm = form;
            if (confirmTitleEl) {
                confirmTitleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi Tindakan';
            }
            if (confirmMsgEl) {
                confirmMsgEl.textContent = form.dataset.confirm || 'Apakah Anda yakin ingin melanjutkan?';
            }
            confirmModal.show();
        });

        confirmBtnEl?.addEventListener('click', () => {
            if (targetForm) {
                targetForm.dataset.confirmed = 'true';
                targetForm.submit();
            }
        });
    }

    // Loading state on submit buttons (only for non-confirm or already confirmed forms)
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.matches('form[data-confirm]') && form.dataset.confirmed !== 'true') return;
        const submitBtn = form.querySelector('button[type="submit"][data-loading-text]');
        if (submitBtn && !submitBtn.disabled) {
            submitBtn.disabled = true;
            const loadingText = submitBtn.getAttribute('data-loading-text') || 'Memproses...';
            const spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm me-2';
            spinner.setAttribute('role', 'status');
            spinner.setAttribute('aria-hidden', 'true');
            submitBtn.textContent = '';
            submitBtn.appendChild(spinner);
            submitBtn.appendChild(document.createTextNode(loadingText));
        }
    });

    // Admin mobile sidebar toggle
    const sidebar = document.getElementById('krAdminSidebar');
    const backdrop = document.getElementById('krSidebarBackdrop');
    const toggleBtn = document.getElementById('krSidebarToggle');

    if (sidebar && backdrop && toggleBtn) {
        const closeSidebar = () => {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        };
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });
        backdrop.addEventListener('click', closeSidebar);
    }

    // Live image preview for file inputs with data-preview-target
    document.querySelectorAll('input[type="file"][data-preview-target]').forEach((input) => {
        input.addEventListener('change', () => {
            const targetSelector = input.getAttribute('data-preview-target');
            const img = document.querySelector(targetSelector);
            const file = input.files?.[0];
            if (!img || !file) return;
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    img.src = ev.target?.result;
                    img.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            }
        });
    });

    // Legacy product image choice updates preview
    document.querySelectorAll('input[name="legacy_image"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const preview = document.getElementById('productImagePreview');
            const uploadInput = document.getElementById('productImageUpload');
            if (uploadInput && uploadInput.value) {
                uploadInput.value = '';
            }
            if (preview && radio.checked) {
                preview.src = radio.dataset.previewUrl || '';
                preview.classList.remove('d-none');
            }
        });
    });

    // Quantity stepper buttons (+/-)
    document.querySelectorAll('[data-qty-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-qty-target');
            const input = document.getElementById(targetId);
            if (!input) return;
            const step = parseInt(btn.getAttribute('data-qty-step') || '0', 10);
            const min = parseInt(input.min || '1', 10);
            const max = parseInt(input.max || '99', 10);
            const current = parseInt(input.value || '1', 10);
            input.value = String(Math.max(min, Math.min(max, current + step)));
        });
    });
});
