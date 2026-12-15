<?php

namespace App\Contracts;

use App\Support\ContentModerationResult;

interface ContentModerator
{
    /**
     * @param  array<string, string>  $fields  field key => text
     */
    public function check(array $fields): ContentModerationResult;
}
