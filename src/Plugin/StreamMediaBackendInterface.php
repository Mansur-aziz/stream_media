<?php

namespace Drupal\stream_media\Plugin;

use Drupal\Component\Plugin\PluginInspectionInterface;
use Drupal\media\MediaInterface;

/**
 * Interface for Stream Media backend plugins.
 */
interface StreamMediaBackendInterface extends PluginInspectionInterface {

  /**
   * Upload and store the video file.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity containing the video.
   *
   * @return bool
   *   TRUE if upload successful, FALSE otherwise.
   */
  public function upload(MediaInterface $media);

  /**
   * Process the video (transcode, generate HLS/DASH segments, etc.).
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity containing the video.
   *
   * @return bool
   *   TRUE if processing successful, FALSE otherwise.
   */
  public function process(MediaInterface $media);

  /**
   * Get the playback URL for the processed video.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity containing the video.
   *
   * @return string|null
   *   The streaming URL, or NULL if not available.
   */
  public function getPlaybackUrl(MediaInterface $media);

  /**
   * Get the current processing status.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity containing the video.
   *
   * @return string
   *   Status string: 'pending', 'processing', 'ready', 'failed'.
   */
  public function getStatus(MediaInterface $media);

  /**
   * Get backend-specific configuration form.
   *
   * @param array $form
   *   The form array.
   * @param array $config
   *   Current configuration values.
   *
   * @return array
   *   Form elements array.
   */
  public function buildConfigurationForm(array $form, array $config);

  /**
   * Validate backend configuration.
   *
   * @param array $form
   *   The form array.
   * @param array $values
   *   Form values to validate.
   *
   * @return array
   *   Array of validation errors, empty if valid.
   */
  public function validateConfigurationForm(array $form, array $values);

}
