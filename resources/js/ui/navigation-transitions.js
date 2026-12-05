// resources/js/ui/navigation-transitions.js
/**
 * Livewire Navigation Transitions Guard (Anti-Flicker)
 *
 * Freezes CSS transitions during Livewire page swaps (wire:navigate)
 * to prevent jarring color interpolation / white flashes before DOM settles.
 */

let swapStyle = null;
let releaseFrame = null;

export function clearSwapStyle() {
    if (releaseFrame !== null) {
        cancelAnimationFrame(releaseFrame);
        releaseFrame = null;
    }
    if (swapStyle) {
        swapStyle.remove();
        swapStyle = null;
    }
}

export function applyTransitionGuard() {
    clearSwapStyle();
    swapStyle = document.createElement('style');
    swapStyle.setAttribute('data-navigation-transitions', '');
    swapStyle.textContent = `
        *, *::before, *::after {
            transition-duration: 0s !important;
            transition-delay: 0s !important;
        }
    `;
    (document.head || document.documentElement).appendChild(swapStyle);
    // Safety auto-dismiss: ensure it never remains stuck if a navigation fails or is aborted
    setTimeout(clearSwapStyle, 1000);
}

// Saat navigasi Livewire dimulai, bekukan transisi CSS sementara
document.addEventListener('livewire:navigating', applyTransitionGuard);

// Setelah halaman mendarat (navigated), pulihkan transisi setelah 2 requestAnimationFrame
document.addEventListener('livewire:navigated', () => {
    if (!swapStyle) return;
    if (releaseFrame !== null) cancelAnimationFrame(releaseFrame);
    releaseFrame = requestAnimationFrame(() => {
        releaseFrame = requestAnimationFrame(clearSwapStyle);
    });
});

window.addEventListener('pagehide', clearSwapStyle);

