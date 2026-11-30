/**
 * RAPORTKU — Client-Side Instant Navigation & Turbo Performance Engine
 * Lightweight, zero-dependency prefetcher & instant page response bar.
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Top Loading Progress Bar Element
    const progressBar = document.createElement('div');
    progressBar.id = 'instant-progress-bar';
    progressBar.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        height: 3px;
        width: 0%;
        background: linear-gradient(90deg, #10b981, #f59e0b, #059669);
        z-index: 999999;
        transition: width 200ms ease, opacity 250ms ease;
        pointer-events: none;
        opacity: 0;
        box-shadow: 0 0 10px rgba(16, 185, 129, 0.7);
    `;
    document.body.appendChild(progressBar);

    let progressTimer = null;

    function startProgress() {
        clearTimeout(progressTimer);
        progressBar.style.opacity = '1';
        progressBar.style.width = '30%';
        progressTimer = setTimeout(() => {
            progressBar.style.width = '75%';
        }, 150);
    }

    function completeProgress() {
        clearTimeout(progressTimer);
        progressBar.style.width = '100%';
        setTimeout(() => {
            progressBar.style.opacity = '0';
            setTimeout(() => {
                progressBar.style.width = '0%';
            }, 250);
        }, 100);
    }

    // 2. Intelligent Hover & Touch Prefetching
    const prefetchedUrls = new Set();
    const currentOrigin = window.location.origin;

    function canPrefetch(url) {
        if (!url || prefetchedUrls.has(url)) return false;
        try {
            const parsed = new URL(url, currentOrigin);
            if (parsed.origin !== currentOrigin) return false;
            // Ignore anchors, logout, downloads, and current page
            if (parsed.pathname === window.location.pathname && parsed.search === window.location.search) return false;
            if (parsed.pathname.includes('/logout') || parsed.pathname.includes('/unduh') || parsed.pathname.includes('/ekspor') || parsed.pathname.includes('/cetak')) return false;
            return true;
        } catch {
            return false;
        }
    }

    function prefetchUrl(url) {
        if (!canPrefetch(url)) return;
        prefetchedUrls.add(url);

        const linkEl = document.createElement('link');
        linkEl.rel = 'prefetch';
        linkEl.href = url;
        linkEl.as = 'document';
        document.head.appendChild(linkEl);
    }

    // Listen on mouseover (with 65ms intent delay) and touchstart
    let hoverTimeout = null;

    document.addEventListener('mouseover', (e) => {
        const link = e.target.closest('a');
        if (!link || !link.href) return;

        clearTimeout(hoverTimeout);
        hoverTimeout = setTimeout(() => {
            prefetchUrl(link.href);
        }, 65);
    }, { passive: true });

    document.addEventListener('touchstart', (e) => {
        const link = e.target.closest('a');
        if (link && link.href) {
            prefetchUrl(link.href);
        }
    }, { passive: true });

    // 3. Instant Visual Feedback on Click
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link || !link.href) return;
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (link.target && link.target !== '_self') return;
        if (link.hasAttribute('download')) return;

        try {
            const parsed = new URL(link.href, currentOrigin);
            if (parsed.origin === currentOrigin && !parsed.hash && parsed.href !== window.location.href) {
                startProgress();
            }
        } catch {}
    }, { passive: true });

    // Handle back/forward and finish
    window.addEventListener('pageshow', () => {
        completeProgress();
    });
});
