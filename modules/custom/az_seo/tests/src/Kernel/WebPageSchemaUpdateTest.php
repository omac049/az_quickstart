<?php

namespace Drupal\Tests\az_seo\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the update that turns on the BreadcrumbList structured data.
 */
#[Group('az_seo')]
#[RunTestsInSeparateProcesses]
class WebPageSchemaUpdateTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'field',
    'token',
    'metatag',
    'schema_metatag',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $path = $this->container->get('extension.list.module')->getPath('az_seo');
    require_once $this->root . '/' . $path . '/az_seo.install';
  }

  /**
   * Tests that missing WebPage defaults are added.
   */
  public function testMissingDefaultsAreAdded(): void {
    $this->writeGlobalTags(['title' => '[current-page:title] | [site:name]']);
    az_seo_update_1130802();
    $this->assertTrue($this->container->get('module_handler')->moduleExists('schema_web_page'));
    $tags = $this->config('metatag.metatag_defaults.global')->get('tags');
    $this->assertSame('Yes', $tags['schema_web_page_breadcrumb']);
    $this->assertSame('WebPage', $tags['schema_web_page_type']);
    $this->assertSame('[current-page:title] | [site:name]', $tags['title']);
  }

  /**
   * Tests that a site's own WebPage settings are kept.
   */
  public function testExistingDefaultsAreKept(): void {
    // A site that already set these tags has the module that defines them.
    $this->container->get('module_installer')->install(['schema_web_page']);
    $this->writeGlobalTags([
      'schema_web_page_breadcrumb' => 'No',
      'schema_web_page_type' => 'AboutPage',
    ]);
    az_seo_update_1130802();
    $tags = $this->config('metatag.metatag_defaults.global')->get('tags');
    $this->assertSame('No', $tags['schema_web_page_breadcrumb']);
    $this->assertSame('AboutPage', $tags['schema_web_page_type']);
  }

  /**
   * Tests that missing global defaults are not created.
   */
  public function testMissingConfigIsNotCreated(): void {
    $this->config('metatag.metatag_defaults.global')->delete();
    az_seo_update_1130802();
    $this->assertTrue($this->container->get('module_handler')->moduleExists('schema_web_page'));
    $this->assertTrue($this->config('metatag.metatag_defaults.global')->isNew());
  }

  /**
   * Writes the tags of the global metatag defaults.
   *
   * @param array $tags
   *   The tags to store.
   */
  protected function writeGlobalTags(array $tags): void {
    $this->config('metatag.metatag_defaults.global')
      ->setData([
        'langcode' => 'en',
        'status' => TRUE,
        'dependencies' => [],
        'id' => 'global',
        'label' => 'Global',
        'tags' => $tags,
      ])
      ->save();
  }

}
