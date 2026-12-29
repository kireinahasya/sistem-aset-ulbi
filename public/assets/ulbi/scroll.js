(() => {
    const storagePrefix = 'ulbi:scroll:';
    const storageKey = storagePrefix + window.location.pathname + window.location.search;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const scrollBehavior = () => (reduceMotion.matches ? 'auto' : 'smooth');

    const storage = (() => {
        try {
            const probe = storagePrefix + '__probe__';
            sessionStorage.setItem(probe, '1');
            sessionStorage.removeItem(probe);
            return sessionStorage;
        } catch {
            return null;
        }
    })();

    if (storage && 'scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    let pendingHash = '';
    const rawHash = window.location.hash;
    if (rawHash.length > 1) {
        try {
            history.replaceState(null, '', window.location.pathname + window.location.search);
            pendingHash = rawHash;
        } catch {
            pendingHash = '';
        }
    }

    const idFromHash = (hash) => {
        if (!hash || hash.length < 2) return '';
        const raw = hash.slice(1);
        try {
            return decodeURIComponent(raw);
        } catch {
            return raw;
        }
    };

    const readScroll = () => {
        if (!storage) return null;
        try {
            const saved = Number(storage.getItem(storageKey));
            return Number.isFinite(saved) && saved >= 0 ? saved : null;
        } catch {
            return null;
        }
    };

    let savingEnabled = false;
    let saveTimer = null;

    const saveScroll = () => {
        if (!storage) return;
        try {
            storage.setItem(storageKey, String(Math.round(window.scrollY)));
        } catch {}
    };

    const finishRestore = () => {
        if (savingEnabled) return;
        savingEnabled = true;
        saveScroll();
    };

    const scheduleSave = () => {
        if (!savingEnabled || saveTimer !== null) return;
        saveTimer = window.setTimeout(() => {
            saveTimer = null;
            saveScroll();
        }, 120);
    };

    const flushSave = () => {
        if (!savingEnabled) return;
        if (saveTimer !== null) {
            window.clearTimeout(saveTimer);
            saveTimer = null;
        }
        saveScroll();
    };

    window.addEventListener('scroll', scheduleSave, { passive: true });
    window.addEventListener('pagehide', flushSave);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') flushSave();
    });

    const navigationType = (() => {
        const entries = performance.getEntriesByType ? performance.getEntriesByType('navigation') : [];
        if (entries.length && typeof entries[0].type === 'string') return entries[0].type;
        if (performance.navigation) {
            if (performance.navigation.type === 1) return 'reload';
            if (performance.navigation.type === 2) return 'back_forward';
        }
        return 'navigate';
    })();

    const waitForScrollEnd = () => {
        if (scrollBehavior() === 'auto') {
            finishRestore();
            return;
        }
        window.addEventListener('scrollend', finishRestore, { once: true });
        window.setTimeout(finishRestore, 1400);
    };

    const scrollToSaved = (saved) => {
        const maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        window.scrollTo({
            top: Math.min(saved, maxScroll),
            behavior: scrollBehavior(),
        });
        waitForScrollEnd();
    };

    const scrollToTarget = (target) => {
        target.scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
        waitForScrollEnd();
    };

    const restoreUrlHash = () => {
        if (!pendingHash) return;
        try {
            history.replaceState(null, '', window.location.pathname + window.location.search + pendingHash);
        } catch {}
    };

    const restore = () => {
        const hashTarget = pendingHash ? document.getElementById(idFromHash(pendingHash)) : null;

        if (navigationType === 'reload' || navigationType === 'back_forward') {
            const saved = readScroll();
            if (saved !== null) {
                scrollToSaved(saved);
                return;
            }
        }

        if (hashTarget) {
            scrollToTarget(hashTarget);
            return;
        }

        finishRestore();
    };

    let restoreScheduled = false;
    const scheduleRestore = () => {
        if (restoreScheduled) return;
        restoreScheduled = true;
        restoreUrlHash();

        const fontsReady = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
        let started = false;
        const start = () => {
            if (started) return;
            started = true;
            requestAnimationFrame(() => requestAnimationFrame(restore));
        };

        fontsReady.then(start, start);
        window.setTimeout(start, 600);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scheduleRestore, { once: true });
    } else {
        scheduleRestore();
    }

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        if (link.classList.contains('skip-link')) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin
            || url.pathname !== window.location.pathname
            || url.search !== window.location.search
            || !url.hash) return;

        const target = document.getElementById(idFromHash(url.hash));
        if (!target) return;

        event.preventDefault();
        if (window.location.hash !== url.hash) {
            try {
                history.pushState(null, '', url.hash);
            } catch {}
        }
        target.scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
    });
})();
