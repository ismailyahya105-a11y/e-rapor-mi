/**
 * RAPORTKU — Clean Client-Side Navigation Indicator
 * Lightweight, zero-overhead progress feedback without background prefetch spam.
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
        transition: width 150ms ease, opacity 150ms ease;
        pointer-events: none;
        opacity: 0;
        box-shadow: 0 0 8px rgba(16, 185, 129, 0.6);
    `;
    document.body.appendChild(progressBar);

    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link || !link.href) return;
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (link.target && link.target !== '_self') return;
        if (link.hasAttribute('download')) return;

        try {
            const parsed = new URL(link.href, window.location.origin);
            if (parsed.origin === window.location.origin && !parsed.hash && parsed.href !== window.location.href) {
                progressBar.style.opacity = '1';
                progressBar.style.width = '60%';
            }
        } catch {}
    }, { passive: true });

    window.addEventListener('pageshow', () => {
        progressBar.style.width = '100%';
        setTimeout(() => {
            progressBar.style.opacity = '0';
            setTimeout(() => {
                progressBar.style.width = '0%';
            }, 150);
        }, 50);
    });
});
