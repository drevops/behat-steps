<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\ServiceContainer;

use Behat\Behat\Context\ServiceContainer\ContextExtension;
use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Driver\CoreDriver;
use Behat\Mink\Driver\Selenium2Driver;
use Behat\Mink\Element\DocumentElement as UpstreamDocumentElement;
use Behat\MinkExtension\ServiceContainer\MinkExtension;
use Behat\Testwork\ServiceContainer\Extension as ExtensionInterface;
use Behat\Testwork\ServiceContainer\ExtensionManager;
use DMore\ChromeDriver\ChromeDriver;
use DMore\ChromeDriver\ChromePage;
use DrevOps\BehatSteps\Extension\Auth\Authenticator;
use DrevOps\BehatSteps\Extension\Browser\Driver\ScopedChromeDriver;
use DrevOps\BehatSteps\Extension\Browser\Driver\TextInputSelenium2Driver;
use DrevOps\BehatSteps\Extension\Browser\Element\DocumentElement;
use DrevOps\BehatSteps\Extension\Drupal\ServiceContainer\DrupalBackendProvider;
use DrevOps\BehatSteps\Extension\Generator\ClassGenerator;
use DrevOps\BehatSteps\Extension\Http\CredentialScope;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactory;
use DrevOps\BehatSteps\Extension\Http\ScopedHttpBrowser;
use DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser;
use DrevOps\BehatSteps\Extension\ServiceContainer\Driver\BrowserKitFactory;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Behat extension wiring the backend layer, services and hooks into a suite.
 */
final class BehatStepsExtension implements ExtensionInterface {

  /**
   * Key the Behat configuration holds this extension's settings under.
   */
  public const string CONFIG_KEY = 'behat_steps';

  /**
   * Container parameter holding the configured ordered backend list.
   */
  public const string BACKENDS_PARAMETER = 'behat_steps.backends';

  /**
   * Container parameter holding whether experimental fallbacks rethrow.
   */
  public const string EXPERIMENTAL_STRICT_PARAMETER = 'behat_steps.experimental.strict';

  /**
   * Container parameter holding the hosts that receive the credentials.
   */
  public const string CREDENTIAL_HOSTS_PARAMETER = 'behat_steps.credential_hosts';

  /**
   * Service ID of the transport the detached and bare browsers send through.
   */
  public const string TRANSPORT_SERVICE = 'behat_steps.http_client';

  /**
   * Name of the Mink session the REST, JSON and XML steps send through.
   *
   * A session the Mink configuration declares under this name keeps its own
   * connection options, and the shared transport leaves them out.
   */
  public const string REST_SESSION = 'rest';

  /**
   * The factory registered with Mink, NULL when the suite registers no Mink.
   */
  protected ?BrowserKitFactory $browserKitFactory = NULL;

  /**
   * The providers of the shipped backends, in registration order.
   *
   * @var array<int, \DrevOps\BehatSteps\Extension\ServiceContainer\BackendProviderInterface>
   */
  protected readonly array $backendProviders;

  /**
   * Constructs the extension with the shipped backend providers.
   */
  public function __construct() {
    $this->backendProviders = [new DrupalBackendProvider()];
  }

  /**
   * {@inheritdoc}
   */
  public function getConfigKey(): string {
    return self::CONFIG_KEY;
  }

  /**
   * {@inheritdoc}
   */
  public function initialize(ExtensionManager $extensionManager): void {
    $this->initializeBrowserKitFactory($extensionManager);
  }

