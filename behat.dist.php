<?php

/**
 * Reference configuration setting every option 'BehatStepsExtension' declares.
 *
 * The 'steps' node carries example values for a selection of trait options.
 *
 * The suite in this repository runs from 'behat.php'. That file takes
 * precedence, so Behat never loads this one here.
 */

declare(strict_types=1);

use Behat\Config\Config;
use Behat\Config\Extension;
use Behat\Config\Profile;
use Behat\Config\Suite;
use Behat\MinkExtension\Context\MinkContext;
use Behat\MinkExtension\ServiceContainer\MinkExtension;
use DrevOps\BehatSteps\Extension\ServiceContainer\BehatStepsExtension;

// 'FeatureContext' is the project's own context, which extends
// 'DrupalContext'. A shipped context registered beside it registers every
// web step twice.
$suite = (new Suite('default'))
  ->withPaths('%paths.base%/tests/behat/features')
  ->addContext(FeatureContext::class)
  ->addContext(MinkContext::class);

$profile = (new Profile('default', ['autoload' => ['%paths.base%/tests/behat/bootstrap']]))
  ->withSuite($suite)
  ->withExtension(new Extension(MinkExtension::class, [
    'base_url' => 'http://your-site.local',
    'files_path' => '%paths.base%/tests/behat/fixtures',
    'browser_name' => 'chrome',
    'javascript_session' => 'selenium2',
    'sessions' => [
      'browserkit_http' => ['browserkit_http' => NULL],
      'selenium2' => ['selenium2' => ['wd_host' => 'http://localhost:4444/wd/hub']],
    ],
  ]))
  ->withExtension(new Extension(BehatStepsExtension::class, [
    // The list is both the allow-list and the precedence order: a step
    // resolves the first backend here that provides the capability it needs.
    'backends' => ['drupal', 'drush', 'blackbox'],
    'login_field' => 'name',
    'login_wait' => 0,
    // A list such as ['sso.example.com'] limits the login and the email link
    // steps to those hosts and the host of 'base_url'.
    'allowed_hosts' => NULL,
    // A list such as ['files.example.com'] limits the credentials and the step
    // headers of the browser session to those hosts and the 'base_url' site.
    'credential_hosts' => NULL,
    'blackbox' => NULL,
    'drupal' => [
      'drupal_root' => 'web',
      // A class such as AcmeCore::class replaces the Core the package ships
      // for the site's Drupal major.
      'core' => NULL,
      // A 'field_handlers' entry such as 'rating' => RatingHandler::class adds
      // a handler for a field type or replaces a shipped one.
      'field_handlers' => [],
      // A 'creation_aliases' entry such as OrganizationAlias::class adds a
      // creation alias or replaces the shipped one with the same name.
      'creation_aliases' => [],
    ],
    'drush' => [
      // Drush 15 has no site aliases, so leave 'alias' out for it.
      'alias' => 'self',
      'binary' => 'vendor/bin/drush',
      'root' => 'web',
      'global_options' => '--uri=http://your-site.local',
      // A class such as AcmeCommands::class replaces the commands the package
      // ships for the detected Drush major.
      'commands' => NULL,
      'creation_aliases' => [],
    ],
    // With 'strict' set, an experimental fallback throws the failure it would
    // otherwise absorb.
    'experimental' => [
      'strict' => FALSE,
    ],
    'text' => [
      'login_url' => '/user',
      'logout_url' => '/user/logout',
      'logout_confirm_url' => '/user/logout/confirm',
      'login' => 'Log in',
      'logout' => 'Log out',
      'username_field' => 'Username',
      'password_field' => 'Password',
    ],
    'selectors' => [
      'login_form_selector' => 'form#user-login,form#user-login-form',
      'logged_in_selector' => 'body.logged-in,body.user-logged-in',
    ],
    'regions' => [
      'content' => '#content',
      'sidebar' => '#sidebar',
      'footer' => '#footer',
    ],
    // Example values of the options the step traits declare, keyed by trait
    // group. STEPS.md lists every group and option.
    'steps' => [
      'accessibility' => [
        'sitemap_path' => '/sitemap.xml',
        'sitemap_max_depth' => -1,
        'sitemap_limit' => 0,
        // An 'excluded_selectors' entry such as '.chat-widget' leaves that
        // element out, and a 'disabled_rules' entry such as 'color-contrast'
        // switches that rule off.
        'excluded_selectors' => [],
        'disabled_rules' => [],
        // A path such as 'tests/behat/accessibility-baseline.yml' names the
        // file of accepted violations.
        'baseline_file' => '',
      ],
      'browser_time' => ['enabled' => TRUE],
      'cookie' => ['enabled' => TRUE],
      'entity' => ['enabled' => TRUE],
      'file_download' => ['timeout' => 120, 'max_duration' => 600, 'max_size' => 512],
      'javascript' => ['enabled' => TRUE, 'fail_on_errors' => TRUE],
      // A 'trusted_hosts' entry such as 'api.example.com' receives the
      // headers, the credentials and the body of a REST request.
      'rest' => ['trusted_hosts' => []],
      'storage' => ['enabled' => TRUE],
      'watchdog' => ['enabled' => TRUE, 'fail_on_errors' => TRUE],
      'wait' => ['ajax_timeout' => 5, 'timeout' => 5],
      'autocomplete' => ['timeout' => 5],
      'field' => ['wysiwyg_timeout' => 5],
      'media_library' => ['timeout' => 10],
      'page_health' => ['image_timeout' => 10],
      'message' => [
        'selectors' => [
          'default' => '.messages',
          'error' => '.messages.messages--error',
          'success' => '.messages.messages--status',
          'warning' => '.messages.messages--warning',
        ],
      ],
      'mapping' => [
        'groups' => [
          'paths' => [
            'User Login' => '/user/login',
            'User Registration' => '/user/register',
          ],
        ],
      ],
    ],
  ]));

return (new Config())->withProfile($profile);
