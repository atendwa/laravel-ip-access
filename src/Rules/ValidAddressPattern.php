<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Rules;

use Atendwa\Whitelist\Exceptions\InvalidAddressPattern;
use Atendwa\Whitelist\Support\AddressPattern;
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