  /**
   * {@inheritdoc}
   */
  public function load(ContainerBuilder $container, array $config): void {
    $this->aliasDocumentElement();

    $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/config'));
    $loader->load('services.yml');
    $loader->load('backends/blackbox.yml');

    $this->loadParameters($container, $config);

    foreach ($this->backendProviders as $provider) {
      $provider->load($container, $config);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function process(ContainerBuilder $container): void {
    $this->processBackendPass($container);

    foreach ($this->backendProviders as $provider) {
      $provider->process($container);
    }

    $this->processBackends($container);
    $this->processClassGenerator($container);
    $this->processHttpClient($container);
    $this->processCredentialScope($container);
    $this->processTextInput($container);
  }

  /**
   * {@inheritdoc}
   */
  public function configure(ArrayNodeDefinition $builder): void {
    $defaults = $this->collectParameterDefaults();

    // @formatter:off
    // phpcs:disable
    $builder
      ->beforeNormalization()
        ->ifArray()
        ->then(static fn(array $config): array => self::rejectRenamedKeys($config))
      ->end();

    $children = $builder->children();

    $children
      ->arrayNode('backends')
        ->info('The backends a scenario can use, most preferred first. A step asks for a capability, and the first backend in the list that provides it does the work, so the list is both the allowlist and the precedence order. A bare entry names a registered backend, such as "drupal", "drush" or "blackbox". A "name: backend" entry gives the backend a name of its own, so each profile can map the same "@backend:name" tag to a different backend. A name holds only letters, digits, "_" and "-", and appears once, whatever its case. An empty list, the default, allows every registered backend, in registration order.' . PHP_EOL
          . '  - drupal' . PHP_EOL
          . '  - remote: drush' . PHP_EOL
          . '  - blackbox' . PHP_EOL)
        ->normalizeKeys(FALSE)
        ->prototype('scalar')->end()
      ->end()
      ->scalarNode('login_field')
        ->defaultValue('name')
        ->info('The user property whose value the login steps type into the username field. Set it to "mail" for a site that signs users in by email, or to any other property the site accepts as a login. "text.username_field" holds the label of the field the value goes into.')
      ->end()
      ->arrayNode('regions')
        ->info('The named regions the region steps look in, each mapped to a CSS selector. A step such as "I press the button :button in the region :region" takes the name as written, and a name the map doesn\'t hold fails the step.' . PHP_EOL
          . '  Header: "#header"' . PHP_EOL
          . '  Content: "#main .region-content"' . PHP_EOL
          . '  Right sidebar: "#sidebar-second"' . PHP_EOL)
        ->useAttributeAsKey('key')
        ->prototype('scalar')->end()
      ->end()
      ->arrayNode('text')
        ->info(
          "The paths and labels of the login and logout forms, for a site whose forms differ from the defaults. The section accepts keys it doesn't declare, so a misspelled key is ignored, and the key it was meant to set keeps its default." . PHP_EOL
          . '  login_url: "/account/login"' . PHP_EOL
          . '  logout_url: "/account/logout"' . PHP_EOL
          . '  logout_confirm_url: "/account/logout/confirm"' . PHP_EOL
          . '  login: "Sign in"' . PHP_EOL
          . '  logout: "Sign out"' . PHP_EOL
          . '  password_field: "Enter your password"' . PHP_EOL
          . '  username_field: "Email address"'
        )
        ->ignoreExtraKeys(FALSE)
        ->addDefaultsIfNotSet()
        ->children()
          ->scalarNode('login_url')
            ->defaultValue($defaults['text']['login_url'] ?? NULL)
            ->info('The path of the login form the login steps fill in and submit.')
          ->end()
          ->scalarNode('logout_url')
            ->defaultValue($defaults['text']['logout_url'] ?? NULL)
            ->info('The path the logout steps visit to log out.')
          ->end()
          ->scalarNode('logout_confirm_url')
            ->defaultValue($defaults['text']['logout_confirm_url'] ?? NULL)
            ->info('The path of the logout confirmation form. When the logout steps land on it, they press the button "text.logout" names.')
          ->end()
          ->scalarNode('login')
            ->defaultValue($defaults['text']['login'] ?? NULL)
            ->info("The label of the login form's submit button.")
          ->end()
          ->scalarNode('logout')
            ->defaultValue($defaults['text']['logout'] ?? NULL)
            ->info('The text of the logout link, and the label of the button on the logout confirmation form.')
          ->end()
          ->scalarNode('password_field')
            ->defaultValue($defaults['text']['password_field'] ?? NULL)
            ->info('The label of the password field on the login form.')
          ->end()
          ->scalarNode('username_field')
            ->defaultValue($defaults['text']['username_field'] ?? NULL)
            ->info('The label of the username field on the login form.')
          ->end()
        ->end()
      ->end()
      ->integerNode('login_wait')
        ->min(0)
        ->defaultValue(0)
        ->info(sprintf('The longest time, in seconds, the login steps wait for each sign that a login took effect: the browser leaving the login form, the page rendering and the logged-in selector matching. At "0", the lowest value, they don\'t wait. In a JavaScript session, 2 waits last up to %d seconds each even at "0", or this value when it\'s larger: the one for the browser to leave the login form, and the one for the logged-in selector or the logout link to show on the homepage, the last place the login steps check. Each wait ends as soon as its sign appears.', Authenticator::JAVASCRIPT_LOGIN_WAIT))
      ->end()
      ->variableNode('allowed_hosts')
        ->defaultNull()
        ->info('The hosts, besides the one of Mink\'s "base_url", that the login steps can fill in the login form on and the email link steps can follow a link to. Without a list, the default, both work on any host. With one, a step fails before it opens a URL on another host. The browser follows redirects on its own, so a step checks the page they end on and fails when that page is on another host. The login steps check the page again right before they type the password and submit the form. An empty list allows only the host of "base_url". An entry is a whole host name, without a scheme, a port, a path or a wildcard, and it matches every port of that host. The one-time login link step isn\'t checked.' . PHP_EOL
          . '  - sso.example.com' . PHP_EOL
          . '  - accounts.example.com' . PHP_EOL)
        ->validate()
          ->always(static fn(mixed $hosts): ?array => self::validateHosts('allowed_hosts', $hosts))
        ->end()
      ->end()
      ->variableNode('credential_hosts')
        ->defaultNull()
        ->info('The hosts, besides the one of Mink\'s "base_url", that the browser session sends its basic-auth credentials and the headers the steps set to. Without a list, the default, BrowserKit and Chrome send both to every host a scenario visits, and the step headers to every host it is redirected to. With one, a request to any other host gets neither. An empty list sends them to the site only, which matches by the scheme, host and port of "base_url". An entry is a whole host name, without a scheme, a port, a path or a wildcard, and it matches every scheme and port of that host. Selenium2 sends no headers, and its browser sends the credentials in "base_url" to that site only, so a list changes nothing there. The "http_client_parameters" of a session still apply to every host, and a session named "rest" isn\'t limited. The Chrome session needs "dmore/chrome-mink-driver" 2.11.2 or newer.' . PHP_EOL
          . '  - www.example.com' . PHP_EOL
          . '  - files.example.com' . PHP_EOL)
        ->validate()
          ->always(static fn(mixed $hosts): ?array => self::validateHosts('credential_hosts', $hosts))
        ->end()
      ->end()
      ->arrayNode('steps')
        ->info('The profile-wide defaults of the options the step traits declare, keyed by group and then by option name. A group takes the name of the trait that declares it, in snake case, so "JavascriptTrait" reads "javascript" and "BigPipeTrait" reads "big_pipe". A group or an option that no registered context declares is ignored, so 1 profile can carry the defaults of every suite. A value of the wrong type fails the context that declares the option.' . PHP_EOL
          . '  javascript:' . PHP_EOL
          . '    enabled: true' . PHP_EOL
          . '    fail_on_errors: false' . PHP_EOL
          . '  wait:' . PHP_EOL
          . '    ajax_timeout: 10' . PHP_EOL)
        ->useAttributeAsKey('group')
        ->prototype('variable')->end()
      ->end()
      ->arrayNode('selectors')
        ->info("The CSS selectors the login steps check pages against. The section accepts keys it doesn't declare, so a misspelled key is ignored, and the key it was meant to set keeps its default.")
        ->ignoreExtraKeys(FALSE)
        ->addDefaultsIfNotSet()
        ->children()
          ->scalarNode('login_form_selector')
            ->defaultValue($defaults['selectors']['login_form_selector'] ?? NULL)
            ->info('The CSS selector of the login form. When the page at "text.login_url" shows it and "selectors.logged_in_selector" matches nothing, the login steps count nobody as logged in.')
          ->end()
          ->scalarNode('logged_in_selector')
            ->defaultValue($defaults['selectors']['logged_in_selector'] ?? NULL)
            ->info('The CSS selector that matches only while a user is logged in, such as a class on "body". The login steps wait for it to confirm a login took effect.')
          ->end()
        ->end()
      ->end()
      ->arrayNode('blackbox')
        ->info("The backend that drives the site through the browser only. It's always registered and takes no options, so this section changes nothing. It provides no capability, so a step that asks for one fails when no other backend in the scenario's order provides it.")
      ->end()
      ->arrayNode('experimental')
        ->info('How the experimental code paths behave. An experimental code path is a workaround or a behavior that may still change, such as a fallback over a failing command of a pre-release dependency. Each one that runs is listed once at the end of the run, with how many times it ran, whatever this section sets.')
        ->addDefaultsIfNotSet()
        ->children()
          ->booleanNode('strict')
            ->defaultFalse()
            ->info('Whether an experimental fallback throws the failure it would otherwise absorb, so the run shows what fails without the workaround. A strict run that passes shows the workaround is no longer needed.')
          ->end()
        ->end()
      ->end();

    // phpcs:enable
    // @formatter:on
    foreach ($this->backendProviders as $provider) {
      $provider->configure($children);
    }
  }

  /**
   * Registers the first-party factory for the 'browserkit_http' browser driver.
   *
   * Mink keys its driver factories by driver name, so this registration
   * replaces Mink's own. Behat initializes every extension before it builds
   * any configuration tree, so the replacement is in place when Mink declares
   * the session options.
   *
   * @param \Behat\Testwork\ServiceContainer\ExtensionManager $extension_manager
   *   The manager holding every activated extension.
   */
  protected function initializeBrowserKitFactory(ExtensionManager $extension_manager): void {
    $mink = $extension_manager->getExtension('mink');

    if (!$mink instanceof MinkExtension) {
      return;
    }

    $this->browserKitFactory = new BrowserKitFactory();

    $mink->registerDriverFactory($this->browserKitFactory);
  }

  /**
   * Puts this package's document element in place of Mink's own.
   *
   * The alias must be installed before Mink autoloads the class it replaces,
   * so the check reads declared classes only. An already-declared name is
   * left alone.
   *
   * Behat loads this extension while the container is built, before
   * any element is requested from Mink, so the replacement holds for the
   * session. A process that loaded Mink's class first, such as this package's
   * PHPUnit suite, keeps Mink's behavior, which affects only page-text
   * extraction.
   */
  protected function aliasDocumentElement(): void {
    if (!class_exists(UpstreamDocumentElement::class, FALSE)) {
      // @codeCoverageIgnoreStart
      class_alias(DocumentElement::class, UpstreamDocumentElement::class, TRUE);
      // @codeCoverageIgnoreEnd
    }
  }

  /**
   * Merges the login text and selector defaults the backend providers ship.
   *
   * A later provider overrides an earlier one, key by key.
   *
   * @return array{text: array<string, string>, selectors: array<string, string>}
   *   Values keyed by setting name.
   */
  protected function collectParameterDefaults(): array {
    $defaults = ['text' => [], 'selectors' => []];

    foreach ($this->backendProviders as $provider) {
      $provided = $provider->getParameterDefaults();
      $defaults['text'] = $provided['text'] + $defaults['text'];
      $defaults['selectors'] = $provided['selectors'] + $defaults['selectors'];
    }

    return $defaults;
  }

  /**
   * Loads test parameters.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerBuilder $container
   *   The container builder.
   * @param array<string, mixed> $config
   *   The extension configuration.
   */
  protected function loadParameters(ContainerBuilder $container, array $config): void {
    $this->rejectMovedKeys($config);

    $regions = $config['regions'] ?? [];

    // Mirror the map into the config so 'behat_steps.parameters' and
    // 'behat_steps.regions' expose the same value when 'regions' is omitted.
    $config['regions'] = $regions;

    $container->setParameter('behat_steps.parameters', $config);
    $container->setParameter('behat_steps.regions', $regions);
    $container->setParameter(self::BACKENDS_PARAMETER, $config['backends'] ?? []);
    $container->setParameter(self::CREDENTIAL_HOSTS_PARAMETER, $config['credential_hosts'] ?? NULL);
    $container->setParameter(self::EXPERIMENTAL_STRICT_PARAMETER, (bool) ($config['experimental']['strict'] ?? FALSE));
  }

  /**
   * Rejects a key that the extension reads at another path.
   *
   * The 'selectors' and 'text' nodes keep undeclared keys, so a project can
   * add entries of its own and read them back. A stray 'selectors: messages:'
   * or 'text: log_in:' is therefore accepted and never read, and the steps
   * that need its value fail one by one.
   *
   * @param array<string, mixed> $config
   *   The extension configuration.
   *
   * @throws \Symfony\Component\Config\Definition\Exception\InvalidConfigurationException
   *   When the configuration carries 'selectors: messages:', 'text: log_in:'
   *   or 'text: log_out:'.
   */
  protected function rejectMovedKeys(array $config): void {
    if (isset($config['selectors']['messages'])) {
      throw new InvalidConfigurationException(sprintf('The "selectors: messages:" setting under "%s" moved to "steps: message: selectors:". Move each severity selector across.', self::CONFIG_KEY));
    }

    $text = $config['text'] ?? [];

    foreach (['log_in' => 'login', 'log_out' => 'logout'] as $key => $replacement) {
      if (is_array($text) && array_key_exists($key, $text)) {
        throw new InvalidConfigurationException(sprintf('The "text: %s:" setting under "%s" moved to "text: %s:". Rename the key; its value is unchanged.', $key, self::CONFIG_KEY, $replacement));
      }
    }
  }

  /**
   * Rejects a 'drivers' key, naming 'backends' in its place.
   *
   * The tree rejects an undeclared key before 'load()' runs, with a message
   * listing only the declared keys, so this check runs before normalization.
   *
   * @param array<array-key, mixed> $config
   *   The extension configuration, as written.
   *
   * @return array<array-key, mixed>
   *   The configuration, unchanged.
   *
   * @throws \Symfony\Component\Config\Definition\Exception\InvalidConfigurationException
   *   When the configuration carries a 'drivers' key.
   */
  protected static function rejectRenamedKeys(array $config): array {
    if (array_key_exists('drivers', $config)) {
      throw new InvalidConfigurationException(sprintf('The "drivers" setting under "%s" moved to "backends". Rename the key; its entries are unchanged.', self::CONFIG_KEY));
    }

    return $config;
  }

  /**
   * Validates an option that lists hosts.
   *
   * @param string $option
   *   The option's name.
   * @param mixed $hosts
   *   The option's value, as written.
   *
   * @return array<int, string>|null
   *   The hosts, or NULL when the option is not set.
   *
   * @throws \Symfony\Component\Config\Definition\Exception\InvalidConfigurationException
   *   When the value is not a list, or an entry is not a host name.
   */
  protected static function validateHosts(string $option, mixed $hosts): ?array {
    if ($hosts === NULL) {
      return NULL;
    }

    if (!is_array($hosts)) {
      throw new InvalidConfigurationException(sprintf('The "%s" setting under "%s" is not a list. Write each host as an entry of a list.', $option, self::CONFIG_KEY));
    }

    foreach ($hosts as $host) {
      // An IPv6 address is written in brackets, as in a URL.
      $is_ipv6 = is_string($host) && preg_match('/^\[(.+)\]\z/', $host, $matches) === 1 && filter_var($matches[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== FALSE;

      if (!is_string($host) || (!$is_ipv6 && preg_match('/^[^\s:\/\\\\?#@*\[\]]+\z/', $host) !== 1)) {
        throw new InvalidConfigurationException(sprintf('The "%s" list under "%s" holds %s, which is not a host name. Write each entry as a host such as "sso.example.com", without a scheme, a port, a path or a wildcard.', $option, self::CONFIG_KEY, is_string($host) ? '"' . $host . '"' : 'a value of the type "' . get_debug_type($host) . '"'));
      }
    }

    return array_values($hosts);
  }

  /**
   * Runs the backend pass.
   */
  protected function processBackendPass(ContainerBuilder $container): void {
    $backend_pass = new BackendPass();
    $backend_pass->process($container);
  }

  /**
   * Validates the ordered backend list the extension configuration declares.
   *
   * The 'backends' list is both the allow-list and the precedence order.
   * Checking it at container build means a typo fails before the first
   * scenario rather than at the step that would have resolved it.
   *
   * @throws \Symfony\Component\Config\Definition\Exception\InvalidConfigurationException
   *   When an entry is not a name, a tag name is not tag-safe, or a name
   *   refers to a backend that is not registered.
   */
  protected function processBackends(ContainerBuilder $container): void {
    if (!$container->hasParameter(self::BACKENDS_PARAMETER)) {
      return;
    }

    $backends = $container->getParameter(self::BACKENDS_PARAMETER);

    if (!is_array($backends)) {
      return;
    }

    $registered = BackendPass::registeredNames($container);
    $seen = [];

    foreach ($backends as $tag => $name) {
      $tag = $this->validateBackendEntry($tag, $name, $registered);

      // Resolution lowercases a name, so 2 entries differing only by case
      // would collapse into one, and the later would replace the earlier
      // without an error.
      if (isset($seen[$tag])) {
        throw new InvalidConfigurationException(sprintf('The "backends" list under "%s" names "%s" twice. A name is matched without regard to case, so it may appear only once.', self::CONFIG_KEY, $tag));
      }

      $seen[$tag] = TRUE;
    }
  }

  /**
   * Validates 1 entry of the backend list and returns its tag name.
   *
   * @param int|string $tag
   *   The entry's key: an integer for a bare entry, the tag name otherwise.
   * @param mixed $name
   *   The entry's value, expected to be a registered backend name.
   * @param array<int, string> $registered
   *   The names the extension registers backends under.
   *
   * @return string
   *   The entry's tag name, lowercased.
   *
   * @throws \Symfony\Component\Config\Definition\Exception\InvalidConfigurationException
   *   When the entry is not a name, the tag name is not tag-safe, or the name
   *   refers to a backend that is not registered.
   */
  protected function validateBackendEntry(int|string $tag, mixed $name, array $registered): string {
    if (!is_string($name) || $name === '') {
      throw new InvalidConfigurationException(sprintf('The "backends" list under "%s" holds an entry that is not a backend name. Write each entry as a backend name, or as "tag: backend name".', self::CONFIG_KEY));
    }

    $tag = strtolower(is_int($tag) ? $name : $tag);

    // A tag name is typed into a feature file after '@backend:', so it cannot
    // carry whitespace or a second colon. '$' would also match before a
    // trailing newline, so the pattern ends in '\z'.
    if (preg_match('/^[a-z0-9_-]+\z/', $tag) !== 1) {
      throw new InvalidConfigurationException(sprintf('The "backends" list under "%s" names a backend "%s". A backend name may hold only letters, digits, "_" and "-", so that "@backend:%s" is a valid tag.', self::CONFIG_KEY, $tag, $tag));
    }

    if (!in_array(strtolower($name), $registered, TRUE)) {
      throw new InvalidConfigurationException(sprintf('The "backends" list under "%s" names the backend "%s", which is not registered. Registered backends: %s.', self::CONFIG_KEY, $name, $registered === [] ? 'none' : implode(', ', $registered)));
    }

    return $tag;
  }

  /**
   * Defines the transport the detached and bare browsers send through.
   *
   * Mink passes the 'browserkit_http' factory each session's options while the
   * extensions load, so they are read here, in the process pass after it. The
   * REST session's options are its own, so they are left out.
   *
   * @throws \Symfony\Component\Config\Definition\Exception\InvalidConfigurationException
   *   When 2 'browserkit_http' sessions declare different options.
   */
  protected function processHttpClient(ContainerBuilder $container): void {
    $options = $this->browserKitFactory?->getClientOptions($this->findSessionDriver($container, self::REST_SESSION)) ?? [];
    $base_url = $container->hasParameter('mink.base_url') ? $container->getParameter('mink.base_url') : NULL;

    $definition = new Definition(HttpClientInterface::class, [$options, is_string($base_url) ? $base_url : NULL]);
    $definition->setFactory([HttpClientFactory::class, 'createTransport']);

    $container->setDefinition(self::TRANSPORT_SERVICE, $definition);
    $container->getDefinition('behat_steps.http_client_factory')->setArgument(2, $options['max_duration'] ?? NULL);
  }

  /**
   * Returns the browser driver definition of a session Mink registers.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerBuilder $container
   *   The container holding Mink's service.
   * @param string $name
   *   The session name, in any case, as Mink matches it.
   *
   * @return \Symfony\Component\DependencyInjection\Definition|null
   *   The definition, or NULL when Mink registers no session by that name.
   */
  protected function findSessionDriver(ContainerBuilder $container, string $name): ?Definition {
    return $this->collectSessionDrivers($container)[strtolower($name)] ?? NULL;
  }

  /**
   * Collects the browser driver definitions of the sessions Mink registers.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerBuilder $container
   *   The container holding Mink's service.
   *
   * @return array<array-key, \Symfony\Component\DependencyInjection\Definition>
   *   The definitions, keyed by session name in lowercase. PHP turns a numeric
   *   name into an integer key.
   */
  protected function collectSessionDrivers(ContainerBuilder $container): array {
    if (!$container->hasDefinition(MinkExtension::MINK_ID)) {
      return [];
    }

    $drivers = [];

    foreach ($container->getDefinition(MinkExtension::MINK_ID)->getMethodCalls() as [$method, $arguments]) {
      $session = $arguments[1] ?? NULL;

      if ($method !== 'registerSession' || !is_scalar($arguments[0] ?? NULL) || !$session instanceof Definition) {
        continue;
      }

      $driver = $session->getArgument(0);

      if ($driver instanceof Definition) {
        $drivers[strtolower((string) $arguments[0])] = $driver;
      }
    }

    return $drivers;
  }

  /**
   * Limits the credentials and step headers of each session to their hosts.
   *
   * The REST session is left out, because it can belong to an API on another
   * host.
   *
   * @throws \Symfony\Component\Config\Definition\Exception\InvalidConfigurationException
   *   When a host is not in its encoded form, or a session sends headers
   *   through a driver that cannot be limited.
   */
  protected function processCredentialScope(ContainerBuilder $container): void {
    $hosts = $container->hasParameter(self::CREDENTIAL_HOSTS_PARAMETER) ? $container->getParameter(self::CREDENTIAL_HOSTS_PARAMETER) : NULL;

    if (!is_array($hosts)) {
      return;
    }

    $base_url = $container->hasParameter('mink.base_url') ? $container->getParameter('mink.base_url') : NULL;
    $base_url = is_string($base_url) ? $base_url : NULL;

    // A browser reports the encoded form of a host.
    foreach ([(string) parse_url((string) $base_url, PHP_URL_HOST), ...$hosts] as $host) {
      if (preg_match('/[^\x21-\x7E]/', (string) $host) === 1) {
        throw new InvalidConfigurationException(sprintf('The "credential_hosts" setting under "%s" cannot match the host "%s", because it has characters outside ASCII. Write the host in its encoded form, which starts with "xn--".', self::CONFIG_KEY, $host));
      }
    }

    $scope = new Definition(CredentialScope::class, [$base_url, $hosts]);

    foreach ($this->collectSessionDrivers($container) as $name => $driver) {
      if ($name !== self::REST_SESSION) {
        $this->limitSessionDriver((string) $name, $driver, $scope);
      }
    }
  }

  /**
   * Swaps in the classes that limit where a browser driver sends its headers.
   *
   * @param string $name
   *   The session name.
   * @param \Symfony\Component\DependencyInjection\Definition $driver
   *   The browser driver definition of the session.
   * @param \Symfony\Component\DependencyInjection\Definition $scope
   *   The definition of the hosts to send the headers to.
   *
   * @throws \Symfony\Component\Config\Definition\Exception\InvalidConfigurationException
   *   When the driver sends headers and cannot be limited.
   */
  protected function limitSessionDriver(string $name, Definition $driver, Definition $scope): void {
    $class = (string) $driver->getClass();
    $browser = $class === BrowserKitDriver::class ? $driver->getArgument(0) : NULL;

    if ($browser instanceof Definition && $browser->getClass() === SiteHttpBrowser::class) {
      $browser->setClass(ScopedHttpBrowser::class)->setArgument(4, $scope);

      return;
    }

    if ($class === ChromeDriver::class) {
      if (!(new \ReflectionClass(ChromePage::class))->hasMethod(ScopedChromeDriver::REQUIRED_PAGE_METHOD)) {
        // @codeCoverageIgnoreStart
        throw new InvalidConfigurationException(sprintf('The "credential_hosts" setting under "%s" needs "dmore/chrome-mink-driver" 2.11.2 or newer for the session "%s". Update the package, or remove the setting.', self::CONFIG_KEY, $name));
        // @codeCoverageIgnoreEnd
      }

      $driver->setClass(ScopedChromeDriver::class)->setArgument(4, $scope);

      return;
    }

    // A driver that keeps the methods of Mink's base class sends neither.
    foreach (['setBasicAuth', 'setRequestHeader'] as $method) {
      if (!method_exists($class, $method) || (new \ReflectionMethod($class, $method))->getDeclaringClass()->getName() !== CoreDriver::class) {
        throw new InvalidConfigurationException(sprintf('The "credential_hosts" setting under "%s" cannot limit the session "%s", because its browser driver "%s" is not one that Behat Steps can limit. Remove the setting or the session.', self::CONFIG_KEY, $name, $class));
      }
    }
  }

  /**
   * Makes each Selenium2 session type the saved values as text.
   */
  protected function processTextInput(ContainerBuilder $container): void {
    foreach ($this->collectSessionDrivers($container) as $driver) {
      if ($driver->getClass() === Selenium2Driver::class) {
        $driver->setClass(TextInputSelenium2Driver::class)->addMethodCall('setSavedValueRegistry', [new Reference('behat_steps.saved_value_registry')]);
      }
    }
  }

  /**
   * Switches to the custom class generator.
   *
   * Behat collects generators by tag before an activated extension's
   * 'process()' runs, as references to a service id. Replacing the definition
   * behind that id swaps the class in place.
   */
  protected function processClassGenerator(ContainerBuilder $container): void {
    $definition = new Definition(ClassGenerator::class);
    $container->setDefinition(ContextExtension::CLASS_GENERATOR_TAG . '.simple', $definition);
  }

}
