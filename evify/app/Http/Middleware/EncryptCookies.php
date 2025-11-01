<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * The names of the cookies that should not be encrypted.
     * We leave the trusted device cookie unencrypted so client-side JS can read
     * its JSON payload and migrate it into localStorage.
     *
     * @var array
     */
    protected $except = [
        'evify_device',
        'trusted_device',
        'trusted_devices',
    ];
}
