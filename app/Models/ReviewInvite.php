<?php

namespace App\Models;

use App\Models\Concerns\IsDemoContent;
use Carbon\CarbonImmutable;
use Database\Factories\ReviewInviteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $lead_id
 * @property int|null $sent_by
 * @property string $token_hash
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $opened_at
 * @property CarbonImmutable|null $used_at
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $created_at
 *
 * A personal link inviting a customer to review their project. The token
 * itself is only ever in the email; the database keeps its SHA-256 hash.
 * A link works once, until it expires or is cancelled.
 */
#[Fillable(['lead_id', 'sent_by', 'token_hash', 'expires_at', 'opened_at', 'used_at', 'cancelled_at', 'is_demo'])]
class ReviewInvite extends Model
{
    /** @use HasFactory<ReviewInviteFactory> */
    use HasFactory, IsDemoContent;

    /** Characters in a link token (URL-safe, ~285 bits). */
    public const int TOKEN_LENGTH = 48;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'opened_at' => 'datetime',
            'used_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public static function newToken(): string
    {
        return Str::random(self::TOKEN_LENGTH);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * The invite for a link token, whatever its state; null if unknown.
     */
    public static function findByToken(string $token): ?self
    {
        if (strlen($token) !== self::TOKEN_LENGTH) {
            return null;
        }

        return static::query()->where('token_hash', static::hashToken($token))->first();
    }

    /**
     * Not used, cancelled or expired.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('used_at')->whereNull('cancelled_at')->where('expires_at', '>', now());
    }

    public function isOpen(): bool
    {
        return $this->used_at === null && $this->cancelled_at === null && $this->expires_at->isFuture();
    }

    /**
     * Why the link no longer works ("used", "cancelled" or "expired"), or null while it does.
     */
    public function closedReason(): ?string
    {
        return match (true) {
            $this->used_at !== null => 'used',
            $this->cancelled_at !== null => 'cancelled',
            $this->expires_at->isPast() => 'expired',
            default => null,
        };
    }

    /**
     * Admin-facing state: Sent, Opened, Review received, Cancelled or Expired.
     */
    public function stateLabel(): string
    {
        return match ($this->closedReason()) {
            'used' => 'Review received',
            'cancelled' => 'Cancelled',
            'expired' => 'Expired',
            default => $this->opened_at !== null ? 'Opened' : 'Sent',
        };
    }
}
