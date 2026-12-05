/**
 * ProjectStarter High-Performance Hardware-Accelerated Theme Manager (60 - 120 FPS)
 * Powered by pure View Transitions API with circular clipPath reveal.
 *
 * Implements SSoT (Single Source of Truth) across Livewire page navigations
 * and full browser reloads with zero CPU repaints and instant responsiveness.
 */

const STORAGE_KEYS = ['app_theme', 'trezo_theme', 'dashlite_theme', 'theme'];
let transitionGuardStyle = null;
let isAnimating = false;
let lastToggleTime = 0;

/**
 * Read the current theme from SSoT storage or system preference
 * @returns {'dark'|'light'}
 */
export function getStoredTheme() {
    try {
        const stored = localStorage.getItem('app_theme') || localStorage.getItem('trezo_theme') || localStorage.getItem('dashlite_theme') || localStorage.getItem('theme');
        if (stored === 'dark' || stored === 'light') {
            return stored;
        }
    } catch (e) {
        // Storage access might fail in privacy modes
    }

    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        return 'dark';
    }

    return 'light';
}

/**
 * Synchronize theme attributes and classes across html and body elements
 * @param {'dark'|'light'} theme
 */
export function syncThemeDOM(theme) {
    const isDark = theme === 'dark';
    const docEl = document.documentElement;
    const body = document.body;

    if (isDark) {
        if (!docEl.classList.contains('dark-mode')) docEl.classList.add('dark-mode');
        if (docEl.getAttribute('data-theme') !== 'dark') docEl.setAttribute('data-theme', 'dark');
        if (docEl.getAttribute('data-bs-theme') !== 'dark') docEl.setAttribute('data-bs-theme', 'dark');
        if (docEl.style.colorScheme !== 'dark') docEl.style.colorScheme = 'dark';

        if (body) {
            if (!body.classList.contains('dark-mode')) body.classList.add('dark-mode');
            if (body.getAttribute('data-theme') !== 'dark') body.setAttribute('data-theme', 'dark');
            if (body.getAttribute('data-bs-theme') !== 'dark') body.setAttribute('data-bs-theme', 'dark');
        }
    } else {
        if (docEl.classList.contains('dark-mode')) docEl.classList.remove('dark-mode');
        if (docEl.getAttribute('data-theme') !== 'light') docEl.setAttribute('data-theme', 'light');
        if (docEl.getAttribute('data-bs-theme') !== 'light') docEl.setAttribute('data-bs-theme', 'light');
        if (docEl.style.colorScheme !== 'light') docEl.style.colorScheme = 'light';

        if (body) {
            if (body.classList.contains('dark-mode')) body.classList.remove('dark-mode');
            if (body.getAttribute('data-theme') !== 'light') body.setAttribute('data-theme', 'light');
            if (body.getAttribute('data-bs-theme') !== 'light') body.setAttribute('data-bs-theme', 'light');
        }
    }

    // Synchronize Dashlite switch if present
    const darkSwitch = document.querySelector('.dark-switch');
    if (darkSwitch) {
        if (isDark && !darkSwitch.classList.contains('active')) {
            darkSwitch.classList.add('active');
        } else if (!isDark && darkSwitch.classList.contains('active')) {
            darkSwitch.classList.remove('active');
        }
    }
}

/**
 * Persist theme preference to all SSoT storage keys and browser cookies
 * @param {'dark'|'light'} theme
 */
export function saveTheme(theme) {
    try {
        for (const key of STORAGE_KEYS) {
            localStorage.setItem(key, theme);
        }
        // Save to cookies so server-rendered HTML and Livewire wire:navigate responses match theme immediately
        document.cookie = `trezo_theme=${theme}; path=/; max-age=31536000; SameSite=Lax`;
        document.cookie = `dashlite_theme=${theme}; path=/; max-age=31536000; SameSite=Lax`;
        document.cookie = `app_theme=${theme}; path=/; max-age=31536000; SameSite=Lax`;
    } catch (e) {
        console.warn('Unable to persist theme:', e);
    }
}

/**
 * Inject transition freeze guard during Livewire navigation
 * Prevents elements from interpolating colors from light to dark during DOM morphing
 */
export function injectTransitionGuard() {
    if (!transitionGuardStyle) {
        transitionGuardStyle = document.createElement('style');
        transitionGuardStyle.id = 'app-theme-transition-guard';
        transitionGuardStyle.textContent = `
            *, *::before, *::after {
                transition-duration: 0s !important;
                transition-delay: 0s !important;
            }
        `;
        (document.head || document.documentElement).appendChild(transitionGuardStyle);
        setTimeout(removeTransitionGuard, 800);
    }
}

/**
 * Remove transition freeze guard once layout & paint have settled
 */
export function removeTransitionGuard() {
    if (transitionGuardStyle) {
        transitionGuardStyle.remove();
        transitionGuardStyle = null;
    }
}

/**
 * Immediate synchronous execution on module load
 * Runs in <head> to prevent any white flash / FOUC before DOM renders
 */
(function initImmediate() {
    const currentTheme = getStoredTheme();
    syncThemeDOM(currentTheme);

    // As soon as <body> is created, ensure classes are attached before first paint
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            syncThemeDOM(currentTheme);
        });
    } else {
        syncThemeDOM(currentTheme);
    }
})();

/**
 * Toggle theme with ultra-smooth 60-120 FPS hardware-accelerated circular reveal
 * @param {MouseEvent|Event|null} event
 */
