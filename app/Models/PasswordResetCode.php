<?php

namespace App\Models;

use App\Enums\ActivityEvent;
use Database\Factories\PasswordResetCodeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $code_hash
 * @property string|null $code
 * @property int|null $issued_by
 * @property Carbon|null $issued_at
 * @property Carbon|null $expires_at
 * @property int $failed_attempts
 * @property Carbon|null $used_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PasswordResetCode extends Model
{
    /** @use HasFactory<PasswordResetCodeFactory> */
    use HasFactory, MassPrunable;

    public const VALID_FOR_HOURS = 24;

    /**
     * Issued codes (and closed requests) are kept visible to teachers for
     * this many hours, then deleted.
     */
    public const KEEP_FOR_HOURS = 24;

    public const MAX_FAILED_ATTEMPTS = 5;

    protected $fillable = ['user_id', 'code_hash', 'code', 'issued_by', 'issued_at', 'expires_at', 'failed_attempts', 'used_at'];

    protected $hidden = ['code_hash', 'code'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'code' => 'encrypted',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'failed_attempts' => 'integer',
        ];
    }

    /**
     * Get the codes (and closed requests) that are old enough to be deleted.
     *
     * @return Builder<PasswordResetCode>
     */
    public function prunable(): Builder
    {
        $limit = now()->subHours(self::KEEP_FOR_HOURS);

        return static::where(fn (Builder $query) => $query
            ->where('issued_at', '<=', $limit)
            ->orWhere(fn (Builder $query) => $query->whereNull('code_hash')->where('used_at', '<=', $limit)));
    }

    /**
     * Scope a query to issued codes teachers can still look up.
     *
     * @param  Builder<PasswordResetCode>  $query
     */
    public function scopeRecent(Builder $query): void
    {
        $query->whereNotNull('code_hash')->where('issued_at', '>', now()->subHours(self::KEEP_FOR_HOURS));
    }

    /**
     * Scope a query to requests that still wait for a teacher.
     *
     * @param  Builder<PasswordResetCode>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('code_hash')->whereNull('used_at');
    }

    /**
     * Scope a query to issued codes that can still be used.
     *
     * @param  Builder<PasswordResetCode>  $query
     */
    public function scopeUsable(Builder $query): void
    {
        $query->whereNotNull('code_hash')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->where('failed_attempts', '<', self::MAX_FAILED_ATTEMPTS);
    }

    /**
     * Issue a new six digit code for the user. Older requests and codes of the
     * user are closed. The plain code is returned once and only stored hashed.
     */
    public static function issueFor(User $user, User $teacher): string
    {
        $code = (string) random_int(100000, 999999);

        static::where('user_id', $user->id)->whereNull('used_at')->update(['used_at' => now(), 'expires_at' => now()]);

        static::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'code' => $code,
            'issued_by' => $teacher->id,
            'issued_at' => now(),
            'expires_at' => now()->addHours(self::VALID_FOR_HOURS),
        ]);

        ActivityLog::record(ActivityEvent::PasswordCodeIssued, "{$user->name_surname} ({$user->student_no}) için şifre yenileme kodu oluşturuldu.", $user, actor: $teacher);

        return $code;
    }

    /**
     * Determine if the student used the code to set a new password (and it
     * was not just closed because a newer code was issued).
     */
    public function wasUsedByStudent(): bool
    {
        return $this->used_at !== null && $this->expires_at !== null && $this->expires_at->gt($this->used_at);
    }

    public function matches(string $code): bool
    {
        return $this->code_hash !== null && Hash::check($code, $this->code_hash);
    }

    /**
     * Get the student the code belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the teacher who issued the code.
     *
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
