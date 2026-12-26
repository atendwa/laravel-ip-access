<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Models;

use Atendwa\Whitelist\Policies\TrustedDevicePolicy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $label
 * @property string|null $link_hash
 * @property Carbon|null $link_expires_at
 * @property string|null $token_hash
 * @property Carbon|null $expires_at
 * @property Carbon|null $last_used_at
 */
#[UsePolicy(TrustedDevicePolicy::class)]
class TrustedDevice extends Model
{
    protected $table = 'whitelist_devices';

    protected $fillable = ['link_expires_at', 'last_used_at', 'token_hash', 'expires_at', 'link_hash', 'label'];

    protected $hidden = ['token_hash', 'link_hash'];

    public static function hash(string $secret): string
    {
        return hash('sha256', $secret);
    }

    public function status(): string
    {
        return match (true) {
            filled($this->token_hash) => $this->expires_at?->isFuture() ? 'Trusted' : 'Expired',
            default => $this->link_expires_at?->isFuture() ? 'Waiting' : 'Link expired',
        };
    }

    public function recordUse(): void
    {
        if ($this->last_used_at?->isAfter(now()->subHour())) {
            return;
        }

        $this->update(['last_used_at' => now()]);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withLink(Builder $query, string $link): void
    {
        $query->where('link_hash', self::hash($link))->where('link_expires_at', '>', now());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withToken(Builder $query, string $token): void
    {
        $query->where('token_hash', self::hash($token))->where('expires_at', '>', now());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'link_expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
