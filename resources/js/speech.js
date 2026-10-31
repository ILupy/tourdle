/**
 * Reads English text aloud with the most natural voice the device has.
 * Browsers ship many voices: neural/"Natural" (Edge, Windows), "Premium" and
 * "Enhanced" (Apple), Google's voices (Chrome) sound smooth, while the old
 * robotic and novelty voices are avoided.
 */
const GOOD_VOICE_NAMES = /Samantha|Daniel|Serena|Karen|Moira|Ava|Allison|Susan|Kate|Oliver|Sonia|Libby|Ryan|Aria|Jenny|Guy|Emma|Brian/i;
const ROBOTIC_VOICE_NAMES = /compact|eloquence|espeak|Albert|Bad News|Bahh|Bells|Boing|Bubbles|Cellos|Wobble|Zarvox|Whisper|Trinoids|Organ|Jester|Superstar|Fred|Junior|Ralph|Kathy|Grandma|Grandpa|Rocko|Shelley|Flo|Reed|Sandy|Hysterical|Deranged/i;

let bestVoice = null;

const scoreVoice = (voice) => {
    let score = 0;

    if (/natural|neural|online/i.test(voice.name)) score += 100;
    if (/premium/i.test(voice.name)) score += 90;
    if (/enhanced/i.test(voice.name)) score += 80;
    if (/^Google/i.test(voice.name)) score += 70;
    if (GOOD_VOICE_NAMES.test(voice.name)) score += 40;
    if (ROBOTIC_VOICE_NAMES.test(voice.name)) score -= 200;
    if (/^en[-_]GB/i.test(voice.lang)) score += 15;
    if (/^en[-_]US/i.test(voice.lang)) score += 10;

    return score;
};

export const pickVoice = (voices) => voices
    .filter((voice) => /^en([-_]|$)/i.test(voice.lang))
    .sort((a, b) => scoreVoice(b) - scoreVoice(a))[0] ?? null;

const loadVoice = () => {
    bestVoice = pickVoice(window.speechSynthesis.getVoices());
};

if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
    loadVoice();
    window.speechSynthesis.addEventListener?.('voiceschanged', loadVoice);
}

/**
 * @param {string} text
 * @param {{ onEnd?: () => void }} options
 * @returns {boolean} Whether the device can speak at all.
 */
export const speak = (text, { onEnd } = {}) => {
    if (! ('speechSynthesis' in window)) {
        return false;
    }

    if (! bestVoice) {
        loadVoice();
    }

    const utterance = new SpeechSynthesisUtterance(text);
    utterance.voice = bestVoice;
    utterance.lang = bestVoice?.lang ?? 'en-GB';
    // Natural voices are already clear; a touch slower helps learners follow.
    utterance.rate = 0.9;
    utterance.onend = () => onEnd?.();
    utterance.onerror = () => onEnd?.();

    window.speechSynthesis.cancel();
    window.speechSynthesis.speak(utterance);

    return true;
};
