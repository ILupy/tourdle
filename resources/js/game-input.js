/**
 * Letter input of the game board, shared by the on-screen keyboard, a real
 * keyboard and the phone's own keyboard. Only English letters A-Z count; a
 * Turkish keyboard's ı/İ mean I. Checking the guess stays on the server.
 */

/** @param {string|null|undefined} value */
export const lettersOf = (value) => Array.from((value || '').replace(/[ıİ]/g, 'I').toUpperCase());

/**
 * What the phone keyboard typed, cleaned to at most maxLength letters A-Z.
 *
 * @param {string} value
 * @param {number} maxLength
 */
export const cleanTyped = (value, maxLength) => lettersOf(value).filter((letter) => /^[A-Z]$/.test(letter)).slice(0, maxLength).join('');

/**
 * The guess after pressing a key: BACK removes the last letter, a letter is
 * added while there is room.
 *
 * @param {string} guess
 * @param {string} key
 * @param {number} maxLength
 */
export const pressKey = (guess, key, maxLength) => {
    const letters = lettersOf(guess);

    if (key === 'BACK') {
        letters.pop();
    } else if (letters.length < maxLength) {
        letters.push(key);
    }

    return letters.join('');
};

/**
 * The game key of a keyboard event ('ENTER', 'BACK' or a letter A-Z), or
 * null when the event is not for the game (shortcuts, typing in a form).
 *
 * @param {KeyboardEvent} event
 */
export const gameKeyOf = (event) => {
    if (event.ctrlKey || event.metaKey || event.altKey) return null;
    if (event.target?.closest?.('input, textarea, select, [contenteditable], [data-flux-modal]')) return null;

    if (event.key === 'Enter') return 'ENTER';
    if (event.key === 'Backspace') return 'BACK';

    const key = lettersOf(event.key).join('');

    return /^[A-Z]$/.test(key) ? key : null;
};
