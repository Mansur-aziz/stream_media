<?php

namespace Drupal\stream_media\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\stream_media\Service\BackendManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Field\FieldDefinitionInterface;

/**
 * Plugin implementation of the 'stream_media' formatter.
 *
 * @FieldFormatter(
 *   id = "stream_media",
 *   label = @Translation("Stream Media Player"),
 *   field_types = {
 *     "file"
 *   }
 * )
 */
class StreamMediaFormatter extends FormatterBase implements ContainerFactoryPluginInterface {

  /**
   * The backend manager service.
   *
   * @var \Drupal\stream_media\Service\BackendManager
   */
  protected $backendManager;

  /**
   * Constructs a StreamMediaFormatter object.
   *
   * @param string $plugin_id
   *   The plugin_id for the formatter.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Field\FieldDefinitionInterface $field_definition
   *   The definition of the field to which the formatter is associated.
   * @param array $settings
   *   The formatter settings.
   * @param string $label
   *   The formatter label display setting.
   * @param string $view_mode
   *   The view mode.
   * @param array $third_party_settings
   *   Any third party settings.
   * @param \Drupal\stream_media\Service\BackendManager $backend_manager
   *   The backend manager service.
   */
  public function __construct($plugin_id, $plugin_definition, FieldDefinitionInterface $field_definition, array $settings, $label, $view_mode, array $third_party_settings, BackendManager $backend_manager) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $label, $view_mode, $third_party_settings);
    $this->backendManager = $backend_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $plugin_id,
      $plugin_definition,
      $configuration['field_definition'],
      $configuration['settings'],
      $configuration['label'],
      $configuration['view_mode'],
      $configuration['third_party_settings'],
      $container->get('stream_media.backend_manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'width' => '100%',
      'height' => 'auto',
      'autoplay' => FALSE,
      'controls' => TRUE,
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = [];
    $summary[] = $this->t('Width: @width', ['@width' => $this->getSetting('width')]);
    $summary[] = $this->t('Height: @height', ['@height' => $this->getSetting('height')]);
    $summary[] = $this->getSetting('autoplay') ? $this->t('Autoplay: Yes') : $this->t('Autoplay: No');
    $summary[] = $this->getSetting('controls') ? $this->t('Controls: Yes') : $this->t('Controls: No');
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, \Drupal\Core\Form\FormStateInterface $form_state) {
    $elements = parent::settingsForm($form, $form_state);

    $elements['width'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Width'),
      '#default_value' => $this->getSetting('width'),
      '#description' => $this->t('The width of the video player. Can be pixels or percentage.'),
    ];

    $elements['height'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Height'),
      '#default_value' => $this->getSetting('height'),
      '#description' => $this->t('The height of the video player. Use "auto" for automatic sizing.'),
    ];

    $elements['autoplay'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Autoplay'),
      '#default_value' => $this->getSetting('autoplay'),
    ];

    $elements['controls'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show controls'),
      '#default_value' => $this->getSetting('controls'),
    ];

    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $entity = $items->getEntity();

    // Check if this is a media entity
    if ($entity->getEntityTypeId() !== 'media') {
      return $elements;
    }

    // Get streaming URL from backend
    $streaming_url = $this->backendManager->getPlaybackUrl($entity);
    $status = $this->backendManager->getStatus($entity);

    if (!$streaming_url && $status !== 'ready') {
      // Video not yet processed
      $elements[0] = [
        '#markup' => '<div class="stream-media-processing">' . $this->t('Video is being processed... Status: @status', ['@status' => $status]) . '</div>',
      ];
      return $elements;
    }

    if ($streaming_url) {
      $elements[0] = [
        '#theme' => 'stream_media_player',
        '#url' => $streaming_url,
        '#poster' => NULL,
        '#width' => $this->getSetting('width'),
        '#height' => $this->getSetting('height'),
        '#attributes' => [
          'autoplay' => $this->getSetting('autoplay'),
          'controls' => $this->getSetting('controls'),
        ],
        '#attached' => [
          'library' => [
            'stream_media/videojs',
          ],
        ],
      ];
    }

    return $elements;
  }

}
