<?php

namespace Drupal\stream_media\Plugin;

use Drupal\Component\Plugin\PluginBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\media\MediaInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Base class for Stream Media backend plugins.
 */
abstract class StreamMediaBackendBase extends PluginBase implements StreamMediaBackendInterface, ContainerFactoryPluginInterface {

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * The file URL generator.
   *
   * @var \Drupal\Core\File\FileUrlGeneratorInterface
   */
  protected $fileUrlGenerator;

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, LoggerChannelFactoryInterface $logger_factory, FileSystemInterface $file_system, FileUrlGeneratorInterface $file_url_generator) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->loggerFactory = $logger_factory;
    $this->fileSystem = $file_system;
    $this->fileUrlGenerator = $file_url_generator;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('logger.factory'),
      $container->get('file_system'),
      $container->get('file_url_generator')
    );
  }

  /**
   * Get the source video file from media entity.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   *
   * @return \Drupal\file\FileInterface|null
   *   The file entity or NULL.
   */
  protected function getSourceFile(MediaInterface $media) {
    $source = $media->getSource();
    $source_field = $source->getConfiguration()['source_field'];
    
    if (!$media->hasField($source_field)) {
      return NULL;
    }
    
    $file = $media->get($source_field)->entity;
    return $file;
  }

  /**
   * Get or create the streaming status field value.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   * @param string $field_name
   *   The field name to check/create.
   *
   * @return mixed
   *   Field value or NULL.
   */
  protected function getStreamingField(MediaInterface $media, $field_name) {
    if ($media->hasField($field_name)) {
      return $media->get($field_name)->value;
    }
    return NULL;
  }

  /**
   * Set streaming field value on media entity.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   * @param string $field_name
   *   The field name.
   * @param mixed $value
   *   The value to set.
   */
  protected function setStreamingField(MediaInterface $media, $field_name, $value) {
    if ($media->hasField($field_name)) {
      $media->set($field_name, $value);
      $media->save();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, array $config) {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array $form, array $values) {
    return [];
  }

}
