<?php

require_once __DIR__ . '/language_direction.php';
require_once __DIR__ . '/../../tools/ar-php-master/src/Arabic.php';

use ArPHP\I18N\Arabic;

function get_language_translation(?string $string = null, ?string $format = null, ?bool $process = true): string
{
    if (!$string) {
        return '';
    }

    if (!$process) {
        return $string;
    }

    return get_language_direction() === 'rtl' && $format === 'pdf' ? (new Arabic())->utf8Glyphs($string) : $string;
}
