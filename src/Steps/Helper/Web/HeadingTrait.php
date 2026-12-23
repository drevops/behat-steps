<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Element\TraversableElement;

/**
 * Finds a heading by its text within the page or an element of it.
 */
trait HeadingTrait {

  /**
   * Find a heading whose text matches exactly.
   *
   * Any `h1` to `h6` element counts, and whitespace around its text is
   * ignored.
   *
   * @param \Behat\Mink\Element\TraversableElement $container
   *   The element to search within, such as the page or a region.
   * @param string $heading
   *   The heading text.
   *
   * @return \Behat\Mink\Element\NodeElement|null
   *   The first matching heading, or NULL when the container holds none.
   */
  public function headingFind(TraversableElement $container, string $heading): ?NodeElement {
    foreach ($container->findAll('css', 'h1, h2, h3, h4, h5, h6') as $element) {
      if (trim($element->getText()) === $heading) {
        return $element;
      }
    }

    return NULL;
  }

  /**
   * Find a heading whose text matches exactly and whose level is the given one.
   *
   * Any `h1` to `h6` element and any element with the `heading` role counts,
   * unless another role replaces it. A valid `aria-level` sets the level. An
   * `h1` to `h6` element without one has the level of its tag, and any other
   * element has the level 2, the ARIA default.
   *
   * @param \Behat\Mink\Element\TraversableElement $container
   *   The element to search within, such as the page or a region.
   * @param string $heading
   *   The heading text. Whitespace around the element's text is ignored.
   * @param int $level
   *   The heading level.
   *
   * @return \Behat\Mink\Element\NodeElement|null
   *   The first matching heading, or NULL when the container holds none.
   */
  public function headingFindWithLevel(TraversableElement $container, string $heading, int $level): ?NodeElement {
    // A role matches in any case and a CSS attribute selector doesn't, so the
    // role is compared in PHP.
    foreach ($container->findAll('css', 'h1, h2, h3, h4, h5, h6, [role]') as $element) {
      if (trim($element->getText()) === $heading && $this->headingResolveLevel($element) === $level) {
        return $element;
      }
    }

    return NULL;
  }

  /**
   * Resolve the level of a heading from its tag, role and `aria-level`.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The element.
   *
   * @return int|null
   *   The level, or NULL when the element's role is not a heading.
   */
  protected function headingResolveLevel(NodeElement $element): ?int {
    $is_native = preg_match('/^h([1-6])$/i', $element->getTagName(), $matches) === 1;
    $role = strtolower(trim((string) $element->getAttribute('role')));

    // The first role applies when the attribute lists several.
    $role = (string) strtok($role, " \t\r\n\f");

    if ($role !== 'heading' && (!$is_native || $role !== '')) {
      return NULL;
    }

    $level = trim((string) $element->getAttribute('aria-level'));

    if (ctype_digit($level) && (int) $level > 0) {
      return (int) $level;
    }

    return $is_native ? (int) $matches[1] : 2;
  }

}
