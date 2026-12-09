<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class VerifySessionToken extends PreventRequestForgery
{
    protected function hasValidOrigin($request): bool
    {
        return false;
    }
}
