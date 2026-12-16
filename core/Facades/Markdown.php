<?php

declare(strict_types=1);

namespace Arix\Facades;

use Arix\Markdown\Collection;
use Arix\Markdown\Document;
use Arix\Markdown\Markdown as MarkdownService;
use Arix\Markdown\RenderedMarkdown;
use Arix\Runtime\Facade;

/**
 * @method static string read(string $path)
 * @method static string html(string $path)
 * @method static RenderedMarkdown render(string $path)
 * @method static array|null metadata(string $path)
 * @method static bool exists(string $path)
 * @method static Document document(string $path, string|null $locale = null)
 * @method static Collection collection(string $name)
 * @method static string parse(string $markdown)
 */
class Markdown extends Facade
{
    protected static function getKeyName(): string
    {
        return MarkdownService::class;
    }
}
