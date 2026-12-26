<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Http\Middleware;

use Atendwa\Whitelist\Exceptions\InvalidAddressPattern;
use Atendwa\Whitelist\Whitelist;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

final readonly class AllowWhitelistedIps
{
    public function __construct(private Whitelist $whitelist) {}

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws InvalidAddressPattern
     * @throws HttpException
     */
    public function handle(Request $request, Closure $next, string ...$addresses): Response
    {
        abort_if(
            ! $this->whitelist->allows($request, $addresses),
            config()->integer('whitelist.status'),
            config()->string('whitelist.message'),
        );

        return $next($request);
    }
}
