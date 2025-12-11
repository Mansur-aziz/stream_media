<?php

namespace Drupal\stream_media\Plugin\StreamMediaBackend;

use Drupal\stream_media\Plugin\StreamMediaBackendBase;
use Drupal\media\MediaInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\File\FileSystemInterface;

/**
 * Local FFmpeg backend for video processing.
 *
 * @StreamMediaBackend(
 *   id = "local_ffmpeg",
 *   label = @Translation("Local FFmpeg"),
 *   description = @Translation("Process videos locally using FFmpeg and generate HLS segments.")
 * )
 */
class LocalFfmpeg extends StreamMediaBackendBase {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function upload(MediaInterface $media) {
    // For local backend, the file is already uploaded via Drupal's file system
    $file = $this->getSourceFile($media);
    
    if (!$file) {
      $this->loggerFactory->get('stream_media')->error('No source file found for media @id', [
        '@id' => $media->id(),
      ]);
      return FALSE;
    }

    $this->loggerFactory->get('stream_media')->info('Video file ready for processing: @uri', [
      '@uri' => $file->getFileUri(),
    ]);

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
    $ffmpeg_path = $config['ffmpeg_path'] ?? '/usr/bin/ffmpeg';
    $output_dir = $config['output_directory'] ?? 'public://stream-media';
    $enable_qualities = $config['enable_quality_levels'] ?? FALSE;
    $segment_duration = $config['hls_segment_duration'] ?? 10;
    
    // Ensure output directory exists
    $this->fileSystem->prepareDirectory($output_dir, FileSystemInterface::CREATE_DIRECTORY);
    
    $source_path = $this->fileSystem->realpath($file->getFileUri());
    $media_id = $media->id();
    
    // Create output directory for this video
    $video_output_dir = $output_dir . '/' . $media_id;
    $this->fileSystem->prepareDirectory($video_output_dir, FileSystemInterface::CREATE_DIRECTORY);
    $video_output_path = $this->fileSystem->realpath($video_output_dir);
    
    // Set status to processing
    $this->setStreamingField($media, 'field_streaming_status', 'processing');
    
    $this->loggerFactory->get('stream_media')->info('Processing video for media @id with quality levels: @quality', [
      '@id' => $media->id(),
      '@quality' => $enable_qualities ? 'enabled' : 'disabled',
    ]);
    
    if ($enable_qualities) {
      // Multi-quality HLS with adaptive streaming
      $result = $this->processMultiQuality($ffmpeg_path, $source_path, $video_output_path, $segment_duration, $media_id);
    }
    else {
      // Single quality (original)
      $result = $this->processSingleQuality($ffmpeg_path, $source_path, $video_output_path, $segment_duration, $media_id);
    }
    
    if (!$result) {
      $this->setStreamingField($media, 'field_streaming_status', 'failed');
      return FALSE;
    }
    
    // Store the playlist URL
    $playlist_uri = $video_output_dir . '/master.m3u8';
    $playlist_url = $this->fileUrlGenerator->generateAbsoluteString($playlist_uri);
    $this->setStreamingField($media, 'field_streaming_url', $playlist_url);
    $this->setStreamingField($media, 'field_streaming_status', 'ready');
    
    $this->loggerFactory->get('stream_media')->info('Successfully processed media @id', [
      '@id' => $media->id(),
    ]);
    
    return TRUE;
  }

  /**
   * Process video with single quality.
   */
  protected function processSingleQuality($ffmpeg_path, $source_path, $output_path, $segment_duration, $media_id) {
    $playlist_path = $output_path . '/playlist.m3u8';
    $master_path = $output_path . '/master.m3u8';
    
    $command = sprintf(
      '%s -i %s -c:v libx264 -c:a aac -b:v 2000k -b:a 128k -vf "scale=-2:720" -f hls -hls_time %d -hls_list_size 0 -hls_segment_filename %s %s 2>&1',
      escapeshellarg($ffmpeg_path),
      escapeshellarg($source_path),
      $segment_duration,
      escapeshellarg($output_path . '/segment_%03d.ts'),
      escapeshellarg($playlist_path)
    );
    
    $this->loggerFactory->get('stream_media')->info('Executing FFmpeg command for media @id', [
      '@id' => $media_id,
    ]);
    
    exec($command, $output, $return_var);
    
    if ($return_var !== 0) {
      $this->loggerFactory->get('stream_media')->error('FFmpeg processing failed for media @id: @output', [
        '@id' => $media_id,
        '@output' => implode("\n", $output),
      ]);
      return FALSE;
    }
    
    // Create master playlist pointing to single quality
    $master_content = "#EXTM3U\n";
    $master_content .= "#EXT-X-VERSION:3\n";
    $master_content .= "#EXT-X-STREAM-INF:BANDWIDTH=2000000,RESOLUTION=1280x720\n";
    $master_content .= "playlist.m3u8\n";
    file_put_contents($master_path, $master_content);
    
    return TRUE;
  }

