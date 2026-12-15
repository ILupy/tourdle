<?php

namespace App\Models;

use App\Enums\ActivityEvent;
use App\Enums\Character;
use App\Enums\Department;
use App\Enums\LeaderboardPeriod;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $student_no
 * @property string $name_surname
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property Department|null $department
 * @property int $total_shells
 * @property int $total_points
 * @property Character $selected_character
 * @property bool $is_teacher
 * @property bool $is_admin
 * @property bool $is_demo
 * @property bool $is_showcase
 * @property-read int|null $ranking_points Only with the withRankingPoints scope.
 * @property bool $admin_on_leaderboard
 * @property Carbon|null $disabled_at
 * @property Carbon|null $last_login_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = [
        'student_no',
        'name_surname',
        'password',
        'department',
        'total_shells',
        'total_points',
        'selected_character',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_teacher' => false,
        'is_admin' => false,
        'admin_on_leaderboard' => false,
        'is_demo' => false,
        'is_showcase' => false,
        'total_shells' => 0,
        'total_points' => 0,
        'selected_character' => 'tordi',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'department' => Department::class,
            'total_shells' => 'integer',
            'total_points' => 'integer',
            'selected_character' => Character::class,
            'is_teacher' => 'boolean',
            'is_admin' => 'boolean',
            'admin_on_leaderboard' => 'boolean',
            'is_demo' => 'boolean',
            'is_showcase' => 'boolean',
            'disabled_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function initials(): string
    {
        return Str::of($this->name_surname)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    /**
     * Scope a query to the players taking part in rankings: no teachers, no
     * demo (showcase) accounts, no disabled accounts (e.g. stopped demo
     * players), and admins only when they chose to show up on the leaderboard.
     *
     * @param  Builder<User>  $query
     */
    public function scopeStudents(Builder $query): void
    {
        $query->where('is_teacher', false)
            ->where('is_showcase', false)
            ->whereNull('disabled_at')
            ->where(fn (Builder $query) => $query->where('is_admin', false)->orWhere('admin_on_leaderboard', true));
    }

    /**
     * Add the points earned in the period as ranking_points: the total points
     * for all time, otherwise what the games (with the sentence bonus) and
     * the golden gift boxes of those days brought.
     *
     * @param  Builder<User>  $query
     */
    public function scopeWithRankingPoints(Builder $query, LeaderboardPeriod $period): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select($query->qualifyColumn('*'));
        }

        $range = $period->range();

        if ($range === null) {
            $query->addSelect($query->qualifyColumn('total_points').' as ranking_points');

            return;
        }

        // "Before the next day" also catches dates stored with a time (00:00:00).
        [$from, $until] = [$range[0]->toDateString(), $range[1]->addDay()->toDateString()];

        $gamePoints = GameLog::query()
            ->selectRaw('COALESCE(SUM(shells_earned + CASE WHEN sentence_correct = 1 THEN ? ELSE 0 END), 0)', [GameLog::SENTENCE_BONUS_SHELLS])
            ->whereColumn('game_logs.user_id', 'users.id')
            ->where('game_date', '>=', $from)
            ->where('game_date', '<', $until);

        $giftBoxPoints = GiftBox::query()
            ->selectRaw('COALESCE(SUM(shells), 0)')
            ->whereColumn('gift_boxes.user_id', 'users.id')
            ->where('is_golden', true)
            ->where('opened_on', '>=', $from)
            ->where('opened_on', '<', $until);

        $query->selectRaw(
            '(('.$gamePoints->toSql().') + ('.$giftBoxPoints->toSql().')) as ranking_points',
            [...$gamePoints->getBindings(), ...$giftBoxPoints->getBindings()],
        );
    }

    /**
     * Determine if the user appears in the rankings.
     */
    public function isRanked(): bool
    {
        return ! $this->is_teacher && ! $this->is_showcase && ! $this->isDisabled() && (! $this->is_admin || $this->admin_on_leaderboard);
    }

    /**
     * Scope a query to the simulated demo players.
     *
     * @param  Builder<User>  $query
     */
    public function scopeDemo(Builder $query): void
    {
        $query->where('is_demo', true);
    }

    /**
     * Determine if the account is switched off (cannot log in, does not play, hidden from rankings).
     */
    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    /**
     * Determine if the user may log in: demo players and disabled accounts never can.
     */
    public function canLogIn(): bool
    {
        return ! $this->is_demo && ! $this->isDisabled();
    }

    /**
     * Give (or take back) a role and write it down in the log.
     * Nothing is written when the user already is (or is not) in the role.
     *
     * @param  User|null  $changedBy  Null when the change comes from the command line.
     */
    public function changeRole(Role $role, bool $granted, ?User $changedBy = null): bool
    {
        if ((bool) $this->{$role->column()} === $granted) {
            return false;
        }

        $this->forceFill([$role->column() => $granted])->save();

        ActivityLog::record(
            $granted ? ActivityEvent::RoleGranted : ActivityEvent::RoleRevoked,
            ($granted ? "{$this->name_surname} ({$this->student_no}) kişisine {$role->label()} rolü verildi." : "{$this->name_surname} ({$this->student_no}) kişisinden {$role->label()} rolü geri alındı."),
            $this,
            ['role' => $role->value],
            $changedBy,
        );

        return true;
    }

    /**
     * Add earned shells to the wallet and the same amount of ranking points.
     */
    public function earnShells(int $amount): void
    {
        if ($amount <= 0) {
            return;
        }

        static::whereKey($this->getKey())->incrementEach(['total_shells' => $amount, 'total_points' => $amount]);

        $this->forceFill([
            'total_shells' => $this->total_shells + $amount,
            'total_points' => $this->total_points + $amount,
        ])->syncOriginalAttributes(['total_shells', 'total_points']);
    }

    /**
     * Take earned shells and points back (when a game is reset). Shells that
     * were already spent cannot be taken back, so nothing goes below zero.
     */
    public function takeBackShells(int $amount): void
    {
        $this->refresh();

        $this->forceFill([
            'total_shells' => max($this->total_shells - $amount, 0),
            'total_points' => max($this->total_points - $amount, 0),
        ])->save();
    }

    /**
     * Get the character the user wears (Tordi when nothing was chosen).
     */
    public function character(): Character
    {
        return $this->selected_character ?? Character::Tordi;
    }

    /**
     * Determine if the user may wear the character (Tordi is free).
     */
    public function owns(Character $character): bool
    {
        return $character->price() === 0
            || $this->characterPurchases()->where('character', $character->value)->exists();
    }

    /**
     * @return HasMany<GiftBox, $this>
     */
    public function giftBoxes(): HasMany
    {
        return $this->hasMany(GiftBox::class);
    }

    /**
     * @return HasMany<CharacterPurchase, $this>
     */
    public function characterPurchases(): HasMany
    {
        return $this->hasMany(CharacterPurchase::class);
    }

    /**
     * @return HasMany<LoginActivity, $this>
     */
    public function loginActivities(): HasMany
    {
        return $this->hasMany(LoginActivity::class);
    }

    /**
     * @return HasMany<PasswordResetCode, $this>
     */
    public function passwordResetCodes(): HasMany
    {
        return $this->hasMany(PasswordResetCode::class);
    }

    /**
     * @return HasMany<GameLog, $this>
     */
    public function gameLogs(): HasMany
    {
        return $this->hasMany(GameLog::class);
    }
}
