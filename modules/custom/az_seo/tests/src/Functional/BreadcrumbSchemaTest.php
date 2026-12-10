<?php

namespace Drupal\Tests\az_seo\Functional;

use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the BreadcrumbList structured data.
 */
#[Group('az_seo')]
#[RunTestsInSeparateProcesses]
class BreadcrumbSchemaTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $profile = 'az_quickstart';

  /**
   * {@inheritdoc}
   */
  protected $strictConfigSchema = FALSE;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'az_barrio';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'az_flexible_page',
    'az_news',
    'az_seo',
  ];

  /**
   * Tests the breadcrumb data of a page below a linked parent page.
   */
  public function testLinkedBreadcrumb(): void {
    $this->createNode([
      'type' => 'az_flexible_page',
      'title' => 'Parent page',
      'path' => ['alias' => '/schema-parent', 'pathauto' => FALSE],
    ]);
    $child = $this->createNode([
      'type' => 'az_flexible_page',
      'title' => 'Child page',
      'path' => ['alias' => '/schema-parent/child', 'pathauto' => FALSE],
    ]);

    $this->drupalGet($child->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $items = $this->getBreadcrumbItems();

    $this->assertSame([1, 2, 3], array_column($items, 'position'));
    $this->assertSame($this->buildUrl('schema-parent'), $items[1]['item']);
    $this->assertSame('Child page', (string) $items[2]['name']);
    $this->assertSame($this->buildUrl('schema-parent/child'), $items[2]['item']);
  }

  /**
   * Tests that a crumb without a link is left out of the breadcrumb data.
   */
  public function testUnlinkedBreadcrumb(): void {
    // No page exists at /schema-section, so that crumb is plain text.
    $child = $this->createNode([
      'type' => 'az_flexible_page',
      'title' => 'Orphan page',
      'path' => ['alias' => '/schema-section/orphan', 'pathauto' => FALSE],
    ]);

    $this->drupalGet($child->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $items = $this->getBreadcrumbItems();
    $page_url = $this->buildUrl('schema-section/orphan');

    $this->assertSame([1, 2], array_column($items, 'position'));
    $this->assertSame('Orphan page', (string) $items[1]['name']);
    $this->assertSame($page_url, $items[1]['item']);
    // Only the last crumb may point at the page itself.
    $this->assertNotSame($page_url, $items[0]['item']);
  }

  /**
   * Tests pages that get no BreadcrumbList, and the title segment setting.
   */
  public function testBreadcrumbEdgeCases(): void {
    $this->createNode([
      'type' => 'az_flexible_page',
      'title' => 'Section parent',
      'path' => ['alias' => '/schema-top', 'pathauto' => FALSE],
    ]);
    // No page exists at /schema-top/section, so that crumb is plain text.
    $page = $this->createNode([
      'type' => 'az_flexible_page',
      'title' => 'Deep page',
      'path' => ['alias' => '/schema-top/section/deep', 'pathauto' => FALSE],
    ]);
    $home = $this->createNode([
      'type' => 'az_flexible_page',
      'title' => 'Home',
    ]);
    $this->config('system.site')->set('page.front', '/node/' . $home->id())->save();

    // The front page has a one-crumb trail, so it gets no breadcrumb data,
    // not even an empty list.
    $this->drupalGet('<front>');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertNoBreadcrumbData('Front page');

    // Error pages get no breadcrumb data.
    $this->drupalGet('schema-does-not-exist');
    $this->assertSession()->statusCodeEquals(404);
    $this->assertNoBreadcrumbData('404 page');
    $this->drupalGet('admin');
    $this->assertSession()->statusCodeEquals(403);
    $this->assertNoBreadcrumbData('403 page');

    // With the title segment on, the page itself is the last crumb.
    $this->drupalGet($page->toUrl());
    $items = $this->getBreadcrumbItems();
    $this->assertSame(['Home', 'Section parent', 'Deep page'], array_map('strval', array_column($items, 'name')));

    // With the title segment off, the plain-text section crumb would be last
    // and would point at the page itself, so it is left out too.
    $this->config('easy_breadcrumb.settings')->set('include_title_segment', FALSE)->save();
    $this->drupalGet($page->toUrl());
    $items = $this->getBreadcrumbItems();
    $this->assertSame(['Home', 'Section parent'], array_map('strval', array_column($items, 'name')));
    $this->assertSame([1, 2], array_column($items, 'position'));
    $this->assertSame($this->buildUrl('schema-top'), $items[1]['item']);

    // A listing then has only the Home crumb left, so it gets no list.
    $this->drupalGet('news');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertNoBreadcrumbData('News listing with the title segment off');

    // Turning the setting back on brings the list back.
    $this->config('easy_breadcrumb.settings')->set('include_title_segment', TRUE)->save();
    $this->drupalGet('news');
    $this->assertSame(['Home', 'News'], array_map('strval', array_column($this->getBreadcrumbItems(), 'name')));
  }

  /**
   * Asserts that the page has no breadcrumb structured data at all.
   *
   * @param string $label
   *   A label for the page, used in assertion messages.
   */
  protected function assertNoBreadcrumbData(string $label): void {
    foreach ($this->xpath('//script[@type="application/ld+json"]') as $script) {
      $data = json_decode($script->getHtml(), TRUE);
      $this->assertIsArray($data, "$label: the JSON-LD is valid JSON.");
      $this->assertNull($this->findBreadcrumbList($data), "$label has no BreadcrumbList.");
      foreach ($data['@graph'] ?? [$data] as $node) {
        $this->assertArrayNotHasKey('breadcrumb', $node, "$label has no breadcrumb key.");
      }
    }
  }

  /**
   * Gets the BreadcrumbList items from the page's JSON-LD.
   *
   * @return array
   *   The list items, in order.
   */
  protected function getBreadcrumbItems(): array {
    $scripts = $this->xpath('//script[@type="application/ld+json"]');
    $this->assertNotEmpty($scripts, 'The page has JSON-LD structured data.');
    foreach ($scripts as $script) {
      $data = json_decode($script->getHtml(), TRUE);
      $this->assertIsArray($data, 'The JSON-LD is valid JSON.');
      $list = $this->findBreadcrumbList($data);
      if ($list) {
        return array_values($list['itemListElement']);
      }
    }
    $this->fail('The page has no BreadcrumbList structured data.');
  }

  /**
   * Finds the BreadcrumbList in decoded JSON-LD.
   *
   * @param array $data
   *   The decoded JSON-LD, or a part of it.
   *
   * @return array|null
   *   The BreadcrumbList, or NULL if there is none.
   */
  protected function findBreadcrumbList(array $data): ?array {
    if (($data['@type'] ?? NULL) === 'BreadcrumbList' && isset($data['itemListElement'])) {
      return $data;
    }
    foreach ($data as $value) {
      if (is_array($value) && ($found = $this->findBreadcrumbList($value))) {
        return $found;
      }
    }
    return NULL;
  }

}
