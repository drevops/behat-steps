<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Output;

use DrevOps\BehatSteps\Extension\Output\OutputSanitizer;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the text printed to the run output.
 */
#[CoversClass(OutputSanitizer::class)]
class OutputSanitizerTest extends UnitTestCase {

  #[DataProvider('dataProviderEscape')]
  public function testEscape(string $text, string $expected): void {
    $this->assertSame($expected, OutputSanitizer::escape($text));
  }

  public static function dataProviderEscape(): \Iterator {
    yield 'plain text' => ["Line 1\n\tLine é", "Line 1\n\tLine é"];
    yield 'terminal sequence' => ["a\x1B[31mb\x07", 'a [31mb '];
    yield 'C1 control character' => ["a\u{9B}31mb", 'a 31mb'];
    yield 'Windows line break' => ["a\r\nb", "a\nb"];
    yield 'carriage return alone' => ["real\rfake", 'real fake'];
    yield 'invalid UTF-8' => ["a\xFFb", 'a?b'];
    yield 'CI command' => ["::error::fake\n  ::set-output::a\n##[error]b", "\\::error::fake\n  \\::set-output::a\n# #[error]b"];
    yield 'CI command inside a line' => ['prefix ##[add-mask]failure ###[a]', 'prefix # #[add-mask]failure ## #[a]'];
    yield 'CI command after a Unicode space' => ["\u{A0}::error::a", "\u{A0}\\::error::a"];
    yield 'hashes without a bracket' => ['## Heading [a]', '## Heading [a]'];
    yield 'CI command after a carriage return' => ["a\r\n::error::b", "a\n\\::error::b"];
    yield 'colons inside a line' => ['Class::method()', 'Class::method()'];
    yield 'credentials are kept' => ['http://bob:pw@example.com', 'http://bob:pw@example.com'];
  }

  #[DataProvider('dataProviderSanitize')]
  public function testSanitize(string $text, string $expected): void {
    $this->assertSame($expected, OutputSanitizer::sanitize($text));
  }

  public static function dataProviderSanitize(): \Iterator {
    yield 'control character' => ["a\x1Bb", 'a b'];
    yield 'credentials' => ['On "https://bob:p%40w@example.com/a?b=c@d", at http://bob@example.com.', 'On "https://example.com/a?b=c@d", at http://example.com.'];
    yield 'at sign in a path' => ['http://example.com/@bob', 'http://example.com/@bob'];
    yield 'email address' => ['bob@example.com', 'bob@example.com'];
    yield 'one-time login link' => ['http://example.com/user/reset/1/1700000000/aB-c_d/login?x=1', 'http://example.com/user/reset/1/1700000000/***/login?x=1'];
  }

}
