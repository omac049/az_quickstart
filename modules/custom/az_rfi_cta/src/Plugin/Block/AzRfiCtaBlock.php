<?php

namespace Drupal\az_rfi_cta\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Request-info call to action that switches to Apply after the RFI is sent.
 */
#[Block(
  id: 'az_rfi_cta',
  admin_label: new TranslatableMarkup('RFI call to action'),
  category: new TranslatableMarkup('Quickstart'),
)]
class AzRfiCtaBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'rfi_heading' => 'Interested in studying with us?',
      'rfi_text' => 'Tell us a little about yourself and we will send you program details, costs and deadlines.',
      'rfi_label' => 'Request information',
      'rfi_url' => '/form/az-rfi',
      'apply_heading' => 'Thanks for your interest. Ready for the next step?',
      'apply_text' => 'Your information is on its way. When you are ready, start your application.',
      'apply_label' => 'Start your application',
      'apply_url' => 'https://www.arizona.edu/admissions',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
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
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    foreach (array_keys($this->defaultConfiguration()) as $key) {
      if ($form_state->hasValue($key)) {
        $this->configuration[$key] = $form_state->getValue($key);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = ['#theme' => 'az_rfi_cta'];
    foreach (array_keys($this->defaultConfiguration()) as $key) {
      if (!str_starts_with($key, 'rfi_') && !str_starts_with($key, 'apply_')) {
        continue;
      }
      $build['#' . $key] = $this->configuration[$key];
    }
    $build['#attached']['library'][] = 'az_rfi_cta/cta';
    return $build;
  }

}
