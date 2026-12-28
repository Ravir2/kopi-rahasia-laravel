import './bootstrap';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const supportsFineHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

document.addEventListener('DOMContentLoaded', () => {
    // 1. Lenis Smooth Scrolling (desktop & non-reduced-motion only; keep touch scrolling native & crisp)
    let lenis = null;
    const isAdminPage = document.body.classList.contains('kr-is-admin');

    if (!prefersReducedMotion && supportsFineHover && !isAdminPage) {
        lenis = new Lenis({
            duration: 1.05,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smoothWheel: true,
            wheelMultiplier: 0.95,
            touchMultiplier: 1.2,
            prevent: (node) =>
                Boolean(
                    node.closest?.('.modal, .offcanvas, .dropdown-menu, .table-responsive, [data-lenis-prevent]')
                ),
        });

        let rafId = null;
        const raf = (time) => {
            lenis.raf(time);
            rafId = requestAnimationFrame(raf);
        };
        rafId = requestAnimationFrame(raf);

        // Pause Lenis cleanly while Bootstrap modals or offcanvas drawers are open
        document.addEventListener('shown.bs.modal', () => lenis?.stop());
        document.addEventListener('hidden.bs.modal', () => lenis?.start());
        document.addEventListener('shown.bs.offcanvas', () => lenis?.stop());
        document.addEventListener('hidden.bs.offcanvas', () => lenis?.start());

        // Smooth anchor navigation
        document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
            anchor.addEventListener('click', (e) => {
                const hash = anchor.getAttribute('href');
                if (!hash || hash === '#') return;
                const target = document.querySelector(hash);
                if (!target) return;
                e.preventDefault();
                lenis.scrollTo(target, { offset: -84 });
            });
        });

        window.addEventListener('beforeunload', () => {
            if (rafId) cancelAnimationFrame(rafId);
            lenis?.destroy();
        });
    }

    // 2. Sticky Header Scroll State
    const navbar = document.querySelector('.kr-navbar');
    const backToTopBtn = document.getElementById('krBackToTop');
    const progressRing = document.getElementById('krScrollProgressRing');
    const ringCircumference = 2 * Math.PI * 20;

    if (progressRing) {
        progressRing.style.strokeDasharray = `${ringCircumference}`;
        progressRing.style.strokeDashoffset = `${ringCircumference}`;
    }

    const updateScrollUI = () => {
        const scrollY = window.scrollY || document.documentElement.scrollTop || 0;

        if (navbar) {
            navbar.classList.toggle('is-scrolled', scrollY > 36);
        }

        const docHeight = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        const progress = Math.min(1, Math.max(0, scrollY / docHeight));

        if (progressRing) {
            progressRing.style.strokeDashoffset = `${ringCircumference * (1 - progress)}`;
        }

        if (backToTopBtn) {
            backToTopBtn.classList.toggle('is-visible', scrollY > 320);
        }
    };

    window.addEventListener('scroll', updateScrollUI, { passive: true });
    updateScrollUI();

    backToTopBtn?.addEventListener('click', () => {
        if (lenis) {
            lenis.scrollTo(0, { duration: 1.1 });
        } else {
            window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        }
    });

    // 3. Scroll Reveal via Intersection Observer
    const revealEls = document.querySelectorAll('[data-reveal]');
    if (revealEls.length > 0) {
        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            revealEls.forEach((el) => el.classList.add('is-revealed'));
        } else {
            document.documentElement.classList.add('kr-reveal-ready');
            const observer = new IntersectionObserver(
                (entries, obs) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting) return;
                        const el = entry.target;
                        const delay = parseInt(el.getAttribute('data-reveal-delay') || '0', 10);
                        if (delay > 0) {
                            el.style.transitionDelay = `${delay}ms`;
                        }
                        el.classList.add('is-revealed');
                        obs.unobserve(el);
                    });
                },
                {
                    threshold: 0.12,
                    rootMargin: '0px 0px -36px 0px',
                }
            );

            revealEls.forEach((el) => observer.observe(el));

            // Safety net: reveal anything already above the fold after load
            setTimeout(() => {
                revealEls.forEach((el) => {
                    const rect = el.getBoundingClientRect();
                    if (rect.top < window.innerHeight * 1.05) {
                        el.classList.add('is-revealed');
                    }
                });
            }, 350);
        }
    }

    // 4. Desktop-only Interactive Micro-Effects (Magnetic, Tilt, Spotlight)
    if (supportsFineHover && !prefersReducedMotion) {
        // Magnetic CTA Buttons
        document.querySelectorAll('.kr-magnetic').forEach((btn) => {
            const strength = parseFloat(btn.getAttribute('data-magnetic') || '0.24');

            btn.addEventListener('pointermove', (e) => {
                const rect = btn.getBoundingClientRect();
                const x = (e.clientX - (rect.left + rect.width / 2)) * strength;
                const y = (e.clientY - (rect.top + rect.height / 2)) * strength;
                const clampedX = Math.max(-10, Math.min(10, x));
                const clampedY = Math.max(-7, Math.min(7, y));
                btn.style.transform = `translate3d(${clampedX.toFixed(1)}px, ${clampedY.toFixed(1)}px, 0)`;
            });

            btn.addEventListener('pointerleave', () => {
                btn.style.transform = 'translate3d(0, 0, 0)';
            });
        });

        // Subtle 3D Tilt on Product Cards
        document.querySelectorAll('.kr-tilt').forEach((card) => {
            const maxTilt = parseFloat(card.getAttribute('data-tilt-max') || '4.5');

            card.addEventListener('pointermove', (e) => {
                const rect = card.getBoundingClientRect();
                const px = (e.clientX - rect.left) / rect.width;
                const py = (e.clientY - rect.top) / rect.height;
                const rotateY = (px - 0.5) * 2 * maxTilt;
                const rotateX = (0.5 - py) * 2 * maxTilt;
                card.style.transform = `perspective(950px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) translateY(-4px)`;
            });

            card.addEventListener('pointerleave', () => {
                card.style.transform = '';
            });
        });

        // Spotlight Cursor Tracking on Featured & Highlight Cards
        document.querySelectorAll('.kr-spotlight').forEach((el) => {
            el.addEventListener('pointermove', (e) => {
                const rect = el.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                el.style.setProperty('--spot-x', `${x.toFixed(0)}px`);
                el.style.setProperty('--spot-y', `${y.toFixed(0)}px`);
                el.classList.add('is-spot-active');
            });

            el.addEventListener('pointerleave', () => {
                el.classList.remove('is-spot-active');
            });
        });
    }

    // 5. Desktop Dropdown Hover Support (keeps click working seamlessly too)
    if (supportsFineHover && window.bootstrap?.Dropdown) {
        document.querySelectorAll('.kr-hover-dropdown').forEach((dropdown) => {
            const toggle = dropdown.querySelector('[data-bs-toggle="dropdown"]');
            if (!toggle) return;
            let closeTimer = null;

            dropdown.addEventListener('mouseenter', () => {
                clearTimeout(closeTimer);
                if (window.innerWidth >= 992) {
                    bootstrap.Dropdown.getOrCreateInstance(toggle).show();
                }
            });

            dropdown.addEventListener('mouseleave', () => {
                if (window.innerWidth >= 992) {
                    closeTimer = setTimeout(() => {
                        bootstrap.Dropdown.getOrCreateInstance(toggle).hide();
                    }, 160);
                }
            });
        });
    }

    // 6. Common UX Helpers (Toast, Confirm Modal, Submit Loading, Preview, Qty Stepper)
    initCommonHelpers();
});

