<?php

declare(strict_types=1);

namespace Drupal\mysite_core\Controller;

use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\mysite_core\Time\TimeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for providing test content.
 */
final class TestContent extends ControllerBase {

  public function __construct(
    private readonly TimeInterface $time,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('mysite_core.time'),
    );
  }

  /**
   * Provides example content for route specific authentication.
   *
   * @return array<mixed>
   *   The username of the current logged in user.
   */
  public function testCurrentUser(): array {
    $account = $this->currentUser();

    return [
      '#markup' => $account->getAccountName(),
      '#cache' => ['contexts' => ['user']],
    ];
  }

  /**
   * Returns the current time as plain text.
   */
  public function testTime(): Response {
    return new Response((string) $this->time->getCurrentTime(), 200, [
      'Content-Type' => 'text/plain',
      'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
  }

  /**
   * Echoes the value of the X-Config-No-Override request header.
   *
   * Used by ConfigOverrideTrait tests to verify that the Behat process
   * successfully signals the SUT.
   */
  public function testConfigNoOverrideHeader(Request $request): Response {
    $value = (string) $request->headers->get('X-Config-No-Override', '');

    return new Response($value, 200, [
      'Content-Type' => 'text/plain',
      'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
  }

  /**
   * Returns the system.site name, honoring X-Config-No-Override.
   *
   * Demonstrates the SUT-side implementation expected by
   * ConfigOverrideTrait: when the request header lists a config name, the
   * original (un-overridden) value is returned via
   * ImmutableConfig::getOriginal().
   */
  public function testConfigSystemSiteName(Request $request): Response {
    $config = $this->config('system.site');
    $header = (string) $request->headers->get('X-Config-No-Override', '');
    $disabled = array_filter(array_map(trim(...), explode(',', $header)));

    $value = in_array('system.site', $disabled, TRUE)
      ? (string) $config->getOriginal('name', FALSE)
      : (string) $config->get('name');

    return new Response($value, 200, [
      'Content-Type' => 'text/plain',
      'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
  }

  /**
   * Returns the system.site mail in a response that the page cache stores.
   *
   * The response carries the cache tags of the config object, including the
   * tags of the modules that override it.
   */
  public function testConfigSystemSiteMail(): CacheableResponse {
    $config = $this->config('system.site');

    $response = new CacheableResponse((string) $config->get('mail'), 200, ['Content-Type' => 'text/plain']);
    $response->addCacheableDependency($config);

    return $response;
  }

  /**
   * Returns an HTML page carrying an X-Robots-Tag response header.
   *
   * The header value comes from the "value" query parameter and defaults to
   * "noindex".
   */
  public function testRobotsHeader(Request $request): Response {
    $value = (string) $request->query->get('value', 'noindex');

    return new Response('<!DOCTYPE html><html lang="en"><head><title>Robots header test</title></head><body><h1>Robots header test</h1></body></html>', 200, [
      'Content-Type' => 'text/html; charset=UTF-8',
      'X-Robots-Tag' => $value,
      'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
  }

  /**
   * Echoes the request headers and body as plain text.
   *
   * Each header is a "name: value" line with the name in lowercase, and a
   * blank line separates the headers from the body.
   */
  public function testRequestEcho(Request $request): Response {
    $lines = [];

    foreach ($request->headers->all() as $name => $values) {
      $lines[] = $name . ': ' . implode(', ', $values);
    }

    return new Response(implode("\n", $lines) . "\n\n" . $request->getContent(), 200, [
      'Content-Type' => 'text/plain',
      'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
  }

  /**
   * Returns the query, the form fields and the files PHP parsed, as JSON.
   */
  public function testRequestFields(Request $request): JsonResponse {
    $files = array_map(static fn(UploadedFile $file): array => [
      'name' => $file->getClientOriginalName(),
      'type' => $file->getClientMimeType(),
      'content' => base64_encode($file->getContent()),
    ], $request->files->all());

    return new JsonResponse([
      'query' => $request->query->all(),
      'fields' => $request->request->all(),
      'files' => $files,
    ], 200, ['Cache-Control' => 'no-cache, no-store, must-revalidate']);
  }

  /**
   * Returns a response with the status code of the path.
   *
   * The body comes from the "body" query parameter and defaults to none.
   */
  public function testStatus(Request $request, string $code): Response {
    return new Response((string) $request->query->get('body', ''), (int) $code, [
      'Content-Type' => 'text/plain',
      'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
  }

}
