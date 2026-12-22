export function createCookieConsentManager(config = {}) {
    const cookieName = config.cookieName || 'huhu_cookie_consent';
    const policyVersion = String(config.policyVersion || '1.0.0');
    const durationDays = Math.max(1, Number(config.durationDays || 180));

    const readCookie = () => {
        try {
            const pairs = (document.cookie || '').split(';');
            for (const pair of pairs) {
                const idx = pair.indexOf('=');
                if (idx === -1) continue;
                const name = pair.slice(0, idx).trim();
                if (name !== cookieName) continue;
                const raw = decodeURIComponent(pair.slice(idx + 1).trim());
                const parsed = JSON.parse(raw);
                if (parsed && typeof parsed === 'object') {
                    return parsed;
                }
            }
        } catch {
            // Malformed cookie falls back to unconsented defaults.
        }
        return null;
    };

    const writeCookie = (prefs) => {
        const maxAge = durationDays * 86400;
        const payload = JSON.stringify({
            v: policyVersion,
            necessary: true,
            analytics: Boolean(prefs.analytics),
            marketing: Boolean(prefs.marketing),
            ts: Math.floor(Date.now() / 1000),
        });
        const secure = window.location?.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `${cookieName}=${encodeURIComponent(payload)}; Path=/; Max-Age=${maxAge}; SameSite=Lax${secure}`;
    };

    const activateConsentedScripts = (prefs) => {
        if (typeof document === 'undefined') return;
        const scripts = document.querySelectorAll('script[type="text/plain"][data-cookie-category]');
        scripts.forEach((node) => {
            if (node.dataset.cookieLoaded === '1') return;
            const category = node.getAttribute('data-cookie-category');
            if (category !== 'analytics' && category !== 'marketing') return;
            if (!prefs[category]) return;

            node.dataset.cookieLoaded = '1';
            const live = document.createElement('script');
            Array.from(node.attributes).forEach((attr) => {
                if (attr.name === 'type' || attr.name === 'data-cookie-loaded') return;
                live.setAttribute(attr.name, attr.value);
            });
            if (node.textContent) {
                live.textContent = node.textContent;
            }
            node.parentNode?.insertBefore(live, node.nextSibling);
        });
    };

    const stored = readCookie();
    const hasValidStored = Boolean(stored && String(stored.v || '') === policyVersion);

    const state = {
        bannerVisible: !hasValidStored,
        modalOpen: false,
        policyVersion,
        preferences: {
            necessary: true,
            analytics: hasValidStored ? Boolean(stored.analytics) : false,
            marketing: hasValidStored ? Boolean(stored.marketing) : false,
        },
        draft: {
            analytics: hasValidStored ? Boolean(stored.analytics) : false,
            marketing: hasValidStored ? Boolean(stored.marketing) : false,
        },
    };

    if (hasValidStored) {
        activateConsentedScripts(state.preferences);
    }

    const applyPreferences = (next) => {
        state.preferences = {
            necessary: true,
            analytics: Boolean(next.analytics),
            marketing: Boolean(next.marketing),
        };
        state.draft = {
            analytics: state.preferences.analytics,
            marketing: state.preferences.marketing,
        };
        state.bannerVisible = false;
        state.modalOpen = false;
        writeCookie(state.preferences);
        activateConsentedScripts(state.preferences);
        window.dispatchEvent(new CustomEvent('huhu:cookie-consent-updated', { detail: { ...state.preferences, version: policyVersion } }));
    };

    return {
        state,
        hasConsent(category) {
            if (category === 'necessary') return true;
            return Boolean(state.preferences[category]);
        },
        acceptAll() {
            applyPreferences({ analytics: true, marketing: true });
        },
        rejectOptional() {
            applyPreferences({ analytics: false, marketing: false });
        },
        saveCustom() {
            applyPreferences({ ...state.draft });
        },
        openSettings() {
            state.draft = {
                analytics: state.preferences.analytics,
                marketing: state.preferences.marketing,
            };
            state.modalOpen = true;
        },
        closeSettings() {
            state.modalOpen = false;
        },
    };
}

export function registerCookieConsentStore(Alpine) {
    const meta = typeof document !== 'undefined'
        ? document.querySelector('meta[name="cookie-consent-config"]')
        : null;
    let config = {};
    try {
        if (meta?.content) config = JSON.parse(meta.content);
    } catch {
        config = {};
    }

    const manager = createCookieConsentManager(config);
    window.huhuCookieConsent = manager;

    Alpine.store('cookieConsent', {
        bannerVisible: manager.state.bannerVisible,
        modalOpen: manager.state.modalOpen,
        policyVersion: manager.state.policyVersion,
        preferences: { ...manager.state.preferences },
        draft: { ...manager.state.draft },

        sync() {
            this.bannerVisible = manager.state.bannerVisible;
            this.modalOpen = manager.state.modalOpen;
            this.preferences = { ...manager.state.preferences };
            this.draft = { ...manager.state.draft };
        },

        acceptAll() {
            manager.acceptAll();
            this.sync();
        },

        rejectOptional() {
            manager.rejectOptional();
            this.sync();
        },

        saveCustom() {
            manager.state.draft = { ...this.draft };
            manager.saveCustom();
            this.sync();
        },

        openSettings() {
            manager.openSettings();
            this.sync();
        },

        closeSettings() {
            manager.closeSettings();
            this.sync();
        },
    });
}
