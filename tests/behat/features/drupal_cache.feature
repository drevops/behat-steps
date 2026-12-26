Feature: Check that CacheTrait works
  As Behat Steps library developer
  I want to provide tools for targeted Drupal cache invalidation
  So that users can clear specific caches in their tests without a full rebuild

  Scenario: Assert "Given the page cache for the path :path has been cleared" clears only that path
    Given the page cache for the paths matching "/user/*" has been cleared
    When I go to "/user/login"
    And I go to "/user/login"
    Then the response header "X-Drupal-Cache" should contain "HIT"
    When I go to "/user/login?page=1"
    And I go to "/user/password"
    And the page cache for the path "/user/login" has been cleared
    And I go to "/user/login"
    Then the response header "X-Drupal-Cache" should contain "MISS"
    When I go to "/user/login?page=1"
    Then the response header "X-Drupal-Cache" should contain "MISS"
    When I go to "/user/password"
    Then the response header "X-Drupal-Cache" should contain "HIT"

  Scenario: Assert "Given the page cache for the paths matching :path_pattern has been cleared" clears only the matching paths
    Given the page cache for the paths matching "/user/*" has been cleared
    When I go to "/user/login"
    And I go to "/user/password"
    And the page cache for the paths matching "/pass*" has been cleared
    And I go to "/user/password"
    Then the response header "X-Drupal-Cache" should contain "HIT"
    When the page cache for the paths matching "/user/pass*" has been cleared
    And I go to "/user/password"
    Then the response header "X-Drupal-Cache" should contain "MISS"
    When I go to "/user/login"
    Then the response header "X-Drupal-Cache" should contain "HIT"

  Scenario: Assert "Given the render cache has been cleared" clears the render cache
    Given I am logged in as a user with the role "administrator" and I have the following fields:
      | name | cache_render_admin |
    And the render cache has been cleared
    When I go to "/user"
    Then I should see "cache_render_admin"

  Scenario: Assert "Given the static caches have been cleared" shows a change made by another process
    Given the following users exist:
      | name             | roles         |
      | cache_static_set | administrator |
    And the user "cache_static_set" should not have the role "content_editor" assigned
    When I run the command "/app/build/vendor/bin/drush --root=/app/build/web --uri=http://nginx:8080 user:role:add content_editor cache_static_set || /app/build/vendor/bin/dr --url=http://nginx:8080 user:role:add content_editor cache_static_set"
    Then the command should succeed
    When the static caches have been cleared
    Then the user "cache_static_set" should have the role "content_editor" assigned

  Scenario: Assert "When cron runs" runs cron
    Given the watchdog is cleared
    When cron runs
    And I am logged in as a user with the role "administrator"
    And I go to "/admin/reports/dblog"
    Then I should see "Cron run completed."

  # The cache clear and cron steps resolve their capability instead of
  # bootstrapping Drupal, so '@backend:drush' runs them over Drush.
  @backend:drush
  Scenario: Assert "Given the cache has been cleared" clears every cache over Drush
    Given the page cache for the paths matching "/user/*" has been cleared
    When I go to "/user/login"
    And I go to "/user/login"
    Then the response header "X-Drupal-Cache" should contain "HIT"
    When the cache has been cleared
    And I go to "/user/login"
    Then the response header "X-Drupal-Cache" should contain "MISS"

  @backend:drush
  Scenario: Assert "When cron runs" runs cron over Drush
    Given the watchdog is cleared
    When cron runs
    And I am logged in as a user with the role "administrator"
    And I go to "/admin/reports/dblog"
    Then I should see "Cron run completed."

  # The tag is invalidated twice, because Drupal skips a tag its process has
  # already invalidated.
  @cache-tags
  Scenario: Assert "Given the following cache tags have been invalidated:" refreshes the page for an anonymous user on every invalidation
    Given I am an anonymous user
    When I go to "/node"
    And I go to "/node"
    Then the page should be served from the cache
    And the page should be cacheable
    When the following cache tags have been invalidated:
      | node_list     |
      | http_response |
    And I go to "/node"
    Then the page should not be served from the cache
    And the page should be cacheable
    When I go to "/node"
    Then the page should be served from the cache
    When the following cache tags have been invalidated:
      | node_list     |
      | http_response |
    And I go to "/node"
    Then the page should not be served from the cache

  @cache-tags
  Scenario: Assert "Given the following cache tags have been invalidated:" refreshes the page for a logged-in user
    Given I am logged in as a user with the role "authenticated"
    When I go to "/node"
    And I go to "/node"
    Then the response header "X-Drupal-Dynamic-Cache" should contain "HIT"
    And the page should be served from the cache
    And the page should be cacheable
    When the following cache tags have been invalidated:
      | node_list |
    And I go to "/node"
    Then the page should not be served from the cache
    And the page should be cacheable

  @cache-tags @backend:drush
  Scenario: Assert "Given the following cache tags have been invalidated:" refreshes the page over Drush
    Given I am an anonymous user
    When I go to "/node"
    And I go to "/node"
    Then the page should be served from the cache
    When the following cache tags have been invalidated:
      | node_list     |
      | http_response |
    And I go to "/node"
    Then the page should not be served from the cache

  @cache-tags
  Scenario: Assert "Then the page should not be cacheable" passes for an anonymous user
    Given I am an anonymous user
    When I go to "/session/token"
    Then the page should not be cacheable
    And the page should not be served from the cache

  @cache-tags
  Scenario: Assert "Then the page should not be cacheable" passes for a logged-in user
    Given I am logged in as a user with the role "authenticated"
    When I go to "/user/password"
    Then the page should not be cacheable
    And the page should not be served from the cache

  @test-trait:Drupal\CacheTrait
  Scenario: Assert invalidating an empty cache tag fails
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the following cache tags have been invalidated:
        | node_list |
        |           |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The cache tag must not be empty.
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert "Then the page should be cacheable" fails for a page that is not
    Given some behat configuration
    And scenario steps:
      """
      When I go to "/session/token"
      Then the page should be cacheable
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      is not cacheable, but it should be. The header "X-Drupal-Cache" is "UNCACHEABLE
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert "Then the page should not be cacheable" fails for a page that is
    Given some behat configuration
    And scenario steps:
      """
      When I go to "/node"
      Then the page should not be cacheable
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      is cacheable, but it should not be. The header "X-Drupal-Cache" is
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert "Then the page should be served from the cache" fails for a page that was not
    Given some behat configuration
    And scenario steps:
      """
      When I go to "/session/token"
      Then the page should be served from the cache
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      was not served from the cache, but it should be. The header "X-Drupal-Cache" is "UNCACHEABLE
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert "Then the page should not be served from the cache" fails for a page that was
    Given some behat configuration
    And scenario steps:
      """
      When I go to "/node"
      And I go to "/node"
      Then the page should not be served from the cache
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      was served from the cache, but it should not be. The header "X-Drupal-Cache" is "HIT"
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert "Then the page should be cacheable" fails without the page cache headers
    Given some behat configuration
    And scenario steps:
      """
      When I go to "/sites/default/files/elements.html"
      Then the page should be cacheable
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      has neither the header "X-Drupal-Cache" nor the header "X-Drupal-Dynamic-Cache". Check that the module "page_cache" or "dynamic_page_cache" is enabled
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert clearing the page cache with an empty path fails
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the page cache for the path "" has been cleared
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The path must not be empty.
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert clearing the page cache with a path missing a leading slash fails
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the page cache for the path "about" has been cleared
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The path "about" must start with a leading slash.
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert clearing the page cache with a path carrying a query string fails
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the page cache for the path "/about?page=1" has been cleared
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The path "/about?page=1" must not contain a query string or a fragment.
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert clearing the page cache with an empty pattern fails
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the page cache for the paths matching "" has been cleared
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The path pattern must not be empty.
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert clearing the page cache with a pattern missing a leading slash fails
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the page cache for the paths matching "news/*" has been cleared
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The path pattern "news/*" must start with a leading slash.
      """

  @test-trait:Drupal\CacheTrait
  Scenario: Assert clearing the page cache with a pattern carrying a fragment fails
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the page cache for the paths matching "/news*#top" has been cleared
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The path pattern "/news*#top" must not contain a query string or a fragment.
      """

  @backend:drush
  Scenario: Assert "Given the render cache has been cleared" clears the render cache over Drush
    Given I am logged in as a user with the role "administrator" and I have the following fields:
      | name | cache_render_drush |
    And the render cache has been cleared
    When I go to "/user"
    Then I should see "cache_render_drush"

  # Drush cannot list the entries of the page cache bin, so the path step
  # empties the bin whole over Drush.
  @backend:drush
  Scenario: Assert "Given the page cache for the path :path has been cleared" empties the page cache over Drush
    Given the page cache for the paths matching "/user/*" has been cleared
    When I go to "/user/login"
    And I go to "/user/login"
    Then the response header "X-Drupal-Cache" should contain "HIT"
    When the page cache for the path "/user/login" has been cleared
    And I go to "/user/login"
    Then the response header "X-Drupal-Cache" should contain "MISS"