function initCommonHelpers() {
    document.querySelectorAll('.toast').forEach((el) => {
        if (window.bootstrap?.Toast) {
            new bootstrap.Toast(el, { delay: 4500 }).show();
        }
    });

    const confirmModalEl = document.getElementById('krConfirmModal');
    if (confirmModalEl && window.bootstrap?.Modal) {
        const confirmModal = new bootstrap.Modal(confirmModalEl);
        const confirmMsgEl = document.getElementById('krConfirmMessage');
        const confirmTitleEl = document.getElementById('krConfirmTitle');
        const confirmBtnEl = document.getElementById('krConfirmSubmit');
        let targetForm = null;

        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!form.matches?.('form[data-confirm]')) return;
            if (form.dataset.confirmed === 'true') return;

            e.preventDefault();
            targetForm = form;
            if (confirmTitleEl) confirmTitleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi Tindakan';
            if (confirmMsgEl) confirmMsgEl.textContent = form.dataset.confirm || 'Apakah Anda yakin ingin melanjutkan?';
            confirmModal.show();
        });

        confirmBtnEl?.addEventListener('click', () => {
            if (targetForm) {
                targetForm.dataset.confirmed = 'true';
                targetForm.submit();
            }
        });
    }

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form.matches?.('form')) return;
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
}
