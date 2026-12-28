Feature: Check that BasicAuthTrait works
  As Behat Steps library developer
  I want to keep HTTP basic authentication applied across session resets
  So that a site behind webserver-level auth stays reachable mid-scenario

  Scenario: Assert that a scenario without configured credentials is unaffected
    Given I am an anonymous user
    When I visit "/"
    Then the response status code should be 200

  Scenario: Assert that the credentials survive a log out
    Given I am an anonymous user
    And I am logged in as a user with the role "administrator"
    When I log out
    And I visit "/"
    Then the response status code should be 200

  @behat-steps-skip:BasicAuthTrait
  Scenario: Assert that a scenario with the skip tag runs without re-applying the credentials
    Given I am an anonymous user
    When I visit "/"
    Then the response status code should be 200

  @test-trait:BasicAuthTrait,Drupal\\ConfigOverrideTrait
  Scenario Outline: Assert that a list of credential hosts keeps the credentials and headers on the site in <browser>
    Given a configuration with the base URL "http://cli:8888"
    And a configuration with the JavaScript session "<session>"
    And a configuration with the extension options:
      """
      'credential_hosts' => [],
      """
    And some behat configuration
    And scenario steps tagged with "<tag> @phpserver @disable-config-override:system.site":
      """
      Given I am using basic authentication with the username "bob" and the password "pw"
      When I visit "/identity.php?target=http://nginx:8080/mysite_core/test-request-echo"
      Then I should see "Authorization: Basic Ym9iOnB3"
      And I should see "Step header: system.site"
      When I follow "Open the target"
      Then the path should be "/mysite_core/test-request-echo"
      And the response status code should be 200
      And the response should not contain "authorization:"
      And the response should not contain "x-config-no-override:"
      When I visit "http://nginx:8080/mysite_core/test-request-echo"
      Then the response status code should be 200
      And the response should not contain "authorization:"
      And the response should not contain "x-config-no-override:"
      When I visit "/identity.php?redirect=http://nginx:8080/mysite_core/test-request-echo"
      Then the path should be "/mysite_core/test-request-echo"
      And the response status code should be 200
      And the response should not contain "authorization:"
      And the response should not contain "x-config-no-override:"
      When I visit "/identity.php?target=http://nginx:8080/mysite_core/test-request-echo"
      And I press "Send to the target"
      Then the response should contain "field=sent"
      And the response should not contain "authorization:"
      And the response should not contain "x-config-no-override:"
      When I visit "/identity.php"
      Then I should see "Authorization: Basic Ym9iOnB3"
      And I should see "Step header: system.site"
      """
    When I run "behat --no-colors"
    Then it should pass

    Examples:
      | browser    | session   | tag  |
      | BrowserKit | selenium2 | @api |

    @test-chrome-scope
    Examples:
      | browser         | session | tag         |
      | headless Chrome | chrome  | @javascript |

  @test-trait:BasicAuthTrait,Drupal\\ConfigOverrideTrait
  Scenario Outline: Assert that a listed host receives the credentials and step headers in <browser>
    Given a configuration with the base URL "http://cli:8888"
    And a configuration with the JavaScript session "<session>"
    And a configuration with the extension options:
      """
      'credential_hosts' => ['nginx'],
      """
    And some behat configuration
    And scenario steps tagged with "<tag> @phpserver @disable-config-override:system.site":
      """
      Given I am using basic authentication with the username "bob" and the password "pw"
      When I visit "http://nginx:8080/mysite_core/test-request-echo"
      Then the response should contain "x-config-no-override: system.site"
      And the response should contain "authorization: Basic Ym9iOnB3"
      When I visit "/identity.php?redirect=http://nginx:8080/mysite_core/test-request-echo"
      Then the path should be "/mysite_core/test-request-echo"
      And the response should contain "x-config-no-override: system.site"
      And the response should contain "authorization: Basic Ym9iOnB3"
      When I visit "/identity.php?target=http://nginx:8080/mysite_core/test-request-echo"
      And I press "Send to the target"
      Then the response should contain "field=sent"
      And the response should contain "x-config-no-override: system.site"
      And the response should contain "authorization: Basic Ym9iOnB3"
      """
    When I run "behat --no-colors"
    Then it should pass

    Examples:
      | browser    | session   | tag  |
      | BrowserKit | selenium2 | @api |

    @test-chrome-scope
    Examples:
      | browser         | session | tag         |
      | headless Chrome | chrome  | @javascript |

  @test-trait:BasicAuthTrait,Drupal\\ConfigOverrideTrait
  Scenario Outline: Assert that every host receives the step headers without a list in <browser>
    Given a configuration with the base URL "http://cli:8888"
    And a configuration with the JavaScript session "<session>"
    And some behat configuration
    And scenario steps tagged with "<tag> @phpserver @disable-config-override:system.site":
      """
      When I visit "http://nginx:8080/mysite_core/test-config-no-override-header"
      Then the response should contain "system.site"
      When I visit "/identity.php?redirect=http://nginx:8080/mysite_core/test-config-no-override-header"
      Then the path should be "/mysite_core/test-config-no-override-header"
      And the response should contain "system.site"
      """
    When I run "behat --no-colors"
    Then it should pass

    Examples:
      | browser    | session   | tag  |
      | BrowserKit | selenium2 | @api |

    @test-chrome-scope
    Examples:
      | browser         | session | tag         |
      | headless Chrome | chrome  | @javascript |

  @test-trait:BasicAuthTrait,WaitTrait
  Scenario: Assert that Selenium keeps the credentials of the base URL on the site
    Given a configuration with the base URL "http://bob:pw@cli:8888"
    And a configuration with the extension options:
      """
      'credential_hosts' => [],
      """
    And some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "/identity.php?challenge=1&target=http://nginx:8080/mysite_core/test-request-echo"
      Then I should see "Authorization: Basic Ym9iOnB3"
      When I press "Send to the target"
      And I wait for the text "field=sent" to appear
      Then the response should contain "field=sent"
      And the response should not contain "authorization:"
      """
    When I run "behat --no-colors"
    Then it should pass
