import { createLiquidTrail } from './liquid-trail';
import { shareResultCard } from './result-card-image';
import { speak } from './speech';
import { cleanTyped, gameKeyOf, lettersOf, pressKey } from './game-input';

window.createLiquidTrail = createLiquidTrail;
window.shareResultCard = shareResultCard;
window.tourdleSpeak = speak;
window.tourdleInput = { cleanTyped, gameKeyOf, lettersOf, pressKey };

/**
 * Full screen loader for page changes that take a moment (wire:navigate and
 * classic form posts). Quick navigations never show it thanks to the delay.
 */
const PAGE_LOADER_DELAY = 250;
let pageLoaderTimer = null;

const pageLoader = () => document.querySelector('[data-page-loader]');

const showPageLoader = () => {
    clearTimeout(pageLoaderTimer);
    pageLoaderTimer = setTimeout(() => pageLoader()?.removeAttribute('hidden'), PAGE_LOADER_DELAY);
};

const hidePageLoader = () => {
    clearTimeout(pageLoaderTimer);
    pageLoader()?.setAttribute('hidden', '');
};

document.addEventListener('livewire:navigate', showPageLoader);
document.addEventListener('livewire:navigated', hidePageLoader);
window.addEventListener('pageshow', hidePageLoader);

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (event.defaultPrevented || form.hasAttribute('wire:submit') || [...form.attributes].some((attribute) => attribute.name.startsWith('wire:submit'))) {
        return;
    }

    showPageLoader();
});

/**
 * Images can't be dragged out or saved from the right-click menu. This only
 * discourages copying: anything shown on screen can still be screenshotted.
 */
const isProtectedImage = (target) => target instanceof Element && target.closest('img, svg, picture');

['contextmenu', 'dragstart'].forEach((type) => {
    document.addEventListener(type, (event) => {
        if (isProtectedImage(event.target)) {
            event.preventDefault();
        }
    });
});

/**
 * Android/Chrome offers to install the site as an app; keep the offer so the
 * help page can show its own "Ana ekrana ekle" button.
 */
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    window.tourdleInstallPrompt = event;
    window.dispatchEvent(new CustomEvent('tourdle-installable'));
});

/**
 * Colour blind mode lives on the device (Settings → Appearance). Page swaps
 * from wire:navigate keep it on the <html> element.
 */
const COLORBLIND_KEY = 'tourdle.colorblind';

const applyColorblind = () => {
    try {
        document.documentElement.classList.toggle('colorblind', localStorage.getItem(COLORBLIND_KEY) === '1');
    } catch (error) {
        // Private mode without storage: keep the normal colours.
    }
};

window.tourdleSetColorblind = (enabled) => {
    try {
        localStorage.setItem(COLORBLIND_KEY, enabled ? '1' : '0');
    } catch (error) {
        // Still switch for this page.
    }

    document.documentElement.classList.toggle('colorblind', enabled);
};

document.addEventListener('livewire:navigated', applyColorblind);

/** The shared squares follow colour blind mode too: orange and blue. */
window.tourdleShareText = (text) => document.documentElement.classList.contains('colorblind')
    ? text.replaceAll('🟩', '🟧').replaceAll('🟨', '🟦')
    : text;

/**
 * Page changes (wire:navigate) slide the new page in softly instead of
 * swapping it at once; the menus stay still. The first load doesn't animate.
 */
let firstPageLoad = true;

document.addEventListener('livewire:navigated', () => {
    if (firstPageLoad) {
        firstPageLoad = false;

        return;
    }

    const content = document.querySelector('[data-page-content]');

    if (! content || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    content.classList.remove('page-enter');
    void content.offsetWidth;
    content.classList.add('page-enter');
    content.addEventListener('animationend', () => content.classList.remove('page-enter'), { once: true });
});
