<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Rules;

use Atendwa\IpAccess\Exceptions\InvalidAddressPattern;
use Atendwa\IpAccess\Support\AddressPattern;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ValidAddressPattern implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            new AddressPattern(is_string($value) ? $value : '');
        } catch (InvalidAddressPattern $exception) {
            $fail($exception->getMessage());
        }
    }
}
