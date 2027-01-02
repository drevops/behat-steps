# 🤝 Contributing

This page holds the rules for code in this repository, for contributors and the AI agents that work on it. Tests, linters and `docs.php` enforce most of them, so read the sections a change touches before you make it. [Code](docs/content/contributing/code.md) walks through a change from start to finish.

The [architecture pages](docs/content/architecture/README.md) show new contributors how the layers, the step traits and their tooling fit together, in a logical architecture, a class inheritance and a data flow diagram.

## Steps format

A step is 1 plain English sentence. No step is exempt from a rule in this section, so reword a step that doesn't fit one. `ahoy lint-docs` checks every rule marked (lint). For a rule marked (lint: ...), it checks only the named part.

**Who acts**

1. Every step method's docblock declares `@actor:person` or `@actor:system`, on its own line after the last `@endcode` with a blank line before it. It's `person` when a person does or sees the step through the browser, a terminal or an HTTP client, and `system` otherwise. (lint: the tag and its value) For example:

   ```php
   /**
    * Process all items from a queue.
    *
    * @code
    * When the queue "default" is processed
    * @endcode
    *
    * @actor:system
    */
   ```

2. A `person` step starts with `I`, and a `system` step starts with its subject: `Given I am logged in as the user "jane"`, `When cron runs`. (lint)

**Given, When, Then**

3. `Given` puts the system under test into the state the scenario needs, and its wording names that state: `Given the module "node" is enabled` enables the module. Not `Given I enable the module "node"`.
4. `When` is the action or the event under test: `When I press the button "Save"`, `When cron runs`.
5. `Then` checks with `should` or `should not`, and no other step uses them: `Then the queue "default" should be empty`. (lint)
6. Something already done takes the perfect tense: `Given the cache has been cleared`, `Then an email should have been sent to the address "jane@example.com"`.

**Values**

7. A value that says which one goes after its noun: `the user "jane"`, `the config "system.site"`, `in the region "header"`. Not `the "header" region`. (lint)
8. A value that says what kind or how many goes before its noun: `the "article" content`, `3 items`, `in ascending order`, `a REST "POST" request`. Not `the content "article"`. `kind_placeholders()` in `docs.php` lists the placeholders that do this. (lint)
9. Any other property that picks a thing out reads `with the <property> <value>`, right after the thing. A thing with a kind before it gets its name this way too: `the link with the title "Home page"`, `the "article" content with the title "Hello"`. Not `the "article" content "Hello"`. (lint)
10. A place or a destination takes its preposition, right after the thing: `the element "#logo" in the region "header"`, `sent to the address "a@example.com"`.
11. The value a step checks comes straight after its verb: `should be "/about"`, `should contain "site"`. A thing that holds a value takes `have the value`: `the state "x" should have the value "1"`. (lint)
12. `the` names the one you mean, and `a`, `an` or `no` names any that match: `the cookie "SESS"`, `a cookie with a name containing "SE"`, `no emails should have been sent`.

**Words**

13. Each action has 1 verb: follow a link, click on an element, press a button or a key, fill in a field, check a checkbox, select an option, visit a page. (lint: follow, click and press)
14. A state is a word, never a value: `is enabled` in a `Given`, `should be enabled` in a `Then`.
15. A count of what a thing holds reads `should have 3 <things>`. A count of events reads `the number of <events> should be 3`. (lint: `should have 3`)
16. A step that takes a table introduces it with `the following <noun>:`, as in `Given the following users exist:`. (lint)
17. A step never starts with a value, and it writes the acronyms `step_acronyms()` in `docs.php` lists in capitals. It never uses a phrase from `rejected_step_phrases()`, such as `the current` or Mink's own `I should see :text`, so a step of ours reads `I should see the text "Welcome" in the modal`. (lint)

**Names**

18. A step is words and placeholders, never a regular expression. A placeholder is `snake_case`, matches its method parameter and has 1 name per idea: `:name`, `:value`, `:count`, `:index`, `:address` and `:partial_<name>` for a partial match. `:text` is only for text on the page. `non_descriptive_placeholders()` and `placeholder_synonyms()` in `docs.php` list the names it rejects. (lint)
19. A step method's name starts with its trait's name, uses `Assert` in a `Then` and `Visit` when it opens a page, and carries 1 step. `TraitMethodNamingTest` checks the prefix and `Visit`. (lint: `Assert` and 1 step)

## Step arguments

Behat binds every placeholder as a string, and a Turnip pattern can't make a placeholder optional. So a step method declares a required `string` for each placeholder, named as the placeholder is, plus a trailing `TableNode` or `PyStringNode` for a step that ends with a colon. No parameter is nullable or has a default, and the method takes nothing else. `tests/phpunit/src/StepArgumentTest.php` enforces it.

### Numbers

A step that needs a number parses its placeholder with `Steps\Helper\Web\StringTrait` before it uses the value:

```php
#[Then('the table :selector should have :count row(s)')]
public function tableAssertRowCount(string $selector, string $count): void {
  $count = $this->stringParseInteger($count, 'count', 0);

  // ...
}
```

`stringParseInteger()` accepts what `FILTER_VALIDATE_INT` accepts, and `stringParseNumber()` accepts what `FILTER_VALIDATE_FLOAT` accepts. Both throw a `\RuntimeException` naming the argument: `The count must be an integer, but "abc" was given.` Every invalid step argument in this package throws that exception. Pass the smallest value the step accepts as `$min`, and a value below it fails the same way: `The count must be 0 or greater, but "-1" was given.` Leave `$min` out when the helper that receives the value checks the range itself, as `elementGetNth()` does for an index. Each range rule then lives in 1 place.

A native `int` parameter would hand the check to PHP. Behat calls a step without strict types, so PHP reads `1e3` as 1000 and `3.5` as 3 with a deprecation notice. `abc` fails with a `TypeError`, which Behat reports as `Type error: ...` in place of the `\RuntimeException` a consumer catches.

### Optional arguments

A step has none. A variation of a step is a step of its own. When 2 steps differ only by a qualifier one of them leaves out, both call a shared helper, and neither calls the other with `NULL`: `linkAssertExistsWithHref()` and `linkAssertExistsWithHrefWithinElement()` both call `linkAssertHrefMatches()`. A flag that only PHP code passes belongs on a helper too.

When leaving out a helper's string argument means "not given", the parameter is nullable and defaults to `NULL`. `NULL` is the only value that means "not given": `queryEntityIds()` matches every bundle for a `NULL` bundle, and `configGet()` returns the whole configuration object for a `NULL` key. A parameter never defaults to an empty string, so `''` stays a value a caller passes on purpose: `cookieAssertExists()` skips the value check for `NULL` and asserts an empty value for `''`. A default that is a value in its own right stays, as `DrushBackend`'s `$binary = 'drush'` does. `tests/phpunit/src/OptionalParameterTest.php` rejects an empty-string default on every class, interface and trait under `src/`.

## Failure messages

A project's own tests assert on failure messages, so each one reads 1 way:

- It names what it reports about with the noun its step uses and the definite article: `the element :selector` fails with `The element "..." is not displayed within the viewport.`, and `the config :name with the key :key` with `The config "..." with the key "..." ...`. A message reporting that nothing in a set matched keeps its quantifier, as `No hreflang alternate links were found on the page.` does.
- It quotes every value it names in double quotes, the page URL included, and puts the noun before the value: `the attribute "..."`, not `the "..." attribute`.
- It ends with a period, and closes a broken expectation with `, but it should not` or `, but it should be`.

