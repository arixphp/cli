<?php

declare(strict_types=1);

namespace Arix\Markdown;

use Arix\Exceptions\CoreRuntimeException;

use function in_array;

class DocumentReader
{
    public function __construct(private readonly string $directory) {}

    public function read(string $name): string
    {
        $file = $this->documentPath($name);
        $source = file_get_contents($file);

        if ($source === false) {
            throw new CoreRuntimeException('Cannot read Markdown document.');
        }

        return $source;
    }

    public function header(string $name): string
    {

        return $this->readHeader($this->documentPath($name));
    }

    /** @return iterable<string, string> */
    public function headers(string $directory): iterable
    {
        try {
            $path = $this->strictPath($directory);
        } catch (DocumentNotFound) {

            return;
        }

        if (! is_dir($path) || ($entries = scandir($path)) === false) {
            throw new CoreRuntimeException('Markdown collection is not readable.');
        }

        foreach ($entries as $entry) {
            $file = $path . DIRECTORY_SEPARATOR . $entry;

            if (preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\.md\z/', $entry) && ! is_link($file) && is_file($file)) {
                yield basename($entry, '.md') => $this->readHeader($file);
            }
        }
    }

    public function exists(string $name): bool
    {
        try {
            $this->documentPath($name);
        } catch (DocumentNotFound) {

            return false;
        }

        return true;
    }

    private function documentPath(string $name): string
    {
        if (! preg_match('~\A[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*\.md\z~', $name)) {
            throw new CoreRuntimeException('Invalid Markdown document name.');
        }

        $path = $this->strictPath($name);

        if (! is_file($path) || ! is_readable($path)) {
            throw new CoreRuntimeException('Markdown document is not readable.');
        }

        return $path;
    }

    private function strictPath(string $name): string
    {
        if (! preg_match('~\A[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*(?:\.md)?\z~', $name)) {
            throw new CoreRuntimeException('Invalid Markdown path.');
        }

        $path = $this->directory;

        if (is_link(rtrim($path, DIRECTORY_SEPARATOR))) {
            throw new CoreRuntimeException('Linked Markdown paths are not supported.');
        }

        if (! is_dir($path)) {
            throw new DocumentNotFound('Content directory is missing.');
        }

        foreach (explode('/', $name) as $segment) {
            if (! is_dir($path) || ($entries = scandir($path)) === false) {
                throw new CoreRuntimeException('Markdown directory is not readable.');
            }

            if (! in_array($segment, $entries, true)) {
                throw new DocumentNotFound('Markdown document is missing.');
            }

            $path .= DIRECTORY_SEPARATOR . $segment;

            if (is_link($path)) {
                throw new CoreRuntimeException('Linked Markdown paths are not supported.');
            }
        }

        return $path;
    }

    private function readHeader(string $path): string
    {
        $stream = fopen($path, 'rb');

        if ($stream === false) {
            throw new CoreRuntimeException('Cannot read Markdown document.');
        }

        try {
            $header = fgets($stream, 6);

            if ($header !== "---\n" && $header !== "---\r\n") {

                return '';
            }

            while (($line = fgets($stream)) !== false) {
                $header .= $line;

                if ($line === "---\n" || $line === "---\r\n" || $line === '---') {
                    break;
                }
            }

            return $header;
        } finally {
            fclose($stream);
        }
    }
}
