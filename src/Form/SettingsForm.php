<?php

namespace Drupal\stream_media\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\stream_media\Service\BackendManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure Stream Media settings.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * The backend manager service.
   *
   * @var \Drupal\stream_media\Service\BackendManager
   */
  protected $backendManager;

  /**
   * Constructs a SettingsForm object.
   *
   * @param \Drupal\stream_media\Service\BackendManager $backend_manager
   *   The backend manager service.
   */
  public function __construct(BackendManager $backend_manager) {
    $this->backendManager = $backend_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('stream_media.backend_manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['stream_media.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'stream_media_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('stream_media.settings');
    
    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable automatic video processing'),
      '#description' => $this->t('When enabled, videos will be automatically processed when uploaded through Media entities.'),
      '#default_value' => $config->get('enabled'),
    ];
    
    // Get available backends
    $backends = $this->backendManager->getAvailableBackends();
    $backend_options = [];
    
    foreach ($backends as $id => $definition) {
      $backend_options[$id] = $definition['label'];
    }
    
    $form['backend'] = [
      '#type' => 'select',
      '#title' => $this->t('Streaming Backend'),
      '#description' => $this->t('Select which backend to use for video processing.'),
      '#options' => $backend_options,
      '#default_value' => $config->get('backend'),
      '#required' => TRUE,
      '#ajax' => [
        'callback' => '::backendConfigCallback',
        'wrapper' => 'backend-config-wrapper',
      ],
    ];
    
    $form['backend_config'] = [
      '#type' => 'container',
      '#prefix' => '<div id="backend-config-wrapper">',
      '#suffix' => '</div>',
      '#tree' => TRUE,
    ];
    
    // Get selected backend
    $selected_backend = $form_state->getValue('backend') ?: $config->get('backend');
    
    if ($selected_backend && isset($backends[$selected_backend])) {
      $backend_instance = $this->backendManager->getActiveBackend();
      
      if ($backend_instance) {
        $backend_config = $config->get('backend_config') ?: [];
        $form['backend_config'] += $backend_instance->buildConfigurationForm($form, $backend_config);
      }
    }
    
    // Display backend descriptions
    if (!empty($backends)) {
      $form['backend_descriptions'] = [
        '#type' => 'details',
        '#title' => $this->t('Available Backends'),
        '#open' => FALSE,
      ];
      
      foreach ($backends as $id => $definition) {
        $form['backend_descriptions'][$id] = [
          '#type' => 'item',
          '#title' => $definition['label'],
          '#markup' => $definition['description'],
        ];
      }
    }
    
    return parent::buildForm($form, $form_state);
  }

  /**
   * AJAX callback for backend configuration.
   */
  public function backendConfigCallback(array &$form, FormStateInterface $form_state) {
    return $form['backend_config'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    
    $backend_id = $form_state->getValue('backend');
    $backend_config = $form_state->getValue('backend_config');
    
    if ($backend_id) {
      $backend = $this->backendManager->getActiveBackend();
      
      if ($backend) {
        $errors = $backend->validateConfigurationForm($form, $backend_config);
        
        foreach ($errors as $error) {
          $form_state->setErrorByName('backend_config', $error);
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('stream_media.settings')
      ->set('enabled', $form_state->getValue('enabled'))
      ->set('backend', $form_state->getValue('backend'))
      ->set('backend_config', $form_state->getValue('backend_config'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
