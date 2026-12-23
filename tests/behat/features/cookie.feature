Feature: Check that CookieTrait works
  As Behat Steps library developer
  I want to provide tools to verify browser cookies and their values
  So that users can test session management and user preferences

  @phpserver
  Scenario: Assert step definition "the cookie :name should exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    And I set a test cookie with name "testname" and value "testvalue"
    Then the cookie "testname" should exist
    And the cookie "testname" should exist

  @javascript @phpserver
  Scenario: Assert step definition "the cookie :name should exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    And I set a test cookie with name "testname" and value "testvalue"
    Then the cookie "testname" should exist
    And the cookie "testname" should exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name should exist" fails with an error
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testothername" and value "testothervalue"
      Then the cookie "testname" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "testname" was not set.
      """

  @phpserver
  Scenario: Assert step definition "the cookie :name with the value :value should exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then the cookie "testname" with the value "testvalue" should exist
    And the cookie "testname" with the value "testvalue" should exist

  @javascript @phpserver
  Scenario: Assert step definition "the cookie :name with the value :value should exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then the cookie "testname" with the value "testvalue" should exist
    And the cookie "testname" with the value "testvalue" should exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name with the value :value should exist" fails with an error for incorrect name
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testothername" and value "testothervalue"
      Then the cookie "testname" with the value "testvalue" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "testname" was not set.
      """

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name with the value :value should exist" fails with an error for incorrect value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testothername" and value "testothervalue"
      Then the cookie "testothername" with the value "testvalue" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "testothername" was set with the value "testothervalue", but it should be "testvalue".
      """

  @phpserver
  Scenario: Assert step definition "the cookie :name with a value containing :partial_value should exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then the cookie "testname" with a value containing "estva" should exist
    And the cookie "testname" with a value containing "estva" should exist

  @javascript @phpserver
  Scenario: Assert step definition "the cookie :name with a value containing :partial_value should exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then the cookie "testname" with a value containing "estva" should exist
    And the cookie "testname" with a value containing "estva" should exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name with a value containing :partial_value should exist" fails with an error for incorrect name
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testothername" and value "testvalue"
      Then the cookie "testname" with a value containing "estva" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "testname" was not set.
      """

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name with a value containing :partial_value should exist" fails with an error for incorrect value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testname" and value "testothervalue"
      Then the cookie "testname" with a value containing "estva" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "testname" was set with the value "testothervalue", but it should contain "estva".
      """

  @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name should exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then a cookie with a name containing "estna" should exist

  @javascript @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name should exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then a cookie with a name containing "estna" should exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "a cookie with a name containing :partial_name should exist" fails with an error for incorrect name
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testothername" and value "testvalue"
      Then a cookie with a name containing "estna" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      No cookie with a name containing "estna" was set.
      """

  @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name and the value :value should exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then a cookie with a name containing "estna" and the value "testvalue" should exist

  @javascript @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name and the value :value should exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then a cookie with a name containing "estna" and the value "testvalue" should exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "a cookie with a name containing :partial_name and the value :value should exist" fails with an error for incorrect name
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testothername" and value "testvalue"
      Then a cookie with a name containing "estna" and the value "testvalue" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      No cookie with a name containing "estna" was set.
      """

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "a cookie with a name containing :partial_name and the value :value should exist" fails with an error for incorrect value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testname" and value "prefixtestvaluesuffix"
      Then a cookie with a name containing "estna" and the value "testvalue" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      A cookie with a name containing "estna" was set with the value "prefixtestvaluesuffix", but it should be "testvalue".
      """

  @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name and a value containing :partial_value should exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then a cookie with a name containing "estna" and a value containing "estval" should exist

  @javascript @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name and a value containing :partial_value should exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "testvalue"
    Then a cookie with a name containing "estna" and a value containing "estval" should exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "a cookie with a name containing :partial_name and a value containing :partial_value should exist" fails with an error for incorrect name
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testothername" and value "testvalue"
      Then a cookie with a name containing "estna" and a value containing "estval" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      No cookie with a name containing "estna" was set.
      """

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "a cookie with a name containing :partial_name and a value containing :partial_value should exist" fails with an error for incorrect value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testname" and value "testothervalue"
      Then a cookie with a name containing "estna" and a value containing "estval" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      A cookie with a name containing "estna" was set with the value "testothervalue", but it should contain "estval".
      """

  @phpserver
  Scenario: Assert step definition "the cookie :name should not exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "othername" and value "othervalue"
    Then the cookie "testname" should not exist

  @javascript @phpserver
  Scenario: Assert step definition "the cookie :name should not exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "othername" and value "othervalue"
    Then the cookie "testname" should not exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name should not exist" fails with an error when the cookie exists
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testname" and value "testvalue"
      Then the cookie "testname" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "testname" was set, but it should not be.
      """

  @phpserver
  Scenario: Assert step definition "the cookie :name with the value :value should not exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "othervalue"
    Then the cookie "testname" with the value "testvalue" should not exist

  @javascript @phpserver
  Scenario: Assert step definition "the cookie :name with the value :value should not exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "othervalue"
    Then the cookie "testname" with the value "testvalue" should not exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name with the value :value should not exist" fails with an error when the cookie exists with the specified value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testname" and value "testvalue"
      Then the cookie "testname" with the value "testvalue" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "testname" was set with the value "testvalue", but it should not be "testvalue".
      """

  @phpserver
  Scenario: Assert step definition "the cookie :name with a value containing :partial_value should not exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "othervalue"
    Then the cookie "testname" with a value containing "testval" should not exist

  @javascript @phpserver
  Scenario: Assert step definition "the cookie :name with a value containing :partial_value should not exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "testname" and value "othervalue"
    Then the cookie "testname" with a value containing "testval" should not exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name with a value containing :partial_value should not exist" fails with an error when the cookie exists with a value containing the partial value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "testname" and value "testvalue"
      Then the cookie "testname" with a value containing "testval" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "testname" was set with the value "testvalue", but it should not contain "testval".
      """

  @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name should not exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "othername" and value "testvalue"
    Then a cookie with a name containing "testname" should not exist

  @javascript @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name should not exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "othername" and value "testvalue"
    Then a cookie with a name containing "testname" should not exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "a cookie with a name containing :partial_name should not exist" fails with an error when the cookie exists with a name containing the partial name
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "mytestname" and value "testvalue"
      Then a cookie with a name containing "testname" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      A cookie with a name containing "testname" was set, but it should not be.
      """

  @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name and the value :value should not exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "mytestname" and value "othervalue"
    Then a cookie with a name containing "testname" and the value "testvalue" should not exist

  @javascript @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name and the value :value should not exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "mytestname" and value "othervalue"
    Then a cookie with a name containing "testname" and the value "testvalue" should not exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "a cookie with a name containing :partial_name and the value :value should not exist" fails with an error when the cookie exists with matching name and value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "mytestname" and value "testvalue"
      Then a cookie with a name containing "testname" and the value "testvalue" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      A cookie with a name containing "testname" was set with the value "testvalue", but it should not be "testvalue".
      """

  @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name and a value containing :partial_value should not exist" works as expected
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "othername" and value "othervalue"
    Then a cookie with a name containing "testname" and a value containing "testval" should not exist

  @javascript @phpserver
  Scenario: Assert step definition "a cookie with a name containing :partial_name and a value containing :partial_value should not exist" works as expected with real browser
    When I visit "http://cli:8888/cookies.html"
    When I set a test cookie with name "othername" and value "othervalue"
    Then a cookie with a name containing "testname" and a value containing "testval" should not exist

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "a cookie with a name containing :partial_name and a value containing :partial_value should not exist" fails with an error when the cookie exists with matching partial name and value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      When I set a test cookie with name "mytestname" and value "mytestvalue"
      Then a cookie with a name containing "testname" and a value containing "testval" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      A cookie with a name containing "testname" was set with the value "mytestvalue", but it should not contain "testval".
      """

  @phpserver
  Scenario: Assert the steps that set and remove a cookie work as expected
    When I visit "http://cli:8888/cookies.php"
    Given the cookie "region" has the value "vic; a=1 é%"
    Then the cookie "region" with the value "vic; a=1 é%" should exist
    When I visit "http://cli:8888/cookies.php"
    Then the "#received" element should contain "vic; a=1"
    Given the cookie "region" has the value "nsw"
    Then the cookie "region" with the value "nsw" should exist
    Given the cookie "region" does not exist
    And the cookie "missing" does not exist
    Then the cookie "region" should not exist
    When I visit "http://cli:8888/cookies.php"
    Then the "#received" element should not contain "region"

  @phpserver
  Scenario: Assert the steps that set and remove a cookie replace one the site set
    When I visit "http://cli:8888/cookies.php"
    Given the cookie "nested" has the value "2"
    Then the cookie "nested" with the value "2" should exist
    Given the cookie "nested" does not exist
    And the cookie "flagged" does not exist
    Then the cookie "nested" should not exist
    And the cookie "flagged" should not exist

  @phpserver
  Scenario: Assert the steps that read the security attributes of a cookie work as expected
    When I visit "http://cli:8888/cookies.php"
    Then the cookie "flagged" should have the flag "HttpOnly"
    And the cookie "flagged" should not have the flag "Secure"
    And the cookie "flagged" should have the attribute "SameSite" with the value "Strict"
    And the cookie "plain" should not have the flag "httponly"

  # Setup scenario: the scenario ends on another site, so the hook returns to
  # the first one to remove the cookie.
  @phpserver
  Scenario: Set a cookie and leave the site
    When I visit "http://nginx:8080/user/login"
    Given the cookie "left" has the value "1"
    When I visit "http://cli:8888/cookies.html"
    Then the cookie "left" should not exist

  @phpserver
  Scenario: Verify the cookie of the site left behind did not reach this scenario
    When I visit "http://nginx:8080/user/login"
    Then the cookie "left" should not exist

  # Setup scenario: the cookie set here is removed before the following
  # scenario, with the trait's hook skipped.
  @phpserver @behat-steps-skip:CookieTrait
  Scenario: Set a cookie with the hook skipped
    When I visit "http://cli:8888/cookies.html"
    Given the cookie "carried" has the value "1"
    Then the cookie "carried" should exist

  @phpserver
  Scenario: Verify the cookie did not reach this scenario
    When I visit "http://cli:8888/cookies.html"
    Then the cookie "carried" should not exist

  @javascript @phpserver
  Scenario: Assert the steps that set and remove a cookie work as expected with real browser
    When I visit "http://cli:8888/cookies.php"
    Given the cookie "region" has the value "vic; a=1 é%"
    Then the cookie "region" with the value "vic; a=1 é%" should exist
    When I visit "http://cli:8888/cookies.php"
    Then the "#received" element should contain "vic; a=1"
    Given the cookie "region" has the value "nsw"
    Then the cookie "region" with the value "nsw" should exist
    Given the cookie "region" does not exist
    And the cookie "missing" does not exist
    Then the cookie "region" should not exist
    When I visit "http://cli:8888/cookies.php"
    Then the "#received" element should not contain "region"

  @javascript @phpserver
  Scenario: Assert the steps that set and remove a cookie replace one the site set with real browser
    When I visit "http://cli:8888/cookies.php"
    Given the cookie "nested" has the value "2"
    Then the cookie "nested" with the value "2" should exist
    Given the cookie "nested" does not exist
    And the cookie "flagged" does not exist
    Then the cookie "nested" should not exist
    And the cookie "flagged" should not exist

  @javascript @phpserver
  Scenario: Assert the steps that read the security attributes of a cookie work as expected with real browser
    When I visit "http://cli:8888/cookies.php"
    Then the cookie "flagged" should have the flag "HttpOnly"
    And the cookie "flagged" should not have the flag "Secure"
    And the cookie "flagged" should have the attribute "SameSite" with the value "Strict"
    And the cookie "plain" should not have the flag "httponly"

  # Setup scenario: the scenario ends on another site, so the hook returns to
  # the first one to remove the cookie.
  @javascript @phpserver
  Scenario: Set a cookie and leave the site with real browser
    When I visit "http://nginx:8080/user/login"
    Given the cookie "left" has the value "1"
    When I visit "http://cli:8888/cookies.html"
    Then the cookie "left" should not exist

  @javascript @phpserver
  Scenario: Verify the cookie of the site left behind did not reach this scenario with real browser
    When I visit "http://nginx:8080/user/login"
    Then the cookie "left" should not exist

  # Setup scenario: the cookie set here is removed before the following
  # scenario, with the trait's hook skipped.
  @javascript @phpserver @behat-steps-skip:CookieTrait
  Scenario: Set a cookie with the hook skipped with real browser
    When I visit "http://cli:8888/cookies.html"
    Given the cookie "carried" has the value "1"
    Then the cookie "carried" should exist

  @javascript @phpserver
  Scenario: Verify the cookie did not reach this scenario with real browser
    When I visit "http://cli:8888/cookies.html"
    Then the cookie "carried" should not exist

  @phpserver
  Scenario: Assert the "Secure" flag is read from the response over HTTP
    When I visit "http://cli:8888/cookies.php"
    Then the cookie "guarded" should have the flag "Secure"
    And the cookie "guarded" should have the attribute "samesite" with the value "none"

  @test-trait:CookieTrait
  Scenario: Assert that the "Secure" flag of a cookie fails as unsupported when the last response did not set it
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.php"
      And I visit "http://cli:8888/cookies.html"
      Then the cookie "guarded" should not have the flag "Secure"
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\UnsupportedDriverActionException" exception:
      """
      The attribute "Secure" of the cookie "guarded" cannot be read through
      """

  @test-trait:CookieTrait
  Scenario: Assert that the step "the cookie :name has the value :value" fails before a page is open
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given the cookie "region" has the value "vic"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The browser has no page of a website open. Visit a page before this step.
      """

  @test-trait:CookieTrait
  Scenario: Assert that the step "the cookie :name has the value :value" fails before a page is open with real browser
    Given some behat configuration
    And scenario steps tagged with "@javascript":
      """
      Given the cookie "region" has the value "vic"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The browser has no page of a website open. Visit a page before this step.
      """

  @test-trait:CookieTrait
  Scenario: Assert that the step "the cookie :name does not exist" fails for an invalid name
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.php"
      Given the cookie "a=b" does not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The name must be a cookie name without spaces, "=", ";" or ",", but "a=b" was given.
      """

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name should have the flag :flag" fails with an error
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.php"
      Then the cookie "plain" should have the flag "HttpOnly"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "plain" does not have the flag "HttpOnly", but it should.
      """

  @test-trait:CookieTrait
  Scenario: Assert that "the cookie :name should have the flag :flag" fails for a missing cookie
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.php"
      Then the cookie "missing" should have the flag "HttpOnly"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "missing" was not set.
      """

  @test-trait:CookieTrait
  Scenario: Assert that "the cookie :name should have the flag :flag" fails for an unknown flag
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.php"
      Then the cookie "plain" should have the flag "Partitioned"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The flag must be "Secure" or "HttpOnly", but "Partitioned" was given.
      """

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name should not have the flag :flag" fails with an error
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.php"
      Then the cookie "flagged" should not have the flag "HttpOnly"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "flagged" has the flag "HttpOnly", but it should not.
      """

  @test-trait:CookieTrait
  Scenario: Assert that negative assertion for "the cookie :name should have the attribute :attribute with the value :value" fails with an error
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.php"
      Then the cookie "flagged" should have the attribute "SameSite" with the value "Lax"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "flagged" has the attribute "SameSite" with the value "Strict", but it should have the value "Lax".
      """

  @test-trait:CookieTrait
  Scenario: Assert that "the cookie :name should have the attribute :attribute with the value :value" fails for a cookie without the attribute
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.php"
      Then the cookie "plain" should have the attribute "SameSite" with the value "Lax"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "plain" does not have the attribute "SameSite", but it should have the value "Lax".
      """

  @test-trait:CookieTrait
  Scenario: Assert that "the cookie :name should have the attribute :attribute with the value :value" fails for a cookie without the attribute with real browser
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/cookies.php"
      Then the cookie "plain" should have the attribute "SameSite" with the value "Strict"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The cookie "plain" does not have the attribute "SameSite", but it should have the value "Strict".
      """
