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
    yield 'named CI command inside a line' => ['a ##vso[task.x]b ##TeamCity[c]', 'a # #vso[task.x]b # #TeamCity[c]'];
    yield 'style tag of Behat inside a CI command' => ['#{-stdout}#[error]a {+Failed_x}b', '#{ -stdout}#[error]a { +Failed_x}b'];
    yield 'style tag of Behat before a CI command' => ['{-failed}::error::a', '{ -failed}::error::a'];
    yield 'link tag of Behat' => ['<href=http://a>b</>', '< href=http://a>b</>'];
    yield 'braces that are no style tag' => ['{-1} {+} {a-b} {-a: 1}', '{-1} {+} {a-b} {-a: 1}'];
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
    yield 'credentials with a style tag of Behat' => ['https://bob:pw{+failed}@example.com/', 'https://example.com/'];
    yield 'style tag of Behat around credentials' => ['http://{bob:pw@+failed}', 'http://+failed}'];
    yield 'at sign in a path' => ['http://example.com/@bob', 'http://example.com/@bob'];
    yield 'email address' => ['bob@example.com', 'bob@example.com'];
    yield 'credentials with a backslash' => ['http://a\b:p\w@example.com/', 'http://example.com/'];
    yield 'credentials with an at sign' => ['http://bob:p@w@example.com/', 'http://example.com/'];
    yield 'credentials behind escaped slashes' => ['{"url":"https:\/\/bob:pw@example.com\/a@b"}', '{"url":"https:\/\/example.com\/a@b"}'];
    yield 'credentials behind slashes escaped twice' => ['https:\\\\\/\\\\\/bob:pw@example.com\\\\\/a', 'https:\\\\\/\\\\\/example.com\\\\\/a'];
    yield 'at sign behind escaped slashes' => ['http:\/\/example.com\/@bob', 'http:\/\/example.com\/@bob'];
    yield 'credentials cut short' => ["visit('https://bob:sec...') http:\/\/bob:p...", "visit('https://***...') http:\/\/***..."];
    yield 'digits cut short' => ['http://bob:12345... http://nginx:8080...', 'http://***... http://***...'];
    yield 'quoted port ahead of an ellipsis' => ["fetch('http://nginx:8080').then(...)", "fetch('http://nginx:8080').then(...)"];
    yield 'quoted host ahead of an ellipsis' => ["fetch('http://nginx').then({a:b...})", "fetch('http://nginx').then({a:b...})"];
    yield 'credentials with a quote cut short' => ["https://bob:it's...", 'https://***...'];
    yield 'host before an ellipsis' => ['Loading http://nginx...', 'Loading http://nginx...'];
    yield 'IPv6 host before an ellipsis' => ['Loading http://[::1]... http://[::1]:8080...', 'Loading http://[::1]... http://[::1]:8080...'];
    yield 'long credentials' => ['http://' . str_repeat('a\b@', 50000) . 'example.com', 'http://example.com'];
    yield 'long text without credentials' => ['http://' . str_repeat('a\b', 50000), 'http://' . str_repeat('a\b', 50000)];
    yield 'one-time login link behind escaped slashes' => ['http:\/\/example.com\/user\/reset\/1\/1700000000\/aB-c_d\/login', 'http:\/\/example.com\/user\/reset\/1\/1700000000\/***\/login'];
    yield 'one-time login link' => ['http://example.com/user/reset/1/1700000000/aB-c_d/login?x=1', 'http://example.com/user/reset/1/1700000000/***/login?x=1'];
  }

}
