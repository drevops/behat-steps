<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Steps\Web\AccessTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests for AccessTrait.
 */
#[CoversTrait(AccessTrait::class)]
class AccessTraitTest extends UnitTestCase {

  /**
   * Tests that a step requests every page and lists each wrong one.
   *
   * @param string $method
   *   The step method.
   * @param array<int, string> $pages
   *   The pages of the table.
   * @param array<int, string> $expected_lines
   *   The lines of the expected exception message, or none when the step
   *   passes.
   */
  #[DataProvider('dataProviderAssertPages')]
  public function testAssertPages(string $method, array $pages, array $expected_lines): void {
    $mink = new Mink(['default' => new Session($this->createStub(DriverInterface::class))]);
    $mink->setDefaultSessionName('default');

    $context = new AccessTraitTestImplementation();
    $context->setMink($mink);
    $context->setMinkParameter('base_url', 'http://nginx:8080');

    $message = NULL;

    try {
      $context->{$method}(new TableNode(array_map(static fn(string $page): array => [$page], $pages)));
    }
    catch (ExpectationException $exception) {
      $message = $exception->getMessage();
    }

    $this->assertSame($expected_lines === [] ? NULL : implode(PHP_EOL, $expected_lines), $message);
    $this->assertSame($pages, $context->requests);
  }

  public static function dataProviderAssertPages(): \Iterator {
    yield 'access to every page' => ['accessAssertPagesAllowed', ['/200', '/204'], []];
    yield 'no access to every page' => ['accessAssertPagesNotAllowed', ['/403', '/403?a=1'], []];
    yield 'access to some pages' => ['accessAssertPagesAllowed', ['/403', '/200', '/404', '/302', '/500'], [
      '4 of 5 pages are not accessible, but they should be:',
      '  The path "/403" responds with the status code 403.',
      '  The path "/404" responds with the status code 404.',
      '  The path "/302" redirects to "http://nginx:8080/user/login" with the status code 302.',
      '  The path "/500" responds with the status code 500.',
    ],
    ];
    yield 'no access to some pages' => ['accessAssertPagesNotAllowed', ['/200', '/403', '/401', '/404', '/302', '/500'], [
      '5 of 6 pages do not deny access with the status code 403, but they should:',
      '  The path "/200" responds with the status code 200.',
      '  The path "/401" responds with the status code 401.',
      '  The path "/404" responds with the status code 404.',
      '  The path "/302" redirects to "http://nginx:8080/user/login" with the status code 302.',
      '  The path "/500" responds with the status code 500.',
    ],
    ];
  }

}

/**
 * Test implementation of AccessTrait.
 *
 * The detached client answers each path with the status code it names.
 */
class AccessTraitTestImplementation extends WebRawContext {

  use AccessTrait;

  /**
   * Paths the detached client requested.
   *
   * @var list<string>
   */
  public array $requests = [];

  /**
   * {@inheritdoc}
   */
  public function httpDetachedClient(array $options = []): AbstractBrowser {
    return new HttpBrowser(new MockHttpClient(function (string $method, string $url): MockResponse {
      $path = substr($url, strlen('http://nginx:8080'));
      $this->requests[] = $path;
      $status = (int) substr($path, 1, 3);

      return new MockResponse('', ['http_code' => $status, 'response_headers' => $status === 302 ? ['Location' => '/user/login'] : []]);
    }));
  }

}
