<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher;

use Mockery\Adapter\Phpunit\MockeryTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * Runs the PHP examples in the README and the documentation, so that they work as written.
 *
 * The examples on one page are treated as one PHP file. Each page runs in its own process, so it cannot depend on
 * classes that are declared on another page.
 */
#[CoversNothing]
final class DocumentationTest extends MockeryTestCase
{
    private const string ROOT = __DIR__ . '/../../';

    #[DataProvider('getPageData')]
    #[RunInSeparateProcess]
    public function testExamplesWorkAsWritten(string $page): void
    {
        $this->assertSame(
            '1',
            ini_get('zend.assertions'),
            'The examples use assert(). Set zend.assertions=1 in php.ini to run them.',
        );

        try {
            self::runCode(self::findCode($page));
        } catch (\Throwable $e) {
            $this->fail(
                sprintf('%s, line %d: %s: %s', $page, self::findLine($e), $e::class, $e->getMessage()),
            );
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function getPageData(): iterable
    {
        $pages = ['README.md'];

        foreach (glob(self::ROOT . 'docs/*.md') ?: [] as $path) {
            $pages[] = 'docs/' . basename($path);
        }

        foreach ($pages as $page) {
            if ('' !== trim(self::findCode($page))) {
                yield $page => [$page];
            }
        }
    }

    /**
     * Replaces everything except the PHP examples with empty lines, so that line numbers in errors match the page.
     */
    private static function findCode(string $page): string
    {
        $code = '';
        $isExample = false;

        foreach (file(self::ROOT . $page, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            if ($isExample && '```' === $line) {
                $isExample = false;
            }

            $code .= ($isExample ? $line : '') . "\n";

            if ('```php' === $line) {
                $isExample = true;
            }
        }

        return $code;
    }

    private static function runCode(string $code): void
    {
        eval($code);
    }

    private static function findLine(\Throwable $e): int
    {
        foreach ([['file' => $e->getFile(), 'line' => $e->getLine()], ...$e->getTrace()] as $frame) {
            if (str_contains($frame['file'] ?? '', "eval()'d code")) {
                return $frame['line'] ?? 0;
            }
        }

        return 0;
    }
}
