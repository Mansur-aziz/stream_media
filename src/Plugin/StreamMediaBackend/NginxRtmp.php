<?php

namespace Drupal\stream_media\Plugin\StreamMediaBackend;

use Drupal\stream_media\Plugin\StreamMediaBackendBase;
use Drupal\media\MediaInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Nginx RTMP backend for video streaming.
 *
 * @StreamMediaBackend(
 *   id = "nginx_rtmp",
 *   label = @Translation("Nginx RTMP"),
 *   description = @Translation("Use Nginx with RTMP module for HLS streaming. Requires Nginx with nginx-rtmp-module.")
 * )
 */
class NginxRtmp extends StreamMediaBackendBase {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function upload(MediaInterface $media) {
    $file = $this->getSourceFile($media);
    
    if (!$file) {
      $this->loggerFactory->get('stream_media')->error('No source file found for media @id', [
        '@id' => $media->id(),
      ]);
      return FALSE;
    }

    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function process(MediaInterface $media) {
    $file = $this->getSourceFile($media);
    
    if (!$file) {
      return FALSE;
    }

    $config = $this->configuration;
    $hls_directory = $config['hls_directory'] ?? '/var/www/hls';
    $base_url = $config['base_url'] ?? 'https://example.com';
    
    $media_id = $media->id();
    $source_path = $this->fileSystem->realpath($file->getFileUri());
    
    // Create HLS output directory
    $output_dir = $hls_directory . '/' . $media_id;
    if (!is_dir($output_dir)) {
      mkdir($output_dir, 0755, TRUE);
    }
    
    // Set status to processing
    $this->setStreamingField($media, 'field_streaming_status', 'processing');
    
    // Copy video file to HLS directory
    // Nginx RTMP module will automatically generate HLS segments
    $destination = $output_dir . '/source.mp4';
    
    if (!copy($source_path, $destination)) {
      $this->loggerFactory->get('stream_media')->error('Failed to copy video file for media @id', [
        '@id' => $media->id(),
      ]);
      $this->setStreamingField($media, 'field_streaming_status', 'failed');
      return FALSE;
    }
    
    // Construct HLS playlist URL
    $playlist_url = $base_url . '/hls/' . $media_id . '/index.m3u8';
    
    // Store streaming URL
    $this->setStreamingField($media, 'field_streaming_url', $playlist_url);
    $this->setStreamingField($media, 'field_streaming_status', 'ready');
    
    $this->loggerFactory->get('stream_media')->info('Successfully processed media @id with Nginx RTMP', [
      '@id' => $media->id(),
    ]);
    
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function getPlaybackUrl(MediaInterface $media) {
    return $this->getStreamingField($media, 'field_streaming_url');
  }

  /**
   * {@inheritdoc}
   */
  public function getStatus(MediaInterface $media) {
    $status = $this->getStreamingField($media, 'field_streaming_status');
    return $status ?: 'pending';
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, array $config) {
    $form['hls_directory'] = [
      '#type' => 'textfield',
      '#title' => $this->t('HLS Directory'),
      '#description' => $this->t('Absolute path to the directory where Nginx serves HLS files from. Example: /var/www/hls'),
      '#default_value' => $config['hls_directory'] ?? '/var/www/hls',
      '#required' => TRUE,
    ];
    
    $form['base_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Base URL'),
      '#description' => $this->t('The base URL where HLS files are accessible. Example: https://example.com'),
      '#default_value' => $config['base_url'] ?? '',
      '#required' => TRUE,
    ];
    
    $form['nginx_config'] = [
      '#type' => 'details',
      '#title' => $this->t('Nginx Configuration Example'),
      '#open' => FALSE,
    ];
    
    $form['nginx_config']['example'] = [
      '#type' => 'markup',
      '#markup' => '<pre>' . $this->t('
# Add to your nginx.conf:

rtmp {
    server {
        listen 1935;
        application live {
            live on;
            hls on;
            hls_path /var/www/hls;
            hls_fragment 3s;
            hls_playlist_length 60s;
        }
    }
}

http {
    server {
        listen 80;
        
        location /hls {
            types {
                application/vnd.apple.mpegurl m3u8;
                video/mp2t ts;
            }
            root /var/www;
            add_header Cache-Control no-cache;
            add_header Access-Control-Allow-Origin *;
        }
    }
}
') . '</pre>',
    ];
    
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array $form, array $values) {
    $errors = [];
    
    // Check if HLS directory exists and is writable
    if (!empty($values['hls_directory'])) {
      if (!is_dir($values['hls_directory'])) {
        $errors[] = $this->t('HLS directory does not exist: @dir', ['@dir' => $values['hls_directory']]);
      }
      elseif (!is_writable($values['hls_directory'])) {
        $errors[] = $this->t('HLS directory is not writable: @dir', ['@dir' => $values['hls_directory']]);
      }
    }
    
    // Validate base URL
    if (!empty($values['base_url']) && !filter_var($values['base_url'], FILTER_VALIDATE_URL)) {
      $errors[] = $this->t('Base URL is not a valid URL.');
    }
    
    return $errors;
  }

}
