<?php

namespace Drupal\az_rfi_cta\Plugin\Block;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Request-info call to action that switches to Apply after the RFI is sent.
 */
#[Block(
  id: 'az_rfi_cta',
  admin_label: new TranslatableMarkup('RFI call to action'),
  category: new TranslatableMarkup('Quickstart'),
)]
class AzRfiCtaBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The configuration keys that hold a link.
   */
  const URL_KEYS = ['rfi_url', 'apply_url'];

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new static($configuration, $plugin_id, $plugin_definition);
    $instance->configFactory = $container->get('config.factory');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'rfi_heading' => 'Interested in studying with us?',
      'rfi_text' => 'Tell us a little about yourself and we will send you program details, costs and deadlines.',
      'rfi_label' => 'Request information',
      'rfi_url' => '',
      'apply_heading' => 'Thanks for your interest. Ready for the next step?',
      'apply_text' => 'Your information is on its way. When you are ready, start your application.',
      'apply_label' => 'Start your application',
      'apply_url' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $link_help = $this->t('A path on this site that starts with a slash, such as /request-information, or a full web address that starts with https://.');
    $fields = [
      'rfi_heading' => [$this->t('Before RFI: heading'), 'textfield'],
      'rfi_text' => [$this->t('Before RFI: text'), 'textarea'],
      'rfi_label' => [$this->t('Before RFI: button label'), 'textfield'],
      'rfi_url' => [$this->t('Before RFI: button link'), 'textfield'],
      'apply_heading' => [$this->t('After RFI: heading'), 'textfield'],
      'apply_text' => [$this->t('After RFI: text'), 'textarea'],
      'apply_label' => [$this->t('After RFI: button label'), 'textfield'],
      'apply_url' => [$this->t('After RFI: button link'), 'textfield'],
    ];
    foreach ($fields as $key => [$title, $type]) {
      $form[$key] = [
        '#type' => $type,
        '#title' => $title,
        '#default_value' => $this->configuration[$key],
        '#required' => !str_ends_with($key, '_text'),
      ];
      if (in_array($key, self::URL_KEYS, TRUE)) {
        $form[$key]['#description'] = $link_help;
        $form[$key]['#maxlength'] = 2048;
      }
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    foreach (self::URL_KEYS as $key) {
      $value = trim((string) $form_state->getValue($key));
      if ($value !== '' && !static::toUrl($value)) {
        $form_state->setErrorByName($key, $this->t('Enter a path on this site that starts with a slash, or a full web address that starts with https:// or http://.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    foreach (array_keys($this->defaultConfiguration()) as $key) {
      if ($form_state->hasValue($key)) {
        $value = $form_state->getValue($key);
        $this->configuration[$key] = in_array($key, self::URL_KEYS, TRUE) ? trim((string) $value) : $value;
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $settings = $this->configFactory->get('az_rfi_cta.settings');
    $cacheability = CacheableMetadata::createFromObject($settings);

    $build = ['#theme' => 'az_rfi_cta'];
    foreach (['rfi', 'apply'] as $state) {
      foreach (['heading', 'text', 'label'] as $part) {
        $build['#' . $state . '_' . $part] = $this->configuration[$state . '_' . $part];
      }
      // Links are rebuilt on every render so that only safe ones are printed.
      $url = static::toUrl((string) $this->configuration[$state . '_url']);
      if ($url) {
        $generated = $url->toString(TRUE);
        $cacheability->addCacheableDependency($generated);
        $build['#' . $state . '_url'] = $generated->getGeneratedUrl();
      }
    }

    // Without a working first link there is nothing useful to show.
    if (empty($build['#rfi_url'])) {
      $build = [];
    }
    else {
      $build['#attached']['library'][] = 'az_rfi_cta/cta';
      $build['#attached']['drupalSettings']['azRfiCta']['expireDays'] = (int) $settings->get('expire_days');
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Turns a configured link into a URL object, if it is safe to print.
   *
   * Only paths on this site and absolute http or https addresses are
   * accepted. Anything else, such as javascript: or data: links, is refused.
   *
   * @param string $value
   *   The configured link.
   *
   * @return \Drupal\Core\Url|null
   *   The URL, or NULL when the value is empty or not allowed.
   */
  public static function toUrl(string $value): ?Url {
    $value = trim($value);
    if ($value === '') {
      return NULL;
    }
    try {
      if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
        return Url::fromUserInput($value);
      }
      $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
      if (in_array($scheme, ['http', 'https'], TRUE) && UrlHelper::isValid($value, TRUE)) {
        return Url::fromUri($value);
      }
    }
    catch (\InvalidArgumentException) {
      // Fall through: the value is not a usable link.
    }
    return NULL;
  }

}