export function toggleTheme(event = null) {
    const now = Date.now();
    if (isAnimating || now - lastToggleTime < 350) return;
    lastToggleTime = now;

    const currentTheme = getStoredTheme();
    const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';

    // Calculate click coordinates for circular reveal center
    let x = window.innerWidth / 2;
    let y = window.innerHeight / 2;

    if (event && typeof event.clientX === 'number' && event.clientX > 0) {
        x = event.clientX;
        y = event.clientY;
    } else {
        const toggleBtn = document.getElementById('switch-toggle') || document.querySelector('.switch-toggle');
        if (toggleBtn) {
            const rect = toggleBtn.getBoundingClientRect();
            x = rect.left + rect.width / 2;
            y = rect.top + rect.height / 2;
        }
    }

    // Calculate maximum radius to furthest screen corner
    const endRadius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y)
    );

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Fast path: Fallback without View Transitions or if reduced motion is requested
    if (!document.startViewTransition || prefersReducedMotion) {
        saveTheme(nextTheme);
        syncThemeDOM(nextTheme);
        window.dispatchEvent(new CustomEvent('app:theme-changed', { detail: { theme: nextTheme } }));
        return;
    }

    // Pure Hardware-Accelerated View Transitions API (GPU Composited)
    isAnimating = true;

    try {
        const transition = document.startViewTransition(() => {
            saveTheme(nextTheme);
            syncThemeDOM(nextTheme);
            window.dispatchEvent(new CustomEvent('app:theme-changed', { detail: { theme: nextTheme } }));
        });

        transition.ready.then(() => {
            document.documentElement.animate(
                {
                    clipPath: [
                        `circle(0px at ${x}px ${y}px)`,
                        `circle(${endRadius}px at ${x}px ${y}px)`
                    ]
                },
                {
                    duration: 450,
                    easing: 'cubic-bezier(0.16, 1, 0.3, 1)',
                    pseudoElement: '::view-transition-new(root)'
                }
            );
        }).catch(() => {});

        transition.finished.finally(() => {
            isAnimating = false;
        });
    } catch (e) {
        saveTheme(nextTheme);
        syncThemeDOM(nextTheme);
        window.dispatchEvent(new CustomEvent('app:theme-changed', { detail: { theme: nextTheme } }));
        isAnimating = false;
    }
}

/**
 * Register global event listeners for Livewire navigation and theme buttons
 */
export function registerThemeListeners() {
    // 1. Livewire Navigation Guards (Anti-Flicker)
    document.addEventListener('livewire:navigating', () => {
        injectTransitionGuard();
        const currentTheme = getStoredTheme();
        syncThemeDOM(currentTheme);
    });

    document.addEventListener('livewire:navigated', () => {
        const currentTheme = getStoredTheme();
        syncThemeDOM(currentTheme);

        // Allow one paint cycle before lifting the guard
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                removeTransitionGuard();
            });
        });
    });

    // 2. State synchronization on Livewire morph and DOM updates (rAF-batched: once per frame, never per morphed node)
    let morphSyncScheduled = false;
    const scheduleMorphThemeSync = () => {
        if (morphSyncScheduled) return;
        morphSyncScheduled = true;
        requestAnimationFrame(() => {
            morphSyncScheduled = false;
            syncThemeDOM(getStoredTheme());
        });
    };

    if (typeof Livewire !== 'undefined') {
        Livewire.hook('morph.updated', scheduleMorphThemeSync);
    } else {
        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', scheduleMorphThemeSync);
        });
    }

    // 3. Fallback click listener for any theme toggle button not managed by Alpine
    document.addEventListener('click', (e) => {
        const target = e.target;
        if (target && target.closest && target.closest('#switch-toggle, .switch-toggle')) {
            // If the button is wrapped in Alpine themeToggle, Alpine handles it
            if (target.closest('[x-data*="themeToggle"]')) {
                return;
            }
            e.preventDefault();
            toggleTheme(e);
        }
    });

    // 4. System Color Scheme Change Listener
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            const hasManualPref = localStorage.getItem('app_theme') || localStorage.getItem('trezo_theme') || localStorage.getItem('dashlite_theme');
            if (!hasManualPref) {
                const systemTheme = e.matches ? 'dark' : 'light';
                syncThemeDOM(systemTheme);
            }
        });
    }

    // 5. Live Skin Variant Synchronization from Settings
    window.addEventListener('app-skin-updated', (e) => {
        const detail = Array.isArray(e.detail) ? e.detail[0] : e.detail;
        const skin = detail?.skin;
        if (skin && ['blue', 'emerald', 'indigo', 'slate'].includes(skin)) {
            document.documentElement.setAttribute('data-app-skin', skin);
            if (document.body) {
                document.body.setAttribute('data-app-skin', skin);
            }
        }
    });
}

// Aliases for full backward compatibility across templates and scripts
export const toggleThemeWithWave = toggleTheme;
window.toggleThemeWithWave = toggleTheme;
window.toggleTheme = toggleTheme;
window.__APP_THEME_INITIALIZED__ = true;
window.__APP_THEME_MANAGER__ = {
    get: getStoredTheme,
    set: (t) => { saveTheme(t); syncThemeDOM(t); },
    toggle: toggleTheme,
    sync: () => syncThemeDOM(getStoredTheme()),
};

// Register listeners automatically
registerThemeListeners();
