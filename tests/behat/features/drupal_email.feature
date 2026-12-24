Feature: Check that EmailTrait works
  As Behat Steps library developer
  I want to provide tools to test email functionality
  So that users can verify email sending and content in their applications

  @email
  Scenario: As a developer, I want to know that test email system is automatically
  activated when @email tag is added to the scenario.
    When I send test email to "test@example.com" with
      """
      Line one of the test email content
      Line two of the test email content
      Line three of the test email content
      """
    Then an email should have been sent to the address "test@example.com"
    And the email field "body" should contain:
      """
      Line two of the test email content
      """

  @email
  Scenario: As a developer, I want to know that email step definitions work as
  expected.
    When I send test email to "test@example.com" with
      """
      Line one of the test email content
      Line two of the test email content
      Line three   with   tabs and    spaces
      """
    Then an email should have been sent to the address "test@example.com"
    And the email field "body" should contain:
      """
      Line two of the test email content
      """
    And the email field "body" should not contain:
      """
      Line four of the test email content
      """
    And the email field "body" should be:
      """
      Line one of the test email content
      Line two of the test email content
      Line three   with   tabs and    spaces
      """
    And the email field "body" should not be:
      """
      Line one of the test email content
      Line two of the test email content
      Line three with tabs and spaces
      """
    And the email field "body" should not be:
      """
      Line two of the test email content
      """
    But the email field "body" should contain:
      """
      Line three with tabs and spaces
      """
    And the email field "body" should contain:
      """
      Line   three   with  tabs and spaces
      """

  @email
  Scenario: As a developer, I want to know that an email is sent to step definition can correctly assert
  emails sent to multiple recipients.
    Given I send test email to "test@example.com,test2@example.com" with
      """
      Line one of the test email content
      Line two of the test email content
      Line three of the test email content
      """
    Then an email should have been sent to the address "test@example.com"
    And an email should have been sent to the address "test@example.com"
    And no emails should have been sent to the address "test3@example.com"
    And the email header "Content-Type" should contain:
      """
      text/plain
      """
    And the email header "X-Mailer" should contain:
      """
      Drupal
      """

  @email
  Scenario: As a developer, I want to verify that the email header matches exactly
    Given I send test email to "test@example.com" with
      """
      Test email content line one
      Test email content line two
      Test email content line three
      """
    Then an email should have been sent to the address "test@example.com"
    And the email header "Content-Type" should be:
      """
      text/plain; charset=utf-8; format=flowed; delsp=yes
      """
    And the email header "X-Mailer" should be:
      """
      Drupal
      """

  @email
  Scenario: As a developer, I want to verify that an email is sent to an address with specific content
    Given I send test email to "test@example.com" with
      """
      Test email content line one
      Test email content line two
      Test email content line three
      """
    Then an email should have been sent to the address "test@example.com" with the content:
      """
      Test email content line one
      Test email content line two
      Test email content line three
      """

  @email
  Scenario: As a developer, I want to verify that an email is sent to an address with content containing a substring
    Given I send test email to "test@example.com" with
      """
      Test email content line one
      Test email content line two
      Test email content line three
      """
    Then an email should have been sent to the address "test@example.com" with the content containing:
      """
      content line tw
      """

  @email
  Scenario: As a developer, I want to verify that an email is sent to an address with content not containing a substring
    Given I send test email to "test@example.com" with
      """
      Test email content line one
      Test email content line two
      Test email content line three
      """
    Then an email should have been sent to the address "test@example.com" with the content not containing:
      """
      content line four
      """

  @email
  Scenario: As a developer, I want to verify that an email is not sent to an address with specific content
    Given I send test email to "different@example.com" with
      """
      Test email content line one
      Test email content line two
      Test email content line three
      """
    Then no emails should have been sent to the address "test@example.com" with the content:
      """
      Test email content line one-one
      Test email content line two-two
      Test email content line three-three
      """

  @email
  Scenario: As a developer, I want to verify that an email is not sent to an address with content containing a substring
    Given I send test email to "different@example.com" with
      """
      Test email content line one
      Test email content line two
      Test email content line three
      """
    Then no emails should have been sent to the address "test@example.com" with the content containing:
      """
      content line four
      """

  @email
  Scenario: As a developer, I want to know that test email system is activated as before and after scenario steps
    Given I send test email to "test@example.com" with
      """
      Line one of the test email content
      Line two of the test email content
      Line three of the test email content
      """
    Then an email should have been sent to the address "test@example.com"
    And the email field "body" should contain:
      """
      Line two of the test email content
      """
    And the email field "body" should not contain:
      """
      Line four of the test email content
      """

  @email
  Scenario: As a developer, I want to know that test email system queue clearing step is working
    Given the test email system is enabled
    And I send test email to "test@example.com" with
      """
      Line one of the test email content
      Line two of the test email content
      Line three of the test email content
      """
    Then an email should have been sent to the address "test@example.com"
    And the email field "body" should contain:
      """
      Line two of the test email content
      """
    And the email field "body" should not contain:
      """
      Line four of the test email content
      """
    When the test email system queue is cleared
    Then the email field "body" should not contain:
      """
      Line two of the test email content
      """

  @email
  Scenario Outline: As a developer, I want to know that following a link from
  the email is working.
    Given I send test email to "test@example.com" with
      """
      Line one of the test email content
      "<content>"
      Line two of the test email content
      """
    Then an email should have been sent to the address "test@example.com"

    And I follow the link with the index "<index>" in the email with the subject "Test Email"
    Then the response status code should be 200
    And I should see "Example Domain"
    Examples:
      | content                                                       | index  |
      | http://example.com                                            | 1      |
      | http://www.example.com                                        | 1      |
      | www.example.com                                               | 1      |
      | Link is a part of content http://example.com                  | 1      |
      | http://1.example.com http://example.com  http://3.example.com | 2      |
      | http://1.example.com http://2.example.com  http://example.com | 3      |

  @email
  Scenario: As a developer, I want to follow a link in an email by matching a subject substring
    When I send test email to "test@example.com" with:
      """
      Here is your link: http://example.com/reset-password
      """
    Then an email should have been sent to the address "test@example.com"
    When I follow the link with the index 1 in the email with a subject containing "Test Email"
    Then I should be on "http://example.com/reset-password"

  @email
  Scenario: As a developer, I want to follow a link in an email by matching part of its URL
    When I send test email to "test@example.com" with:
      """
      Register at http://nginx:8080/user/register or sign in at http://nginx:8080/user/login
      """
    And I follow the link with a URL containing "user/login" in the email
    Then the path should be "/user/login"

  @email
  Scenario: As a developer, I want to count the emails sent
    When I send test email to "test@example.com" with:
      """
      First email
      """
    And I send test email to "test@example.com,test2@example.com" with:
      """
      Second email
      """
    And I send test email to "test3@example.com" with subject "Welcome" and attachment "welcome.pdf" and body:
      """
      Third email
      """
    Then the number of emails sent should be 3
    And the number of emails sent to the address "test@example.com" should be 2
    And the number of emails sent to the address "test2@example.com" should be 1
    And the number of emails sent to the address "test4@example.com" should be 0
    And the number of emails sent with the subject "Test Email" should be 2
    And the number of emails sent with the subject "Welcome" should be 1

  @email
  Scenario: As a developer, I want to know that no emails assertions works as expected
    Given no emails should have been sent
    When I send test email to "test@example.com" with
      """
      Line one of the test email content
      "<content>"
      Line two of the test email content
      """
    Then an email should have been sent to the address "test@example.com"

    When the test email system queue is cleared
    Then no emails should have been sent

  @email
  Scenario: As a developer, I want to manually enable the test email system and verify it works
    Given no emails should have been sent
    And the test email system is enabled
    And I send test email to "test@example.com" with
      """
      Test email content line one
      Test email content line two
      Test email content line three
      """
    Then an email should have been sent to the address "test@example.com"
    And the email field "body" should contain:
      """
      Test email content line two
      """
    And the email field "body" should not contain:
      """
      Non-existent content
      """

  @email
  Scenario: As a developer, I want to manually disable the test email system and verify it works
    Given the test email system is enabled
    And I send test email to "test@example.com" with
      """
      Test email content line one
      Test email content line two
      Test email content line three
      """
    When the test email system is disabled
    Then no emails should have been sent

  @email
  Scenario: As a developer, I want to verify that an email contains an attachment
    When I send test email to "test@example.com" with subject "Email with Attachment" and attachment "example.pdf" and body:
      """
      This email contains an attachment.
      """
    Then an email should have been sent to the address "test@example.com"
    And the email field "subject" should be:
      """
      Email with Attachment
      """
    And the file "example.pdf" should be attached to the email with the subject "Email with Attachment"

  @email
  Scenario: As a developer, I want to verify that an email with a subject containing a substring has an attachment
    When I send test email to "test@example.com" with subject "Email with Attachment" and attachment "example.pdf" and body:
      """
      This email contains an attachment.
      """
    Then an email should have been sent to the address "test@example.com"
    And the file "example.pdf" should be attached to the email with a subject containing "with Attachment"

  @email
  Scenario: As a developer, I want error when no emails sent but some expected
    Given no emails should have been sent
    When I send test email to "test@example.com" with:
      """
      Test content
      """
    Then an email should have been sent to the address "test@example.com"

  @email
  Scenario: As a developer, I want to verify no emails sent to address assertion passes when address not used
    When I send test email to "test@example.com" with:
      """
      Test content
      """
    Then no emails should have been sent to the address "wrong@example.com"

  @email
  Scenario: As a developer, I want to verify no emails sent to CC address assertion passes when address not used
    When I send test email to "to@example.com" with cc "cc@example.com" with:
      """
      Test content with CC
      """
    Then no emails should have been sent to the address "wrong@example.com"

  @email
  Scenario: As a developer, I want to verify no emails sent to BCC address assertion passes when address not used
    When I send test email to "to@example.com" with bcc "bcc@example.com" with:
      """
      Test content with BCC
      """
    Then no emails should have been sent to the address "wrong@example.com"

  @email @debug
  Scenario: As a developer, I want to verify email debug output is triggered with @debug tag
    When I send test email to "test@example.com" with:
      """
      Debug test content
      """
    Then an email should have been sent to the address "test@example.com"
    And the email field "body" should contain:
      """
      Debug test content
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that an email was sent to an address
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      Given I am logged in as a user with the role "administrator"
      Then an email should have been sent to the address "test@example.com"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email that should be sent to "test@example.com" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that clearing email queue without @email tag fails
    Given some behat configuration
    And scenario steps:
      """
      When the test email system queue is cleared
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Clearing testing email system queue can be done only when email testing system is activated.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that no emails sent to CC address fails when email WAS sent to that CC address
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "to@example.com" with cc "cc@example.com" with:
        '''
        Test content with CC
        '''
      Then no emails should have been sent to the address "cc@example.com"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      An email was cc'ed to "cc@example.com" retrieved from test email collector, but it should not have been.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that no emails sent to BCC address fails when email WAS sent to that BCC address
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "to@example.com" with bcc "bcc@example.com" with:
        '''
        Test content with BCC
        '''
      Then no emails should have been sent to the address "bcc@example.com"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      An email was bcc'ed to "bcc@example.com" retrieved from test email collector, but it should not have been.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following link in email fails when email subject not found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with a link: http://example.com
        '''
      Then I follow the link with the index "1" in the email with the subject "Wrong Subject"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email with the subject "Wrong Subject" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following link in email fails when the subject matches only in part
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with a link: http://example.com
        '''
      Then I follow the link with the index "1" in the email with the subject "Test"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email with the subject "Test" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following link in email fails when no links found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with no links
        '''
      Then I follow the link with the index "1" in the email with the subject "Test Email"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      No links were found in the email with subject "Test Email"
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following link in email fails when the link index is too high
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with one link: http://example.com
        '''
      Then I follow the link with the index "5" in the email with the subject "Test Email"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The link with the index 5 was not found among 1 links
      """

  @test-trait:Drupal\EmailTrait
  Scenario Outline: Assert that following link in email fails when the link index is not a positive integer
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with one link: http://example.com
        '''
      Then I follow the link with the index "<index>" in the email with the subject "Test Email"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      <message>
      """
    Examples:
      | index | message                                                  |
      | 0     | The link index must be 1 or greater, but "0" was given.  |
      | -1    | The link index must be 1 or greater, but "-1" was given. |
      | abc   | The link index must be an integer, but "abc" was given.  |
      | 1.5   | The link index must be an integer, but "1.5" was given.  |

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following link by subject substring fails when the link index is zero
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with one link: http://example.com
        '''
      Then I follow the link with the index "0" in the email with a subject containing "Test"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The link index must be 1 or greater, but "0" was given.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following link by subject substring fails when subject not found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with a link: http://example.com
        '''
      Then I follow the link with the index 1 in the email with a subject containing "Nonexistent"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email with the subject containing "Nonexistent" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following link by subject substring fails when the case differs
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with a link: http://example.com
        '''
      Then I follow the link with the index 1 in the email with a subject containing "test email"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email with the subject containing "test email" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following link by subject substring fails when no links found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with no links
        '''
      Then I follow the link with the index 1 in the email with a subject containing "Test"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      No links were found in the email with subject containing "Test"
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following link by subject substring fails when the link index is too high
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Email with one link: http://example.com
        '''
      Then I follow the link with the index 3 in the email with a subject containing "Email"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The link with the index 3 was not found among 1 links
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that no emails sent fails when emails WERE sent
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then no emails should have been sent
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      An email was sent, but it should not have been:
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that no emails sent to address fails when email WAS sent to that address
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then no emails should have been sent to the address "test@example.com"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      An email was sent to "test@example.com" retrieved from test email collector, but it should not have been.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that email header contains fails when header not found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then the email header "X-Nonexistent-Header" should contain:
        '''
        Some value
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email where the header "X-Nonexistent-Header" should contain text "Some value" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that email field contains fails when field not found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then the email field "body" should contain:
        '''
        Nonexistent content
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email where the field "body" should contain text "Nonexistent content" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that email field should not contain fails when field DOES contain value
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content with specific text
        '''
      Then the email field "body" should not contain:
        '''
        specific text
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Found an email where the field "body" contains text "specific text" retrieved from test email collector, but it should not.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that attachment assertion fails when email subject not found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then the file "test.pdf" should be attached to the email with the subject "Wrong Subject"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email with the subject "Wrong Subject" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that attachment assertion fails when the subject matches only in part
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with subject "Email with Attachment" and attachment "example.pdf" and body:
        '''
        This email contains an attachment.
        '''
      Then the file "example.pdf" should be attached to the email with the subject "with Attachment"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email with the subject "with Attachment" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that attachment assertion fails when no attachments found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content without attachments
        '''
      Then the file "test.pdf" should be attached to the email with the subject "Test Email"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The file "test.pdf" is not attached to the email with subject "Test Email".
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that attachment assertion fails when the email carries a different file
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with subject "Email with Attachment" and attachment "example.pdf" and body:
        '''
        This email contains an attachment.
        '''
      Then the file "other.pdf" should be attached to the email with the subject "Email with Attachment"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The file "other.pdf" is not attached to the email with subject "Email with Attachment".
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that attachment with subject substring fails when email not found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then the file "test.pdf" should be attached to the email with a subject containing "Nonexistent"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email with the subject containing "Nonexistent" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that attachment with subject substring fails when the case differs
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with subject "Email with Attachment" and attachment "example.pdf" and body:
        '''
        This email contains an attachment.
        '''
      Then the file "example.pdf" should be attached to the email with a subject containing "with attachment"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email with the subject containing "with attachment" retrieved from test email collector.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that attachment with subject substring fails when no attachments found
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content without attachments
        '''
      Then the file "test.pdf" should be attached to the email with a subject containing "Test"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The file "test.pdf" is not attached to the email with subject containing "Test".
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that a scenario with the skip tag drives the test email system itself
    Given some behat configuration
    And scenario steps tagged with "@email @behat-steps-skip:EmailTrait":
      """
      When the test email system is enabled
      And I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then an email should have been sent to the address "test@example.com"
      When the test email system is disabled
      """
    When I run "behat --no-colors"
    Then it should pass

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that EmailTrait boots the Drupal kernel itself when used in isolation
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then an email should have been sent to the address "test@example.com"
      """
    When I run "behat --no-colors"
    Then it should pass

  @email @email:default
  Scenario: As a developer, I want to verify custom email handler type tag is processed
    When I send test email to "test@example.com" with:
      """
      Test content with custom handler type
      """
    Then an email should have been sent to the address "test@example.com"
    And the email field "body" should contain:
      """
      Test content with custom handler type
      """

  @email:default
  Scenario: As a developer, I want the handler type tag to enable the test email system on its own
    When I send test email to "test@example.com" with:
      """
      Test content with the handler type tag alone
      """
    Then an email should have been sent to the address "test@example.com"
    And the email field "body" should contain:
      """
      Test content with the handler type tag alone
      """

  @email:contact
  Scenario: As a developer, I want to clear the test email system queue when only a non-default handler type tag enables it
    When the test email system queue is cleared

  @email
  Scenario: The mailsystem formatter should not be overridden when test email system is enabled
    Then the mailsystem formatter should be "php_mail"

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that the step enables the test email system without the "@email" tag and the teardown disables it
    Given some behat configuration
    And a file named "features/stub.feature" with:
      """
      Feature: Stub feature
        Scenario: A scenario enables the test email system with the step
          When the test email system is enabled
          And I send test email to "test@example.com" with:
            '''
            Test content
            '''
          Then an email should have been sent to the address "test@example.com"

        Scenario: A later scenario finds the test email system disabled
          When the test email system queue is cleared
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Clearing testing email system queue can be done only when email testing system is activated.
      """
    And the output should contain:
      """
      2 scenarios (1 passed, 1 failed)
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that the skip tag keeps the "@email" tag from enabling the test email system
    Given some behat configuration
    And scenario steps tagged with "@email @behat-steps-skip:EmailTrait":
      """
      When the test email system queue is cleared
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Clearing testing email system queue can be done only when email testing system is activated.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that an unknown email field is rejected by a positive assertion
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      Then the email field "nonexistent" should contain:
        '''
        anything
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Invalid email field "nonexistent" was specified for assertion.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that an unknown email field is rejected by a negative assertion
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      Then the email field "nonexistent" should not contain:
        '''
        anything
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Invalid email field "nonexistent" was specified for assertion.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that following a link by part of its URL fails when no email has such a link
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Sign in at http://nginx:8080/user/login
        '''
      Then I follow the link with a URL containing "user/reset" in the email
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      No email contains a link with "user/reset" in its URL.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that counting the emails sent fails on a count mismatch
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then the number of emails sent should be 2
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected 2 email(s) to have been sent, but 1 were found.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that counting the emails sent to an address fails on a count mismatch
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then the number of emails sent to the address "test@example.com" should be 3
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected 3 email(s) to have been sent to "test@example.com", but 1 were found.
      """

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that counting the emails sent with a subject fails on a count mismatch
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then the number of emails sent with the subject "Test Email" should be 0
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected 0 email(s) to have been sent with the subject "Test Email", but 1 were found.
      """

  @test-trait:Drupal\EmailTrait
  Scenario Outline: Assert that counting the emails sent fails when the count is not an integer of 0 or more
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      Then <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      <message>
      """
    Examples:
      | step                                                                     | message                                             |
      | the number of emails sent should be "two"                                | The count must be an integer, but "two" was given.  |
      | the number of emails sent to the address "test@example.com" should be -1 | The count must be 0 or greater, but "-1" was given. |
      | the number of emails sent with the subject "Test Email" should be "1.0"  | The count must be an integer, but "1.0" was given.  |

  @test-trait:Drupal\EmailTrait
  Scenario: Assert that @email and @debug tags on the feature apply to every scenario
    Given some behat configuration
    And a file named "features/stub.feature" with:
      """
      @email @debug
      Feature: Stub feature

        Scenario: First scenario collects email
          When I send test email to "first@example.com" with:
            '''
            First scenario content
            '''
          Then an email should have been sent to the address "first@example.com"

        Scenario: Second scenario collects email
          When I send test email to "second@example.com" with:
            '''
            Second scenario content
            '''
          Then an email should have been sent to the address "second@example.com"
      """
    When I run "behat --no-colors"
    Then it should pass with:
      """
      2 scenarios (2 passed)
      """
    And the output should contain:
      """
      Email message number: 0
      """

  @email @same-message
  Scenario: As a developer, I want each condition of a step to hold on the same email
    When I send test email to "jane@example.com" with subject "Your order" and attachment "invoice.pdf" and body:
      """
      Thank you for your order
      """
    And I send test email to "bob@example.com" with subject "Password reset" and attachment "help.pdf" and body:
      """
      Reset your password
      """
    Then an email with the subject "Your order" should have been sent to the address "jane@example.com"
    And the file "invoice.pdf" should be attached to the email sent to the address "jane@example.com" with the subject "Your order"
    And an email should have been sent to the address "jane@example.com" with the content:
      """
      Thank you for your order
      """
    And an email should have been sent to the address "bob@example.com" with the content containing:
      """
      Reset your
      """
    And an email should have been sent to the address "jane@example.com" with the content not containing:
      """
      Reset your password
      """
    And no emails should have been sent to the address "jane@example.com" with the content:
      """
      Reset your password
      """
    And no emails should have been sent to the address "bob@example.com" with the content containing:
      """
      your order
      """

  @email @same-message
  Scenario: As a developer, I want the "cc" and "bcc" fields to hold the recipients the email was sent with
    When I send test email to "to@example.com" with cc "cc@example.com" and bcc "bcc@example.com" with:
      """
      Test content
      """
    Then the email field "cc" should contain:
      """
      cc@example.com
      """
    And the email field "bcc" should be:
      """
      bcc@example.com
      """
    And the email field "cc" should not contain:
      """
      bcc@example.com
      """

  @test-trait:Drupal\EmailTrait @same-message
  Scenario Outline: Assert that a step fails when 2 emails each match half of it
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "jane@example.com" with subject "Your order" and attachment "invoice.pdf" and body:
        '''
        Thank you for your order
        '''
      And I send test email to "bob@example.com" with subject "Password reset" and attachment "help.pdf" and body:
        '''
        Reset your password
        '''
      Then <step>
        '''
        Reset your password
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message>
      """
    Examples:
      | step | message |
      | an email should have been sent to the address "jane@example.com" with the content: | Unable to find an email sent to the address "jane@example.com" where the field "body" should be "Reset your password" retrieved from test email collector. |
      | an email should have been sent to the address "jane@example.com" with the content containing: | Unable to find an email sent to the address "jane@example.com" where the field "body" should contain text "Reset your password" retrieved from test email collector. |
      | an email should have been sent to the address "bob@example.com" with the content not containing: | Unable to find an email sent to the address "bob@example.com" where the field "body" should not contain text "Reset your password" retrieved from test email collector. |
      | no emails should have been sent to the address "bob@example.com" with the content: | Found an email sent to the address "bob@example.com" where the field "body" is "Reset your password" retrieved from test email collector, but it should not be. |
      | no emails should have been sent to the address "bob@example.com" with the content containing: | Found an email sent to the address "bob@example.com" where the field "body" contains text "Reset your password" retrieved from test email collector, but it should not. |

  @test-trait:Drupal\EmailTrait @same-message
  Scenario Outline: Assert that a recipient and subject step fails when 2 emails each match half of it
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "jane@example.com" with subject "Your order" and attachment "invoice.pdf" and body:
        '''
        Thank you for your order
        '''
      And I send test email to "bob@example.com" with subject "Password reset" and attachment "help.pdf" and body:
        '''
        Reset your password
        '''
      Then <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message>
      """
    Examples:
      | step | message |
      | an email with the subject "Password reset" should have been sent to the address "jane@example.com" | Unable to find an email with the subject "Password reset" sent to the address "jane@example.com" retrieved from test email collector. |
      | the file "help.pdf" should be attached to the email sent to the address "jane@example.com" with the subject "Password reset" | Unable to find an email with the subject "Password reset" sent to the address "jane@example.com" retrieved from test email collector. |
      | the file "help.pdf" should be attached to the email sent to the address "jane@example.com" with the subject "Your order" | The file "help.pdf" is not attached to the email with the subject "Your order" sent to the address "jane@example.com". |

  @test-trait:Drupal\EmailTrait @same-message
  Scenario: Assert that the "cc" field assertion reads the recipient the email was sent with
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "to@example.com" with cc "cc@example.com" with:
        '''
        Test content
        '''
      Then the email field "cc" should not contain:
        '''
        cc@example.com
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Found an email where the field "cc" contains text "cc@example.com" retrieved from test email collector, but it should not.
      """

  @email @same-message
  Scenario: As a developer, I want a recipient with a display name to match by its address
    When I send test email to "Jane Doe <jane@example.com>" with cc "Copy Person <copy@example.com>" with:
      """
      Test content
      """
    Then an email should have been sent to the address "jane@example.com" with the content containing:
      """
      Test content
      """
    And no emails should have been sent to the address "copy@example.com" with the content containing:
      """
      Other content
      """

  @test-trait:Drupal\EmailTrait @same-message
  Scenario: Assert that a "cc" recipient with a display name fails the negative content assertion
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "to@example.com" with cc "Copy Person <copy@example.com>" with:
        '''
        Test content
        '''
      Then no emails should have been sent to the address "copy@example.com" with the content containing:
        '''
        Test content
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Found an email sent to the address "copy@example.com" where the field "body" contains text "Test content" retrieved from test email collector, but it should not.
      """

  @test-trait:Drupal\EmailTrait @same-message
  Scenario Outline: Assert that "should be" fails on a partial match
    Given some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Test content
        '''
      Then the email <subject> should be:
        '''
        <value>
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Unable to find an email where the <subject> should be "<value>" retrieved from test email collector.
      """
    Examples:
      | subject               | value      |
      | field "body"          | Test       |
      | field "subject"       | Test       |
      | header "Content-Type" | text/plain |

  @test-trait:Drupal\EmailTrait
  Scenario Outline: Assert that following a link in an email works on an allowed host
    Given a configuration with the extension options:
      """
      'allowed_hosts' => [<allowed_hosts>],
      """
    And some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Sign in at <link>
        '''
      Then I follow the link with a URL containing "<link>" in the email
      """
    When I run "behat --no-colors"
    Then it should pass
    Examples:
      | allowed_hosts | link                         |
      |               | http://nginx:8080/user/login |
      | 'example.com' | http://example.com           |

  @test-trait:Drupal\EmailTrait
  Scenario Outline: Assert that following a link in an email fails on a host that is not allowed
    Given a configuration with the extension options:
      """
      'allowed_hosts' => ['sso.example.com'],
      """
    And some behat configuration
    And scenario steps tagged with "@email":
      """
      When I send test email to "test@example.com" with:
        '''
        Sign in at http://example.com/login
        '''
      Then I follow the link with <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The host "example.com" is not allowed. Add it to the "allowed_hosts" option to visit it.
      """
    Examples:
      | step                                                         |
      | the index "1" in the email with the subject "Test Email"     |
      | the index "1" in the email with a subject containing "Email" |
      | a URL containing "login" in the email                        |
