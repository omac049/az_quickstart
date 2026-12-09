<?php

namespace Drupal\Tests\az_rfi_cta\Kernel;

use Drupal\az_rfi_cta\Plugin\Block\AzRfiCtaBlock;
use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\SchemaCheckTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the RFI call to action block.
 */
#[Group('az_rfi_cta')]
#[RunTestsInSeparateProcesses]
class AzRfiCtaBlockTest extends KernelTestBase {

  use SchemaCheckTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'az_rfi_cta',
    'block',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['az_rfi_cta']);
  }

  /**
   * Tests which links the block accepts.
   */
  #[DataProvider('linkProvider')]
  public function testLinkValidation(string $link, bool $allowed): void {
    $url = AzRfiCtaBlock::toUrl($link);
    $this->assertSame($allowed, $url !== NULL);
  }

  /**
   * Provides links and whether the block may print them.
   */
  public static function linkProvider(): array {
    return [
      'site path' => ['/request-information', TRUE],
      'site path with spaces around it' => [' /request-information ', TRUE],
      'https address' => ['https://www.arizona.edu/admissions', TRUE],
      'http address' => ['http://www.arizona.edu/admissions?a=1#b', TRUE],
      'empty' => ['', FALSE],
      'javascript' => ['javascript:alert(1)', FALSE],
      'javascript, mixed case' => ['JaVaScRiPt:alert(1)', FALSE],
      'javascript, leading space' => [' javascript:alert(1)', FALSE],
      'javascript, tab inside' => ["java\tscript:alert(1)", FALSE],
      'data' => ['data:text/html,test', FALSE],
      'vbscript' => ['vbscript:test', FALSE],
      'mailto' => ['mailto:someone@example.com', FALSE],
      'ftp' => ['ftp://example.com/file', FALSE],
      'protocol relative' => ['//example.com/path', FALSE],
      'no scheme or slash' => ['example.com/path', FALSE],
      'scheme only' => ['https://', FALSE],
      'markup in address' => ['https://example.com/"><script>', FALSE],
    ];
  }

  /**
   * Tests that the block prints both versions with generated links.
   */
  public function testBuild(): void {
    $build = $this->createBlock([
      'rfi_url' => '/request-information',
      'apply_url' => 'https://www.arizona.edu/admissions',
    ])->build();

    $this->assertSame('az_rfi_cta', $build['#theme']);
    $this->assertStringEndsWith('/request-information', $build['#rfi_url']);
    $this->assertSame('https://www.arizona.edu/admissions', $build['#apply_url']);
    $this->assertSame('Request information', $build['#rfi_label']);
    $this->assertSame('Start your application', $build['#apply_label']);
    $this->assertContains('az_rfi_cta/cta', $build['#attached']['library']);
    $this->assertSame(180, $build['#attached']['drupalSettings']['azRfiCta']['expireDays']);
    $this->assertContains('config:az_rfi_cta.settings', $build['#cache']['tags']);

    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('data-az-rfi-state="rfi"', $html);
    $this->assertStringContainsString('data-az-rfi-state="apply" hidden', $html);
    $this->assertStringContainsString('href="https://www.arizona.edu/admissions"', $html);
  }

  /**
   * Tests that a stored unsafe link is never printed.
   */
  public function testUnsafeStoredLinks(): void {
    // Without a usable first link the block shows nothing.
    $build = $this->createBlock([
      'rfi_url' => 'javascript:alert(1)',
      'apply_url' => 'https://www.arizona.edu/admissions',
    ])->build();
    $this->assertArrayNotHasKey('#theme', $build);

    // An unsafe second link is left out and the rest still shows.
    $build = $this->createBlock([
      'rfi_url' => '/request-information',
      'apply_url' => 'javascript:alert(1)',
    ])->build();
    $this->assertArrayNotHasKey('#apply_url', $build);
    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringNotContainsString('javascript:', $html);
    $this->assertStringContainsString('data-az-rfi-state="apply"', $html);
  }

  /**
   * Tests that the block form refuses unsafe links.
   */
  public function testFormValidation(): void {
    $block = $this->createBlock();

    $form_state = (new FormState())->setValues([
      'rfi_url' => 'javascript:alert(1)',
      'apply_url' => 'https://www.arizona.edu/admissions',
    ]);
    $block->blockValidate([], $form_state);
    $this->assertArrayHasKey('rfi_url', $form_state->getErrors());
    $this->assertArrayNotHasKey('apply_url', $form_state->getErrors());

    $form_state = (new FormState())->setValues([
      'rfi_url' => '/request-information',
      'apply_url' => 'https://www.arizona.edu/admissions',
    ]);
    $block->blockValidate([], $form_state);
    $this->assertSame([], $form_state->getErrors());
  }

  /**
   * Tests that the settings and the block settings match their schema.
   */
  public function testConfigSchema(): void {
    $typed_config = $this->container->get('config.typed');
    $this->assertConfigSchema($typed_config, 'az_rfi_cta.settings', $this->config('az_rfi_cta.settings')->get());

    $block = $this->createBlock([
      'rfi_url' => '/request-information',
      'apply_url' => 'https://www.arizona.edu/admissions',
    ]);
    $this->assertConfigSchema($typed_config, 'block.settings.az_rfi_cta', $block->getConfiguration());
  }

  /**
   * Creates the block plugin.
   *
   * @param array $configuration
   *   The block settings to set.
   *
   * @return \Drupal\az_rfi_cta\Plugin\Block\AzRfiCtaBlock
   *   The block.
   */
  protected function createBlock(array $configuration = []): AzRfiCtaBlock {
    return $this->container->get('plugin.manager.block')->createInstance('az_rfi_cta', $configuration);
  }

}
