/**
 * RAPORTKU — Responsive Client Navigation & Instant Feedback
 * Zero-overhead progress feedback for links, filters, forms, and mobile drawer ergonomics.
 */
document.addEventListener('DOMContentLoaded', () => {
    const progressBar = document.createElement('div');
    progressBar.id = 'page-progress-bar';
    progressBar.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        height: 3px;
        width: 0%;
        background: linear-gradient(90deg, #10b981, #f59e0b, #059669);
        z-index: 999999;
        transition: width 180ms ease, opacity 150ms ease;
        pointer-events: none;
        opacity: 0;
        box-shadow: 0 0 8px rgba(16, 185, 129, 0.55);
    `;
    document.body.appendChild(progressBar);

    let activeTimer = null;

    const startProgress = () => {
        if (activeTimer) {
            clearTimeout(activeTimer);
        }
        progressBar.style.opacity = '1';
        progressBar.style.width = '35%';
        activeTimer = setTimeout(() => {
            if (progressBar.style.opacity === '1') {
                progressBar.style.width = '78%';
            }
        }, 120);
    };

    const finishProgress = () => {
        if (activeTimer) {
            clearTimeout(activeTimer);
            activeTimer = null;
        }
        progressBar.style.width = '100%';
        setTimeout(() => {
            progressBar.style.opacity = '0';
            setTimeout(() => {
                progressBar.style.width = '0%';
            }, 150);
        }, 50);
    };

    const resetSubmittingControls = () => {
        document.querySelectorAll('.is-submitting').forEach((el) => {
            el.classList.remove('is-submitting');
            el.removeAttribute('aria-busy');
        });
    };

    // Show immediate feedback on internal link navigation
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link || !link.href) return;
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (link.target && link.target !== '_self') return;
        if (link.hasAttribute('download')) return;

        try {
            const parsed = new URL(link.href, window.location.origin);
            if (parsed.origin === window.location.origin && !parsed.hash && parsed.href !== window.location.href) {
                startProgress();
            }
        } catch {}
    }, { passive: true });

    // Show immediate feedback on standard form submission (including login & save forms)
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.target && form.target !== '_self') return;

        startProgress();

        const submitter = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
        if (submitter instanceof HTMLElement) {
            setTimeout(() => {
                submitter.classList.add('is-submitting');
                submitter.setAttribute('aria-busy', 'true');
            }, 0);
        }
    });

    // Show immediate feedback on programmatic form.submit() (e.g. onchange="this.form.submit()" filters)
    const nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function patchedSubmit() {
        if (!this.target || this.target === '_self') {
            startProgress();
        }
        return nativeSubmit.apply(this, arguments);
    };

    // Reset UI cleanly when navigating back via bfcache
    window.addEventListener('pageshow', () => {
        finishProgress();
        resetSubmittingControls();
    });

    // Mobile drawer UX: close on outside tap, Escape key, or link click
    const mobileDrawer = document.getElementById('mobile-nav-drawer');
    if (mobileDrawer) {
        document.addEventListener('click', (e) => {
            if (mobileDrawer.open && !mobileDrawer.contains(e.target)) {
                mobileDrawer.open = false;
            }
        }, { passive: true });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && mobileDrawer.open) {
                mobileDrawer.open = false;
            }
        });

        mobileDrawer.querySelectorAll('a').forEach((anchor) => {
            anchor.addEventListener('click', () => {
                mobileDrawer.open = false;
            }, { passive: true });
        });
    }
});
