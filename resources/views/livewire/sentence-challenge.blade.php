<div class="w-full max-w-md">
    @if ($sentence)
        <div
            class="mt-6 overflow-hidden rounded-[2rem] bg-white text-zinc-800 shadow-xl shadow-emerald-900/10 ring-1 ring-zinc-200 dark:bg-zinc-900 dark:text-zinc-100 dark:shadow-black/30 dark:ring-zinc-800"
            x-data="{
                showHint: false,
                speak(text) {
                    if (! ('speechSynthesis' in window)) return;
                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = 'en-GB';
                    utterance.rate = 0.85;
                    window.speechSynthesis.cancel();
                    window.speechSynthesis.speak(utterance);
                },
            }"
        >
            {{-- Başlık --}}
            <div class="relative overflow-hidden bg-gradient-to-r from-emerald-500 to-teal-500 px-6 py-4 text-white dark:from-emerald-700 dark:to-teal-700">
                <div class="pointer-events-none absolute -right-6 -top-10 size-28 rounded-full bg-white/15"></div>
                <div class="relative flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 text-lg font-black tracking-tight"><x-tourdle.pixel-icon name="speech" :inline="false" /> Fill in the blank</div>
                        <div class="text-xs text-emerald-50">Cümle Tamamlama · Öğrendiğin bir kelimeyi hatırla</div>
                    </div>
                    <span class="shrink-0 rounded-full bg-white/20 px-3 py-1 text-xs font-bold ring-1 ring-white/40">+{{ \App\Models\GameLog::SENTENCE_BONUS_SHELLS }} Shells</span>
                </div>
            </div>

            <div class="px-6 pb-6 pt-5">
                {{-- Cümle --}}
                <div class="rounded-2xl bg-emerald-50/60 px-4 py-5 text-center dark:bg-emerald-950/40">
                    <p class="text-xl leading-loose text-zinc-800 dark:text-zinc-100">
                        {{ $sentenceBefore }}<span @class([
                            'mx-1 inline-block rounded-lg px-2 align-baseline font-bold transition',
                            'min-w-24 border-b-4 border-dashed border-emerald-400 bg-white text-transparent dark:bg-zinc-800' => ! $solution,
                            'bg-emerald-500 text-white' => $solution && $answeredCorrectly,
                            'bg-amber-400 text-white' => $solution && ! $answeredCorrectly,
                        ])>{{ $solution ? $solution['match'] : '?' }}</span>{{ $sentenceAfter }}
                    </p>
                </div>

                {{-- İpucu --}}
                @if ($hint && ! $solution)
                    <div class="mt-3 text-center">
                        <button type="button" x-show="! showHint" x-on:click="showHint = true" class="text-sm font-semibold text-emerald-600 hover:underline dark:text-emerald-400"><x-tourdle.pixel-icon name="bulb" /> İpucu göster</button>
                        <p x-show="showHint" x-cloak x-transition class="text-sm text-zinc-500 dark:text-zinc-400"><x-tourdle.pixel-icon name="bulb" /> {{ $hint }}</p>
                    </div>
                @endif

                {{-- Şıklar --}}
                <div class="mt-5 grid grid-cols-2 gap-3">
                    @foreach ($options as $option)
                        @php
                            $isAnswer = $solution && $option === $solution['word'];
                            $isWrongChoice = $answeredCorrectly === false && $option === $chosenOption;
                            $isMuted = $solution && ! $isAnswer && ! $isWrongChoice;
                        @endphp
                        <button
                            type="button"
                            wire:key="option-{{ $option }}"
                            wire:click="answer(@js($option))"
                            wire:loading.attr="disabled"
                            @disabled($solution)
                            @class([
                                'group flex items-center gap-3 rounded-2xl border-2 px-3 py-3 text-left text-zinc-800 transition dark:text-zinc-100',
                                'border-zinc-200 bg-white hover:-translate-y-0.5 hover:border-emerald-400 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-800 dark:hover:border-emerald-500' => ! $solution,
                                'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/60' => $isAnswer,
                                'border-red-300 bg-red-50 dark:border-red-800 dark:bg-red-950/50' => $isWrongChoice,
                                'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/60' => $isMuted,
                            ])
                        >
                            <span @class([
                                'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-black',
                                'bg-zinc-100 text-zinc-500 group-hover:bg-emerald-500 group-hover:text-white dark:bg-zinc-700 dark:text-zinc-300' => ! $solution,
                                'bg-emerald-500 text-white' => $isAnswer,
                                'bg-red-400 text-white' => $isWrongChoice,
                                'bg-zinc-200 text-zinc-500 dark:bg-zinc-700 dark:text-zinc-300' => $isMuted,
                            ])>@if ($isAnswer)<x-tourdle.pixel-icon name="check" :inline="false" />@elseif ($isWrongChoice)<x-tourdle.pixel-icon name="cross" :inline="false" />@else{{ chr(65 + $loop->index) }}@endif</span>
                            <span @class([
                                'min-w-0 truncate text-sm font-bold tracking-wide',
                                'text-zinc-800 dark:text-zinc-100' => ! $solution || $isAnswer,
                                'text-red-600 line-through dark:text-red-400' => $isWrongChoice,
                                'text-zinc-500 dark:text-zinc-300' => $isMuted,
                            ])>{{ $option }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- Sonuç --}}
                @if ($solution)
                    <div @class([
                        'mt-5 flex items-start gap-3 rounded-2xl p-4',
                        'bg-emerald-50 text-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-100' => $answeredCorrectly,
                        'bg-amber-50 text-amber-900 dark:bg-amber-950/50 dark:text-amber-100' => ! $answeredCorrectly,
                    ])>
                        <x-tourdle.pixel-icon :name="$answeredCorrectly ? 'party' : 'heart'" :inline="false" />
                        <div class="min-w-0 flex-1">
                            <div class="font-bold">
                                {{ $answeredCorrectly ? 'Harika! +'.\App\Models\GameLog::SENTENCE_BONUS_SHELLS.' Shells kazandın' : 'Olsun, bu kelime defterine "tekrar et" olarak eklendi.' }}
                            </div>
                            <div class="mt-1 text-sm">
                                <span class="font-semibold">{{ $solution['word'] }}</span>
                                @if ($solution['translation'])
                                    = {{ $solution['translation'] }}
                                @endif
                            </div>
                        </div>
                        <button type="button" x-on:click="speak(@js($solution['example']))" class="shrink-0 rounded-full bg-white px-3 py-1.5 text-xs font-semibold shadow-sm ring-1 ring-black/5 hover:ring-black/20 dark:bg-zinc-800 dark:text-zinc-100 dark:ring-white/10 dark:hover:ring-white/30"><x-tourdle.pixel-icon name="speaker" /> Dinle</button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
