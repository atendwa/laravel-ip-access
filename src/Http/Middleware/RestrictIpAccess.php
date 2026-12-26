<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Http\Middleware;

use Atendwa\IpAccess\Exceptions\InvalidAddressPattern;
use Atendwa\IpAccess\IpAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

final readonly class RestrictIpAccess
{
    public function __construct(private IpAccess $ipAccess) {}

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws InvalidAddressPattern
     * @throws HttpException
     */
    public function handle(Request $request, Closure $next, string ...$addresses): Response
    {
        abort_if(
            ! $this->ipAccess->allows($request, $addresses),
            config()->integer('ip-access.status'),
            config()->string('ip-access.message'),
        );

        return $next($request);
    }
}
