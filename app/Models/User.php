<?php

namespace App\Models;

use App\Enums\Character;
use App\Enums\Department;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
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
     * disabled accounts (e.g. stopped demo players), and admins only when they
     * chose to show up on the leaderboard.
     *
     * @param  Builder<User>  $query
     */
    public function scopeStudents(Builder $query): void
    {
        $query->where('is_teacher', false)
            ->whereNull('disabled_at')
            ->where(fn (Builder $query) => $query->where('is_admin', false)->orWhere('admin_on_leaderboard', true));
    }

    /**
     * Determine if the user appears in the rankings.
     */
    public function isRanked(): bool
    {
        return ! $this->is_teacher && ! $this->isDisabled() && (! $this->is_admin || $this->admin_on_leaderboard);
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

    public function giftBoxes(): HasMany
    {
        return $this->hasMany(GiftBox::class);
    }

    public function characterPurchases(): HasMany
    {
        return $this->hasMany(CharacterPurchase::class);
    }

    public function loginActivities(): HasMany
    {
        return $this->hasMany(LoginActivity::class);
    }

    public function passwordResetCodes(): HasMany
    {
        return $this->hasMany(PasswordResetCode::class);
    }

    public function gameLogs(): HasMany
    {
        return $this->hasMany(GameLog::class);
    }
}
