<?php

namespace App\Enums;

/**
 * Everything the general log records, with the group it is filed under
 * and how much it matters for the daily flow of the game.
 */
enum ActivityEvent: string
{
    case WordCreated = 'word_created';
    case WordUpdated = 'word_updated';
    case WordDeleted = 'word_deleted';
    case WordsReordered = 'words_reordered';
    case NoWordToday = 'no_word_today';
    case SentenceCreated = 'sentence_created';
    case SentenceUpdated = 'sentence_updated';
    case SentenceDeleted = 'sentence_deleted';
    case AccountRegistered = 'account_registered';
    case TeacherAccountCreated = 'teacher_account_created';
    case PasswordCodeIssued = 'password_code_issued';
    case PasswordResetWithCode = 'password_reset_with_code';
    case RoleGranted = 'role_granted';
    case RoleRevoked = 'role_revoked';
    case DemoPlayersChanged = 'demo_players_changed';
    case TodayGameReset = 'today_game_reset';
    case TodayWordSwapped = 'today_word_swapped';
    case TestToolUsed = 'test_tool_used';

    /**
     * The group the event is filed under (and filtered by).
     */
    public function category(): string
    {
        return match ($this) {
            self::WordCreated, self::WordUpdated, self::WordDeleted, self::WordsReordered, self::NoWordToday => 'words',
            self::SentenceCreated, self::SentenceUpdated, self::SentenceDeleted => 'sentences',
            self::AccountRegistered, self::TeacherAccountCreated, self::PasswordCodeIssued, self::PasswordResetWithCode => 'accounts',
            self::RoleGranted, self::RoleRevoked => 'roles',
            self::DemoPlayersChanged, self::TodayGameReset, self::TodayWordSwapped, self::TestToolUsed => 'system',
        };
    }

    /**
     * How much the event matters: info, warning (worth a look) or danger
     * (may upset the game of the day or the rankings).
     */
    public function severity(): string
    {
        return match ($this) {
            self::NoWordToday, self::TodayWordSwapped, self::TodayGameReset => 'danger',
            self::WordDeleted, self::WordsReordered, self::RoleGranted, self::RoleRevoked, self::DemoPlayersChanged, self::TestToolUsed => 'warning',
            default => 'info',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::WordCreated => 'Kelime eklendi',
            self::WordUpdated => 'Kelime düzenlendi',
            self::WordDeleted => 'Kelime silindi',
            self::WordsReordered => 'Kelime sırası değişti',
            self::NoWordToday => 'Bugün için kelime yok',
            self::SentenceCreated => 'Cümle eklendi',
            self::SentenceUpdated => 'Cümle düzenlendi',
            self::SentenceDeleted => 'Cümle silindi',
            self::AccountRegistered => 'Yeni hesap',
            self::TeacherAccountCreated => 'Öğretmen hesabı açıldı',
            self::PasswordCodeIssued => 'Şifre kodu verildi',
            self::PasswordResetWithCode => 'Şifre yenilendi',
            self::RoleGranted => 'Rol verildi',
            self::RoleRevoked => 'Rol geri alındı',
            self::DemoPlayersChanged => 'Demo oyuncular',
            self::TodayGameReset => 'Oyun sıfırlandı',
            self::TodayWordSwapped => 'Günün kelimesi değişti',
            self::TestToolUsed => 'Test aracı',
        };
    }

    /**
     * The groups with their labels, in the order of the filter.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'words' => 'Kelimeler',
            'sentences' => 'Cümleler',
            'accounts' => 'Hesaplar',
            'roles' => 'Roller',
            'system' => 'Sistem ve test',
        ];
    }

    /**
     * @return list<self>
     */
    public static function inCategory(string $category): array
    {
        return array_values(array_filter(self::cases(), fn (self $event): bool => $event->category() === $category));
    }

    /**
     * @return list<self>
     */
    public static function withSeverity(string ...$severities): array
    {
        return array_values(array_filter(self::cases(), fn (self $event): bool => in_array($event->severity(), $severities, true)));
    }
}
