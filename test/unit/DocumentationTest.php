<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher;

use Mockery\Adapter\Phpunit\MockeryTestCase;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * Runs the PHP examples in the README and the documentation, so that they work as written.
 *
 * The examples on one page are treated as one PHP file. Each page runs in its own process, so it cannot depend on
 * classes that are declared on another page.
 *
 * Code starts with "```php" or "```bash" and ends with "```", each alone on its line. Markdown has many other ways to
 * write code. They are rejected, because an example that this test does not recognise would never be run.
 */
#[CoversNothing]
final class DocumentationTest extends MockeryTestCase
{
    private const string ROOT = __DIR__ . '/../../';

    /**
     * Other fences, HTML and Jekyll tags.
     */
    private const string UNSUPPORTED_CODE = '/`{3}|~{3}|<pre\b|{%-?\s*highlight\b/i';

    /**
     * Four spaces or a tab, which Markdown uses for code and for deeply nested lists.
     */
    private const string DEEP_INDENTATION = '/^[\s>*+-]*(?: {4}|\t)/';

    private const string END_OF_PAGE = 'end of page';

    #[DataProvider('getPageData')]
    #[RunInSeparateProcess]
    public function testExamplesWorkAsWritten(string $page): void
    {
        $this->assertFileIsReadable(self::ROOT . $page);

        $this->assertExamplesWork($page, (string) file_get_contents(self::ROOT . $page));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function getPageData(): iterable
    {
        foreach (['README.md', ...self::findPages('docs')] as $page) {
            yield $page => [$page];
        }
    }

    public function testReportsThePageAndLineOfABrokenExample(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('docs/page.md, line 8: AssertionError: assert(false)');

        $this->assertExamplesWork('docs/page.md', "Text.\n\n```php\n\$a = 1;\n```\n\n```php\nassert(false);\n```\n");
    }

    public function testRejectsAnExampleThatSkipsLaterExamples(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('docs/page.md: an example returns, so the examples after it do not run.');

        $this->assertExamplesWork('docs/page.md', "```php\nreturn;\n```\n\n```php\nassert(false);\n```\n");
    }

    public function testAllowsAPageWithoutPhpExamples(): void
    {
        $this->assertExamplesWork('docs/page.md', "Text with `code`.\n\n```bash\nnot php\n```\n");
    }

    #[DataProvider('getUnsupportedCodeData')]
    public function testRejectsCodeThatWouldNotRun(string $content, int $line): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage(sprintf('docs/page.md, line %d: ', $line));

        self::findCode('docs/page.md', $content);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function getUnsupportedCodeData(): iterable
    {
        yield 'tildes' => ["Text.\n\n~~~php\nassert(false);\n~~~\n", 3];
        yield 'space before the language' => ["Text.\n\n``` php\nassert(false);\n```\n", 3];
        yield 'space after the language' => ["Text.\n\n```php \nassert(false);\n```\n", 3];
        yield 'capital letters' => ["Text.\n\n```PHP\nassert(false);\n```\n", 3];
        yield 'another name for PHP' => ["Text.\n\n```php8\nassert(false);\n```\n", 3];
        yield 'attributes' => ["Text.\n\n```php title=\"Example\"\nassert(false);\n```\n", 3];
        yield 'no language' => ["Text.\n\n```\nassert(false);\n```\n", 3];
        yield 'four backticks' => ["Text.\n\n````php\nassert(false);\n````\n", 3];
        yield 'indented fence' => ["Text.\n\n  ```php\n  assert(false);\n  ```\n", 3];
        yield 'fence in a list' => ["- ```php\n  assert(false);\n  ```\n", 1];
        yield 'fence in a quote' => ["> ```php\n> assert(false);\n> ```\n", 1];
        yield 'code indented by spaces' => ["Text.\n\n    assert(false);\n", 3];
        yield 'code indented by a tab' => ["Text.\n\n\tassert(false);\n", 3];
        yield 'indented code in a quote' => [">     assert(false);\n", 1];
        yield 'HTML' => ["<pre><code class=\"language-php\">assert(false);</code></pre>\n", 1];
        yield 'Jekyll tag' => ["{% highlight php %}\nassert(false);\n{% endhighlight %}\n", 1];
        yield 'space after the closing fence' => ["```php\n\$a = 1;\n``` \n", 3];
        yield 'longer closing fence' => ["```php\n\$a = 1;\n````\n", 3];
        yield 'fence that is not closed' => ["Text.\n\n```php\nassert(true);\n", 3];
        yield 'fence that is not closed before another' => ["```bash\nls\n\n```php\nassert(false);\n```\n", 4];
    }

    public function testExplainsWhyADeeplyNestedListIsRejected(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage(
            'docs/page.md, line 3: this line is indented by four spaces or a tab, so it could be code that would not '
            . 'be tested. Do not indent code. Indent nested lists by two or three spaces, with at most two levels.',
        );

        self::findCode('docs/page.md', "- One\n  - Two\n    - Three\n");
    }

    public function testAllowsAListWithTwoLevels(): void
    {
        $this->assertSame("\n\n\n\n\n", self::findCode('docs/page.md', "- One\n  - Two\n1. One\n   - Two\n"));
    }

    public function testFindsPagesInSubdirectories(): void
    {
        $this->assertSame(
            [
                'test/unit/Fixtures/Documentation/guide/nested.markdown',
                'test/unit/Fixtures/Documentation/page.md',
            ],
            self::findPages('test/unit/Fixtures/Documentation'),
        );
    }

    public function testRejectsAMissingDirectory(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        self::findPages('missing');
    }

    public function testRejectsADirectoryWithoutPages(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('No documentation pages were found in "src".');

        self::findPages('src');
    }

    /**
     * Finds every file that Jekyll publishes as a Markdown page.
     *
     * @return list<string>
     */
    private static function findPages(string $directory): array
    {
        $root = (string) realpath(self::ROOT);
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/' . $directory, \FilesystemIterator::SKIP_DOTS),
        );

        $pages = [];
        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            if (1 === preg_match('/^(?:markdown|mkdown|mkdn|mkd|md)$/i', $file->getExtension())) {
                $pages[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }

        if ([] === $pages) {
            throw new \UnexpectedValueException(
                sprintf('No documentation pages were found in "%s".', $directory),
            );
        }

        sort($pages);

        return $pages;
    }

    private function assertExamplesWork(string $page, string $content): void
    {
        $code = self::findCode($page, $content);

        $this->assertTrue(
            self::areAssertionsEnabled(),
            'The examples use assert(), which is turned off. Set zend.assertions=1 in php.ini to run them, and do not '
            . 'turn off assert.active or assert.exception.',
        );

        try {
            $result = self::runCode($code);
        } catch (\Throwable $e) {
            $this->fail(
                sprintf('%s, line %d: %s: %s', $page, self::findLine($e), $e::class, $e->getMessage()),
            );
        }

        $this->assertSame(
            self::END_OF_PAGE,
            $result,
            sprintf('%s: an example returns, so the examples after it do not run.', $page),
        );
    }

    /**
     * Replaces everything except the PHP examples with empty lines, so that line numbers in errors match the page.
     */
    private static function findCode(string $page, string $content): string
    {
        $code = '';
        $language = null;
        $start = 0;

        foreach (explode("\n", str_replace("\r\n", "\n", $content)) as $index => $line) {
            $example = '';

            if (null === $language && in_array($line, ['```php', '```bash'], true)) {
                $language = substr($line, 3);
                $start = $index + 1;
            } elseif (null !== $language && '```' === $line) {
                $language = null;
            } elseif (1 === preg_match(null === $language ? self::UNSUPPORTED_CODE : '/`{3}/', $line)) {
                throw new \UnexpectedValueException(
                    sprintf(
                        '%s, line %d: this code would not be tested. Start it with "```php" or "```bash" and end it '
                        . 'with "```", each alone on its line.',
                        $page,
                        $index + 1,
                    ),
                );
            } elseif (null === $language && 1 === preg_match(self::DEEP_INDENTATION, $line)) {
                throw new \UnexpectedValueException(
                    sprintf(
                        '%s, line %d: this line is indented by four spaces or a tab, so it could be code that would '
                        . 'not be tested. Do not indent code. Indent nested lists by two or three spaces, with at '
                        . 'most two levels.',
                        $page,
                        $index + 1,
                    ),
                );
            } elseif ('php' === $language) {
                $example = $line;
            }

            $code .= $example . "\n";
        }

        if (null !== $language) {
            throw new \UnexpectedValueException(
                sprintf('%s, line %d: this code has no closing "```".', $page, $start),
            );
        }

        return $code;
    }

    private static function areAssertionsEnabled(): bool
    {
        try {
            self::runCode('assert(false);');
        } catch (\AssertionError) {
            return true;
        }

        return false;
    }

    private static function runCode(string $code): mixed
    {
        return eval($code . "\nreturn '" . self::END_OF_PAGE . "';");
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
