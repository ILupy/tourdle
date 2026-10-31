import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const voice = (name, lang) => ({ name, lang });

class FakeUtterance {
    constructor(text) {
        this.text = text;
    }
}

function installSpeech(voices) {
    const listeners = {};
    const synth = {
        voices,
        spoken: [],
        getVoices: vi.fn(() => synth.voices),
        cancel: vi.fn(),
        speak: vi.fn((utterance) => synth.spoken.push(utterance)),
        addEventListener: vi.fn((type, listener) => { listeners[type] = listener; }),
        fire: (type) => listeners[type]?.(),
    };
    window.speechSynthesis = synth;
    window.SpeechSynthesisUtterance = FakeUtterance;
    globalThis.SpeechSynthesisUtterance = FakeUtterance;

    return synth;
}

beforeEach(() => vi.resetModules());

afterEach(() => {
    delete window.speechSynthesis;
});

describe('pickVoice', () => {
    it('prefers natural voices, then premium, enhanced, Google and known good ones', async () => {
        const { pickVoice } = await import('../../resources/js/speech');

        expect(pickVoice([voice('Daniel', 'en-GB'), voice('Microsoft Sonia Online (Natural)', 'en-GB')]).name).toContain('Natural');
        expect(pickVoice([voice('Daniel', 'en-GB'), voice('Ava (Premium)', 'en-US')]).name).toBe('Ava (Premium)');
        expect(pickVoice([voice('Daniel', 'en-GB'), voice('Serena (Enhanced)', 'en-GB')]).name).toBe('Serena (Enhanced)');
        expect(pickVoice([voice('Daniel', 'en-GB'), voice('Google US English', 'en-US')]).name).toBe('Google US English');
        expect(pickVoice([voice('Rishi', 'en-IN'), voice('Samantha', 'en-US')]).name).toBe('Samantha');
    });

    it('avoids robotic voices, prefers British English and ignores other languages', async () => {
        const { pickVoice } = await import('../../resources/js/speech');

        expect(pickVoice([voice('Fred', 'en-US'), voice('Rishi', 'en-IN')]).name).toBe('Rishi');
        expect(pickVoice([voice('Rishi', 'en-IN'), voice('Tessa', 'en_GB')]).name).toBe('Tessa');
        expect(pickVoice([voice('Rishi', 'en-IN'), voice('Fiona', 'en-US')]).name).toBe('Fiona');
        expect(pickVoice([voice('Yelda', 'tr-TR')])).toBeNull();
        expect(pickVoice([voice('Plain', 'en')]).name).toBe('Plain');
        expect(pickVoice([])).toBeNull();
    });
});

describe('speak', () => {
    it('reads the text with the best voice, a little slower, and reports the end', async () => {
        const synth = installSpeech([voice('Fred', 'en-US'), voice('Daniel', 'en-GB')]);
        const { speak } = await import('../../resources/js/speech');
        const onEnd = vi.fn();

        expect(speak('Here is your key.', { onEnd })).toBe(true);

        const [utterance] = synth.spoken;
        expect(synth.cancel).toHaveBeenCalled();
        expect(utterance.text).toBe('Here is your key.');
        expect(utterance.voice.name).toBe('Daniel');
        expect(utterance.lang).toBe('en-GB');
        expect(utterance.rate).toBe(0.9);

        utterance.onend();
        utterance.onerror();
        expect(onEnd).toHaveBeenCalledTimes(2);
    });

    it('waits for voices that load later and falls back to British English without any', async () => {
        const synth = installSpeech([]);
        const { speak } = await import('../../resources/js/speech');

        speak('Towel');
        expect(synth.spoken[0].voice).toBeNull();
        expect(synth.spoken[0].lang).toBe('en-GB');
        synth.spoken[0].onend();

        synth.voices = [voice('Karen', 'en-AU')];
        synth.fire('voiceschanged');
        speak('Towel');
        expect(synth.spoken[1].voice.name).toBe('Karen');
    });

    it('picks up voices that appear before the voiceschanged event', async () => {
        const synth = installSpeech([]);
        const { speak } = await import('../../resources/js/speech');

        synth.voices = [voice('Moira', 'en-IE')];
        speak('Pillow');

        expect(synth.spoken[0].voice.name).toBe('Moira');
    });

    it('does nothing on devices without speech', async () => {
        const { speak } = await import('../../resources/js/speech');

        expect(speak('Hotel')).toBe(false);
    });
});
