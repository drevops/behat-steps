<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Call\Attribute;

/**
 * Marks a step that receives its tokens naming saved values as written.
 *
 * A saved value can come from the site under test. A step whose argument is
 * parsed as code or as a command line replaces the tokens itself, in a form
 * its parser reads as data.
 *
 * @see \DrevOps\BehatSteps\Extension\Call\SavedValueFilter
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final readonly class KeepSavedValueTokens {}
