<?php

namespace EeKay\CursorUsage\Contracts;

interface TokenResolver
{
    /**
     * Return the WorkosCursorSessionToken cookie value, or null when unset.
     */
    public function token(): ?string;
}
