import { expect, it, vi } from 'vitest';

vi.mock('../../resources/js/liquid-trail', () => ({ createLiquidTrail: vi.fn() }));
vi.mock('../../resources/js/result-card-image', () => ({ shareResultCard: vi.fn() }));

it('does not slide the page in on the very first load, only after page changes', async () => {
    window.matchMedia = vi.fn(() => ({ matches: false }));
    document.body.innerHTML = '<main data-page-content></main>';
    const content = document.querySelector('[data-page-content]');
    await import('../../resources/js/app');

    document.dispatchEvent(new Event('livewire:navigated'));
    expect(content.classList.contains('page-enter')).toBe(false);

    document.dispatchEvent(new Event('livewire:navigated'));
    expect(content.classList.contains('page-enter')).toBe(true);
});
