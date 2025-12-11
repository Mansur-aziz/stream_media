<?php

namespace Drupal\stream_media\Service;

use Drupal\stream_media\Plugin\StreamMediaBackendPluginManager;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\media\MediaInterface;

/**
 * Service for managing streaming backends.
 */
class BackendManager {

  /**
   * The plugin manager.
   *
   * @var \Drupal\stream_media\Plugin\StreamMediaBackendPluginManager
   */
  protected $pluginManager;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * Constructs a BackendManager object.
   *
   * @param \Drupal\stream_media\Plugin\StreamMediaBackendPluginManager $plugin_manager
   *   The plugin manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(StreamMediaBackendPluginManager $plugin_manager, ConfigFactoryInterface $config_factory, LoggerChannelFactoryInterface $logger_factory) {
    $this->pluginManager = $plugin_manager;
    $this->configFactory = $config_factory;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * Get the active backend plugin instance.
   *
   * @return \Drupal\stream_media\Plugin\StreamMediaBackendInterface|null
   *   The active backend plugin or NULL.
   */
  public function getActiveBackend() {
    $config = $this->configFactory->get('stream_media.settings');
    $backend_id = $config->get('backend');
    
    if (!$backend_id) {
      return NULL;
    }
    
    try {
      $backend_config = $config->get('backend_config') ?: [];
      return $this->pluginManager->createInstance($backend_id, $backend_config);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('stream_media')->error('Failed to load backend @id: @message', [
        '@id' => $backend_id,
        '@message' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

  /**
   * Get all available backend plugins.
   *
   * @return array
   *   Array of plugin definitions keyed by plugin ID.
   */
  public function getAvailableBackends() {
    return $this->pluginManager->getDefinitions();
  }

  /**
   * Process a media entity with the active backend.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity to process.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function processMedia(MediaInterface $media) {
    $backend = $this->getActiveBackend();
    
    if (!$backend) {
      $this->loggerFactory->get('stream_media')->error('No active backend configured');
      return FALSE;
    }
    
    // Upload first
    if (!$backend->upload($media)) {
      return FALSE;
    }
    
    // Then process
    return $backend->process($media);
  }

  /**
   * Get playback URL for a media entity.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   *
   * @return string|null
   *   The playback URL or NULL.
   */
  public function getPlaybackUrl(MediaInterface $media) {
    $backend = $this->getActiveBackend();
    
    if (!$backend) {
      return NULL;
    }
    
    return $backend->getPlaybackUrl($media);
  }

  /**
   * Get processing status for a media entity.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   *
   * @return string
   *   The status string.
   */
  public function getStatus(MediaInterface $media) {
    $backend = $this->getActiveBackend();
    
    if (!$backend) {
      return 'unknown';
    }
    
    return $backend->getStatus($media);
  }

}
