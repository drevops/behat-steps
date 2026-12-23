Feature: Check that PageHealthTrait works
  As Behat Steps library developer
  I want to provide tools to check a site for broken pages, redirects, crawler rules and images
  So that users can smoke test a site after a deployment

  Scenario: Assert "Then the pages in the sitemap :path should respond with the status code :code"
    When I visit "/user/login"
    Then the pages in the sitemap "/sites/default/files/accessibility_sitemap.xml" should respond with the status code 200
    And the pages in the sitemap "/sites/default/files/accessibility_sitemap_index.xml" should respond with the status code 200
    And the path should be "/user/login"

  Scenario: Assert "Then the pages in the sitemap :path with a limit of :count page(s) should respond with the status code :code"
    Then the pages in the sitemap "/sites/default/files/page_health_sitemap.xml" with a limit of 1 page should respond with the status code 200

  @javascript
  Scenario: Assert the page health steps that send requests keep the page in a JavaScript session
    Given the following redirects exist:
      | from             | to          | status_code |
      | /page-health-old | /user/login | 301         |
    When I visit "/user/password"
    Then the pages in the sitemap "/sites/default/files/accessibility_sitemap.xml" should respond with the status code 200
    And the path "/page-health-old" should redirect to "/user/login" with the status code 301
    And the path "/admin/" should be blocked for the crawler "Googlebot"
    And the path should be "/user/password"

  @test-trait:PageHealthTrait,Drupal\RedirectTrait
  Scenario: Assert that "Then the pages in the sitemap :path should respond with the status code :code" lists every failing page
    Given some behat configuration
    And scenario steps:
      """
      Given the following redirects exist:
        | from               | to          | status_code |
        | /page-health-moved | /user/login | 301         |
      Then the pages in the sitemap "/sites/default/files/page_health_sitemap.xml" should respond with the status code 200
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      3 of 4 pages do not respond with the status code 200, but they should:
      """
    And the output should contain:
      """
      The path "/sites/default/files/page_health_missing1.html" responds with the status code 404.
      """
    And the output should contain:
      """
      The path "/page-health-moved" redirects to "http://nginx:8080/user/login" with the status code 301.
      """
    And the output should contain:
      """
      The path "/sites/default/files/page_health_missing2.html" responds with the status code 404.
      """

  @test-trait:PageHealthTrait
  Scenario Outline: Assert that a page health step fails on an invalid number
    Given some behat configuration
    And scenario steps:
      """
      Then <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      <message>
      """
    Examples:
      | step                                                                                                    | message                                                      |
      | the pages in the sitemap "/sitemap.xml" should respond with the status code "ok"                        | The status code must be an integer, but "ok" was given.      |
      | the pages in the sitemap "/sitemap.xml" with a limit of 0 pages should respond with the status code 200 | The count must be 1 or greater, but "0" was given.           |
      | the path "/a" should redirect to "/b" with the status code 200                                          | The status code must be 300 or greater, but "200" was given. |

  Scenario: Assert "Then the path :path should redirect to :destination with the status code :code"
    Given the following redirects exist:
      | from                  | to                                | status_code |
      | /page-health-old      | /user/login                       | 301         |
      | /page-health-external | https://example.com/promo-landing | 302         |
    When I visit "/user/password"
    Then the path "/page-health-old" should redirect to "/user/login" with the status code 301
    And the path "/page-health-external" should redirect to "https://example.com/promo-landing" with the status code 302
    And the path should be "/user/password"

  @test-trait:PageHealthTrait,Drupal\RedirectTrait
  Scenario Outline: Assert that "Then the path :path should redirect to :destination with the status code :code" fails on another response
    Given some behat configuration
    And scenario steps:
      """
      Given the following redirects exist:
        | from             | to          | status_code |
        | /page-health-old | /user/login | 301         |
      Then <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message>
      """
    Examples:
      | step                                                                                     | message                                                                                                                                                                |
      | the path "/page-health-old" should redirect to "/user/password" with the status code 301 | The path "/page-health-old" redirects to "http://nginx:8080/user/login" with the status code 301, but it should redirect to "/user/password" with the status code 301. |
      | the path "/page-health-old" should redirect to "/user/login" with the status code 302    | The path "/page-health-old" redirects to "http://nginx:8080/user/login" with the status code 301, but it should redirect to "/user/login" with the status code 302.    |
      | the path "/user/login" should redirect to "/user/password" with the status code 301      | The path "/user/login" responds with the status code 200 and does not redirect, but it should redirect to "/user/password" with the status code 301.                   |

  Scenario: Assert "Then the path :path should be blocked for the crawler :name" and "Then the path :path should be allowed for the crawler :name"
    When I visit "/user/login"
    Then the path "/admin/" should be blocked for the crawler "Googlebot"
    And the path "/filter/tips?format=a" should be blocked for the crawler "Googlebot"
    And the path "/core/misc/drupal.js" should be allowed for the crawler "Googlebot"
    And the path "/about" should be allowed for the crawler "Googlebot"
    And the path should be "/user/login"

  @test-trait:PageHealthTrait
  Scenario Outline: Assert that a crawler step names the rule that decided it
    Given some behat configuration
    And scenario steps:
      """
      Then <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message>
      """
    Examples:
      | step                                                             | message                                                                                                                                                                         |
      | the path "/about" should be blocked for the crawler "Googlebot"  | The path "/about" is allowed for the crawler "Googlebot" because no rule in the file "http://nginx:8080/robots.txt" applies to it, but it should be blocked.                    |
      | the path "/admin/" should be allowed for the crawler "Googlebot" | The path "/admin/" is blocked for the crawler "Googlebot" because the rule "Disallow: /admin/" in the file "http://nginx:8080/robots.txt" matches it, but it should be allowed. |

  @javascript @phpserver
  Scenario: Assert "Then all images on the page should be loaded"
    When I visit "http://cli:8888/page_health.html"
    Then all images on the page should be loaded
    And the element "h1" should be displayed within the viewport

  @test-trait:PageHealthTrait
  Scenario: Assert that "Then all images on the page should be loaded" lists every broken source
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I go to "http://cli:8888/page_health_broken.html"
      Then all images on the page should be loaded
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The following images on the page are not loaded, but they should be:
      """
    And the output should contain:
      """
      The source "http://cli:8888/missing_eager.png" failed to load.
      """
    And the output should contain:
      """
      The source "http://cli:8888/missing_lazy.png" failed to load.
      """
    And the output should not contain:
      """
      image.png
      """

  @test-trait:PageHealthTrait
  Scenario: Assert that "Then all images on the page should be loaded" fails on a displayed image without a source
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I go to "http://cli:8888/page_health_sourceless.html"
      Then all images on the page should be loaded
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The image <img id="empty" alt="No source" width="100" height="100"> has no source.
      """

  @test-trait:PageHealthTrait
  Scenario: Assert that "Then all images on the page should be loaded" can be used only with JS-capable driver
    Given some behat configuration
    And scenario steps:
      """
      When I go to "/"
      Then all images on the page should be loaded
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\UnsupportedDriverActionException" exception:
      """
      No browser capability "DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface" is available for
      """
