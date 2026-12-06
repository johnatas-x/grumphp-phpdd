<?php

declare(strict_types=1);

function to_utf8(string $value): string
{
    return mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
}
