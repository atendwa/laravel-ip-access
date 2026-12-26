<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Console\Commands;

use Atendwa\Whitelist\Console\Concerns\RemovesRecords;
use Atendwa\Whitelist\Models\IpAddressWhitelist;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class RemoveEntryCommand extends Command
{
    use RemovesRecords;

    protected $signature = 'whitelist:remove {id? : The ID of the entry; leave it out to choose from a list}';

    protected $description = 'Remove an entry';

    public function handle(): int
    {
        $entries = IpAddressWhitelist::query()->get()
            ->mapWithKeys(fn (IpAddressWhitelist $entry): array => [$entry->id => $this->describe($entry)]);

        return $this->removeOne(IpAddressWhitelist::query(), $entries->all());
    }

    private function describe(IpAddressWhitelist $entry): string
    {
        $addresses = implode(', ', $entry->ip_addresses);

        return Str::trim("{$entry->action->label()} {$addresses} {$entry->label}");
    }
}
