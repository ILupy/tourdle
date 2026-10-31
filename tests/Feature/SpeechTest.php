<?php

use Illuminate\Support\Facades\Process;

function pickVoiceFrom(array $voices): ?string
{
    $script = "import { pickVoice } from './resources/js/speech.js';"
        .'console.log(pickVoice('.json_encode($voices).')?.name ?? "none");';

    return trim(Process::path(base_path())->run(['node', '--input-type=module', '-e', $script])->throw()->output());
}

it('prefers natural sounding english voices over robotic ones', function () {
    expect(pickVoiceFrom([
        ['name' => 'Fred', 'lang' => 'en-US'],
        ['name' => 'Yelda', 'lang' => 'tr-TR'],
        ['name' => 'Daniel', 'lang' => 'en-GB'],
        ['name' => 'Microsoft Sonia Online (Natural) - English (United Kingdom)', 'lang' => 'en-GB'],
    ]))->toBe('Microsoft Sonia Online (Natural) - English (United Kingdom)')
        ->and(pickVoiceFrom([
            ['name' => 'Albert', 'lang' => 'en-US'],
            ['name' => 'Google UK English Female', 'lang' => 'en-GB'],
        ]))->toBe('Google UK English Female')
        ->and(pickVoiceFrom([['name' => 'Yelda', 'lang' => 'tr-TR']]))->toBe('none');
});

it('reads words and sentences aloud through the shared voice helper', function (string $view) {
    expect(file_get_contents(resource_path("views/livewire/{$view}.blade.php")))
        ->toContain('window.tourdleSpeak(')
        ->not->toContain('new SpeechSynthesisUtterance');
})->with(['tourdle-game', 'word-book', 'sentence-challenge']);
