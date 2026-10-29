<?php

namespace App\Enums;

enum LetterStatus: string
{
    case Correct = 'correct';
    case Present = 'present';
    case Absent = 'absent';

    /**
     * Get the priority used when merging statuses for the on-screen keyboard.
     */
    public function priority(): int
    {
        return match ($this) {
            self::Correct => 3,
            self::Present => 2,
            self::Absent => 1,
        };
    }
}
