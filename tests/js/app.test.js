import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('../../resources/js/liquid-trail', () => ({ createLiquidTrail: vi.fn() }));
vi.mock('../../resources/js/result-card-image', () => ({ shareResultCard: vi.fn() }));

const fire = (target, event) => {
    target.dispatchEvent(event);

    return event;
};

beforeAll(async () => {
    window.matchMedia = vi.fn(() => ({ matches: false }));
    await import('../../resources/js/app');
    // The browser's own first page load: no slide-in animation for it.
    document.dispatchEvent(new Event('livewire:navigated'));
});

beforeEach(() => {
    vi.useFakeTimers();
    document.body.innerHTML = '';
    document.documentElement.className = '';
    localStorage.clear();
});

afterEach(() => vi.useRealTimers());

describe('globals for the Blade pages', () => {
    it('exposes the helpers the Alpine components call', () => {
        expect(window.tourdleInput.pressKey('HOT', 'E', 5)).toBe('HOTE');
        expect(typeof window.tourdleSpeak).toBe('function');
        expect(typeof window.createLiquidTrail).toBe('function');
        expect(typeof window.shareResultCard).toBe('function');
    });
});

describe('page loader', () => {
    beforeEach(() => {
        document.body.innerHTML = '<div data-page-loader hidden></div><form id="plain"></form><form id="live" wire:submit.prevent="save"></form>';
    });

    const loader = () => document.querySelector('[data-page-loader]');

    it('shows only for page changes that take longer than a moment', () => {
        fire(document, new Event('livewire:navigate'));
        vi.advanceTimersByTime(200);
        expect(loader().hidden).toBe(true);

        vi.advanceTimersByTime(100);
        expect(loader().hidden).toBe(false);

        fire(document, new Event('livewire:navigated'));
        expect(loader().hidden).toBe(true);
    });

    it('hides when the browser shows a page from its history', () => {
        fire(document, new Event('livewire:navigate'));
        vi.advanceTimersByTime(300);
        fire(window, new Event('pageshow'));

        expect(loader().hidden).toBe(true);
    });

    it('shows for classic form posts but not for Livewire forms or cancelled ones', () => {
        fire(document.getElementById('live'), new Event('submit', { bubbles: true }));
        vi.advanceTimersByTime(300);
        expect(loader().hidden).toBe(true);

        const cancelled = new Event('submit', { bubbles: true, cancelable: true });
        cancelled.preventDefault();
        fire(document.getElementById('plain'), cancelled);
        vi.advanceTimersByTime(300);
        expect(loader().hidden).toBe(true);

        fire(document.getElementById('plain'), new Event('submit', { bubbles: true }));
        vi.advanceTimersByTime(300);
        expect(loader().hidden).toBe(false);
    });

    it('does nothing on pages without a loader', () => {
        document.body.innerHTML = '';
        fire(document, new Event('livewire:navigate'));
        vi.advanceTimersByTime(300);

        expect(() => fire(document, new Event('livewire:navigated'))).not.toThrow();
    });
});

describe('image protection', () => {
    it('blocks the context menu and dragging on pictures only', () => {
        document.body.innerHTML = '<img id="art"><svg id="icon"></svg><p id="text">Hi</p>';

        for (const type of ['contextmenu', 'dragstart']) {
            expect(fire(document.getElementById('art'), new Event(type, { bubbles: true, cancelable: true })).defaultPrevented).toBe(true);
            expect(fire(document.getElementById('icon'), new Event(type, { bubbles: true, cancelable: true })).defaultPrevented).toBe(true);
            expect(fire(document.getElementById('text'), new Event(type, { bubbles: true, cancelable: true })).defaultPrevented).toBe(false);
        }

        expect(fire(document, new Event('contextmenu', { cancelable: true })).defaultPrevented).toBe(false);
    });
});

describe('install offer', () => {
    it('keeps the browser offer for the help page button', () => {
        const listener = vi.fn();
        window.addEventListener('tourdle-installable', listener);

        const offer = fire(window, new Event('beforeinstallprompt', { cancelable: true }));

        expect(offer.defaultPrevented).toBe(true);
        expect(window.tourdleInstallPrompt).toBe(offer);
        expect(listener).toHaveBeenCalledOnce();
    });
});

describe('colour blind mode', () => {
    it('switches on and off, survives page changes and changes the shared squares', () => {
        window.tourdleSetColorblind(true);
        expect(document.documentElement.classList.contains('colorblind')).toBe(true);
        expect(localStorage.getItem('tourdle.colorblind')).toBe('1');
        expect(window.tourdleShareText('🟩🟨⬜')).toBe('🟧🟦⬜');

        document.documentElement.className = '';
        fire(document, new Event('livewire:navigated'));
        expect(document.documentElement.classList.contains('colorblind')).toBe(true);

        window.tourdleSetColorblind(false);
        expect(document.documentElement.classList.contains('colorblind')).toBe(false);
        expect(window.tourdleShareText('🟩🟨⬜')).toBe('🟩🟨⬜');
    });

    it('still works for this page when the browser blocks storage', () => {
        const getItem = vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => { throw new Error('blocked'); });
        const setItem = vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => { throw new Error('blocked'); });

        window.tourdleSetColorblind(true);
        expect(document.documentElement.classList.contains('colorblind')).toBe(true);
        expect(() => fire(document, new Event('livewire:navigated'))).not.toThrow();

        getItem.mockRestore();
        setItem.mockRestore();
    });
});

describe('page change animation', () => {
    it('slides the new page in after a page change, not on the first load', () => {
        document.body.innerHTML = '<main data-page-content></main>';
        const content = document.querySelector('[data-page-content]');

        fire(document, new Event('livewire:navigated'));
        expect(content.classList.contains('page-enter')).toBe(true);

        fire(content, new Event('animationend'));
        expect(content.classList.contains('page-enter')).toBe(false);
    });

    it('skips the animation for reduced motion and pages without content', () => {
        document.body.innerHTML = '<main data-page-content></main>';
        window.matchMedia = vi.fn(() => ({ matches: true }));

        fire(document, new Event('livewire:navigated'));
        expect(document.querySelector('[data-page-content]').classList.contains('page-enter')).toBe(false);

        window.matchMedia = vi.fn(() => ({ matches: false }));
        document.body.innerHTML = '';
        expect(() => fire(document, new Event('livewire:navigated'))).not.toThrow();
    });
});
