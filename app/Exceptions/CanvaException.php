<?php

namespace App\Exceptions;

use RuntimeException;

class CanvaException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self(__('Canva is not set up yet. Add the Canva app credentials first.'));
    }

    public static function notConnected(): self
    {
        return new self(__('Connect your Canva account before opening the editor.'));
    }

    public static function requestFailed(string $detail = ''): self
    {
        $suffix = $detail !== '' ? ' '.$detail : '';

        return new self(__('Canva could not complete that request.').$suffix);
    }
}
