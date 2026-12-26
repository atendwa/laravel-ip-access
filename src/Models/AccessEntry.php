<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Models;

use Atendwa\IpAccess\Enums\EntryAction;
use Atendwa\IpAccess\Policies\AccessEntryPolicy;
use Atendwa\IpAccess\Support\AddressPattern;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * @property int $id
 * @property int|string|null $user_id
 * @property list<string> $ip_addresses
 * @property EntryAction $action
 * @property string|null $label
 * @property Carbon|null $expires_at
 */
#[UsePolicy(AccessEntryPolicy::class)]
class AccessEntry extends Model
{
    protected $table = 'ip_access_entries';

    protected $fillable = ['ip_addresses', 'expires_at', 'user_id', 'action', 'label'];

    protected $attributes = ['action' => EntryAction::Allow->value];

    /**
     * @return BelongsTo<Model, $this>
     *
     * @throws InvalidArgumentException
     */
    public function user(): BelongsTo
    {
        /** @var class-string<Model> $model */
        $model = config()->string('auth.providers.users.model');

        return $this->belongsTo($model);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function appliesTo(Builder $query, int|string|null $userId): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('user_id')
            ->when(filled($userId), fn (Builder $query) => $query->orWhere('user_id', $userId))
        );
    }

    /**
     * @return Attribute<list<string>, list<string>>
     */
    protected function ipAddresses(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): mixed => json_decode(
                is_string($value) ? $value : '[]',
                associative: true,
                flags: JSON_THROW_ON_ERROR,
            ),
            set: fn (mixed $values): string => collect(Arr::wrap($values))
                ->map(fn (mixed $value): string => (new AddressPattern(is_string($value) ? $value : ''))->value)
                ->values()
                ->toJson(),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => EntryAction::class,
            'expires_at' => 'datetime',
        ];
    }
}
