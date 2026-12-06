<?php

declare(strict_types=1);

namespace GrumphpPhpdd;

use GrumPHP\Extension\ExtensionInterface;

/**
 * Registers the phpdd task in GrumPHP.
 */
class ExtensionLoader implements ExtensionInterface
{
    /**
     * @return iterable<string>
     */
    public function imports(): iterable
    {
        yield __DIR__ . '/../Services.yaml';
    }
}
