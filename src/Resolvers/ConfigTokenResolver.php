<?php

namespace EeKay\CursorUsage\Resolvers;

use EeKay\CursorUsage\Contracts\TokenResolver;
use EeKay\CursorUsage\Support\Cookie;

class ConfigTokenResolver implements TokenResolver
{
    public function __construct(
        protected ?string $token = null,
    ) {}

    public function token(): ?string
    {
        return Cookie::normalize($this->token ?? config('cursor-usage.session_token'));
    }
}
