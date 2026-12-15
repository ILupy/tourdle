<?php

namespace App\Models;

use App\Enums\ActivityEvent;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * One line of the general log; written with ActivityLog::record().
 *
 * @property int $id
 * @property ActivityEvent $event
 * @property int|null $actor_id
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string $description
 * @property array<string, mixed>|null $properties
 * @property string $source web, console (artisan commands) or system
 * @property string|null $ip_address
 * @property Carbon $created_at
 */
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory, MassPrunable;

    /**
     * Log lines are kept for this many days.
     */
    public const KEEP_FOR_DAYS = 365;

    public const UPDATED_AT = null;

    protected $fillable = ['event', 'actor_id', 'subject_type', 'subject_id', 'description', 'properties', 'source', 'ip_address'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => ActivityEvent::class,
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Write a line to the log. The actor is the logged in user unless given;
     * lines written by artisan commands without a user are marked as such.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function record(ActivityEvent $event, string $description, ?Model $subject = null, array $properties = [], ?User $actor = null): self
    {
        $actor ??= Auth::user();

        return static::create([
            'event' => $event,
            'actor_id' => $actor?->id,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => mb_substr($description, 0, 255),
            'properties' => $properties ?: null,
            'source' => $actor === null && app()->runningInConsole() ? 'console' : 'web',
            'ip_address' => $actor !== null ? request()->ip() : null,
        ]);
    }

    /**
     * Write the line only if the same event was not logged today yet (for
     * problems noticed on every page view, such as a missing word).
     *
     * @param  array<string, mixed>  $properties
     */
    public static function recordOncePerDay(ActivityEvent $event, string $description, array $properties = []): ?self
    {
        if (static::where('event', $event)->where('created_at', '>=', today())->exists()) {
            return null;
        }

        return static::record($event, $description, properties: $properties, actor: null);
    }

    /**
     * Get the prunable model query.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::KEEP_FOR_DAYS));
    }

    /**
     * Who did it, as the log shows it.
     */
    public function actorName(): string
    {
        return $this->actor?->name_surname ?? match ($this->source) {
            'console' => 'Komut satırı',
            default => 'Sistem',
        };
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
