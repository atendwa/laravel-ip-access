<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Console\Commands;

use Atendwa\Whitelist\Enums\EntryAction;
use Atendwa\Whitelist\Models\IpAddressWhitelist;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

final class AddEntryCommand extends Command
{
    protected $signature = 'whitelist:add
        {addresses* : IP addresses, subnets, ranges, wildcards, MAC addresses or groups}
        {--block : Block the addresses instead of allowing them}
        {--label= : What the entry is for}
        {--user= : The ID of the only user it applies to}
        {--until= : When it stops applying, such as "2027-01-31 17:00" or "+2 days"}';

    protected $description = 'Allow or block addresses';

    public function handle(): int
    {
        $until = $this->option('until');

        try {
            $entry = IpAddressWhitelist::query()->create([
                'action' => $this->option('block') ? EntryAction::Block : EntryAction::Allow,
                'expires_at' => is_string($until) && filled($until) ? Carbon::parse($until) : null,
                'ip_addresses' => $this->argument('addresses'),
                'user_id' => $this->option('user'),
                'label' => $this->option('label'),
            ]);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $addresses = implode(', ', $entry->ip_addresses);
        $this->components->info("Saved entry {$entry->id}: {$entry->action->label()} {$addresses}");

        return self::SUCCESS;
    }
}
