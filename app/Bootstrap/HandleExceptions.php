<?php

namespace App\Bootstrap;

use Illuminate\Foundation\Bootstrap\HandleExceptions as BaseHandleExceptions;

/**
 * Laravel 8.58 turns every PHP notice into an exception. PHP 8.1 reports many deprecations
 * inside Laravel 8 itself, so without this the site does not start there. Later Laravel 8
 * releases skip deprecations in the same way.
 */
class HandleExceptions extends BaseHandleExceptions
{
    public function handleError($level, $message, $file = '', $line = 0, $context = [])
    {
        if (in_array($level, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
            return true;
        }

        return parent::handleError($level, $message, $file, $line, $context);
    }
}
