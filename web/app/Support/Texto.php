<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

final class Texto
{
    public static function markdown(?string $texto): HtmlString
    {
        return new HtmlString(Str::markdown((string) $texto, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]));
    }
}
