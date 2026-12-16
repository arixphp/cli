<?php

declare(strict_types=1);

namespace Arix\Facades;

use Arix\Runtime\Facade;
use Arix\Storage\Storage as StorageService;

/**
 * @method static void put(string $path, string $contents)
 * @method static void append(string $path, string $contents)
 * @method static void prepend(string $path, string $contents)
 * @method static string get(string $path)
 * @method static bool has(string $path)
 * @method static void delete(string $path)
 * @method static bool missing(string $path)
 * @method static string path(string $path)
 */
class Storage extends Facade
{
    protected static function getKeyName(): string
    {
        return StorageService::class;
    }
}
