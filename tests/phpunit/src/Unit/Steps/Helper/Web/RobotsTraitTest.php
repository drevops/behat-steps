<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use DrevOps\BehatSteps\Steps\Helper\Web\RobotsTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for RobotsTrait.
 */
#[CoversTrait(RobotsTrait::class)]
class RobotsTraitTest extends UnitTestCase {

  /**
   * A test implementation of RobotsTrait.
   */
  protected RobotsTraitTestImplementation $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = new RobotsTraitTestImplementation();
  }

  /**
   * Tests which group of rules applies to a crawler.
   *
   * @param string $content
   *   The content of the file.
   * @param string $name
   *   The crawler.
   * @param string|null $expected
   *   The pattern of the rule that applies to "/a", or NULL for no rule.
   */
  #[DataProvider('dataProviderFindRuleGroup')]
  public function testFindRuleGroup(string $content, string $name, ?string $expected): void {
    $this->assertSame($expected, $this->testObject->robotsFindRule($content, $name, '/a')['pattern'] ?? NULL);
  }

  public static function dataProviderFindRuleGroup(): array {
    return [
      'an empty file' => ['', 'Googlebot', NULL],
      'the crawler named in another case' => ["User-agent: GOOGLEBOT\nDisallow: /", 'Googlebot', '/'],
      'the fallback group' => ["User-agent: *\nDisallow: /", 'Googlebot', '/'],
      'a named group replacing the fallback' => ["User-agent: *\nDisallow: /\n\nUser-agent: Googlebot\nDisallow: /b", 'Googlebot', NULL],
      'a named group without rules replacing the fallback' => ["User-agent: *\nDisallow: /\n\nUser-agent: Googlebot\nDisallow:", 'Googlebot', NULL],
      'another crawler only' => ["User-agent: Bingbot\nDisallow: /", 'Googlebot', NULL],
      'a longer crawler name not matched' => ["User-agent: Googlebot\nDisallow: /", 'Googlebot-News', NULL],
      'a version after the name' => ["User-agent: ExampleBot/2.1\nDisallow: /", 'ExampleBot', '/'],
      'consecutive user agents sharing rules' => ["User-agent: Googlebot\nUser-agent: Bingbot\nDisallow: /", 'Googlebot', '/'],
      'user agents separated by another field sharing rules' => ["User-agent: Googlebot\nCrawl-delay: 5\nUser-agent: Bingbot\nDisallow: /", 'Googlebot', '/'],
      'a group closed by its rules' => ["User-agent: Bingbot\nDisallow: /b\nUser-agent: Googlebot\nDisallow: /", 'Bingbot', NULL],
      'a group closed by an empty rule' => ["User-agent: Bingbot\nDisallow:\nUser-agent: Googlebot\nDisallow: /", 'Bingbot', NULL],
      '2 groups of 1 crawler merged' => ["User-agent: Googlebot\nDisallow: /b\n\nUser-agent: Googlebot\nDisallow: /a", 'Googlebot', '/a'],
      'rules before any user agent ignored' => ["Disallow: /\nUser-agent: Googlebot\nDisallow: /b", 'Googlebot', NULL],
      'comments, spaces and Windows line breaks' => ["# Rules\r\nuser-agent : Googlebot # Search\r\n\r\nDISALLOW:  /a  # Private\r\n", 'Googlebot', '/a'],
      'a byte order mark' => ["\xEF\xBB\xBFUser-agent: Googlebot\nDisallow: /", 'Googlebot', '/'],
      'a line that is not a field' => ["User-agent: Googlebot\nnonsense\nDisallow: /", 'Googlebot', '/'],
    ];
  }

  /**
   * Tests which rule applies to a path.
   *
   * @param list<string> $rules
   *   The rule lines of the crawler's group.
   * @param string $path
   *   The path to match.
   * @param bool|null $expected
   *   Whether the rule that applies allows the path, or NULL for no rule.
   */
  #[DataProvider('dataProviderFindRuleMatch')]
  public function testFindRuleMatch(array $rules, string $path, ?bool $expected): void {
    $content = implode("\n", ['User-agent: *', ...$rules]);

    $this->assertSame($expected, $this->testObject->robotsFindRule($content, 'Googlebot', $path)['is_allowed'] ?? NULL);
  }

  public static function dataProviderFindRuleMatch(): array {
    return [
      'a prefix' => [['Disallow: /admin'], '/administrator', FALSE],
      'a directory without its trailing slash' => [['Disallow: /admin/'], '/admin', NULL],
      'case kept' => [['Disallow: /Admin'], '/admin', NULL],
      'the longest rule allowing' => [['Disallow: /a', 'Allow: /a/b'], '/a/b/c', TRUE],
      'the longest rule blocking' => [['Allow: /a', 'Disallow: /a/b'], '/a/b/c', FALSE],
      'a longer rule before a shorter one' => [['Disallow: /a/b', 'Allow: /a'], '/a/b', FALSE],
      'an allow rule winning a tie' => [['Disallow: /a', 'Allow: /a'], '/a', TRUE],
      'an allow rule winning a tie from first place' => [['Allow: /a', 'Disallow: /a'], '/a', TRUE],
      'a wildcard in the middle' => [['Disallow: /*/edit'], '/node/1/edit', FALSE],
      'a wildcard matching nothing' => [['Disallow: /a*b'], '/ab', FALSE],
      'a wildcard at the start' => [['Disallow: *.pdf'], '/files/a.pdf', FALSE],
      'a wildcard segment missing' => [['Disallow: /*/edit'], '/node/1/view', NULL],
      'an anchor matching' => [['Disallow: /*.pdf$'], '/a.pdf.pdf', FALSE],
      'an anchor not matching' => [['Disallow: /*.pdf$'], '/a.pdf?page=1', NULL],
      'an anchor without a wildcard matching' => [['Disallow: /a$'], '/a', FALSE],
      'an anchor without a wildcard not matching' => [['Disallow: /a$'], '/ab', NULL],
      'an anchor after a wildcard' => [['Disallow: /a*$'], '/abc', FALSE],
      'an anchored segment not reused' => [['Disallow: /a*b*b$'], '/ab', NULL],
      'a query string' => [['Disallow: /search?'], '/search?q=a', FALSE],
      'a character outside ASCII' => [['Disallow: /café'], '/caf%c3%a9', FALSE],
      'an encoded unreserved character' => [['Disallow: /%61dmin'], '/admin', FALSE],
      'an encoded dollar sign matching a plain one' => [['Disallow: /path/foo-%24'], '/path/foo-$', FALSE],
      'an encoded asterisk matching a plain one' => [['Disallow: /a%2Ab'], '/a*b', FALSE],
      'an encoded asterisk not a wildcard' => [['Disallow: /a%2Ab'], '/axb', NULL],
      'a dollar sign before the end' => [['Disallow: /a$b'], '/a$b', FALSE],
      'the file itself' => [['Disallow: /'], '/robots.txt', NULL],
      'the file itself with a query string' => [['Disallow: /'], '/robots.txt?a=1', NULL],
      'a path starting with the name of the file' => [['Disallow: /'], '/robots.txt.bak', FALSE],
      'an encoded reserved character kept' => [['Disallow: /a%2Fb'], '/a/b', NULL],
    ];
  }

  public function testFindRuleHandlesManyAgentsSharingRules(): void {
    $agents = array_map(static fn(int $index): string => 'User-agent: bot' . $index, range(1, 5000));
    $rules = array_map(static fn(int $index): string => 'Disallow: /' . $index, range(1, 5000));
    $content = implode("\n", [...$agents, 'User-agent: Googlebot', ...$rules]);

    $this->assertSame(['is_allowed' => FALSE, 'pattern' => '/5000'], $this->testObject->robotsFindRule($content, 'Googlebot', '/5000'));
  }

  public function testFindRuleHandlesManyWildcards(): void {
    $content = "User-agent: *\nDisallow: /" . str_repeat('*a', 100) . '*b$';

    $this->assertNull($this->testObject->robotsFindRule($content, 'Googlebot', '/' . str_repeat('a', 5000)));
  }

}

/**
 * Test implementation of RobotsTrait.
 */
class RobotsTraitTestImplementation {

  use RobotsTrait;

}
