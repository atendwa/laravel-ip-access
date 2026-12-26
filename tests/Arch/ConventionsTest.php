<?php

declare(strict_types=1);

arch('no debug leftovers')->expect(['dd', 'dump', 'ray', 'var_dump'])->not->toBeUsed();

arch('failures are thrown on the failing condition')
    ->expect(['throw_unless', 'abort_unless'])
    ->not->toBeUsed();

arch('env() is only read in config files')->expect('env')->not->toBeUsedIn('Atendwa\Whitelist');

arch('strict types everywhere')->expect('Atendwa\Whitelist')->toUseStrictTypes();

foreach (['Whitelist', 'Actions', 'Support', 'Rules', 'Models', 'Http', 'Console', 'Policies', 'Providers', 'Concerns'] as $name) {
    arch("{$name} works without Filament")->expect("Atendwa\\Whitelist\\{$name}")->not->toUse('Filament');
}

arch('the package depends on nothing from an application')
    ->expect('Atendwa\Whitelist')
    ->not->toUse(['Atendwa\Support', 'Atendwa\Filakit', 'App']);
