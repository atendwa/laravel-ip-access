<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Console\Commands;

use Atendwa\IpAccess\Console\Concerns\RemovesRecords;
use Atendwa\IpAccess\Models\AccessEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class RemoveEntryCommand extends Command
{
    use RemovesRecords;

    protected $signature = 'ip-access:remove {id? : The ID of the entry; leave it out to choose from a list}';

    protected $description = 'Remove an entry';

    public function handle(): int
    {
        $entries = AccessEntry::query()->get()
            ->mapWithKeys(fn (AccessEntry $entry): array => [$entry->id => $this->describe($entry)]);

        return $this->removeOne(AccessEntry::query(), $entries->all());
    }

    private function describe(AccessEntry $entry): string
    {
        $addresses = implode(', ', $entry->ip_addresses);

        return Str::trim("{$entry->action->label()} {$addresses} {$entry->label}");
    }
}
