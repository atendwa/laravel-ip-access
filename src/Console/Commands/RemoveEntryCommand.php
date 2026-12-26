<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Console\Commands;

use Atendwa\Whitelist\Models\IpAddressWhitelist;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use function Laravel\Prompts\select;

final class RemoveEntryCommand extends Command
{
    protected $signature = 'whitelist:remove {id? : The ID of the entry; leave it out to choose from a list}';

    protected $description = 'Remove an entry';

    public function handle(): int
    {
        if (IpAddressWhitelist::query()->doesntExist()) {
            $this->components->info('There are no entries.');

            return self::SUCCESS;
        }

        $id = $this->argument('id') ?? select('Which entry should be removed?', $this->entries());
        $entry = IpAddressWhitelist::query()->whereKey($id)->first();

        if (blank($entry)) {
            $this->components->error('There is no such entry.');

            return self::FAILURE;
        }

        $entry->delete();
        $this->components->info("Removed entry {$entry->id}.");

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function entries(): array
    {
        return IpAddressWhitelist::query()->get()
            ->mapWithKeys(fn (IpAddressWhitelist $entry): array => [$entry->id => $this->describe($entry)])
            ->all();
    }

    private function describe(IpAddressWhitelist $entry): string
    {
        $addresses = implode(', ', $entry->ip_addresses);

        return Str::trim("{$entry->action->label()} {$addresses} {$entry->label}");
    }
}