  /**
   * Process video with multiple quality levels.
   */
  protected function processMultiQuality($ffmpeg_path, $source_path, $output_path, $segment_duration, $media_id) {
    // Define quality levels: 1080p, 720p, 480p, 360p
    $qualities = [
      '1080p' => ['width' => 1920, 'height' => 1080, 'bitrate' => '5000k', 'audio' => '192k'],
      '720p' => ['width' => 1280, 'height' => 720, 'bitrate' => '2800k', 'audio' => '128k'],
      '480p' => ['width' => 854, 'height' => 480, 'bitrate' => '1400k', 'audio' => '128k'],
      '360p' => ['width' => 640, 'height' => 360, 'bitrate' => '800k', 'audio' => '96k'],
    ];
    
    $master_content = "#EXTM3U\n#EXT-X-VERSION:3\n";
    
    foreach ($qualities as $quality => $params) {
      $playlist_file = "playlist_{$quality}.m3u8";
      $playlist_path = $output_path . '/' . $playlist_file;
      $segment_pattern = $output_path . "/segment_{$quality}_%03d.ts";
      
      $command = sprintf(
        '%s -i %s -c:v libx264 -c:a aac -b:v %s -b:a %s -vf "scale=-2:%d" -f hls -hls_time %d -hls_list_size 0 -hls_segment_filename %s %s 2>&1',
        escapeshellarg($ffmpeg_path),
        escapeshellarg($source_path),
        $params['bitrate'],
        $params['audio'],
        $params['height'],
        $segment_duration,
        escapeshellarg($segment_pattern),
        escapeshellarg($playlist_path)
      );
      
      $this->loggerFactory->get('stream_media')->info('Processing @quality for media @id', [
        '@quality' => $quality,
        '@id' => $media_id,
      ]);
      
      exec($command, $output, $return_var);
      
      if ($return_var !== 0) {
        $this->loggerFactory->get('stream_media')->warning('Failed to process @quality for media @id, skipping', [
          '@quality' => $quality,
          '@id' => $media_id,
        ]);
        continue;
      }
      
      // Calculate bandwidth (bitrate + audio)
      $bandwidth = (int)str_replace('k', '000', $params['bitrate']) + (int)str_replace('k', '000', $params['audio']);
      
      // Add to master playlist
      $master_content .= "#EXT-X-STREAM-INF:BANDWIDTH={$bandwidth},RESOLUTION={$params['width']}x{$params['height']}\n";
      $master_content .= "{$playlist_file}\n";
    }
    
    // Write master playlist
    $master_path = $output_path . '/master.m3u8';
    file_put_contents($master_path, $master_content);
    
    $this->loggerFactory->get('stream_media')->info('Created master playlist for media @id', [
      '@id' => $media_id,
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
    $form['ffmpeg_path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('FFmpeg Path'),
      '#description' => $this->t('Full path to the FFmpeg binary.'),
      '#default_value' => $config['ffmpeg_path'] ?? '/usr/bin/ffmpeg',
      '#required' => TRUE,
    ];
    
    $form['output_directory'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Output Directory'),
      '#description' => $this->t('Directory where HLS segments will be stored. Use Drupal stream wrappers like public://stream-media'),
      '#default_value' => $config['output_directory'] ?? 'public://stream-media',
      '#required' => TRUE,
    ];
    
    $form['hls_segment_duration'] = [
      '#type' => 'number',
      '#title' => $this->t('HLS Segment Duration'),
      '#description' => $this->t('Duration of each HLS segment in seconds.'),
      '#default_value' => $config['hls_segment_duration'] ?? 10,
      '#min' => 1,
      '#max' => 60,
    ];
    
    $form['enable_quality_levels'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Multiple Quality Levels'),
      '#description' => $this->t('Generate 1080p, 720p, 480p, and 360p versions for adaptive streaming. Disable for faster processing (single quality).'),
      '#default_value' => $config['enable_quality_levels'] ?? FALSE,
    ];
    
    $form['quality_info'] = [
      '#type' => 'details',
      '#title' => $this->t('Quality Level Information'),
      '#open' => FALSE,
    ];
    
    $form['quality_info']['info'] = [
      '#markup' => '<p>' . $this->t('When enabled, videos will be transcoded to multiple quality levels:') . '</p>' .
        '<ul>' .
        '<li><strong>1080p</strong>: 1920x1080, 5000 kbps video, 192 kbps audio</li>' .
        '<li><strong>720p</strong>: 1280x720, 2800 kbps video, 128 kbps audio</li>' .
        '<li><strong>480p</strong>: 854x480, 1400 kbps video, 128 kbps audio</li>' .
        '<li><strong>360p</strong>: 640x360, 800 kbps video, 96 kbps audio</li>' .
        '</ul>' .
        '<p><strong>Note:</strong> Processing multiple qualities takes longer but provides better user experience with automatic quality switching based on bandwidth.</p>',
    ];
    
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array $form, array $values) {
    $errors = [];
    
    // Check if FFmpeg exists
    if (!empty($values['ffmpeg_path']) && !file_exists($values['ffmpeg_path'])) {
      $errors[] = $this->t('FFmpeg binary not found at the specified path.');
    }
    
    return $errors;
  }

}
