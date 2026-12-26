<?php

declare(strict_types=1);

use Atendwa\Whitelist\Tests\TestCase;

pest()->extend(TestCase::class)->group('feature')->in('Feature');
pest()->group('unit')->in('Unit');
pest()->group('arch')->in('Arch');