Which exception carries the message depends on what failed, as [Exception types](#exception-types) lists.

## Exception types

Which exception a step throws is part of the public contract: consumers catch on it, and the `@test-trait:` harness asserts on it. Pick the type by what failed, never by what the surrounding code happens to use:

| Failure | Throw |
| --- | --- |
| An assertion failed and the trait has a Mink session | `Behat\Mink\Exception\ExpectationException`, with `$this->getSession()->getDriver()` as the second argument, or `$this->httpRestSession()->getDriver()` in a step that reads the REST session |
| An element the step locates is missing - on the page or in an XML response: a field, link, button, select, table or row | `Behat\Mink\Exception\ElementNotFoundException` (a subclass of `ExpectationException`) |
| An attribute, a JSON path or a table column is missing - none of them is an element | `Behat\Mink\Exception\ExpectationException` |
| An assertion failed and the trait has no Mink session | `DrevOps\BehatSteps\Steps\Exception\AssertionException` |
| Not an assertion: an invalid step argument, an unmet prerequisite, an infrastructure error | `\RuntimeException` |
| The current browser driver lacks a required capability | `Behat\Mink\Exception\UnsupportedDriverActionException` |
| No backend the scenario lists provides a required capability | `DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException` |

Never throw a plain `\Exception` or an `\InvalidArgumentException` from `src/`.

A trait without a Mink session is one that never calls `$this->getSession()` or `$this->httpRestSession()`. The ones that assert are `Steps\Web\CommandTrait`, `Steps\Web\CsvTrait`, `Steps\Drupal\ConfigTrait`, `Steps\Drupal\DrushTrait`, `Steps\Drupal\ModuleTrait`, `Steps\Drupal\QueueTrait`, `Steps\Drupal\RedirectTrait`, `Steps\Drupal\StateTrait` and `Steps\Drupal\WatchdogTrait`. Don't add a session to a trait only to reach `ExpectationException`.

In a `@test-trait:` scenario, `Then it should fail with an error:` asserts an assertion exception and `Then it should fail with an exception:` asserts a `\RuntimeException`. Use `Then it should fail with a "<class>" exception:` only when the specific class matters.

## Method naming conventions

Every method a trait contributes begins with the trait's own name, so that traits mixed into 1 context can't collide. `tests/phpunit/src/TraitMethodNamingTest.php` enforces this, along with the assertion, negation, action, helper verb, hook, lookup, word order, batch and spelling conventions in this section.

The prefix is the trait name minus its `Trait` suffix with the first letter lowercased, and the character after it is uppercase: `menuFindByLabel()`, not `findMenuByLabel()`. Don't repeat the prefix as the verb: `waitSeconds()`, not `waitWaitForSeconds()`. The prefix applies to every member a trait mixes into the context, since any of them can collide with another trait's. `tests/phpunit/src/PublicSurfaceTest.php` holds constants to it in upper snake case, and review holds properties to it.

`TraitMethodNamingTest`, `PublicSurfaceTest` and `MemberOrderTest` pick their subjects the same way: every trait under `src/Steps`. Those are the traits this package names itself and flattens into a context. A helper trait is held to its own full name, so `Steps\Helper\Drupal\EntityLifecycleTrait` carries `entityLifecycleCreateNode()` and leaves the `entity` prefix to `Steps\Drupal\EntityTrait`. The traits under `src/Extension` are out of scope, because Behat's and Mink's interfaces dictate their names. `src/Backend` is composed into no context: its 1 trait, `CreationAliasRegistryTrait`, is composed by `DrushBackend` and `Core`.

### Assertions

An assertion method reads `<trait>Assert<Subject><Predicate>`, with `Assert` directly after the prefix and nowhere else. Every `Then` step is an assertion. So is a helper that only checks something and fails with an assertion exception: `cookieAssertExists()`, not `cookieExists()`, and `xmlAssertResponseMatchesXsd()`, not `xmlValidateXsd()`. A helper that returns what it found or produced is named for that instead, even when a miss fails the step. `elementGetNth()` returns an element, `jsonGetValue()` the value at a JSON path and `jsonDecodeLoose()` the decoded value. `Assert` always says what it asserts: `messageAssertExistsOfType()`, not a bare `messageAssert()`.

- **Existence**: never `Present`, `Absent` or `Missing`.
  - Singular subjects → `Exists` or `NotExists`, as in `fieldAssertExists()` and `taxonomyAssertVocabularyNotExists()`
  - Plural subjects → `Exist` or `NotExist`, as in `redirectAssertExist()`
- **Containment**: always `Contains` or `NotContains`, never `Includes`, as in `xmlAssertElementContains()` and `responseAssertHeaderNotContains()`
- **Subject first**: the thing being asserted about precedes what is asserted of it, as in `responseAssertHeaderExists()` rather than `responseAssertContainsHeader()`. The subject is what the step asserts about, so `I should see the text :text in the row containing :partial_text` is `tableAssertRowContains()`, not `tableAssertTextInRow()`.
- **Qualifiers last**: a qualifier that narrows the subject, opened by a word such as `With`, `By`, `In`, `Within`, `Of` or `Containing`, follows the predicate, as in `mediaAssertExistsWithName()` and `blockAssertNotExistsInRegion()`. That keeps the slot after the subject free for `Not`: `cookieAssertNotExistsWithName()`, not `cookieAssertWithNameNotExists()`.
- **`Has` names something the subject holds**, as in `userAssertHasRoles()` and `elementAssertHasKeyboardFocus()`. It never stands in for another predicate: a value compared against reads `Equals` or `Contains` (`stateAssertValueEquals()`, not `stateAssertHasValue()`), and entries that must be absent read `NotExist` (`watchdogAssertErrorsNotExist()`).
- **No copula**: `Assert` already states that the subject is something, so `Is` is dropped: `elementAssertVisible()`, not `elementAssertIsVisible()`.

A check that throws `\RuntimeException` on a bad step argument or a missing precondition isn't an assertion, so it isn't named `Assert`. It takes the verb for what it does instead: `stringParseInteger()` turns a step argument into an integer, and `commandRequireRun()` fails when no command has run yet.

`TraitMethodNamingTest` reads every name for this shape:

- `Assert` right after the prefix, with something after it
- No qualifier ahead of `Not` or `Exists`
- No `Includes` or `Present`
- No `Has` before a compared value
- An assertion exception from every `Assert` method that throws one directly

A `Has` standing in for existence looks the same as one naming something held, so review holds that half of the `Has` rule.

### Negation

`Not` is the only negation particle, and it sits immediately after `Assert<Subject>`, directly before the predicate it negates. A negative name is its positive counterpart with `Not` inserted and nothing else changed.

| Instead of | Write |
| --- | --- |
| `userAssertHasNoRoles()` | `userAssertNotHasRoles()` |
| `emailAssertNoMessagesSent()` | `emailAssertMessageNotSent()` |
| `userAssertIsNotBlocked()` | `userAssertNotBlocked()` |
| `elementAssertIsVisuallyHidden()` | `elementAssertNotVisuallyVisible()` |
| `metatagAssertWithAttributesNotExists()` | `metatagAssertNotExistsWithAttributes()` |

The determiner `No`, the copula `Is`, `DoesNot`, `DoNot` and an antonym standing in for a negation are all out. A method follows its step. A step reading `should not` takes `Not`, and a step that names a state of its own asserts that state, so it takes the state's word: `the module :module should be disabled` is `moduleAssertDisabled()` and `the command should fail` is `commandAssertFailure()`. `TraitMethodNamingTest` fails a `should not` step whose method carries no `Not`, and pairs every `should not` step with its `should` twin in the same trait, failing a pair whose method names differ by anything but `Not`.

### Actions

A step that opens a page only navigates, so its method opens with `Visit` and names the page the way the step does: `I visit the :media_type media edit page with the name :name` is `mediaVisitEditPageWithName()`, and `I visit the profile delete page of the user :name` is `userVisitProfileDeletePage()`. A noun the prefix already carries isn't repeated, so a node's page is `contentVisitPageWithTitle()` while a term's is `taxonomyVisitTermPageWithName()`.

A qualifier that the step opens with `with` reads `With` in the name, and a second one repeats it, in the order the step gives them: `I follow the link with the index :index in the email with a subject containing :partial_subject` is `emailFollowLinkWithIndexWithSubjectContaining()`.

`TraitMethodNamingTest` fails an `I visit` step whose method doesn't open with `Visit`, or whose name doesn't carry, ahead of its first qualifier, the `Page` or `Link` its step names.

### Consumer override points

A documented override point is public, so [HELPERS.md](HELPERS.md) lists it and semantic versioning covers it. A project's override relies on the package calling the method at the same point with the same signature. A protected method promises neither, so no docblock invites an override of one.

`src/Backend` publishes no override point, because semantic versioning covers none of its internals. No docblock there invites an override, public or protected. A project adds or replaces a field handler through the `drupal.field_handlers` option or `FieldHandlerCapabilityInterface`, never a subclass of `Core`. It adds a creation alias through the `drupal.creation_aliases` and `drush.creation_aliases` options or `CreationAliasCapabilityInterface`, never a subclass of `Core` or a backend.

`PublicSurfaceTest` fails a docblock that says `Override to` or `Override when`, or a capitalized or lowercase `override this` followed by `method`, `to` or `when`, on a trait's protected method and on any method under `src/Backend`.

A documented override point that supplies a value is `<trait>Get<Noun>()`, booleans included: `modalGetWaitTimeout()`, `commandGetTimeout()`, `accessibilityGetFailOnIncomplete()`, `diagnosticsGetShowUrl()`, `accessibilityGetBlankUrls()`. A method that computes rather than supplies keeps a verb describing what it does, as in `accessibilityFormatUrl()` or `restResolveUrl()`.

A trait reads each of its options inside a public `<trait>Get...()` method and nowhere else, so a project can override any option a hook or a step acts on. `watchdogAfterStep()` asks `watchdogGetFailOnErrors()` and never reads `watchdog.fail_on_errors` itself, and `mappingGetFlattened()` reads `mapping.groups` through `mappingGetGroups()`. The `enabled` option is the exception, because `skipTag()` reads it, as [Deciding whether a trait acts](#deciding-whether-a-trait-acts) describes. `OptionDeclarationsTest` fails an option read anywhere else.

### Helpers carry a verb

Every published helper names what it does with a verb: `messageGetSelector()`, not `messageSelector()`. A yes-or-no question takes `Is` or `Has`, as in `authIsLoggedIn()` and `metatagResponseHasNoindexHeader()`. A verb in the trait prefix counts, as `query` does in `queryEntityIds()`.

`TraitMethodNamingTest` reads the words of every public helper against its `VERBS` list. When a helper uses a verb no helper has used yet, add that verb to the list in the same change. Steps take their verb from the step text and hooks are named for their event, so the check skips both.

### Hooks

A hook is named `<trait><Event>`, for the event it runs on rather than what it does: `timeAfterScenario()`, `watchdogBeforeScenario()`, `contentBeforeNodeCreate()`. 2 methods can't share a name, so a trait registers 1 hook per event. When a trait has 2 jobs on 1 event, its hook calls a protected helper for each, in the order they need to run: `authAfterScenario()` runs `authCleanUsers()` and then `authCleanRoles()`.

Behat runs every hook on an event even when an earlier one fails, and reports each failure. 2 calls inside 1 hook get neither behavior automatically. A hook running 2 teardowns still runs the second when the first throws, then rethrows the first failure. When both throw, it throws 1 `\RuntimeException` that names both and keeps the first as its previous exception, as `authAfterScenario()` does.

`TraitMethodNamingTest` fails a hook named anything but `<trait><Event>`.

### Lookups

A lookup's verb says what a caller can expect when nothing matches.

- **`Find`** returns `NULL` when nothing matches, and its return type is nullable: `tableFindRowByText()`, `blockFindByLabel()`, `cookieFindByName()`.
- **`Get`** returns what it finds, and can return `NULL` when the element isn't there or the value is `NULL`, as `getLoginElement()`, `getResolvedBackendFor()` and `jsonGetValue()` do. The step that needs a value throws. A `Get` throws when a dependency it relies on is missing, such as a context service Behat hasn't initialized, as `authGetUserRegistry()` does. A `Get` also throws when a step can't continue without the target the caller named, as `tableGetRowByText()` does. A consumer override point is a `Get`, because it always supplies a value.
- **`Load`** loads a set and returns an empty array when nothing matches, as `userLoadMultiple()` does, or loads a document into the trait's own state, as `xmlLoadDocument()` does. A lookup for 1 item is a `Find` or a `Get`, never a `Load`.

A trait that needs both contracts for 1 lookup declares the pair, and the `Get` calls the `Find`: `tableGetRowByText()` throws where `tableFindRowByText()` returns `NULL`. `Resolve` isn't a lookup verb. It derives a value from its input, as `restResolveUrl()` turns a relative URL into an absolute one. `Read` isn't one either: it reads a file's contents, as `fixtureDirectoryReadFile()` does, and names nothing else.

When a stored `NULL` and a miss look the same, a yes-or-no question separates them: `stateFindValue()` returns `NULL` for both, and `stateExists()` answers which it was. A helper that removes what it returns names the removal instead of a lookup verb, so `watchdogClearErrors()` deletes the errors it hands back and a later call returns only new ones.

An entity comes back as a stub, never as a Drupal object. A `Get` or a `Find` for 1 entity returns an `EntityStubInterface` carrying its ID under the entity type's ID key. Every `<trait>LoadMultiple()` returns such a stub per entity, keyed by entity ID. `queryEntityStubs()` builds the set from the IDs `queryEntityIds()` returns, so call `queryEntityIds()` when you only need the IDs. `webformLoadMultiple()` takes a partial title instead of conditions. A helper that acts on an entity takes its stub, and `queryGetEntityId()` reads the ID from it. `queryEntityIds()` resolves `EntityLookupCapabilityInterface` and never calls `\Drupal::entityQuery()`, so it runs on any backend providing that capability. A condition is a value, matched with `=`, or an `[operator, value]` pair whose operator is `=`, `>`, `IN`, `CONTAINS` or `LIKE`: `userExistsByMail()` matches with `LIKE` and `webformLoadMultiple()` with `CONTAINS`.

When several entities share the title, label, name or description a lookup matches on, a lookup for 1 entity returns the newest. Nothing picks with `reset()`, `current()`, `end()` or a sort of its own:

- A content entity goes through `queryFindNewestEntityId()`. Its serial ID only grows when an entity is created, so the highest ID is the newest even after an older entity is saved again.
- A config entity, such as a block or a menu, goes through `entityLifecycleFindNewest()`. It prefers the entity the scenario created last, read from the cleanup registry. Otherwise it takes the last machine name in natural order, because a colliding machine name gains a growing suffix.
- A `... does not exist` step deletes every match, and a step that only checks whether an entity exists checks every match. A step that reads or changes 1 entity resolves the newest. `the block :label in the region :region should exist` counts as a step that reads 1 entity, because it reads the newest block's region.

`TraitMethodNamingTest` reads each declared return type: a `Find` must allow `NULL`, and a `Load` must return `array` or `void`. The native type can't say what an array holds, so each `LoadMultiple()` has a kernel test under `tests/phpunit/src/Kernel/Steps/Drupal/` that pins its stubs and keys instead.

### The verb comes first

A method that creates, deletes or changes an entity names the verb before the entity. In a trait the verb follows the prefix: `entityLifecycleCreateNode()`, `authCreateUser()` and `menuCreateLinkMultiple()`, never `entityLifecycleNodeCreate()`. A capability interface carries no prefix, so the verb opens the name: `createNode()`, `deleteTerm()`, `placeBlock()` and `addUserRole()`. A backend of your own implements those names as they stand.

An entity-create hook is named for its event, so `BeforeNodeCreate` and `contentBeforeNodeCreate()` keep the event's word order.

`TraitMethodNamingTest` holds `Create`, `Delete` and `Load` directly after a trait's prefix. It skips hooks and the `Visit` methods, whose object is a page, as in `contentVisitDeletePageWithTitle()`. `CapabilityMethodNamingTest` fails a capability method that carries `Create` anywhere but at the start, and a `create<Noun>()` with no `delete<Noun>()` on the same interface.

### Several entities at once end in `Multiple`

A method that creates, deletes or loads several entities at once ends in `Multiple`, the way Drupal's own `loadMultiple()` does: `contentCreateMultiple()` for `the following :content_type content exists:`, `taxonomyDeleteMultiple()` for `the following :vocabulary terms do not exist:`, and `userLoadMultiple()` for a set. A `With` qualifier still comes last, so the vertical-table step is `contentCreateMultipleWithFields()`.

The method for 1 entity is the same name without the suffix, so nothing carries `Single`: `mediaCreate()` saves 1 media item, and `mediaCreateMultiple()` saves the rows of a table. The noun stays singular, so it's `userCreateRoleMultiple()`, not `userCreateRoles()`.

`TraitMethodNamingTest` fails a `Create`, `Delete` or `Load` method that carries `Single`, a create or delete step over a `the following` table without `Multiple`, and a `Load` returning an array without it. The test can't recognize a plural noun, so review holds the singular-noun rule.

### Spelling

`Normalize`, not `Normalise`, in method names and in prose.

`Login` and `Logout`, not `LogIn` and `LogOut`, in method, interface and configuration key names alike: `authLogin()`, `FastLogoutInterface`, `login_url`. Step text and prose keep the verb, so the steps read `Given I am logged in as the user :name` and `When I log out`. `TraitMethodNamingTest` checks the trait methods, and review holds interfaces and configuration keys to the same spelling.

## Class naming conventions

A class name states the role the class plays, so a reader can tell a lookup table, a service that acts and a value apart without opening the file. 3 shapes cover the classes under `src/Extension` that name their own role:

- **`<Noun>Registry`** holds things and looks them up. `BackendRegistry` registers backends and resolves one by capability; `UserRegistry` stores the users a scenario created and tracks the current one.
- **An agent noun** performs an action. `Authenticator` logs a user in and out, `BasicAuthenticator` applies HTTP Basic credentials to a session, and `TagOverrideResolver` settles the value an option takes under a scenario's tags. A factory is named the same way, as `HttpClientFactory` is.
- **A plain noun** names a value. `Option` declares 1 option, `Prerequisite` 1 prerequisite, and `HttpIdentity` carries the identity a detached browser sends. `Tag`, `GroupName` and `SiteUrl` hold no state: each names the value its static methods read or derive.

Every other class takes the name of the framework type it extends or implements. The contexts end in `Context` and the hook scopes in `Scope`, while `BehatStepsExtension`, `BackendPass`, `ClassGenerator` and `DocumentElement` follow Behat, Symfony and Mink. An interface ends in `Interface` and a trait in `Trait`.

A class the container builds is a registry or an agent noun, because a value is never a service. `ClassNamingTest` fails a class that a `*.class` parameter in `services.yml` names when its name doesn't end in a suffix from `ROLE_SUFFIXES`. When a service is named for a new role, add that suffix there in the same change.

`Manager` isn't a role, so it names nothing. Don't use it, `Handler`, `Helper` or `Service` as a class suffix under `src/Extension`: each would describe every class there equally well.

A namespace follows the same rule. It's named for the role its classes share, as `Registry` and `Listener` are, or for the concern they serve, as `Auth` and `Config` are, so the registries live in `Extension\Registry` and the authenticators in `Extension\Auth`. `ClassNamingTest` fails a class or a namespace under `src/Extension` whose name ends in `Manager`, `Handler`, `Helper` or `Service`.

An accessor is named for what it returns, after its trait prefix where one applies: `getBackendRegistry()`, `authGetUserRegistry()`. A name and its return type must agree, so rename a class's accessors when you rename the class.

### Every type sits in a sub-namespace

A type goes in the sub-namespace of its role or concern, never at the root of `src/Extension`, even when several sub-namespaces build on it:

- **The contracts the context initializer injects through sit with the initializer.** `BackendAwareInterface`, `ParametersAwareInterface`, `SavedValueAwareInterface` and `UserAwareInterface` are all in `Extension\Context` beside `Initializer\BackendAwareInitializer`, which checks for them. `BackendAwareInterface` extends `ParametersAwareInterface`. The classes implementing them are the 3 contexts at the package root.
- **A trait sits with the concern it serves, not with the contract its methods fill.** `ParametersTrait` reads the extension's configuration, so it's in `Extension\Config`. The authenticator composes it from there as a context does. That placement keeps every container service clear of `Extension\Context`. `MinkAwareTrait` gives a container service the Mink session a context has, so it's in `Extension\Browser`.
- **`Tag` is the only type at the root.** The step traits, the contexts and the listeners all read tags through it, so no sub-namespace owns it.

`ClassNamingTest` fails any other type directly under `src/Extension`. Adding a type there means adding it to `ROOT_TYPES`, with the reason no sub-namespace owns it. The package root holds the 3 contexts and nothing else, and `ClassNamingTest` holds that too.

### A capability wrapper is not a class

Don't write a class whose only job is to forward to a capability interface. The capability interface already is the abstraction, and a trait reaches it through `backendFor(SomeCapabilityInterface::class)` on `WebRawContext`. A wrapper adds only a second name for the same contract and a second place to keep in step.

A class earns its place when it holds state across calls, composes more than 1 collaborator or decides something the capability can't.

## Final classes

A concrete class under `src/` is `final` unless a project is meant to extend it. Sealing a class that has shipped breaks every project extending it, and opening one breaks nothing. So a new class starts `final`, and opens after a project has a reason to extend it.

These are the extension points. Each one stays open, along with every class that extends or implements it:

- **The contexts**: `WebRawContext`, `WebContext` and `DrupalContext`, 1 of which a project's own context extends.
- **The backends**: a project backend may extend `DrupalBackend`, `DrushBackend` or `BlackboxBackend` rather than implement `BackendInterface` from scratch.
- **`Core`**: a version core extends it to change what its Drupal major changed. The class the `drupal.core` option names can extend the Core for the site's major.
- **`Drush\Commands`**: the commands for a later Drush major, such as `Drush15\Commands`, extend it to change what that major changed. The class the `drush.commands` option names can extend the commands for the detected major.
- **The field handlers**: a handler for another field type extends a shipped one, the way `OgStandardReferenceHandler` extends `EntityReferenceHandler`.
- **The browser adapters**: an adapter for a browser driver derived from a shipped one extends that driver's adapter.
- **`HttpClientFactory`**: a package replaces the `behat_steps.http_client_factory` service with a subclass, as [docs/content/extending/extension.md](docs/content/extending/extension.md#the-http-client-factory-and-browser-adapters) describes.

`DocumentElement` stays open as well. It's installed in place of Mink's own `DocumentElement`, which other code extends. A class that another class under `src/` extends, such as `ParseException`, is open because PHP requires it.

An open class promises a project nothing about its protected members. A subclass of a backend, `Core` or a field handler relies on methods a minor release can rename or stop calling, as [Consumer override points](#consumer-override-points) says. A project's own field handler implements `FieldHandlerInterface` and is registered through the `drupal.field_handlers` option or `FieldHandlerCapabilityInterface`. Its own creation alias implements `PreCreateAliasInterface` or `PostCreateAliasInterface` and is registered through the `creation_aliases` options or `CreationAliasCapabilityInterface`.

Every other class is replaced rather than extended. A suite that swaps in its own registry or authenticator through a `*.class` container parameter implements that class's interface, and option resolution is replaced through `TraitOptionResolverFactoryInterface`. A final class keeps its members `protected`, like every other class here, and `rector.php` skips the Rector rules that would make them private.

`tests/phpunit/src/ExtensionPointTest.php` fails a class that's neither final nor an extension point, and an extension point that's final. To open a class, add it, or the type it extends, to `EXTENSION_POINTS` there, with the reason a project extends it.

## Backend, browser driver and HTTP client

3 things sit close together in this codebase, and each has 1 name. Use it in identifiers, docblocks and prose alike.

| Term | What it is | Where it shows up |
| --- | --- | --- |
| **Backend** | What a step resolves a capability from: Drupal in-process, Drush or Blackbox | `src/Backend`, `BackendInterface`, the `backends` list and the `@backend:` tag, `backendFor()` and `getBackend()` on `WebRawContext`, `BackendRegistry` |
| **Browser driver** | Mink's driver behind the session: BrowserKit, Selenium2 or Chrome | `browserDriverFor()` and `browserDriverHas()` on `WebRawContext`, the adapters and capabilities under `src/Extension/Browser` |
| **HTTP client** | What a step sends its own request through: the REST session, or the page client, the detached client or the bare client | `httpRestSession()`, `httpPageClient()`, `httpDetachedClient()` and `httpBareClient()` on `WebRawContext`, `HttpClientFactory` |

Mink owns the word "driver" across the Behat ecosystem, so no name this package owns uses it for anything else. `Backend` in an identifier of ours means a backend, and `Driver` or `BrowserDriver` means Mink's. In prose, Mink's is a "browser driver", never a "Mink driver" or "the session's driver", and that holds inside `src/Extension/Browser` too. An HTTP client is neither. The page, detached and bare clients are each a BrowserKit `AbstractBrowser`, so a docblock may call such an object a browser.

Each side has a counterpart on the other, and the names keep the 2 apart:

| Backend | Browser driver |
| --- | --- |
| `DrevOps\BehatSteps\Backend\BackendInterface` | `Behat\Mink\Driver\DriverInterface` |
| `DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException`, thrown by `backendFor()` | `Behat\Mink\Exception\UnsupportedDriverActionException`, thrown by `browserDriverFor()` |
| `$this->getBackend($name)`, a backend by the name its suite gave it | `$this->getSession()->getDriver()`, the browser driver |

A file that needs both of a pair imports each under its own name, with no alias.

## The helper API

The package is 2 products in 1: the steps, and the helpers the steps are built on. A project that outgrows the shipped steps stops reaching the helpers through Gherkin and starts calling them from PHP. That makes the helpers public API in the same sense the step text is. [docs/content/guides/scenario-styles.md](docs/content/guides/scenario-styles.md) explains why.

**Visibility is the marker.** A `public` method is a helper; a `protected` one is an implementation detail that promises nothing and may change in any release. Apart from `@internal`, nothing else tells the 2 apart, so declare a helper worth calling from a project's own step definitions `public`, and keep one that only serves the machinery `protected`.

A member is published in [HELPERS.md](HELPERS.md) when all of the following hold. Everything published is covered by semantic versioning.

- It is declared by a trait under `src/Steps` or `src/Steps/Helper`, or by a class in `docs.php`'s `HELPER_CLASSES`. A helper is published once, under the trait whose file declares it, never under a trait that composes that one.
- It is `public`. A `private` member can't be reached from a project's context that extends a shipped one, and has no place in a trait.
- A trait member begins with its trait's name, which is the collision rule every trait member follows anyway. A member of a `HELPER_CLASSES` class, such as `WebRawContext::backendFor()`, carries no prefix.
- It carries no `#[Given]`, `#[When]`, `#[Then]`, `#[Transform]` or hook attribute. Those are registered with Behat and belong to the vocabulary.
- Its docblock carries no `@internal`.

3 obligations follow from publishing a member:

- **It needs a summary.** `ahoy lint-docs` fails on a published helper with no docblock description, because the reference would carry a blank entry. `PublicSurfaceTest` fails on the same missing description in the unit suite. A `{@inheritdoc}` docblock is resolved to the interface or parent that declares the method, so implementing an interface is enough.
- **It is named as carefully as a step.** The [method naming conventions](#method-naming-conventions) apply to a helper exactly as they do to a step method.
- **It shows up in review.** [HELPERS.md](HELPERS.md) is committed and gated by `--fail-on-change`, so promoting a method to `public` lands in the diff with its signature and summary. Review of that diff keeps the surface deliberate, because a published method can't be narrowed before the next major.

To withdraw a member that exists only to serve the machinery, tag it `@internal` and name who calls it:

```php
/**
 * Sets the backend registry.
 *
 * @internal
 *   Injection point called by the context initializer.
 */
```

### The same job has the same visibility

What a project can call shouldn't depend on which trait a helper happens to sit in. So a job published in 1 trait is published in every trait that does it. `xmlGetFirstNode()` is public because `jsonGetValue()` is: both are the lookup a trait's element or path assertions run, and both throw when nothing matches. `xmlGetContent()` and `jsonGetContent()` return the content the steps read, a fixture step's content included, so they're public, like the `xmlParse()` and `jsonDecodeLoose()` that take that content.

A helper that only resembles a published one is decided on its own. `metatagResolveUrl()` resolves a URL against the origin of a base URL, the Mink base URL unless the caller passes another. `restResolveUrl()` resolves against the whole base URL. `metatagFetchUrl()` serves only the hreflang return-link check, and `httpDetachedClient()` already fetches a page in general. So both metatag helpers stay protected.

A class follows the same rule among its own members. `Authenticator` is final and replaced through its interfaces, so its 3 page-element getters are all protected.

### Thin step bodies

A step body is a thin wrapper over named helpers, so every behavior a scenario can reach is also reachable from a project's own step definitions. A step parses its arguments, calls helpers and guards on what they return. Everything else belongs in a helper.

[tests/phpunit/src/StepBodyTest.php](tests/phpunit/src/StepBodyTest.php) reads every step under `src/Steps` and holds it to that shape:

- **No step calls another step of its trait.** When 2 steps share logic, the logic moves into a helper both call, typed to what each caller has. Nothing builds a `TableNode` or passes `'1'` only to fit another step's signature. `blockCreateInstance()` hands the block it created to `blockApplyConfiguration()`, and doesn't make `blockConfigure()` look it up again by label.
- **No `switch`, `match`, `try`, closure or arrow function.** Each one is logic of its own.
- **A loop only dispatches.** Its body holds guards and then at most 1 call, as in `foreach ($table->getHash() as $values) { $this->taxonomyCreate($vocabulary, $values); }`.
- **At most 4 statements, guards aside.** A guard is an `if` with no `else` whose body only throws. A step that needs a fifth statement is usually doing a helper's job.

## Member ordering within a trait

Traits lay their members out in this order:

1. Trait composition (`use`), then constants, then properties.
2. Hooks (`#[BeforeScenario]`, `#[AfterStep]` and the like).
3. `Given` steps, then `When` steps, then `Then` steps.
4. Helpers, public and protected together. Visibility marks what is published, not where a member sits, so a helper stays next to the ones it reads with.

Within each group, keep the members in whatever order reads best: the rule settles only the groups. `tests/phpunit/src/MemberOrderTest.php` enforces it.

Reordering an existing trait into this layout leaves [STEPS.md](STEPS.md) untouched. `docs.php` already groups steps by `Given`, `When` and `Then` and keeps source order inside each group.

## Unsettled style questions

These 5 style questions have no dominant form in this codebase. Every accepted form is correct and behavior-identical where it appears. Converging any of them would churn many sites for no functional gain. Match the surrounding file, and don't convert existing code from one form to the other as a drive-by change.

- **Nullable-object absence**: `if (!$element)` and `=== NULL` are both accepted. `is_null()` isn't, and no code uses it.
- **Array emptiness**: `empty($array)` and `$array === []` are both accepted.
- **Docblock tag order and `@code` indentation**: `@param` before `@code` and the reverse both appear, as do flush and indented example bodies. `docs.php` renders `@code` bodies into [STEPS.md](STEPS.md), so changing indentation reflows the generated documentation.
- **Test method names**: `test<Scenario>`, as in `testAnUnsetParameterIsNull()`, `test<Method><Scenario>`, as in `testApplyAfterCreateIgnoresNonArrayValues()`, and `test<Method>`, as in `testNormalize()`, are all accepted. Name a new test like the existing tests of the same method, or like the rest of its class when there are none.
- **Data provider form**: a generator declared as `\Iterator` and a plain array declared as `array` are both accepted. `iterable` isn't, so the return type always tells the 2 apart.

## Settled style questions

Each of these has 1 answer. Write new code this way, and where a tool holds the form, its name is given.

- **Coding standard**: code follows the Drupal coding standards. A local variable or a method argument is `snake_case`, and a method name or a class property is `camelCase`.
- **Line breaks**: `"\n"` is for reading and `PHP_EOL` for writing. Code that splits, matches, trims or replaces line breaks in text it received - a docblock, a file, command output, page text or a PyString - uses `"\n"`. Splitting on `"\n"` handles both `\n` and `\r\n` text, while `PHP_EOL` on Windows misses every `\n`-only line. Console output, exception messages, assertion messages, generated documentation and reports end their lines with `PHP_EOL`, and a string built with `PHP_EOL` is split with `PHP_EOL` too. A line break spliced into a nowdoc or heredoc template, or into text built only to be searched or parsed in place, stays `"\n"` so the result never mixes line endings.
- **Paths**: a path is built with `/`, which PHP accepts on every platform: `$directory . '/' . $file`, `__DIR__ . '/fixtures'`. `DIRECTORY_SEPARATOR` only compares against, splits or trims a path the platform returned - from `realpath()`, `getcwd()`, `getFileName()` or a directory iterator - because on Windows that path holds backslashes.
- **Closures**: a closure or arrow function that never touches `$this` is `static`. `SlevomatCodingStandard.Functions.StaticClosure` fails the rest in `ahoy lint`, and `ahoy lint-fix` adds the keyword. The sniff misses a closure that calls an instance method through `self::` or `static::`, which still needs `$this`. Check those by hand.
- **Empty bodies**: an empty class, interface, trait, enum, function or closure body is `{}` on its declaration line, a promoted constructor's included: `) {}`. `tests/phpunit/src/EmptyBodyTest.php` enforces it.
- **Control structures**: an `if`, `foreach`, `for`, `while`, `do`, `switch` or `try` statement has a blank line above it and below it, except where it's the first or last statement in its block or its `case`. The coding standard allows no blank line after an inline comment. So a comment between 2 statements, a `@codeCoverageIgnoreEnd` marker included, sits against the statement below it, and the blank line goes above the comment. `tests/phpunit/src/ControlStructureSpacingTest.php` enforces the blank lines and `ahoy lint` the comment placement.
- **Constant types**: every constant under `src/` declares its native type, in a class, an interface or a trait alike: `public const string CONFIG_KEY = 'behat_steps';`. A subclass that redeclares one declares the same type, or PHP refuses to load it. `tests/phpunit/src/TypedConstantTest.php` enforces it.
- **Delimiters**: never invent a delimiter, a placeholder or a marker format, an internal one included. Reuse one the code already has, or agree on a new one with a maintainer first and name it in the pull request description. A constant holds the format, as `SavedValueTrait::SAVED_VALUE_PLACEHOLDER` does, and nothing else under `src` repeats it.
- **Booleans**: a boolean local or parameter named by a single word reads as a question with `is_`: `$is_found`, `$is_exact`, `$is_strict`. `has_` names something held, as in `$has_title`, and `should_` an expectation, as in `$should_match`. A test's expected value stays `$expected` whatever its type.
- **Local names**: a caught exception is `$exception`. A directory path is `$directory`, and a qualified one keeps the short suffix `_dir`, as in `$features_dir`, matching the `report_dir` and `temp_dir` options. The stub a create call returns is `$created`, and a value saved to be restored is `$original` or `$original_<what>`. A `\ReflectionProperty` is `$property` or `$<name>_property`, never `_prop`. A test's expected exception message is `$expected_message`.
- **Dynamic calls**: a method name held in a variable is braced, as in `$this->{$method}()`.
- **Declaring methods**: a reader class names the method it reads with `methodFor()` and a `METHOD_SUFFIX` constant, so `ConfigSchemaReader::methodFor()` gives `<prefix>ConfigSchema()` and `PrerequisiteReader::methodFor()` gives `<prefix>Prerequisites()`.
- **No `Helper` method**: a method is named for what it does, as `fieldFillDatetimeInput()` fills 1 input, so `Helper` names nothing on a method, as it names nothing on a class.
- **Calls into a trait**: an instance method is called through `$this->`. A static method a trait declares is called through `static::`, because `self::` binds at compile time to the class the trait was flattened into. A shipped context composes the trait and a project subclasses that context, so `self::` would reach past the project's override. `DateTrait::dateGetNow()` is the documented example.
- **Data providers**: a provider is named `dataProvider` followed by its test's name without the `test` prefix, and it's declared after that test. So each provider serves exactly 1 test, and renaming a test renames its provider. `tests/phpunit/src/DataProviderConventionTest.php` enforces both, along with the return types in [Unsettled style questions](#unsettled-style-questions).

## Test suite conventions

The PHPUnit suite under `tests/phpunit/src/` holds each of these in 1 form. [tests/phpunit/src/TestConventionTest.php](tests/phpunit/src/TestConventionTest.php) enforces all 8.

- **Base class**: a unit test extends `UnitTestCase`, directly or through a base that does, and a kernel test extends Drupal's `KernelTestBase`. `UnitTestCase` gives each test a workspace that `tearDown()` removes, along with the hook scope builders and the helpers this list names, so call `parent::setUp()` and `parent::tearDown()` when you override them.
- **Placement**: a test with no counterpart in `src/` sits at the root of `tests/phpunit/src/`, as [Unit and kernel tests](#unit-and-kernel-tests) describes. A test that declares `#[CoversNothing]` has no counterpart, so it never sits under `Unit/` or `Kernel/`: `BehatDistConfigTest` reads `behat.dist.php`, and the convention tests read the whole source tree.
- **Fixtures**: a unit test writes a fixture through `writeFixture()`, which creates the parent directories inside that workspace, and reads the workspace path from `static::$tmp`. Nothing calls `file_put_contents()`, `touch()` or `copy()` itself, so no fixture outlives its test or lands in the repository. An empty directory is the one thing `writeFixture()` can't make, and `mkdir()` stays for it.
- **Reflection**: a class held in a variable, whether a name a test discovered or an object, is reflected through `static::reflect()`, which narrows a string to a class string. A `::class` constant goes to `new \ReflectionClass()`, which keeps the class type PHPStan reads.
- **Static members**: a test reaches a static member through `static::`, as a trait does, so a subclass that redeclares it is honored. `self::` stays where late static binding has nothing to resolve:
  - In a constant expression such as a property default or a constant value, where PHP rejects `static::`.
  - On a final class, a final member or a private member, where Rector's `ConvertStaticToSelfRector` requires it.
  - In an anonymous class, which nothing can extend.

  `self::fail()` is the common case, because PHPUnit declares its assertions final.
- **Helper names**: a test helper names what it does with a verb, like a published helper: `createUserStub()`, `collectRegisteredSteps()`, `readSignificantTokens()`. A yes-or-no question opens with `is` or `has`, as in `hasCallToAny()`. `TestConventionTest::HELPER_VERBS` lists the verbs in use, so add a helper's new verb there in the same change.
- **Test doubles**: a double reaches into the code under test through 2 prefixes that production code never declares. A test-only method can't override a production one by accident. `call<Method>()` runs a protected method and is named after it without its trait prefix, as `callSlug()` runs `stringSlug()`. `test<Accessor>()` reads or writes protected state, as `testGetExitCode()` and `testSetRoles()` do. Every other public method on a double overrides or implements a production method and keeps its name, as `httpDetachedClient()` does.
- **Test double names**: a context composing the trait under test is named `<Trait>TestImplementation`, with any qualifier for a variant before the suffix, as in `AccessibilityTraitRetryTestImplementation`. Any other double is `<Qualifier><Role>`, the qualifier saying what sets it apart: `RecordingDrushBackend`, `ParserExposingDrushBackend`, `InjectedPermissionsCore`. `Test` and `Testable` don't say what sets a double apart, so neither qualifies a name.

## Behat harness conventions

The Behat harness in `tests/behat/bootstrap/`, made of `FeatureContext`, `FeatureContextTrait` and `BehatCliTrait`, holds these conventions from `src/`:

- **Tags**: a tag is read through `Tag::has()` or `Tag::values()`, passing the scope and a constant that names the tag, and no hook attribute filters on a tag. A feature hook has no scenario, so it passes the feature.
- **Numbers**: a numeric step argument is parsed with `stringParseInteger()`, so `sleep for five seconds` fails instead of sleeping for 0 seconds.
- **Hooks**: a hook is named `<prefix><Event>` and declared before the steps. `FeatureContextTrait`, `FeatureContext` and the context `BehatCliTrait` generates share the `test` prefix, and `BehatCliTrait` itself uses `behatCli`. A prefix holds 1 hook per event, so a second job on an event runs from a helper that hook calls, as `testBeforeScenario()` runs `testStopSessions()` and then `testShortenBigPipeWait()`.
- **Constants**: every constant declares a native type.

A tag the harness reads to configure a scenario starts with `test-`, as `@test-bigpipe-timeout` does, so it can't be mistaken for a library tag registered in `tag_registry()` in [docs.php](docs.php). A scenario that runs on 1 Drupal fixture only is tagged `@test-drupal:<major>`: [behat.php](behat.php) reads `DRUPAL_VERSION` and filters out the tag of every other fixture under `tests/behat/fixtures_drupal/`, the same way it filters out `@test-skipped`.

The harness steps keep their own wording, placeholders, patterns and signatures. They don't follow [Steps format](#steps-format) or [Step arguments](#step-arguments). They aren't published, and renaming one means editing every `.feature` line that uses it: every `@test-trait` scenario runs `some behat configuration` and `scenario steps:` or `scenario steps tagged with "...":`. `BehatCliContext.php` holds none of these conventions, because it's kept in step with an upstream copy.

`TraitMethodNamingTest`, `MemberOrderTest`, `PublicSurfaceTest` and `TagReadTest` read only `src/`, since each of them also holds a vocabulary rule the harness doesn't follow. Review holds the harness to the list in this section.

## Layers

The package ships 3 layers, and the dependency only runs one way: `Steps` on `Extension` on `Backend`. The 3 contexts at the package root, `WebRawContext`, `WebContext` and `DrupalContext`, sit above all 3 layers and are the only classes that reach every layer. So a project extends 1 of them and gets the whole stack.

- **`src/Backend`** is the part that talks to the site: it bootstraps a Drupal site in-process or shells out to Drush, creates entities and expands field values into their storage shape. It references neither Behat nor Mink, so it works outside a Behat run. Its root holds what any backend may provide: `BackendInterface`, `BlackboxBackend`, `EntityStub`, the creation alias contracts, the exceptions, the random generator, the experimental registry and the capabilities any backend may implement. `Backend\Drupal` holds the Drupal and Drush backends, `Core` with its field handlers and Drupal creation aliases, the Drush commands for each Drush major, and the capabilities only a Drupal backend provides: `Batch`, `Block`, `Config`, `ConfigEntity`, `Core`, `Draggableviews`, `Drush`, `EntityDefinition`, `FieldHandler`, `File`, `Log`, `MenuLink`, `Module`, `Node`, `PathAlias`, `Queue`, `QueueItem`, `Redirect`, `SearchApi`, `SearchIndex`, `State`, `Term`, `UserActivity` and `Workflow`.
- **`src/Extension`** is the Behat extension, in these directories:
  - `ServiceContainer/`: `BehatStepsExtension`, which reads the `behat_steps` configuration and builds the container, and `BackendProviderInterface`, which each backend provider implements to contribute to it. `ServiceContainer/Driver/` holds the `browserkit_http` browser driver factory.
  - `Registry/`: the backend, user, scenario tag and saved value registries.
  - `Call/`: the call filter that replaces `{{ name }}` tokens with saved values once every `#[Transform]` has run, the attribute that marks a step it leaves alone, and the validator that holds the rules for saved values in file paths, form fields and lists. The filter applies those rules to the steps of Mink's `MinkContext`, and a step of ours applies them itself through `SavedValueTrait`. Mark a step that runs its argument as code, and escape each value in the step. It also holds the result filter that cleans the message of each failure raised through this package.
  - `Auth/`: the authenticator and the basic authenticator.
  - `Context/`: the contracts the context initializer injects through, the initializer itself and the hook attribute reader.
  - `Config/`: option resolution and `ParametersTrait`, which reads the extension parameters.
  - `Browser/`: the browser capabilities with their adapters and resolver, the `DocumentElement` installed in place of Mink's own, `MinkAwareTrait`, and `AllowedHostsTrait`, which holds a visit to the hosts the `allowed_hosts` option names. `Browser/Driver/` holds the Chrome browser driver that limits the step headers to the hosts the `credential_hosts` option names. It also holds the Selenium2 browser driver that types a saved value as text, and `TextInputDriverInterface`, which a browser driver implements to promise the same.
  - `Http/`: the factory behind the detached and bare HTTP clients and the default REST session, the browser that keeps the `base_url` credentials out of its URLs, the one that also limits the credentials and step headers to the hosts the `credential_hosts` option names, and the cookie jar that decides which hosts a cookie goes to. It also holds 2 decorators of the HTTP client. `LimitedHttpClient` limits the size and the time of a response. `SessionHttpClient` can leave the headers and credentials of a declared `rest` session out of a request.
  - `Output/`: the sanitizer for text that quotes the site under test, and the exception stringer that applies it to the whole text Behat prints for a failure raised through this package. Behat uses the first stringer that supports an exception, so a project's own stringer that runs earlier sanitizes its own text. The message of a failure is always cleaned, so call the sanitizer only where a step prints, writes to the output itself or stores a message for a report.
  - `Prerequisite/`: the prerequisite declarations and their reader.
  - `Hook/`, `Listener/`, `Selector/` and `Generator/`: the entity and user creation hooks, the per-scenario backend selection and skip-tag check, the `region` Mink selector and the starter-class generator.
  - `Drupal/`: what the extension needs for a Drupal site. `ServiceContainer/DrupalBackendProvider` adds the `drupal` and `drush` settings, the Drupal login text and selector defaults and the 2 backends' service definitions. `Hook/` holds the node, term and language creation hooks. `FileFieldTypes` names the field types that take the path of a file.
- **`src/Steps`** is the step vocabulary: the traits a context mixes in. Placement follows the subject. `Web/` holds the steps that mean something on any site. `Drupal/` holds the ones that only mean something on a Drupal site, whether they reach a backend or only drive the page. The directory a trait sits in names the context [STEPS.md](STEPS.md) groups it under. A project testing a site that isn't Drupal therefore extends `WebContext` and gets no step it can't use. `Helper/` holds the step-free traits a step trait and a context both compose, split the same way:
  - `Web/`: browser dialogs, fixture directories, heading lookup, JavaScript error collection, JSON path lookup, last-step tracking, waiting for the page to change, returns to a site the scenario left, page path and visible element reads, page status and redirect reads, the request header bag, REST response reads, `robots.txt` rules, saved values, sitemap reads, string shaping, table transposition and token replacement.
  - `Drupal/`: the entity lifecycle, authentication, static caches, fixture files and entity lookups.

  The helper traits register no Gherkin, so composing one twice shares its state and registers no step twice. Every member carries its trait's prefix, so no name collides after flattening. `Exception/AssertionException` is what a trait without a Mink session throws.

The contexts are 1 chain. `WebRawContext` carries the plumbing, composes 4 of the web helper traits (`LastStepTrait`, `RequestHeadersTrait`, `SavedValueTrait` and `StringTrait`) and registers no steps; `WebContext` extends it and composes every trait under `Steps/Web`; `DrupalContext` extends that and composes every trait under `Steps/Drupal`. `ContextCompositionTest` holds that directory-to-context coverage in both directions. It also holds the chain to 1 composition of each trait, because a subclass re-composing a parent's trait registers its steps twice. `ClassNamingTest` holds the package root to the 3 contexts.

A trait names the host it needs with `@phpstan-require-extends`, and composes the helper traits its own body calls. `ContextCompositionTest` walks every step trait and fails one that reaches a helper member it doesn't compose, so a trait composes the plumbing it needs and assumes none of the host.

The host is the base class that provides every method the trait calls without declaring it. It's `Behat\MinkExtension\Context\RawMinkContext` when a Mink session is all the trait touches, and `DrevOps\BehatSteps\WebRawContext` when it reaches a backend or the extension configuration. A trait that calls nothing outside itself names no host. A context that composes `AuthTrait` declares `UserAwareInterface`, so the initializer injects the user registry and the authenticator.

`src/Steps/Helper` stays a library and never a catch-all: teardown lives with the concern that creates what it removes. A trait that creates entities composes `EntityLifecycleTrait` and so brings the `AfterScenario` pass that removes them; a context composing no such trait runs no entity teardown at all. Trait flattening is idempotent, so the 14 traits that compose it still yield 1 registry, 1 hook and 1 deletion pass in reverse creation order.

A trait's directory is its classification, so nothing has to be declared twice: traits in `src/Steps/Web` and `src/Steps/Drupal` register Gherkin, and traits in `src/Steps/Helper` register none. [scripts/lint-traits.php](scripts/lint-traits.php) fails a step trait composing another step trait, and a helper trait carrying a step or transform attribute. A helper may carry a hook: the trait that owns a teardown carries the hook that runs it. Shared logic goes in a helper trait under `src/Steps/Helper` named for its concern, composed by whoever needs it.

**The neutral root is written for any backend and shaped by the Drupal one.** The roots of `src/Backend` and `src/Extension` reference no Drupal code apart from the composition root, `ServiceContainer/BehatStepsExtension`, as [scripts/lint-layers.php](scripts/lint-layers.php) holds. They name no CMS in their prose: a contract there speaks of an entity type id, a storage value and the site's mail system, never of a Drupal one. The shapes those contracts carry are the ones the Drupal step vocabulary needs:

- The message array `mailGet()` returns
- The item lists `getEntityValues()` returns
- The link relationships `getEntityUrl()` takes
- The `=`, `>`, `IN`, `CONTAINS` and `LIKE` operators of a lookup
- The bins and tags of the cache
- The `uid` and `langcode` keys a user and a language stub carry

A backend for another system maps its own shapes onto them. A sentence that explains a contract by naming Drupal belongs in `Backend\Drupal` or `Extension\Drupal`, next to the code that is Drupal's.

**The web half falls back to a framework and never depends on one.** A trait under `src/Steps/Web` finds a page element through generic markup first, such as a label, a name or a standard attribute. It may fall back to a framework's markup when the generic lookup finds nothing. It may also take a framework's branch behind a runtime check, as `WaitTrait` waits on `Drupal.ajax` only when `typeof Drupal` says the object exists. A fallback names the framework in a comment and never in step text. Markup a project may need to change is an option whose default is Drupal's, as `add_more_button_selectors` is. `fieldFillMultiValueItems()` and `fieldFillDatetimeInput()` target Drupal's widgets this way, because a multi-value widget and a date widget have no neutral markup to fall back to. `scripts/lint-layers.php` holds the code to it: the web half references no `Drupal` class and calls no function that PHP doesn't define, so a fallback is markup and JavaScript, never PHP.

**The in-process backend keeps the working directory on the Drupal root.** `Core::bootstrap()` changes into the root and stays there, because Drupal resolves `file_public_path` and its other relative settings against the working directory. Otherwise a file the Behat process writes through `public://` lands outside the site. A web-half trait that resolves a relative path against the directory the run started from captures that directory at `@BeforeSuite`, as `AccessibilityTrait` does for its report directory. `DiagnosticsTrait` reads the live directory and returns a path outside it unchanged, so its re-run command stays correct after a bootstrap.

## What a trait needs from the backend

A step is only as portable as the backend behind it, so each trait falls into 1 of 3 bands. Which band a trait is in decides which capability its steps resolve, and therefore which suites can run them.

- **Nothing.** Every trait under `src/Steps/Web` except `MessageTrait`, `RegionTrait`, `MappingTrait` and `BasicAuthTrait` works through Mink, an HTTP client or plain PHP, and any option it reads has a default its steps run with. They run on any backend, against any site, with no Drupal at all. `BatchTrait`, `BigPipeTrait`, `ConfigOverrideTrait` and `MediaLibraryTrait` need nothing from a backend either. They sit under `src/Steps/Drupal` because only a Drupal site renders the batch progress bar, the BigPipe placeholders and the media library, or reads the config override header `ConfigOverrideTrait` sends. That header also goes to every backend of the scenario providing `RequestEnvironmentCapabilityInterface`, without bootstrapping any. The site code a backend runs then reads the header as it does on the browser's requests.
- **Extension configuration, but no backend.** `MessageTrait` and `MappingTrait` read the `message.selectors` and `mapping.groups` options, which default to empty, so a message step or a mapping token fails until a project sets them. `RegionTrait` reads the `regions` map through the `region` selector `BehatStepsExtension` registers, and `BasicAuthTrait` reads the basic authenticator. They need configuration, not a bootstrapped site.
- **Named capabilities.** Every other trait resolves the capabilities it works through, and runs on any backend implementing them. `CacheTrait`, `ConfigTrait`, `StateTrait`, `TimeTrait`, `ModuleTrait`, `DrushTrait`, `QueueTrait`, `WatchdogTrait`, `TestmodeTrait` and the steps that create, change or delete users, roles and content resolve `CacheCapabilityInterface`, `CronCapabilityInterface`, `ConfigCapabilityInterface`, `ConfigEntityCapabilityInterface`, `StateCapabilityInterface`, `ModuleCapabilityInterface`, `DrushCapabilityInterface`, `QueueCapabilityInterface`, `LogCapabilityInterface`, `UserCapabilityInterface`, `RoleCapabilityInterface`, `ContentCapabilityInterface`, `NodeCapabilityInterface` and `TermCapabilityInterface`. Both the Drush backend and the in-process one serve most of these: a user's roles and password, for one, go through `UserCapabilityInterface`, which Drush serves.

  A backend declares a capability only when it serves every method of it. So what only the in-process backend can do sits on a capability of its own, and these steps reach the in-process backend whatever the order lists first:

  - `the following item is in the queue :queue:` goes through `QueueItemCapabilityInterface`.
  - Indexing 1 entity or running a search module's cron hook goes through `SearchApiCapabilityInterface`.
  - Whether a user may view, update or delete an entity, and whether a role has a permission, go through `AccessCapabilityInterface`.
  - The times a user last accessed the site and logged in go through `UserActivityCapabilityInterface`.

  No step saves or deletes a Drupal object itself:

  - A lookup goes through `QueryTrait`, which resolves `EntityLookupCapabilityInterface`. A delete hands the ID it found to the capability that deletes that entity type, so a find-then-delete step calls nothing of Drupal's.
  - An update hands a stub carrying the ID to `updateEntity()`.
  - A read takes a field's values from `getEntityValues()` in their storage shape and a bundle from `getEntityBundle()`, or puts the field into the lookup's conditions.
  - An assertion on stored fields hands the parsed cells to `compareEntityValues()`, which expands them through the field handlers and returns the fields that differ.
  - A step visiting an entity's page asks `getEntityUrl()` for it by link relationship, such as `edit-form`, so the site's own route sets the path.
  - A config entity is created, changed and copied through `ConfigEntityCapabilityInterface`, which saves through the entity storage so the save hooks run.
  - The create pipeline parses a table's cells against the field definitions through `EntityDefinitionCapabilityInterface`. That capability also answers whether a bundle exists and what it's labeled, for `ContentTrait`, `MediaTrait`, `ContentBlockTrait` and `TaxonomyTrait`, and gives `ParagraphsTrait` the ID key of an entity type and a bundle's fields.

  Other traits work through these capabilities:

  - `EmailTrait` collects through `MailCapabilityInterface`.
  - `BlockTrait` places, configures, finds and reads blocks through `BlockCapabilityInterface`, and `ContentBlockTrait` creates them through it.
  - `ContentTrait` sets a path alias through `PathAliasCapabilityInterface` and moves a node through its workflow with `WorkflowCapabilityInterface`.
  - `RedirectTrait` creates, finds and deletes redirects through `RedirectCapabilityInterface`.
  - `MenuTrait` names a link's parent through `MenuLinkCapabilityInterface`.
  - `FileTrait` writes through `FileCapabilityInterface`.
  - `SearchApiTrait` indexes through `SearchIndexCapabilityInterface`.
  - `DraggableviewsTrait` orders through `DraggableviewsCapabilityInterface`, which only the in-process backend provides.

`CoreCapabilityInterface` has no band. It hands out the in-process core through `getCore()`, which stays the Drupal backend's own contract. So no step trait resolves the interface, and [scripts/lint-layers.php](scripts/lint-layers.php) rejects it under `src/Steps/Drupal` and `src/Steps/Helper/Drupal`. A step that has to run in-process resolves a capability only the in-process backend provides, which also names what a backend of your own would implement.

A capability method leaves the site consistent, so a step never finishes a backend's work. `moduleInstall()` and `moduleUninstall()` leave the container and the router rebuilt. `deleteUser()` drains the batch that canceling an account queues. `draggableviewsSetOrder()` invalidates the caches fed by the order it saved. So `ModuleTrait`, `AuthTrait` and `DraggableviewsTrait` call the method and nothing else. A method that changes the site owns the cache tags, batches and rebuilds that follow from the change. A step that clears a cache after calling a capability is the sign of a method that doesn't own them.

A step names a capability and never a backend. `WebRawContext::backendFor()` walks the scenario's backend order, returns the first backend implementing that capability and bootstraps only that one. When none does, it throws an `UnsupportedBackendActionException` naming the capability and the order. The order itself comes from the `backends` list under `behat_steps` and the `@backend:NAME` tag, documented in [docs/content/guides/configuration.md](docs/content/guides/configuration.md#backend-resolution).

Every create and delete on a capability interface follows 1 contract, so teardown code can delete whatever a scenario created without checking first. A create returns the stub, flagged as saved when the backend holds the created entity. `createLanguage()` leaves a language that already exists alone and returns the stub unsaved. `createRole()`, which takes no stub, builds a `user_role` one. A backend running outside the test process holds no entity, so the Drush backend's `createUser()` and `createRole()` return their stubs unsaved, carrying the new `uid` or `id` value. An update and a copy return a stub the same way: `updateEntity()` and `updateConfigEntity()` return the stub they were given, flagged as saved, and `duplicateConfigEntity()` returns a stub of the copy. A delete returns `void` and does nothing when its target doesn't exist. A delete still throws for a stub with no identifier at all, since that's a malformed argument rather than a miss. [tests/phpunit/src/CapabilityContractTest.php](tests/phpunit/src/CapabilityContractTest.php) holds every create, update, copy and delete to its return type, and the backend tests pin the miss.

### Which backend serves a capability

A capability sits at the root of `src/Backend` when any backend may provide it, and under `Backend\Drupal` when only a Drupal backend can. 1 rule decides, per capability, whether the Drush backend declares it. The Drush backend declares a capability when a Drush command serves every method of it in full, and never runs `php:eval` to fill a gap. A password is the exception: `user:create` and `user:password` take it only as an argument, so constant code in `php:eval` reads it from the standard input. A capability no second backend serves in full stays with the in-process backend. The capabilities the following table marks in-process are therefore exactly what a second backend has to implement itself.

| Capability | Drush | Why |
| --- | --- | --- |
| `Access` | in-process | `role:list` prints the permissions of a role, but no command lists the permissions the site defines or checks access to an entity |
| `Authentication` | in-process | Logging in switches the account of the process that runs the site |
| `Batch` | yes | Every Drush command runs the batch it starts, so `processBatch()` has nothing left to do |
| `Block` | in-process | No command places or configures a block |
| `Cache` | yes | `cache:rebuild`, `cache:clear` and `cache:tags`; a bin's entries can't be listed, so `cacheDeletePagePath()` empties the bin |
| `Config` | yes | `config:get`, `config:set` and `config:delete` |
| `ConfigEntity` | in-process | No command creates, changes or copies a config entity through its storage |
| `Content` | in-process | Creating or updating an entity expands its values through the field handlers of the process that saves it |
| `Core` | in-process | Hands out the in-process core |
| `CreationAlias` | yes | Each backend class keeps its own aliases; the Drush backend applies them only in `createUser()` |
| `Cron` | yes | `core:cron` |
| `Draggableviews` | in-process | No command writes a display's order |
| `Drush` | yes | The Drush backend's own capability |
| `EntityDefinition` | in-process | The field definitions a value is parsed against live in the process that saves it |
| `EntityLookup` | in-process | No command queries entities by field |
| `FieldHandler` | in-process | `registerFieldHandler()` registers a handler with the process that saves the entity |
| `File` | in-process | No command writes a file through a stream wrapper |
| `Language` | in-process | `language:add` and `language:info` exist, but no command deletes a language |
| `Log` | yes | `watchdog:show`, `watchdog:show-one` and `watchdog:delete`; no command writes an entry, so the capability has no write |
| `Mail` | in-process | No command sends a message |
| `MenuLink` | in-process | No command reads a menu link's plugin ID |
| `Module` | yes | `pm:install`, `pm:uninstall` and `pm:list` |
| `Node` | in-process | No command creates a node |
| `PathAlias` | in-process | No command sets an alias |
| `Queue` | yes | `queue:list`, `queue:run` and `queue:delete` |
| `QueueItem` | in-process | No command adds an item |
| `Redirect` | in-process | No command creates a redirect |
| `RequestEnvironment` | yes | The environment of each command |
| `Role` | yes | `role:create`, `role:perm:add` and `role:delete` |
| `SearchApi` | in-process | Indexing 1 entity reaches the Search API of the process |
| `SearchIndex` | yes | `search-api:index`, or `php:eval` on Drush 14 and later, where that command fails or is missing |
| `State` | yes | `state:get`, `state:set` and `state:delete`; no command separates a stored NULL from an absent key, which the Drush backend documents on `stateExists()` |
| `Term` | in-process | No command creates a term |
| `User` | yes | `user:create`, `user:block`, `user:cancel`, `user:role:add`, `role:list`, `user:information` and `user:login`, and `php:eval` for a password; `createUser()` rejects any other value with `UnsupportedBackendActionException`. On Drush 14 only, a failed `user:cancel` falls back to `entity:delete` as an experimental code path |
| `UserActivity` | in-process | No `user:` command sets the access or login time |
| `Workflow` | in-process | No command reads a workflow or moves an entity through it |

### What stays the step's vocabulary

A trait under `src/Steps/Drupal` names the entity types and fields it works with, so these Drupal names stay as literals in the traits and move to no capability:

- The ID key of the entity type a trait names: `nid`, `uid`, `mid`, `tid`, `fid`, `rid` and `id`, as `queryGetEntityId()`, `queryEntityStubs()` and `entityLifecycleRegister()` take it. `EntityDefinitionCapabilityInterface::getEntityIdKey()` is for a trait whose entity type is a step argument, as `ParagraphsTrait` has.
- The base fields a lookup conditions on, such as `status` and `default_langcode` in `userIsActive()` and `contentIsPublished()`, and `menu_name` on a menu link.
- The `public://`, `private://` and `temporary://` schemes `FileTrait` prepares and `FixtureFileTrait` searches: the step text names them too.
- The state key and the 2 cache tags `TestmodeTrait` writes, like the `testing.time` key `TimeTrait` writes and the `render` bin `CacheTrait` names. Each is the documented contract of the module or the consumer the trait serves. The writes go through `StateCapabilityInterface` and `CacheCapabilityInterface`, which both backends serve, so a capability of their own would copy 3 names into 2 backends for no portability.

The library's own harness in `tests/behat/bootstrap` isn't a step trait. Its steps that log a watchdog entry or send mail through the fixture module's `hook_mail` call Drupal's API, and resolve `CoreCapabilityInterface`, whose contract is that API. No consumer step follows them, and `LogCapabilityInterface` gains no `logWrite()` for them, because no Drush command writes an entry.

## Sending a request from a trait

A step that sends its own HTTP request picks 1 of 4 clients on `WebRawContext` by what the response is for, and the method it calls says which:

| The response | Call | Used by |
| --- | --- | --- |
| Is the API response the REST, JSON and XML steps read | `httpRestSession()` | `RestTrait`, `JsonTrait`, `XmlTrait` |
| Becomes the browser's page | `httpPageClient()` | None |
| Belongs to the scenario's visitor, but isn't the page | `httpDetachedClient()` | `FileDownloadTrait`, the hreflang return-link check in `MetatagTrait`, the sitemap fetch in `SitemapTrait`, the page checks of `AccessTrait` and `PageHealthTrait` through `PageFetchTrait`, the `robots.txt` checks in `PageHealthTrait` |
| Carries nothing of the scenario | `httpBareClient()` | The engine fetch in `AccessibilityTrait` |

Never build a client of your own, whether that's cURL, `file_get_contents()` over HTTP or a `new HttpBrowser()`. It wouldn't get the connection settings a project declares on its `browserkit_http` session. A suite on a staging site with a self-signed certificate would then pass on the page and fail on the download. A trait calling any of the 4 carries `@phpstan-require-extends \DrevOps\BehatSteps\WebRawContext`.

Each step reads 1 session, fixed by its wording. A step that says REST, JSON or XML reads the REST session through `Steps\Helper\Web\RestResponseTrait`, and every other step reads the browser's. Never route a step by which session answered last.

The page client exists only under BrowserKit, and throws `UnsupportedDriverActionException` in a JavaScript session, so a step built on it fails there by design. The REST session, the detached client and the bare client work under every browser driver. In a `@javascript` scenario they run beside the browser: the browser holds the page while the step sends its request from PHP, so a download keeps working there. Keep a detached or bare response in the trait's own state, as `FileDownloadTrait` does, or inside the step, as the hreflang check does. Never write it to the browser's session, or the next page assertion reads the wrong content.

In a unit test, the test implementation overrides `httpDetachedClient()` or `httpBareClient()` to return an `HttpBrowser` over Symfony's `MockHttpClient`, as `FileDownloadTraitTest` and `MetatagTraitTest` do. [docs/content/guides/http-clients.md](docs/content/guides/http-clients.md) covers the settings and the identity the detached client carries, and [docs/content/extending/](docs/content/extending) covers the extension points.

A step never reaches into Drupal itself: no `\Drupal::`, no `Drupal\` class and no Drupal function. What it needs from the site goes on a capability. Add a method or a capability when none covers it. A step resolves the capability it works through as its first statement, so a suite without that capability fails naming it before the step changes anything. A step that needs its trait's prerequisites calls `$this->assertPrerequisites(__TRAIT__)` next, as [Deciding whether a trait acts](#deciding-whether-a-trait-acts) describes.

[scripts/lint-layers.php](scripts/lint-layers.php) holds the boundaries, and `ahoy lint` runs it. It reads every file of each declared layer and fails on any code reference into the namespaces that layer excludes: imports, type declarations and class names reached through a string. Each layer excludes these:

- `src/Backend` excludes `Behat`, `Mink`, `Extension`, `Steps` and the 3 contexts.
- `src/Extension` excludes `Steps` and the 3 contexts, apart from `Generator/ClassGenerator`, which writes `extends WebRawContext` into the starter class it generates.
- The root of each of those 2 layers, outside its `Drupal` sub-namespace, excludes the `Drupal` namespace and both `Drupal` sub-namespaces. The exception is `ServiceContainer/BehatStepsExtension`, the composition root that lists the shipped backend providers.
- `src/Steps/Web`, `src/Steps/Exception`, `WebRawContext`, `WebContext` and every web helper trait under `src/Steps/Helper/Web` exclude `Drupal`.
- `src/Steps/Drupal`, `src/Steps/Helper/Drupal` and `DrupalContext` exclude `Drupal` and every class under `DrevOps\BehatSteps\Backend\Drupal` except the capabilities, so a Drupal step trait reaches the site through a capability and nothing else.

The longest prefix that matches a name decides, so `CoreCapabilityInterface`, which declares `getCore()`, stays excluded although it sits among the capabilities. `LintLayersTest` fails a file under `src/` that no layer covers.

A class isn't the only way in, so the check reads calls as well. A Drupal step trait never calls `getCore()`, which hands out the in-process core. A step trait, web or Drupal, calls no function that PHP doesn't define, which keeps out Drupal's procedural API. That rule also rejects a call whose target is known only at runtime, such as `$function()` or `$object->$method()`. `$function()` passes when the variable holds a closure the file assigns it. The rule rejects a call through `call_user_func()` and its relatives too, since they name their target in a value the check can't read. A prose mention in a comment passes, because the check reads only code references.

## Behat 4 readiness

`composer.json` declares `behat/behat: ^3.33.0 || ^4.0` and `friends-of-behat/mink-extension: ^2.7.5 || ^3.0@alpha`, so the library installs on either Behat major. Behat 4 needs Mink extension 3, which has only an alpha release. Composer applies an inline stability flag only to the root package's own requirements, so the `@alpha` lets this repository resolve Behat 4 and does nothing for a consumer:

- A project on the default `stable` minimum stability resolves Behat 3 with Mink extension 2.7. It gets Behat 4 only by requiring `behat/behat:^4` and `friends-of-behat/mink-extension:^3.0@alpha` itself.
- A project whose minimum stability admits alpha releases can resolve Behat 4 with the Mink extension alpha, as a project requiring only this library does under `prefer-stable`. Nothing pins the major, so the project's other requirements can still settle it on Behat 3, and only requiring `behat/behat:^4` guarantees Behat 4.

Working on this repository makes it the root package, so its own flag applies. A plain `composer install` here resolves Behat 4.0 with Mink extension 3.0.0-ALPHA.1, and provisioning narrows the fixture to the major each leg runs.

`src/Extension` plugs into 6 Behat extension points, and each one is written to satisfy Behat 3.33 and Behat 4 at the same time. Keep it that way when touching them.

- **Signatures are typed for Behat 4, widened for Behat 3.** Behat 4 types its interfaces where 3.33 leaves them untyped. Implementations declare the Behat 4 return type (`ClassGenerator::supportsSuiteAndClass(): bool`, `HookScope::getName(): string`, `Extension::getConfigKey(): string`). They keep the parameter untyped or `mixed`, so the 3.33 interface isn't narrowed.
- **The `browserkit_http` factory is registered from `BehatStepsExtension::initialize()`.** The factory extends Mink's own, records each session's `http_client_parameters` through `buildDriver()` for the transport the library's own requests share, and builds the session exactly as Mink does. A wrapper around Mink's own `MinkExtension` would take the `mink` key away from any other Mink extension a project registers. `initialize()` runs after every extension is activated and before any configuration tree is built. When Mink's own `MinkExtension` holds the key, `initialize()` hands it the factory through `registerDriverFactory()`, the hook every browser driver extension uses, and leaves any other extension under that key alone. That works on both majors.
- **`BackendListener` reads the event, not the removed interface.** Behat 4 drops `ScenarioLikeTested`. Both `ScenarioTested::BEFORE` and `ExampleTested::BEFORE` carry a `BeforeScenarioTested`, which declares `getFeature()` and `getScenario()` itself in both versions, so the listener type-hints that class.
- **`EntityHook` resolves the hook callable for the installed major.** Behat 4 types the callee constructor as `callable`, and `[class-string, method]` isn't callable for an instance method. `ContextMethodCallableFactory` wraps such methods on Behat 4 and is absent on Behat 3, so `EntityHook::resolveCallable()` uses it only when the class exists and passes the pair `HookAttributeReader` builds through unchanged otherwise. It returns `mixed`, because the 2 majors type that parameter differently and PHPStan only analyzes against the installed one. Behat's own parameter type checks the value at runtime.
- **The `context.class_generator.simple` override survives by service ID.** Behat collects generators by tag before an activated extension's `process()` runs and injects them as references, so replacing the definition behind that ID swaps the class in both versions.
- **`FailureStringer` builds its `ExceptionPresenter` with named arguments.** The constructor takes its parameters in a different order on each major, and `defaultVerbosity` and `configurablePathPrinter` have the same names on both.

The test suite follows the same rule. Behat 4 reads only PHP configuration and ignores docblock annotations. So the suite runs from [behat.php](behat.php), and `BehatCliTrait` writes a `behat.php` for every nested run. Every step and hook in `src/` and in `tests/behat/bootstrap/` is declared with a PHP attribute. Behat 3.33 reads PHP configuration and attributes the same way. The suite's configuration and the generated one list every Mink session under `sessions` instead of using the browser driver name shorthand.

[behat.dist.php](behat.dist.php) is the reference a consumer copies from, so it sets every option `BehatStepsExtension` accepts. `BehatDistConfigTest` names any option missing from it, so the file stays complete as the extension grows. The test reads only the extension's own options, so a change that adds a trait option adds it to the file's `steps` node too, under its trait's group and with its default. The same test holds the reference suite to the project's own `FeatureContext` and Mink's `MinkContext`. A project copying the file never registers a shipped context beside the context that extends it. Behat never loads it here, because `behat.php` takes precedence.

## Reading tags

Behat 3 strips the `@` from a tag by default and Behat 4 keeps it. `TaggedNodeInterface::hasTag()` compares strictly, so a bare-name comparison that matches on 1 major silently fails on the other.

Read tags through [`Tag`](src/Extension/Tag.php), never through `hasTag()` or `getTags()` directly. A hook passes its scope to 1 of 3 readers. Each reads the scenario's tags together with its feature's, so a tag on the `Feature:` line applies to every scenario of that feature:

```php
// A flag: '@testmode' on the scenario or on its feature.
if (Tag::has($scope, self::TESTMODE_TAG)) {
  // ...
}

// The values of a parametrized tag: '@watchdog:php @watchdog:cron' gives
// 'php' and 'cron', feature tags first.
$types = Tag::values($scope, self::WATCHDOG_TAG);

// The on/off state of each value: '@module:help @module:!contextual' gives
// ['help' => TRUE, 'contextual' => FALSE]. A later tag for a value replaces
// an earlier one, so a scenario tag overrides a feature tag.
$modules = Tag::valueStates($scope, self::MODULE_TAG);
```

Every tag has the same syntax: a flag stands alone, a parametrized tag takes its value after `Tag::SEPARATOR` (`:`), and `Tag::NEGATION` (`!`) before a value switches it off. A tag with nothing after the separator names no value.

A trait names each tag it reads in a constant carrying its prefix, such as `TestmodeTrait::TESTMODE_TAG`, and documents the tag in `tag_registry()` in [docs.php](docs.php). `Tag::JAVASCRIPT` names the tag Mink reads to run a scenario in its JavaScript session. `TagReadTest` fails on a trait that passes a reader a string literal or a `getFeature()` or `getScenario()` call, or calls `Tag::all()`, `Tag::on()` or `Tag::normalize()`, and `DocsTest` fails on a tag constant the registry doesn't list.

A filter in a hook attribute, as in `#[AfterScenario('@acme')]`, reads its tag outside the readers. A scenario or feature hook may filter only on `@javascript`, the tag Mink reads itself, and reads any other tag in its body through a reader. `TagReadTest` fails on a hook attribute that filters on anything else.

A reader also takes a single node, for a hook that ranks the scenario's tags and the feature's itself. `ResponsiveTrait` validates the `@breakpoint:` tag of the scenario and of its feature separately. `Tag::all()`, `Tag::on()` and `Tag::normalize()` return raw lists for code outside the traits, such as a listener. Nothing outside `Tag` calls a node's `getTags()` or `hasTag()`, so `grep` finds any new one.

## Skipping a trait's hooks

A consumer switches a trait's hooks off with `@behat-steps-skip:<TraitName>` on a scenario or a feature, or for a whole profile or context with the trait's `enabled` option. The tag names a trait and never a hook, and it switches off every hook that trait registers. `SkipTagListener` fails the run at scenario start on 2 kinds of skip tag:

- A value that isn't shaped like a trait name, such as a hook method or a name without the `Trait` suffix.
- A trait name that no context of the suite composes, directly, through a parent class or through another trait.

A misspelled trait name would otherwise switch nothing off. The name has to match the trait's own, case included.

A scenario hook asks the guard in 1 of 2 shapes, naming its own trait. A hook that acts returns when its trait is skipped:

```php
#[AfterScenario]
public function acmeAfterScenario(AfterScenarioScope $scope): void {
  if ($this->skipTag(__TRAIT__, $scope)) {
    return;
  }

  // ...
}
```

Resetting the trait's own properties may come before the guard, because a reset changes nothing a skipped scenario keeps. `bigPipeBeforeScenario()` clears its flags and then guards.

A step hook's scope carries no scenario tags, and neither does a transform's. A trait whose step hooks or transforms need the answer records it in a property instead:

```php
#[BeforeScenario]
public function acmeBeforeScenario(BeforeScenarioScope $scope): void {
  $this->acmeEnabled = !$this->skipTag(__TRAIT__, $scope);
}
```

The hook assigns the answer rather than returning, so a property that defaults to on is switched off for a skipped scenario. `DateTrait` and `MappingTrait` read theirs in a transform and `WaitTrait` in a step hook, and an `AfterScenario` hook may read the same property instead of a guard of its own.

`__TRAIT__` resolves to the trait the code is written in, so the guard can't name the wrong trait or fall out of step with a rename.

2 other kinds of scenario hook carry no guard, because they have nothing to switch off:

- A hook that only resets in-memory state, such as its trait's own properties or a static cache in this process, holds nothing a scenario would want to keep.
- A hook that acts only on its trait's own activation tag, such as `@breakpoint:`, is switched off by removing the tag.

`tests/phpunit/src/SkipGuardTest.php` holds all of this. It fails:

- A scenario hook that asks the guard in neither shape and isn't listed in its `UNGUARDED_HOOKS` with a reason
- A `skipTag()` call naming anything but `__TRAIT__`
- A trait that reads a skip tag directly

## Deciding whether a trait acts

A trait's hooks and steps answer 3 separate questions, and each has 1 mechanism.

| Question | Mechanism | When the answer is no |
| --- | --- | --- |
| Opt-in: is the trait switched on? | `skipTag(__TRAIT__, $scope)`, which reads the `enabled` option and the skip tag | The hook returns quietly |
| Activation: does this scenario ask for it? | The trait's own tag check, such as `Tag::has($scope, self::TESTMODE_TAG)` | The hook returns quietly |
| Prerequisites: does the site provide what it needs? | The trait's `<prefix>Prerequisites()`, checked by `assertPrerequisites(__TRAIT__)` | The scenario fails, naming what's missing |

Don't merge them into 1 boolean. Opted out means the trait does nothing, so the hook returns. Opted in without its prerequisites means the scenario can't be trusted, so the hook throws.

A setup hook applies the 3 mechanisms in the table's order:

```php
#[BeforeScenario]
public function acmeBeforeScenario(BeforeScenarioScope $scope): void {
  if ($this->skipTag(__TRAIT__, $scope) || !Tag::has($scope, self::ACME_TAG)) {
    return;
  }

  $this->assertPrerequisites(__TRAIT__, $scope);

  // ...
}
```

### Declaring prerequisites

A trait declares what it needs from the site in a `<prefix>Prerequisites()` method, named by its prefix like `<prefix>ConfigSchema()`, and states each prerequisite through a backend capability:

```php
protected function acmePrerequisites(): array {
  return [
    Prerequisite::capability(ContentCapabilityInterface::class),
    Prerequisite::check(
      static fn(ModuleCapabilityInterface $backend): bool
        => $backend->moduleIsEnabled('acme'),
      'the "acme" module from the "drupal/acme" package is enabled',
    ),
  ];
}
```

- `Prerequisite::capability()` holds when a backend in the scenario's list provides the capability.
- `Prerequisite::check()` takes a static closure whose only parameter is typed to a capability interface. The checker hands it a backend providing that capability, and the closure returns whether the prerequisite holds. The closure gets nothing else: a condition that depends on an option, a tag or a step argument is opt-in, activation or input validation, not a prerequisite.
- A description is a clause completing "requires that", in lower case with no closing period. It appears both in the failure message and in the Prerequisites table `docs.php` renders into [STEPS.md](STEPS.md).

A module the trait needs is declared. A core module counts the same as a contrib one, since a site can uninstall it: `FileTrait` declares `file`, `MediaTrait` `media` and `TaxonomyTrait` `taxonomy`, as `WebformTrait` declares `webform`. A module it only adapts to, such as `search_api_solr`, is checked with `$this->anyBackendFor(ModuleCapabilityInterface::class)->moduleIsEnabled()`. That call reuses a backend the scenario already reached, so the question never starts a second backend the way `backendFor()` would under `@backend:drush`. Either way, module state goes through `ModuleCapabilityInterface`, never `\Drupal::moduleHandler()->moduleExists()`.

### Where a trait checks them

- **A step** calls `$this->assertPrerequisites(__TRAIT__)` right after resolving its backend. It checks only when a scenario uses it, so a suite that never runs a webform step never needs `webform`. A public helper a project calls from its own steps checks the same way, as `webformLoadMultiple()` and `mediaLoadMultiple()` do.
- **Only the steps that need every declaration** check, because `assertPrerequisites()` checks the trait's whole list. A module only some steps need is checked in those steps alone: `ContentTrait` checks `path` in its path alias step, and `FileTrait` checks `file` in its managed file steps. A step that creates through a narrow capability rather than Drupal's API, such as `TaxonomyTrait`'s term creation, checks nothing, so it keeps running on any backend providing that capability.
- **A setup hook** checks at scenario start, straight after its guard, and passes its scope: `$this->assertPrerequisites(__TRAIT__, $scope)`. The `enabled` option and the skip tag stop a trait's hooks but never its steps, so only a hook's failure names them as a way out.
- **A check at step scope** that reads what a prerequisite provides checks again first, in case the scenario removed it.
- **A teardown** never throws for an unmet prerequisite. It asks `$this->prerequisitesMet(__TRAIT__)`, or reads a flag its setup set, and undoes only what the setup did, so it can't replace a failure the scenario already recorded.

The checker reads each trait's declarations once per context class per run, since a context can redeclare the declaring method, and evaluates them in order. For each capability it goes through `anyBackendFor()`. That method reuses a backend the scenario already reached when that backend provides the capability, before trying the first one listed. A capability with no check still reaches its backend, so declaring first a capability only the in-process backend provides is what keeps the rest in-process. After that capability has resolved `drupal`, a module check runs there even under `@backend:drush`. That in-process capability is the one the trait's checking steps work through, such as `BlockCapabilityInterface` for `BlockTrait` or `ContentCapabilityInterface` for `MediaTrait`. The Prerequisites table in [STEPS.md](STEPS.md) therefore names what a backend has to implement. Answers aren't cached, because a tag, a step or an out-of-process command can install or uninstall a module at any time.

`tests/phpunit/src/PrerequisiteDeclarationsTest.php` holds all of this. It fails:

- A malformed declaration
- A trait that declares prerequisites but never checks them, or checks prerequisites it never declares
- A check naming anything but `__TRAIT__`
- A `moduleExists()` call anywhere under `src/Steps` or `src/Steps/Helper`

## Dependency policy

Keep the `require` section of `composer.json` minimal: it holds only what **every** consumer needs, whichever traits they use.

- **`require`**: the framework and browser abstraction that virtually all steps build on - `php`, `behat/behat`, `behat/mink` - plus what the backend and Behat layers need at runtime. Both layers ship in `src/`, so every consumer loads them:
  - `symfony/process` for the Drush backend
  - `symfony/var-exporter` for the lazy backends' class names. On PHP 8.3 or Symfony 6.4, a lazy backend is an object of a generated subclass, and `UnsupportedBackendActionException` reads the real class through `LazyObjectInterface`. PHP 8.4 with Symfony 7.4 or newer creates the object from the real class, so remove the package when `composer.json` allows neither PHP 8.3 nor Symfony 6.4.
  - `friends-of-behat/mink-extension`, `symfony/config`, `symfony/dependency-injection` and `symfony/event-dispatcher` for the extension, its config schema and `WebRawContext`'s Mink ancestor
  - `behat/mink-browserkit-driver`, `symfony/browser-kit`, `symfony/http-client` and `symfony/mime` for the HTTP clients
  - `symfony/yaml` for the extension's service definitions
- **`require-dev` + `suggest`**: any package used by only a subset of traits. List it in `require-dev`, so this library's own test suite still exercises it. **Also** list it in `suggest`, with a message naming the exact trait(s) or step(s) that need it, as `justinrainbow/json-schema` does for `JsonTrait`.
- **`conflict`**: the versions of an optional package that code under `src/` can't run on, when another package installs it. `dmore/behat-chrome-extension` accepts a `dmore/chrome-mink-driver` older than the 2.11.2 that `ScopedChromePage` needs, so `conflict` rules those versions out for every consumer. `require-dev` carries the same lowest version. [scripts/provision.php](scripts/provision.php) copies `conflict` into the fixture, so the `lowest` legs test it.

A package that code under `src/` calls is declared in its own right, even when a `require` dependency already installs it. That transitive install is the other package's implementation detail, which it can drop in any release. `symfony/filesystem` is the case in point: `symfony/config` requires it, yet it sits in `require` itself, because `FileDownloadTrait`, which `WebContext` composes, builds a `Filesystem` for its download directory.

When a new trait needs a package, decide up front: trait-specific packages go in `require-dev` + `suggest`, never in `require`. Demoting a package from `require` to `suggest` later is a breaking change for consumers relying on transitive installation, so batch such demotions into the next major release and document them in [MIGRATION.md](MIGRATION.md).

### Dependency patches

A patch against this repository's own vendor directory lives at `patches/<vendor>/<package>/<name>.patch`, so the package it applies to is its own directory and the filename becomes its description. `composer.json` declares none. These are separate from the fixture site's patches, which the Drupal 12 fixture declares itself - see [Patched contrib](#patched-contrib).

[scripts/provision.php](scripts/provision.php) writes the `extra.patches` map over this package's own `composer.json`, applies it with `composer patches-relock` and `composer patches-repatch`, and restores the file afterward. The declaration stays uncommitted because Composer Patches registers a `Dependencies` resolver that reads `extra.patches` from every installed dependency and resolves relative paths against the consuming project's root. A project requiring this package would look for the patch inside its own tree and fail.

## Local environment setup

To build the fixture site the tests run against:

1. Install [Docker](https://www.docker.com/), [Pygmy](https://github.com/pygmystack/pygmy) and [Ahoy](https://github.com/ahoy-cli/ahoy), and stop local web services such as Apache, Nginx or MAMP.
2. Check out the project repository in 1 of the [supported Docker directories](https://docs.docker.com/desktop/settings-and-maintenance/settings/#file-sharing).
3. Start Pygmy with `pygmy up`.
4. Build the site with `ahoy build`.
5. Open the built site at `http://<directory>.docker.amazee.io/`, where `<directory>` is the name of your checkout directory. `ahoy info` prints the exact URL. Each checkout gets its own hostname, so several clones can run side by side.

`ahoy --help` lists the available commands.

## Running tests

The repository has 3 test suites: unit, kernel and Behat. The documentation site in [docs/](docs) has its own unit and accessibility tests, which [docs/README.md](docs/README.md#working-locally) covers.

### Unit and kernel tests

Both suites are declared in [phpunit.xml](phpunit.xml) and run against the fixture site, because the backend layer and the tests around it resolve Drupal classes from there. Run `ahoy build` before the first run.

Tests live under `tests/phpunit/src/` in a directory named after their suite: `Unit/` and `Kernel/`. Anything outside `Kernel/` belongs to the unit suite. Inside a suite directory the path mirrors `src/`, so `src/Steps/Helper/Web/StringTrait.php` is tested by `tests/phpunit/src/Unit/Steps/Helper/Web/StringTraitTest.php`. Tests with no counterpart in `src/` sit at the root of `tests/phpunit/src/`, such as the tests of the docs generator, the layer and trait linters, the provisioning script and the conventions.

Run the suites with these commands:

```bash
ahoy test-unit      # Run the unit suite

ahoy test-kernel    # Run the kernel suite

ahoy test-coverage  # Run both suites and write one coverage report
```

The coverage report's output paths are declared in [phpunit.xml](phpunit.xml).

[phpunit.xml](phpunit.xml) also requires coverage metadata, so a test counts only the lines of the units its `#[CoversClass]` or `#[CoversTrait]` names. A class that only other classes' tests reach, such as an exception they expect, reads as uncovered until a test of its own names it, as `BootstrapExceptionTest` does.

### Behat tests

The Behat tests are the functional and integration tests of the traits. [FeatureContext.php](tests/behat/bootstrap/FeatureContext.php) extends `DrupalContext` and carries the test-only overrides, and the suite runs it on the pre-configured [fixture Drupal site](tests/behat/fixtures_drupal/d11) with the [test features](tests/behat/features). [behat.php](behat.php) registers `BehatCliContext`, `MinkContext`, `ScreenshotContext`, `PhpServerContext` and `ApiServerContext` beside it.

Run `ahoy build` to set up a fixture Drupal site in the `build` directory, then run the tests with these commands:

```bash
# Run all Behat tests
ahoy test-bdd

# Run all Behat scenarios in a specific feature file, by its container path
ahoy test-bdd /app/tests/behat/features/cookie.feature

# Run all Behat scenarios tagged with `@wip` tag
ahoy test-bdd -- --tags=wip
```

Every step the library registers needs at least 1 scenario that runs it. Behat only resolves a step definition when a scenario uses it, so a pattern no scenario reaches can ship unusable without the suite noticing. [tests/phpunit/src/StepScenarioCoverageTest.php](tests/phpunit/src/StepScenarioCoverageTest.php) enforces this in the unit suite: it matches every registered pattern against the steps the feature files run and fails on any step nothing reaches. Steps a `@test-trait` scenario hands to its nested run count, since they do run. Steps in a scenario the suite filters out, such as one tagged `@test-skipped`, don't.

Put a new scenario in the feature file that already tests its trait rather than in a new file. Give it a descriptive tag, such as `@datetime`, so it can run on its own. A negative `@test-trait:` scenario, such as one for `FieldTrait`, reaches its page through a plain navigation step like `I go to "node/add/page"`, and avoids custom steps its nested run may not have.

The nested runs find the repository through `BehatCliTrait::behatCliGetRootPath()`, which derives the root from the trait's own location, and [rector.php](rector.php) derives its paths from `__DIR__` the same way. Neither writes `/app`, so both follow the checkout wherever it lives. The service hosts in the configuration, such as `nginx` and `chrome`, stay as they are: they name the Docker services the suite runs against, not paths.

### Static fixtures

Static fixture files, such as HTML pages, XML, JSON, images and archives, live in [tests/behat/fixtures](tests/behat/fixtures).

Traits with no Drupal dependency are tested against those files, served by a PHP built-in server. Tag the scenario `@phpserver` and address the file directly:

```gherkin
@phpserver
Scenario: Assert that a heading exists
  When I visit "http://cli:8888/elements.html"
  Then I should see the heading "Element Testing Page"
```

The server runs for the duration of a tagged scenario and serves `tests/behat/fixtures` at its root, so an edited fixture applies on the next run.

Tag a scenario `@apiserver` when the fixture site has to call an external service. A mock API server then runs at `http://cli:8889`, and the scenario points the site at it with a config step, as [Mocking external services](docs/content/guides/mocking-services.md) describes.

Drupal traits are tested through the fixture site, which receives a copy of the same directory in `build/web/sites/default/files` during provisioning. Run `ahoy copy-files` after editing a fixture that such a scenario reaches through a Drupal path.

### Coverage markers

`@codeCoverageIgnoreStart` and `@codeCoverageIgnoreEnd` suppress **genuinely unreachable** defensive code. They aren't a way to hide an untested branch.

PHPUnit drops ignored lines from the report entirely. Ignoring a line that a test would have covered lowers the reported rate, which is merely wasteful. Ignoring a line that no test covers *raises* it, which reports progress that doesn't exist.

Mark a block only when a test can't reach it in this environment:

- An I/O failure that can't be provoked, such as `file_get_contents()` returning `FALSE` on a freshly written file, or `tempnam()` failing.
- A type guard that the preceding call makes impossible, such as `!$node instanceof NodeInterface` directly after a successful load.
- A capability branch for a backend the suite doesn't run.

Don't mark a branch that a scenario could reach, such as these:

- **Skip-tag guards** (`@behat-steps-skip:<TraitName>`) are reachable by definition, so add a scenario carrying the tag.
- **Argument validation** driven by a step parameter is reachable by passing an invalid value.

If a reachable branch has no test, the fix is the test, not the marker.

### Debugging tests

To step through a Behat run in your IDE:

1. Turn on debugging with `ahoy debug`.
2. Set a breakpoint.
3. Run the tests with `ahoy test-bdd`. Your IDE picks up the incoming debug connection.

## Continuous integration

[.github/workflows/lint.yml](.github/workflows/lint.yml) checks the code and the generated pages. [.github/workflows/test.yml](.github/workflows/test.yml) runs 4 jobs. The test matrix runs the unit, kernel and Behat suites, and BrowserKit runs the HTTP client tests on more versions of 1 dependency. `Test docs` builds and tests the documentation site, and `Deploy docs` publishes it to Netlify. [.github/workflows/audit.yml](.github/workflows/audit.yml) runs the security scans described in [Audit](#audit).

Every workflow sets `permissions: {}` at the top, so its token starts with no access. Give each job you add its own `permissions` block with only the scopes it uses, and a comment on each scope. Check out code with `persist-credentials: false`, and install Composer dependencies with `--no-scripts` and npm dependencies with `--ignore-scripts`.

### Lint

1 job, on PHP 8.4. It checks that `composer.json` is normalized. Then `ahoy lint` runs `composer validate`, `parallel-lint`, `phpcs`, `phpstan`, `rector --dry-run`, `gherkinlint`, [scripts/lint-layers.php](scripts/lint-layers.php) and [scripts/lint-traits.php](scripts/lint-traits.php), and `ahoy lint-docs` checks every page and region [docs.php](docs.php) generates for drift. Both are the commands you run locally, and the job passes only when both pass.

The job provisions before it lints, because PHPStan needs the fixture. `ahoy lint` points the analyzer at the fixture with `DRUPAL_ROOT` and `DRUPAL_VENDOR_ROOT`, which `mglaman/phpstan-drupal` reads only with the patch [scripts/provision.php](scripts/provision.php) applies to it. `ahoy lint` also preloads `build/web/core/lib/Drupal.php` with `--autoload-file`. PHPStan needs `Drupal::VERSION` to set up 1 of the analyzer's rules, before the analyzer loads the fixture. Run `ahoy build` before `ahoy lint` on a fresh checkout, or PHPStan stops before it analyzes anything.

### Test matrix

The matrix runs these legs:

| Legs | What they prove |
|---|---|
| PHP 8.3 / 8.4 / 8.5 x Drupal 11 x `normal` / `lowest` x Behat 3 | The library works across the supported PHP range against both the newest and the oldest resolvable dependencies. The `normal` legs install Drupal 11.5, and the `lowest` legs install Drupal 11.4 and hold the Behat 3.33 floor. |
| `chrome_headless` x `normal`: on Drupal 11, PHP 8.3 and 8.5 on Behat 3 and PHP 8.4 on Behat 4, and on Drupal 12, PHP 8.5 on Behat 4 | The steps drive a browser without Selenium, over the Chrome DevTools Protocol, on both Behat majors. That browser driver is Drupal-version independent, so the 3 Drupal 11 legs take their breadth from the PHP axis, 1 version each. The Drupal 12 leg collects coverage. All 4 run on `normal` deps. |
| PHP 8.3 / 8.4 / 8.5 x Drupal 11 x `normal` / `lowest` x Behat 4 | The same unit, kernel and Behat suites pass on Behat 4. See [Behat 4 legs](#behat-4-legs). |
| PHP 8.5 x Drupal 12 x `normal` / `lowest` x Behat 4 | The newest core major, on a patched contrib set. See [Drupal versions](#drupal-versions). |
| `Drush 13.0.0`, `Drush 14.x-dev` and `Drush ^15` on Drupal 11, and `Drush 15.0.0` on Drupal 12 | The Drush backend works on the Drush versions the other legs don't install. See [Drush versions](#drush-versions). |

The unit and kernel suites run on every leg except the `chrome_headless` legs, which a Behat profile drives. A profile changes how the Behat suite runs and not what PHPUnit covers.

Coverage comes from 1 Selenium leg and 1 `chrome_headless` leg, both on PHP 8.5, Drupal 12 and Behat 4, and Codecov merges them into a single report. See [Coverage](#coverage). A failed upload fails the leg. Without the `CODECOV_TOKEN` secret, as on a pull request from a fork, the upload step is skipped. Test artifacts (`.logs`) are uploaded from every leg.

### BrowserKit versions

The BrowserKit job runs the unit tests of `src/Extension/Http` on each `symfony/browser-kit` major that `composer.json` allows, with the same major of `symfony/http-client`. Each major has a `lowest` and a `normal` leg, which resolve every dependency to its lowest or its newest version, as in the test matrix. BrowserKit versions differ in the credentials they keep on a redirect, and the test matrix resolves only some of them. The job starts only the `cli` container and installs this package's own dependencies on PHP 8.4 and Behat 4. It runs PHPUnit without [phpunit.xml](phpunit.xml), so a test in that directory can't use the fixture site. When `composer.json` allows another major, add its 2 legs.

### Behat 4 legs

Each Behat 4 leg provisions the fixture with `BEHAT=4`. [scripts/provision.php](scripts/provision.php) narrows the `composer.json` constraint with `composer update --with="behat/behat:^4"`. The `chrome_headless` Behat 4 legs run on PHP 8.4 with Drupal 11 and on PHP 8.5 with Drupal 12.

On Drupal 11 the script removes `dvdoug/behat-code-coverage` from a Behat 4 build. [behat.php](behat.php) registers the coverage extension only when it is installed.

Every leg names all the values it runs with, as in `Test PHP 8.3, Behat 3, Drupal 11, Drush 13, Deps normal, Driver Selenium`, so a check name says what it covered without a lookup. The name prints the values of the matrix in [test.yml](.github/workflows/test.yml), so every leg sets all of them, in the order of the name. When you add a leg or change a value, update the required checks in the branch's ruleset: `main` and `4.x` each have their own.

`BEHAT` reaches the container through `ahoy`, so set it to provision the fixture for Behat 4 locally, then run the suite:

```bash
BEHAT=4 ahoy provision
ahoy test-bdd
```

Run `ahoy provision` to switch back to Behat 3.

### Drush versions

The fixtures install the newest Drush of a major: Drupal 11 installs Drush 13 and Drupal 12 installs Drush 15. 4 more legs install the versions the fixtures leave out:

| Leg | Drupal | What it covers |
|---|---|---|
| `Drush 13.0.0` | 11 | The oldest supported Drush, on `lowest` deps, because it can't cancel a user on Drupal 11.5 |
| `Drush 14.x-dev` | 11 | The Drush 14 development branch, which has no tagged release |
| `Drush ^15` | 11 | The newest Drush 15 on Drupal 11.5, the oldest Drupal it accepts |
| `Drush 15.0.0` | 12 | The oldest Drush 15 |

Each of these legs sets `DRUSH` to a Composer constraint, and [scripts/provision.php](scripts/provision.php) puts it in place of the constraint in the fixture's `composer.json`. The other legs set `DRUSH` to a major, such as `13`, which narrows the fixture's own constraint to that major. To run the suite on another Drush locally, set the variable when you provision the fixture:

```bash
DRUSH=13.8.0 ahoy provision
ahoy test-bdd
```

Drush 14 needs PHP 8.4, so set `PHP_VERSION=8.4` and run `ahoy build` in place of `ahoy provision` for it. Run `ahoy provision` to switch back to the fixture's own Drush.

### Drupal versions

Each major has its own fixture directory under [tests/behat/fixtures_drupal](tests/behat/fixtures_drupal), addressed as `d${DRUPAL_VERSION}`, and `DRUPAL_VERSION` defaults to `11` everywhere it is read. Renovate leaves Composer major updates alone, so moving to a new core major is a deliberate change.

Code that differs between Drupal majors goes in a version core, `DrevOps\BehatSteps\Backend\Drupal\Core{N}\Core`. It extends the newest version core below `N`, or the base `Core` when there is none, and overrides only what major `N` changed. `DrupalBackend` builds the newest version core at or below the major it detects, and rejects a Core whose nearest Core of the package is the one for another major. `DrupalBackendCoreSelectionTest` covers both with the `Core99\Core` fixture, which stands in for a version core no Drupal release has.

The Drupal 11 fixture allows 2 minors, as `~11.4.12 || ~11.5.1` on all 4 core packages. The `normal` legs install 11.5 and the `lowest` legs install 11.4, so both supported minors are tested without a leg of their own. Drop a minor from the constraint when Drupal stops supporting it.

Drupal 12 runs 3 legs of its own, on PHP 8.5 and Behat 4: a Selenium leg on `normal` deps, another on `lowest` deps, and a `chrome_headless` leg on `normal` deps. The `normal` / `lowest` pair covers both Drupal majors. Its fixture installs a patched contrib set, as [Patched contrib](#patched-contrib) describes. [docker-compose.yml](docker-compose.yml) runs 1 database image, `uselagoon/mariadb-10.11-drupal`, for both majors.

The `chrome_headless` leg is there for [coverage](#coverage): it measures the branches only the Chrome browser driver reaches.

Building the Drupal 12 fixture takes 4 requirements the Drupal 11 fixture doesn't share:

- `mglaman/composer-drupal-lenient`, with an `extra.drupal-lenient.allowed-list` naming every contrib module whose `drupal/core` requirement excludes Drupal 12. The plugin strips that core constraint, so the module installs. A module comes off the list after the release at its floor declares `^12`. A Composer plugin only shapes a solve it's already installed for, and the fixture has no solution until this one runs. So [scripts/provision.php](scripts/provision.php) installs it globally before the build update, and Composer loads global plugins for local projects.
- `drush/drush` at `^15.0.1`, which runs through Drupal's `dr`. Its `config:import` takes no source and its `install` takes no database. So [scripts/provision.php](scripts/provision.php) sets `config_sync_directory` in `settings.php`, and [scripts/install-site.php](scripts/install-site.php) installs both fixtures through core's installer.
- `chi-teck/drupal-code-generator` at `^4@dev`, which Drush 15 requires. No tagged release of it accepts the Symfony 8 that Drupal 12 installs.
- `drupal/scheduled_transitions` at `^2.9.0-rc1`, the first release candidate that declares Drupal 12.

The fixtures also split the 2 majors of `drupal/testmode` that `TestmodeTrait` supports: Drupal 11 installs 2.x and Drupal 12 installs 3.x. Their `config/sync` differs to match. 2.x keeps its views and patterns in `testmode.settings`, and 3.x keeps them in `testmode.filter.*` entities. A scenario that needs a 3.x feature carries `@test-drupal:12`.

The Drush backend supports Drush 13 and newer. It runs each command by its canonical colon-separated name, such as `pm:install` or `core:cron`, which every supported release registers, and never by a legacy alias such as `pm-enable` or `cron`. `DrushBackendMethodsTest` fails a command issued in any other form, and the `@backend:drush` scenarios run the cache, cron and user commands against the Drush each fixture installs. The legs in [Drush versions](#drush-versions) run those scenarios on every supported major, through both `drush` and `dr`.

The fixture also takes `drupal/core` from source rather than dist, for the core test files the PHPUnit bootstrap and the Kernel suite need. [scripts/provision.php](scripts/provision.php) passes no `--prefer-dist`, so the per-package setting holds.

Every contrib module carries a floor in `d12/composer.json` at the oldest release known to work on Drupal 12. An older release fails on Drupal 12 whatever the patches do. A patch written against 1 release also doesn't apply to another. Without the floors the `lowest` leg fails before a single scenario runs.

The floors cover contrib only. `lowest` still resolves the oldest usable version of the library's own dependencies, which is what those legs are for.

Drupal also reads `core_version_requirement` from each extension's `.info.yml` and refuses to enable one that excludes the running major. So after the update, [scripts/provision.php](scripts/provision.php) appends `|| ^12` to that key across the installed contrib modules. The rewrite touches the throwaway `build/` tree only, never the fixture sources.

`d12/config/sync` leaves out the `contact`, `history` and `shortcut` modules, the config that depends on them, Toolbar and the Syndicate block. The fixture installs Olivero, Claro and Search from contrib, under their core machine names. The `ModuleTrait` scenarios use `syslog` and `contextual`, which both majors ship.

To take the Drupal 12 fixture as far as its legs do, set the 3 variables they set. `ahoy build` resets the containers, so the PHP version has to be on the build as well as the provisioning:

```bash
PHP_VERSION=8.5 DRUPAL_VERSION=12 BEHAT=4 ahoy build
```

The suites then run against it with `DRUPAL_VERSION=12 BEHAT=4` in front of `ahoy test-unit`, `ahoy test-kernel` and `ahoy test-bdd`.

### Patched contrib

`d12/composer.json` carries a patch under `extra.patches` for each contrib module that fails on Drupal 12, applied by `cweagans/composer-patches`. The patches live in `d12/patches/`.

Every patch is generated against the released source rather than against the `build/` tree, which carries whatever the last provisioning applied. A patch generated from `build/` silently loses any hunk the tree already has.

When a module ships a release that works on Drupal 12 unpatched, remove its patch and raise its floor to that release.

### Verifying the import landed

`drush cim` can enable the modules, stop on a fatal raised while it creates config entities, and still exit 0. The site then comes up with its modules enabled and none of the content types, fields, webforms or entity types the suite asserts on. [scripts/provision.php](scripts/provision.php) therefore reads a config entity only the fixture defines and fails when the import didn't land, on every major.

### Coverage

Both coverage legs run on PHP 8.5, Drupal 12 and Behat 4: `Test PHP 8.5, Behat 4, Drupal 12, Drush 15, Deps normal`, once with `Driver Selenium` and once with `Driver Chrome`. Every release of `dvdoug/behat-code-coverage` that accepts Behat 4 needs `phpunit/php-code-coverage` 12. Drupal 12 installs PHPUnit 12, and Drupal 11 pins PHPUnit 11, so a Drupal 11 build can't collect coverage on Behat 4.

No leg measures the Drupal 11 fixture, so a scenario doesn't cover a line that only runs on Drupal 11 or with its Drush 13. Cover it with a unit or kernel test that also runs on Drupal 12.

To collect the same coverage locally, provision the Drupal 12 fixture as [Drupal versions](#drupal-versions) describes, then run:

```bash
DRUPAL_VERSION=12 BEHAT=4 ahoy test-coverage
DRUPAL_VERSION=12 BEHAT=4 ahoy test-bdd-coverage
DRUPAL_VERSION=12 BEHAT=4 ahoy test-bdd-coverage -- -p chrome_headless
```

The last 2 commands write to the same directory, so copy the reports of the first run out of `.logs/coverage` before you start the second.

### Docs

2 jobs with no Docker stack: `Test docs` and `Deploy docs`. The `Test docs` job runs on Node 26. It builds the site in [docs/](docs), and a broken link or anchor fails the build. It then runs the site's unit tests, its spell check and its accessibility checks, as [docs/README.md](docs/README.md#checks-on-every-pull-request) describes. The unit tests include the check that the step and helper references ship in the Composer package. Last, it uploads the build for the `Deploy docs` job, which deploys it when the Netlify secrets are set. Each pull request gets a preview, linked in a comment on it, and every push to `main` updates the development site, as [Previews](docs/README.md#previews) describes.

[.github/workflows/release-docs.yml](.github/workflows/release-docs.yml) publishes the site to GitHub Pages on every version tag and on a manual run. The site serves 2 major versions, as [Publishing](docs/README.md#publishing) describes. [RELEASING.md](RELEASING.md) lists the steps to release a version.

Both workflows build the site in one job and deploy it from another. Keep the 2 apart when you change them:

- Give a job that runs `npm` or `npx` read permissions only, and no secrets.
- Give a job that deploys the site only steps that use an action. A checkout or a `run` step fails `EnvironmentConfigTest`.

### Audit

[.github/workflows/audit.yml](.github/workflows/audit.yml) runs 2 jobs and uploads their results to **Security > Code scanning**:

| Job | Runs on | What it checks |
|---|---|---|
| Security | Every pull request into and push to `main` or `4.x`, and weekly on `main` | CodeQL scans the workflows and the docs site's JavaScript. Semgrep scans the PHP code with its `p/php` rules, because CodeQL has no PHP analyzer. |
| Audit | Every push to `main`, weekly and on a branch protection change | OpenSSF Scorecard rates the repository's security practices and publishes the result behind the README badge. It skips pull requests, because a pull request can't change the settings and history it rates. |

A finding in either job shows in code scanning and doesn't fail the job.

## Updating fixture site

To change the fixture site's configuration:

1. Build the fixture site and make the required changes.
2. Export the configuration with `ahoy drush cex -y`.
3. Copy the configuration changes from the build directory to the fixtures directory with `ahoy update-fixtures`.

## Validating and updating documentation

[docs.php](docs.php) is the only generator of reference documentation. 1 run writes every generated page and region:

| Target | Holds |
| --- | --- |
| [STEPS.md](STEPS.md) | The step vocabulary, on 1 page |
| [HELPERS.md](HELPERS.md) | Every helper, on 1 page. The documentation site has no helper pages, so this is the only helper reference |
| [docs/content/web-steps/](docs/content/web-steps), [docs/content/drupal-steps/](docs/content/drupal-steps) | The step vocabulary on the documentation site, 1 section per context: the index in the marked region of `README.md`, and 1 page per trait, linking the trait's helpers in `HELPERS.md` |
| [docs/content/guides/configuration-reference.md](docs/content/guides/configuration-reference.md) | The extension options and the tag reference |

A step trait names its page with a `@title` tag in its docblock, in its own group before any other tag: `@title Batch API` names the page of `Drupal\BatchTrait`. The title names what the trait works with, in sentence case, so it reads as an entry in the sidebar, and each section lists its pages in title order. A helper trait has no page, so it carries no title.

The same run validates these:

- The [steps format](#steps-format).
- Every documented step matches exactly 1 definition.
- Every step trait carries a title, and every published helper carries a summary.
- Every registered tag in a docblock, an example or a feature file takes its value after `:`.
- Every environment variable the source reads is documented.

Regenerate and check the documentation with these commands:

```bash
ahoy update-docs  # Update documentation

ahoy lint-docs    # Check documentation for errors
```

`docs.php` writes each extension option and each tag into the reference from its definition in the source. Write the option's `->info()` in [BehatStepsExtension](src/Extension/ServiceContainer/BehatStepsExtension.php) and the tag's description in `tag_registry()`, then run `ahoy update-docs`. Never hand-edit inside a generated region.

`STEPS.md` and `HELPERS.md` ship in the Composer package, where a consuming project's AI agent reads them, and the rest are pages of the documentation site in [docs/](docs). [docs/README.md](docs/README.md) covers the site: working on it locally, the checks and publishing to [behat-steps.drevops.com](https://behat-steps.drevops.com). [Documentation](docs/content/contributing/documentation.md) covers the writing conventions. Both references open with a link to the skill in `STEP_SKILL_FILE`, as [Shipped skills](#shipped-skills) describes.

## Shipped skills

[skills/](skills) holds the AI agent skills the package ships, 1 directory per skill in the [Agent Skills](https://agentskills.io/specification) format, and Composer installs them in a consuming project's `vendor/drevops/behat-steps/skills/`. An agent follows [skills/create-behat-step/SKILL.md](skills/create-behat-step/SKILL.md) to write a step of the project's own on the helpers, in a trait its `FeatureContext` uses.

A shipped skill runs against the release it ships with. So it reads the facts it needs from that release's `STEPS.md`, `HELPERS.md` and `src/`, and states only the procedure and the rules a project's code follows. Its frontmatter holds only the keys the specification defines, so every agent accepts it. It takes its arguments from the request rather than from a placeholder only 1 agent fills in.

[.claude/skills/](.claude/skills) holds the skills that stay out of the package. `update-architecture-docs` is for working on this repository. A project fetches `migrate-behat-steps` from GitHub, because it runs while `vendor/` still holds 3.x.

3 tests hold a shipped skill to its release:

- [tests/phpunit/src/SkillFormatTest.php](tests/phpunit/src/SkillFormatTest.php) fails a skill whose frontmatter strays from the specification, or that names a method that is neither a PHP function nor declared by `DrupalContext` or the skill's own code.
- [tests/phpunit/src/CreateBehatStepSkillTest.php](tests/phpunit/src/CreateBehatStepSkillTest.php) composes the example trait of `create-behat-step` onto a `DrupalContext` subclass. It fails when the skill's code calls a method that `HELPERS.md` doesn't publish and Mink's `RawMinkContext` doesn't declare public. It also fails when the skill names a method that is none of those, no method of its example and none of the protected and step methods it warns against. Its `PROTECTED_METHODS` and `STEP_METHODS` list those, and it fails when 1 of them stops being protected or a step.
- `docs/tests/unit/distributionArchive.test.js` fails when a skill, or a package file a skill reads, stays out of the archive.

So renaming, unpublishing or publishing a helper that a skill names fails the unit suite until the skill follows. Change both in the same pull request.
