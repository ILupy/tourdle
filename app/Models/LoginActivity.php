<?php

namespace App\Models;

use Database\Factories\LoginActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property bool $remembered
 * @property Carbon $logged_in_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LoginActivity extends Model
{
    /** @use HasFactory<LoginActivityFactory> */
    use HasFactory, MassPrunable;

    /**
     * Login records are kept for this many days.
     */
    public const KEEP_FOR_DAYS = 180;

    protected $fillable = ['user_id', 'ip_address', 'user_agent', 'remembered', 'logged_in_at'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'remembered' => 'boolean',
            'logged_in_at' => 'datetime',
        ];
    }

    /**
     * Get the login records that are old enough to be deleted.
     *
     * @return Builder<LoginActivity>
     */
    public function prunable(): Builder
    {
        return static::where('logged_in_at', '<=', now()->subDays(self::KEEP_FOR_DAYS));
    }

    /**
     * Get a short, human readable description of the device ("iPhone · Safari").
     */
    public function device(): string
    {
        $agent = (string) $this->user_agent;

        $platform = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Bilinmeyen cihaz',
        };

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Chrome/') || str_contains($agent, 'CriOS/') => 'Chrome',
            str_contains($agent, 'Firefox/') || str_contains($agent, 'FxiOS/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => null,
        };

        return $browser ? "{$platform} · {$browser}" : $platform;
    }

    /**
     * Determine if the login came from a phone or tablet.
     */
    public function isMobile(): bool
    {
        return (bool) preg_match('/iPhone|iPad|Android|Mobile/', (string) $this->user_agent);
    }

    /**
     * Get the user who logged in.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
