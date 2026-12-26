<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Console\Concerns;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use function Laravel\Prompts\select;

/**
 * @mixin Command
 */
trait RemovesRecords
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<int, string>  $options
     */
    private function removeOne(Builder $query, array $options): int
    {
        if (blank($options)) {
            $this->components->info('There is nothing to remove.');

            return self::SUCCESS;
        }

        $id = $this->argument('id') ?? select('Which one should be removed?', $options);
        $label = is_numeric($id) ? $options[(int) $id] ?? null : null;

        if (blank($label)) {
            $this->components->error('There is nothing with that ID.');

            return self::FAILURE;
        }

        $query->whereKey($id)->delete();
        $this->components->info("Removed: {$label}");

        return self::SUCCESS;
    }
}
