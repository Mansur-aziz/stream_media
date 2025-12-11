<?php

namespace Drupal\stream_media\Plugin\QueueWorker;

use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\stream_media\Service\BackendManager;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Processes video encoding queue items.
 *
 * @QueueWorker(
 *   id = "stream_media_queue",
 *   title = @Translation("Stream Media Processing Queue"),
 *   cron = {"time" = 60}
 * )
 */
class StreamMediaQueue extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  /**
   * The backend manager service.
   *
   * @var \Drupal\stream_media\Service\BackendManager
   */
  protected $backendManager;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a StreamMediaQueue object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\stream_media\Service\BackendManager $backend_manager
   *   The backend manager service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, BackendManager $backend_manager, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->backendManager = $backend_manager;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('stream_media.backend_manager'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function processItem($data) {
    if (empty($data['media_id'])) {
      return;
    }

    $media_storage = $this->entityTypeManager->getStorage('media');
    $media = $media_storage->load($data['media_id']);

    if (!$media) {
      return;
    }

    // Process the video using the backend manager
    $this->backendManager->processMedia($media);
  }

}
