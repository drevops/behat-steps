<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Extension\Http\LimitedHttpClient;
use DrevOps\BehatSteps\Extension\Tag;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

/**
 * Test file download functionality with content verification.
 *
 * - Download files through links and URLs with session cookie handling.
 * - Verify file names, content, and zip archive entries.
 * - Set up download directories and handle file cleanup.
 *
 * Skip processing with tag: `@behat-steps-skip:FileDownloadTrait`.
 *
 * Special tags:
 * - `@download` - enable download handling
 *
 * @title File downloads
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait FileDownloadTrait {

  /**
   * The tag that prepares the download directory around the scenario.
   */
  protected const string FILE_DOWNLOAD_TAG = 'download';

  /**
   * Information about downloaded file.
   *
   * @var array<string, mixed>
   */
  protected array $fileDownloadDownloadedFileInfo = [];

  /**
   * Prepare scenario to work with this trait.
   */
  #[BeforeScenario]
  public function fileDownloadBeforeScenario(BeforeScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope)) {
      return;
    }

    if (Tag::has($scope, self::FILE_DOWNLOAD_TAG)) {
      $this->fileDownloadRemoveTempDir();
      $this->fileDownloadPrepareTempDir();
    }
  }

  /**
   * Cleanup after scenario run.
   */
  #[AfterScenario]
  public function fileDownloadAfterScenario(AfterScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope)) {
      return;
    }

    if (Tag::has($scope, self::FILE_DOWNLOAD_TAG)) {
      $this->fileDownloadRemoveTempDir();
    }
  }

  /**
   * Download a file from the specified URL.
   *
   * @code
   * When I download the file from the URL "/files/document.pdf"
   * When I download the file from the URL "http://example.com/files/report.xlsx"
   * @endcode
   *
   * @actor:person
   */
  #[When('I download the file from the URL :url')]
  public function fileDownloadFrom(string $url): void {
    $this->fileDownloadLoad($url);
  }

  /**
   * Download the file from the specified HTML link.
   *
   * @code
   * When I download the file from the link "Download PDF"
   * When I download the file from the link "Get Report"
   * @endcode
   *
   * @actor:person
   */
  #[When('I download the file from the link :link')]
  public function fileDownloadFromLink(string $link): void {
    $this->fileDownloadLoad($this->fileDownloadGetLink($link)->getAttribute('href'));
  }

  /**
   * Assert the contents of the download file.
   *
   * @code
   * Then the downloaded file should contain:
   * """
   * Financial Report 2023
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the downloaded file should contain:')]
  public function fileDownloadAssertFileContains(PyStringNode $string): void {
    if ($this->fileDownloadFindLine((string) $string) === NULL) {
      throw new ExpectationException('Unable to find a content line with searched string.', $this->getSession()->getDriver());
    }
  }

  /**
   * Assert the file name of the downloaded file.
   *
   * @code
   * Then the downloaded file name should be "report.pdf"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the downloaded file name should be :name')]
  public function fileDownloadAssertFileNameEquals(string $name): void {
    $this->fileDownloadRequireDownload();

    if ($name !== $this->fileDownloadDownloadedFileInfo['file_name']) {
      throw new ExpectationException(sprintf('The downloaded file name is "%s", but expected "%s".', $this->fileDownloadDownloadedFileInfo['file_name'], $name), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert the downloaded file name contains a specific string.
   *
   * @code
   * Then the downloaded file name should contain "report"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the downloaded file name should contain :partial_name')]
  public function fileDownloadAssertFileNameContains(string $partial_name): void {
    $this->fileDownloadRequireDownload();

    if (!str_contains((string) $this->fileDownloadDownloadedFileInfo['file_name'], $partial_name)) {
      throw new ExpectationException(sprintf('The downloaded file name "%s" does not contain "%s".', $this->fileDownloadDownloadedFileInfo['file_name'], $partial_name), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert the downloaded file should be a zip archive containing specific files.
   *
   * @code
   * Then the downloaded file should be a zip archive containing files with the following names:
   *   | document.pdf |
   *   | image.jpg    |
   *   | data.csv     |
   * @endcode
   *
   * @actor:system
   */
  #[Then('the downloaded file should be a zip archive containing files with the following names:')]
  public function fileDownloadAssertZipContains(TableNode $files): void {
    $this->fileDownloadAssertZipContainsFiles($files->getColumn(0), FALSE);
  }

  /**
   * Assert the downloaded file should be a zip archive containing files with partial names.
   *
   * @code
   * Then the downloaded file should be a zip archive containing files with the following partial names:
   *   | report |
   *   | data   |
   *   | image  |
   * @endcode
   *
   * @actor:system
   */
  #[Then('the downloaded file should be a zip archive containing files with the following partial names:')]
  public function fileDownloadAssertZipContainsPartial(TableNode $files): void {
    $this->fileDownloadAssertZipContainsFiles($files->getColumn(0), TRUE);
  }

  /**
   * Assert the downloaded file is a zip archive not containing files with partial names.
   *
   * @code
   * Then the downloaded file should be a zip archive not containing files with the following partial names:
   *   | confidential |
   *   | private      |
   *   | draft        |
   * @endcode
   *
   * @actor:system
   */
  #[Then('the downloaded file should be a zip archive not containing files with the following partial names:')]
  public function fileDownloadAssertZipNotContainsPartial(TableNode $files): void {
    $this->fileDownloadAssertZipNotContainsFiles($files->getColumn(0), TRUE);
  }

  /**
   * Download a file and keep it as the scenario's download.
   *
   * @param string $url
   *   The URL, absolute or relative to the Mink `base_url`.
   */
  public function fileDownloadLoad(string $url): void {
    if (empty(parse_url($url, PHP_URL_HOST))) {
      $url = rtrim($this->getMinkParameter('base_url'), '/') . '/' . ltrim($url, '/');
    }

    $this->fileDownloadDownloadedFileInfo = $this->fileDownloadProcess($url);

    // @codeCoverageIgnoreStart
    if (!$this->fileDownloadDownloadedFileInfo['file_path']) {
      throw new \RuntimeException(sprintf('Unable to download file from URL "%s".', $url));
    }

    $file_data = file_get_contents($this->fileDownloadDownloadedFileInfo['file_path']);

    if ($file_data === FALSE) {
      throw new \RuntimeException('Unable to load content for downloaded file from temporary local file.');
    }

    // @codeCoverageIgnoreEnd
    $this->fileDownloadDownloadedFileInfo['content'] = $file_data;
  }

  /**
   * Find the first line of the downloaded file that contains a string.
   *
   * @param string $search
   *   The string to find, or a regular expression the line must match.
   *
   * @return string|null
   *   The line, or NULL when no line holds the string.
   *
   * @throws \RuntimeException
   *   When no file has been downloaded yet.
   */
  public function fileDownloadFindLine(string $search): ?string {
    $this->fileDownloadRequireDownload();

    $lines = preg_split('/\R/', (string) $this->fileDownloadDownloadedFileInfo['content']);

    foreach (is_array($lines) ? $lines : [] as $line) {
      if ($this->fileDownloadIsRegex($search) ? preg_match($search, $line) === 1 : str_contains($line, $search)) {
        return $line;
      }
    }

    return NULL;
  }

  /**
   * Assert that the downloaded ZIP archive holds every named file.
   *
   * @param array<int, string> $names
   *   The file names to find.
   * @param bool $is_partial
   *   Whether a file name only has to contain a name.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the archive misses a file, naming every file it misses.
   */
  public function fileDownloadAssertZipContainsFiles(array $names, bool $is_partial): void {
    $zip = $this->fileDownloadOpenZip();

    $errors = [];

    foreach ($names as $name) {
      if (!$this->fileDownloadZipHasEntry($zip, $name, $is_partial)) {
        $errors[] = $is_partial ? sprintf('Unable to find any file partially named "%s" in archive.', $name) : sprintf('Unable to find file "%s" in archive.', $name);
      }
    }

    if ($errors !== []) {
      throw new ExpectationException(implode(PHP_EOL, $errors), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that the downloaded ZIP archive holds none of the named files.
   *
   * @param array<int, string> $names
   *   The file names to look for.
   * @param bool $is_partial
   *   Whether a file name only has to contain a name to count.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the archive holds a file, naming every file it holds.
   */
  public function fileDownloadAssertZipNotContainsFiles(array $names, bool $is_partial): void {
    $zip = $this->fileDownloadOpenZip();

    $errors = [];

    foreach ($names as $name) {
      if ($this->fileDownloadZipHasEntry($zip, $name, $is_partial)) {
        $errors[] = $is_partial ? sprintf('Found file partially named "%s" in archive, but it should not.', $name) : sprintf('Found file "%s" in archive, but it should not.', $name);
      }
    }

    if ($errors !== []) {
      throw new ExpectationException(implode(PHP_EOL, $errors), $this->getSession()->getDriver());
    }
  }

  /**
   * Check whether a ZIP archive holds a file.
   *
   * @param \ZipArchive $zip
   *   The open archive.
   * @param string $name
   *   The file name.
   * @param bool $is_partial
   *   Whether a file name only has to contain the name.
   */
  protected function fileDownloadZipHasEntry(\ZipArchive $zip, string $name, bool $is_partial): bool {
    if (!$is_partial) {
      return $zip->locateName($name) !== FALSE;
    }

    for ($i = 0; $i < $zip->numFiles; $i++) {
      $stat = $zip->statIndex($i);

      if ($stat !== FALSE && str_contains((string) $stat['name'], $name)) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Require a file to have been downloaded in the current scenario.
   *
   * @throws \RuntimeException
   *   When no file has been downloaded yet.
   */
  protected function fileDownloadRequireDownload(): void {
    if ($this->fileDownloadDownloadedFileInfo === []) {
      throw new \RuntimeException('No file has been downloaded. Download a file before asserting on it.');
    }
  }

  /**
   * Return a link on the page by its text, id, title or alt.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such link.
   */
  protected function fileDownloadGetLink(string $link): NodeElement {
    $page = $this->getSession()->getPage();
    $link_element = $page->findLink($link);

    if (!$link_element) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'link', 'text', $link);
    }

    return $link_element;
  }

  /**
   * Open downloaded ZIP archive and validate contents.
   */
  public function fileDownloadOpenZip(): \ZipArchive {
    // @codeCoverageIgnoreStart
    if (!class_exists('\ZipArchive')) {
      throw new \RuntimeException('ZIP extension is not enabled for PHP.');
    }

    // @codeCoverageIgnoreEnd
    $this->fileDownloadRequireDownload();

    // @codeCoverageIgnoreStart
    if (empty($this->fileDownloadDownloadedFileInfo) || empty($this->fileDownloadDownloadedFileInfo['content_type'])) {
      throw new \RuntimeException('Downloaded file information does not have content type data.');
    }

    // @codeCoverageIgnoreEnd
    $file_name = $this->fileDownloadDownloadedFileInfo['file_name'] ?? '';
    $has_zip_extension = str_ends_with(strtolower($file_name), '.zip');

    if (!$has_zip_extension && !in_array($this->fileDownloadDownloadedFileInfo['content_type'], [
      'application/octet-stream',
      'application/zip',
    ], TRUE)) {
      throw new ExpectationException('The downloaded file does not have correct headers set for ZIP.', $this->getSession()->getDriver());
    }

    $zip = new \ZipArchive();
    $result = $zip->open($this->fileDownloadDownloadedFileInfo['file_path']);

    if ($result !== TRUE) {
      if ($result === \ZipArchive::ER_NOZIP) {
        throw new ExpectationException('The downloaded file is not a valid ZIP file.', $this->getSession()->getDriver());
      }

      // @codeCoverageIgnoreStart
      throw new \RuntimeException('Downloaded file cannot be read.');
      // @codeCoverageIgnoreEnd
    }

    return $zip;
  }

  /**
   * Download file.
   *
   * The detached client sends the request, so it carries the scenario's
   * cookies and headers. The page the session holds is left untouched.
   *
   * @param string $url
   *   URL to download file from.
   * @param array<string, mixed> $options
   *   Symfony HttpClient options, merged over the trait's 'timeout',
   *   'max_duration' and size limit.
   *
   * @return array<string, string>
   *   Array of downloaded file information.
   */
  public function fileDownloadProcess(string $url, array $options = []): array {
    $extra = is_array($options['extra'] ?? NULL) ? $options['extra'] : [];
    $options += ['timeout' => $this->fileDownloadGetTimeout(), 'max_duration' => $this->fileDownloadGetMaxDuration()];
    $options['extra'] = $extra + [LimitedHttpClient::MAX_SIZE => $this->fileDownloadGetMaxSize() * 1024 * 1024];

    $browser = $this->httpDetachedClient($options);
    $browser->setMaxRedirects(10);

    try {
      $browser->request('GET', $url);
    }
    catch (TransportExceptionInterface $exception) {
      throw new \RuntimeException(sprintf('Unable to download file from URL "%s": %s.', $url, rtrim($exception->getMessage(), '.')), 0, $exception);
    }

    $response = $browser->getInternalResponse();
    $content = $response->getContent();
    $status = $response->getStatusCode();

    if ($status >= 400) {
      throw new \RuntimeException(sprintf('The URL "%s" returned HTTP status %d.', $url, $status));
    }

    if ($content === '') {
      throw new \RuntimeException(sprintf('Unable to save temp file from URL "%s".', $url));
    }

    $headers = $this->fileDownloadParseHeaders($response->getHeaders());

    $directory = $this->fileDownloadGetTempDir();
    $this->fileDownloadRequireOwnDir($directory);

    $url_file_name = parse_url($url, PHP_URL_PATH);
    $url_file_name = $url_file_name ? basename($url_file_name) : $url_file_name;
    $headers['file_name'] = empty($headers['file_name']) && !empty($url_file_name) ? $url_file_name : $headers['file_name'];

    $file_path = empty($headers['file_name']) ? tempnam($directory, 'behat') : $directory . '/' . $headers['file_name'];

    if (!$file_path) {
      // @codeCoverageIgnoreStart
      throw new \RuntimeException('Unable to create temp file for downloaded content.');
      // @codeCoverageIgnoreEnd
    }

    if (is_link($file_path)) {
      throw new \RuntimeException(sprintf('The downloaded file cannot be written, because "%s" is a link.', $file_path));
    }

    $file_name = basename($file_path);

    $written = file_put_contents($file_path, $content);

    if ($written === FALSE) {
      // @codeCoverageIgnoreStart
      throw new \RuntimeException(sprintf('Unable to write downloaded content into file "%s".', $file_path));
      // @codeCoverageIgnoreEnd
    }

    return ['file_name' => $file_name, 'file_path' => $file_path] + $headers;
  }

  /**
   * Extract downloaded file information from the response headers.
   *
   * @param array<array-key, string|array<int, string>> $headers
   *   Response headers keyed by name, each a value or a list of values.
   *
   * @return array<string, string>
   *   Array of parsed headers, if any.
   */
  protected function fileDownloadParseHeaders(array $headers): array {
    $parsed_headers = [];

    foreach ($headers as $name => $values) {
      $name = strtolower((string) $name);
      $value = trim(implode(', ', (array) $values));

      if ($name === 'content-disposition' && preg_match('/attachment;\s*filename\s*=\s*"([^"]+)"/', $value, $matches) === 1) {
        // Windows separates directories with a backslash, and basename()
        // splits at it only there.
        $file_name = basename(str_replace('\\', '/', trim($matches[1])));

        if (!in_array($file_name, ['', '.', '..'], TRUE) && !str_contains($file_name, "\0")) {
          $parsed_headers['file_name'] = $file_name;
        }
      }

      if ($name === 'content-type' && $value !== '') {
        $parsed_headers['content_type'] = $value;
      }
    }

    return $parsed_headers;
  }

  /**
   * Require the download directory to belong to the account of the suite.
   *
   * Every account of the machine can create a directory in one that is open to
   * all, as a shared temporary directory is. A directory elsewhere is not
   * checked.
   *
   * @throws \RuntimeException
   *   When the directory is a link or belongs to another account.
   */
  protected function fileDownloadRequireOwnDir(string $directory): void {
    $directory = rtrim($directory, '/');
    $permissions = @fileperms(dirname($directory));

    if ($permissions === FALSE || ($permissions & 0002) === 0) {
      return;
    }

    $is_link = is_link($directory);

    if ($is_link || (function_exists('posix_geteuid') && is_dir($directory) && fileowner($directory) !== posix_geteuid())) {
      $problem = $is_link ? sprintf('is a link. Tag the scenario with "@%s" to create it anew', self::FILE_DOWNLOAD_TAG) : 'belongs to another account. Ask its owner to remove it';

      throw new \RuntimeException(sprintf('The download directory "%s" %s, or set the "temp_dir" option to another directory.', $directory, $problem));
    }
  }

  /**
   * Prepare temporary directory for file downloads.
   *
   * Only the account that runs the suite can open the directory.
   *
   * @throws \RuntimeException
   *   When the directory already exists or cannot be created.
   */
  protected function fileDownloadPrepareTempDir(): void {
    $directory = $this->fileDownloadGetTempDir();

    (new Filesystem())->mkdir(dirname($directory));

    // A directory another account created in the meantime makes this fail.
    if (!@mkdir($directory, 0700)) {
      throw new \RuntimeException(sprintf('The download directory "%s" already exists or cannot be created.', $directory));
    }
  }

  /**
   * Remove temporary directory for file downloads.
   */
  protected function fileDownloadRemoveTempDir(): void {
    $fs = new Filesystem();

    // exists() reports a link to a missing target as missing.
    if ($fs->exists($this->fileDownloadGetTempDir()) || is_link($this->fileDownloadGetTempDir())) {
      $fs->remove($this->fileDownloadGetTempDir());
    }
  }

  /**
   * Get temp download dir.
   */
  public function fileDownloadGetTempDir(): string {
    return $this->getOptionString('file_download', 'temp_dir');
  }

  /**
   * Get the time, in seconds, a file download may wait for data.
   */
  public function fileDownloadGetTimeout(): int {
    return $this->getOptionInt('file_download', 'timeout');
  }

  /**
   * Get the longest time, in seconds, a file download may take in total.
   */
  public function fileDownloadGetMaxDuration(): int {
    return $this->getOptionInt('file_download', 'max_duration');
  }

  /**
   * Get the size, in megabytes, of the largest file a download may fetch.
   */
  public function fileDownloadGetMaxSize(): int {
    return $this->getOptionInt('file_download', 'max_size');
  }

  /**
   * Check if a string is a regular expression pattern.
   *
   * @param string $string
   *   The string to check.
   *
   * @return bool
   *   TRUE if the string is a regex pattern, FALSE otherwise.
   */
  protected function fileDownloadIsRegex(string $string): bool {
    $string = trim($string);
    return preg_match('/^\/.+\/[imsxADSUXJun]*$/', $string) === 1;
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function fileDownloadConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: 'If `TRUE`, empties and creates the `temp_dir` directory before a `@download` scenario and deletes it afterward. If `FALSE`, the download steps need that directory to exist already.'),
      new Option('temp_dir', default: '/tmp/behat_downloads', description: 'The directory the download steps write downloaded files into. A `@download` scenario deletes it, with everything in it, before and after the scenario. A relative path resolves against the working directory, which bootstrapping Drupal in-process changes, so an absolute path is safer. Inside a directory open to every account, such as `/tmp`, a download fails when this directory is a link or belongs to another account.'),
      new Option('timeout', default: 120, description: 'The time, in seconds, a download can go without receiving data before it fails.'),
      new Option('max_duration', default: 600, description: 'The longest time, in seconds, a download can take in total, redirects included, before it fails. `0` sets no limit, so set it only for a server you trust.'),
      new Option('max_size', default: 512, description: 'The size, in megabytes, of the largest file a download can fetch before it fails, counted after decompression. `0` sets no limit, so set it only for a server you trust.'),
    ];
  }

}
