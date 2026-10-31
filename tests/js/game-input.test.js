import { describe, expect, it } from 'vitest';
import { cleanTyped, gameKeyOf, lettersOf, pressKey } from '../../resources/js/game-input';

const keyEvent = (key, extra = {}) => ({ key, target: document.body, ...extra });

describe('lettersOf', () => {
    it('splits a guess into capital letters, reading a Turkish ı and İ as I', () => {
        expect(lettersOf('hotel')).toEqual(['H', 'O', 'T', 'E', 'L']);
        expect(lettersOf('pızza')).toEqual(['P', 'I', 'Z', 'Z', 'A']);
        expect(lettersOf('İNN')).toEqual(['I', 'N', 'N']);
    });

    it('treats an empty or missing guess as no letters', () => {
        expect(lettersOf('')).toEqual([]);
        expect(lettersOf(null)).toEqual([]);
        expect(lettersOf(undefined)).toEqual([]);
    });
});

describe('cleanTyped', () => {
    it('keeps only English letters, at most the word length', () => {
        expect(cleanTyped('to wel!', 5)).toBe('TOWEL');
        expect(cleanTyped('balcony', 5)).toBe('BALCO');
        expect(cleanTyped('çorba', 5)).toBe('ORBA');
        expect(cleanTyped('şğüöç', 5)).toBe('');
        expect(cleanTyped('kılıç', 5)).toBe('KILI');
        expect(cleanTyped('', 5)).toBe('');
    });

    it('keeps double letters', () => {
        expect(cleanTyped('coffee', 6)).toBe('COFFEE');
    });
});

describe('pressKey', () => {
    it('adds letters while there is room', () => {
        expect(pressKey('', 'H', 5)).toBe('H');
        expect(pressKey('HOTE', 'L', 5)).toBe('HOTEL');
        expect(pressKey('HOTEL', 'S', 5)).toBe('HOTEL');
    });

    it('removes the last letter with BACK, also from an empty guess', () => {
        expect(pressKey('HOTEL', 'BACK', 5)).toBe('HOTE');
        expect(pressKey('', 'BACK', 5)).toBe('');
    });
});

describe('gameKeyOf', () => {
    it('maps Enter, Backspace and letters to game keys', () => {
        expect(gameKeyOf(keyEvent('Enter'))).toBe('ENTER');
        expect(gameKeyOf(keyEvent('Backspace'))).toBe('BACK');
        expect(gameKeyOf(keyEvent('a'))).toBe('A');
        expect(gameKeyOf(keyEvent('ı'))).toBe('I');
        expect(gameKeyOf(keyEvent('İ'))).toBe('I');
    });

    it('ignores other keys, Turkish letters and shortcuts', () => {
        expect(gameKeyOf(keyEvent('ş'))).toBeNull();
        expect(gameKeyOf(keyEvent('1'))).toBeNull();
        expect(gameKeyOf(keyEvent('Shift'))).toBeNull();
        expect(gameKeyOf(keyEvent('r', { ctrlKey: true }))).toBeNull();
        expect(gameKeyOf(keyEvent('r', { metaKey: true }))).toBeNull();
        expect(gameKeyOf(keyEvent('r', { altKey: true }))).toBeNull();
    });

    it('leaves typing in forms and dialogs alone', () => {
        document.body.innerHTML = '<input id="field"><div data-flux-modal><button id="inside"></button></div>';

        expect(gameKeyOf(keyEvent('a', { target: document.getElementById('field') }))).toBeNull();
        expect(gameKeyOf(keyEvent('Enter', { target: document.getElementById('inside') }))).toBeNull();
        expect(gameKeyOf(keyEvent('a', { target: null }))).toBe('A');
    });
});
