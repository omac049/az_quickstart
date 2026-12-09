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
