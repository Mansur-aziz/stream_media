# Stream Media

A Drupal 10/11 contrib module that provides pluggable streaming backends for video processing and delivery, replicating Cloudflare Stream functionality for any hosting environment.

## Overview

Stream Media transforms standard video uploads into adaptive streaming formats (HLS/DASH) using pluggable backend processors. It integrates seamlessly with Drupal's Media system and provides a flexible architecture for adding custom streaming backends.

## Features

- **Pluggable Backend Architecture**: Easily swap between different video processing backends
- **Automatic Processing**: Videos are automatically queued for processing on upload
- **HLS Streaming Support**: Generate HTTP Live Streaming (HLS) playlists and segments
- **Video.js Integration**: Modern, responsive video player with HLS support
- **Queue-based Processing**: Non-blocking video processing via Drupal's Queue API
- **Status Tracking**: Monitor video processing status (pending, processing, ready, failed)
- **Field Formatter**: Custom field formatter for displaying streaming videos
- **Extensible**: Easy to create custom backends for third-party services

## Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                      Media: Video Entity                         │
│                   (Drupal Media Upload)                          │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ├─ hook_media_insert()
                            │  hook_media_update()
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│                    Queue: stream_media_queue                     │
│                  (Asynchronous Processing)                       │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ├─ Cron Worker
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│                      Backend Manager                             │
│                   (Service: backend_manager)                     │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ├─ Plugin Manager
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│                   Backend Plugin (Selected)                      │
│   ┌──────────────┬──────────────┬──────────────┬──────────┐    │
│   │ Local FFmpeg │ Nginx RTMP   │ Cloudflare   │  Custom  │    │
│   └──────────────┴──────────────┴──────────────┴──────────┘    │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ├─ upload()  → Store/upload video
                            ├─ process() → Transcode/generate HLS
                            ├─ getPlaybackUrl() → Return URL
                            └─ getStatus() → Return status
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│                     Media Entity Fields                          │
│   - field_streaming_url (HLS playlist URL)                      │
│   - field_streaming_status (pending|processing|ready|failed)    │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│              StreamMediaFormatter (Field Formatter)              │
│                  Renders Video.js Player                         │
└─────────────────────────────────────────────────────────────────┘
```

## Installation

1. **Download the module** to your Drupal installation:
   ```bash
   mkdir -p modules/contrib/stream_media
   # Copy module files to modules/contrib/stream_media
   ```

2. **Enable the module**:
   ```bash
   drush en stream_media
   ```

3. **Configure FFmpeg** (for Local FFmpeg backend):
   ```bash
   # Install FFmpeg on your server
   # Ubuntu/Debian:
   sudo apt-get install ffmpeg
   
   # macOS:
   brew install ffmpeg
   
   # Verify installation:
   which ffmpeg
   ```

4. **Configure the module**:
   - Navigate to `/admin/config/media/stream-media`
   - Enable automatic video processing
   - Select your backend (default: Local FFmpeg)
   - Configure backend-specific settings
   - Save configuration

## Usage

### Uploading Videos

1. Create or edit a Media entity of type "Video"
2. Upload your video file
3. Save the entity
4. The video is automatically queued for processing

### Processing Videos

Videos are processed automatically via Drupal's cron:

```bash
# Run cron to process queued videos
drush cron
```

Or manually process the queue:

```bash
drush queue:run stream_media_queue
```

### Displaying Videos

1. **Using the Field Formatter**:
   - Go to the display settings for your Video media type: `/admin/structure/media/manage/video/display`
   - Find the video file field
   - Change the formatter to "Stream Media Player"
   - Configure player settings (width, height, autoplay, controls)
   - Save

2. **The formatter will**:
   - Show processing status if video is not ready
   - Display Video.js player with HLS support when ready
   - Automatically load Video.js library from CDN

### Checking Status

Video processing status is stored in `field_streaming_status`:
- **pending**: Queued but not yet processed
- **processing**: Currently being processed
- **ready**: Processing complete, ready to stream
- **failed**: Processing failed

## Creating Custom Backend Plugins

### Step 1: Create Plugin Directory

Create a new directory in your custom module:
```
my_module/src/Plugin/StreamMediaBackend/
```

### Step 2: Create Backend Class

```php
<?php

namespace Drupal\my_module\Plugin\StreamMediaBackend;

use Drupal\stream_media\Plugin\StreamMediaBackendBase;
use Drupal\media\MediaInterface;

/**
 * Custom streaming backend.
 *
 * @StreamMediaBackend(
 *   id = "my_custom_backend",
 *   label = @Translation("My Custom Backend"),
 *   description = @Translation("Description of what this backend does.")
 * )
 */
class MyCustomBackend extends StreamMediaBackendBase {

  /**
   * {@inheritdoc}
   */
  public function upload(MediaInterface $media) {
    // Get source file
    $file = $this->getSourceFile($media);
    
    if (!$file) {
      return FALSE;
    }
    
    // Your upload logic here
    // Example: upload to S3, external API, etc.
    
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
    
    // Update status to processing
    $this->setStreamingField($media, 'field_streaming_status', 'processing');
    
    // Your processing logic here
    // Example: call external transcoding API
    
    // Store the streaming URL
    $streaming_url = 'https://example.com/stream/video.m3u8';
    $this->setStreamingField($media, 'field_streaming_url', $streaming_url);
    $this->setStreamingField($media, 'field_streaming_status', 'ready');
    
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
    $form['api_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API Key'),
      '#description' => $this->t('Your API key for the service.'),
      '#default_value' => $config['api_key'] ?? '',
      '#required' => TRUE,
    ];
    
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array $form, array $values) {
    $errors = [];
    
    if (empty($values['api_key'])) {
      $errors[] = $this->t('API key is required.');
    }
    
    return $errors;
  }

}
```

### Step 3: Clear Cache

```bash
drush cr
```

Your custom backend will now appear in the Stream Media settings page.

## Backend Plugin Interface

All backend plugins must implement these methods:

### `upload(MediaInterface $media): bool`
Handles uploading/storing the video file. For local backends, this might just verify the file exists. For remote backends, upload to external storage.

**Returns**: TRUE on success, FALSE on failure.

### `process(MediaInterface $media): bool`
Transcodes video and generates streaming formats (HLS/DASH). This is where the main work happens.

**Returns**: TRUE on success, FALSE on failure.

### `getPlaybackUrl(MediaInterface $media): string|null`
Returns the streaming URL (usually an HLS .m3u8 playlist).

**Returns**: URL string or NULL if not available.

### `getStatus(MediaInterface $media): string`
Returns current processing status.

**Returns**: One of: 'pending', 'processing', 'ready', 'failed'.

### `buildConfigurationForm(array $form, array $config): array`
Returns form elements for backend-specific configuration.

**Returns**: Form API array.

### `validateConfigurationForm(array $form, array $values): array`
Validates backend configuration.

**Returns**: Array of error messages (empty if valid).

## Included Backend: Local FFmpeg

The Local FFmpeg backend processes videos locally using FFmpeg:

### Features
- Generates HLS playlists and segments
- Configurable segment duration
- Stores output in Drupal's file system
- No external dependencies (besides FFmpeg binary)

### Configuration
- **FFmpeg Path**: Path to FFmpeg binary (default: `/usr/bin/ffmpeg`)
- **Output Directory**: Where to store HLS files (default: `public://stream-media`)
- **HLS Segment Duration**: Duration of each segment in seconds (default: 10)

### HLS Output Structure
```
public://stream-media/
  └── [media_id]/
      ├── playlist.m3u8
      ├── segment0.ts
      ├── segment1.ts
      └── ...
```

## Example Backend Implementations

### Cloudflare Stream Backend (Example)

```php
/**
 * @StreamMediaBackend(
 *   id = "cloudflare_stream",
 *   label = @Translation("Cloudflare Stream"),
 *   description = @Translation("Use Cloudflare Stream for video processing.")
 * )
 */
class CloudflareStream extends StreamMediaBackendBase {
  
  public function upload(MediaInterface $media) {
    $file = $this->getSourceFile($media);
    $config = $this->configuration;
    
    // Upload to Cloudflare Stream API
    $client = new \GuzzleHttp\Client();
    $response = $client->post('https://api.cloudflare.com/client/v4/accounts/' . $config['account_id'] . '/stream', [
      'headers' => [
        'Authorization' => 'Bearer ' . $config['api_token'],
      ],
      'multipart' => [
        [
          'name' => 'file',
          'contents' => fopen($this->fileSystem->realpath($file->getFileUri()), 'r'),
        ],
      ],
    ]);
    
    $data = json_decode($response->getBody(), TRUE);
    $this->setStreamingField($media, 'field_cf_video_id', $data['result']['uid']);
    
    return TRUE;
  }
  
  public function getPlaybackUrl(MediaInterface $media) {
    $video_id = $this->getStreamingField($media, 'field_cf_video_id');
    return $video_id ? "https://cloudflarestream.com/{$video_id}/manifest/video.m3u8" : NULL;
  }
}
```

### Nginx RTMP Backend (Example)

```php
/**
 * @StreamMediaBackend(
 *   id = "nginx_rtmp",
 *   label = @Translation("Nginx RTMP"),
 *   description = @Translation("Use Nginx with RTMP module for streaming.")
 * )
 */
class NginxRtmp extends StreamMediaBackendBase {
  
  public function process(MediaInterface $media) {
    $file = $this->getSourceFile($media);
    $config = $this->configuration;
    
    // Copy file to Nginx HLS directory
    $media_id = $media->id();
    $rtmp_dir = $config['hls_directory'] . '/' . $media_id;
    
    if (!is_dir($rtmp_dir)) {
      mkdir($rtmp_dir, 0755, TRUE);
    }
    
    copy(
      $this->fileSystem->realpath($file->getFileUri()),
      $rtmp_dir . '/source.mp4'
    );
    
    // Nginx RTMP module will automatically generate HLS
    $base_url = $config['base_url'];
    $this->setStreamingField($media, 'field_streaming_url', "{$base_url}/hls/{$media_id}/index.m3u8");
    $this->setStreamingField($media, 'field_streaming_status', 'ready');
    
    return TRUE;
  }
}
```

## Troubleshooting

### Videos Not Processing

1. **Check queue**:
   ```bash
   drush queue:list
   ```

2. **Run cron manually**:
   ```bash
   drush cron
   ```

3. **Check logs**:
   ```bash
   drush watchdog:show --type=stream_media
   ```

### FFmpeg Errors

1. **Verify FFmpeg installation**:
   ```bash
   ffmpeg -version
   ```

2. **Check FFmpeg path in configuration**: `/admin/config/media/stream-media`

3. **Verify write permissions** on output directory

### Video Player Not Loading

1. **Clear cache**:
   ```bash
   drush cr
   ```

2. **Check that Video.js library is loading**: View page source and look for `video.js`

3. **Check browser console** for JavaScript errors

## Requirements

- Drupal 10 or 11
- PHP 8.1 or higher
- FFmpeg (for Local FFmpeg backend)
- Media module (core)
- File module (core)

## Performance Considerations

### Queue Processing

- Videos are processed via cron (default: 60 seconds per item)
- For large files, consider increasing cron timeout
- Use dedicated queue workers for production:
  ```bash
  drush queue:run stream_media_queue --time-limit=300
  ```

### Storage

- HLS segments can consume significant disk space
- Consider using external storage (S3, CDN) for production
- Implement cleanup routines for old segments

### Transcoding

- FFmpeg transcoding is CPU-intensive
- Consider using dedicated transcoding servers for high-volume sites
- Use external services (Cloudflare Stream, AWS MediaConvert) for scale

## API Usage

### Programmatically Process Videos

```php
// Load backend manager service
$backend_manager = \Drupal::service('stream_media.backend_manager');

// Load media entity
$media = \Drupal\media\Entity\Media::load($media_id);

// Process video
$backend_manager->processMedia($media);

// Get status
$status = $backend_manager->getStatus($media);

// Get playback URL
$url = $backend_manager->getPlaybackUrl($media);
```

### Create Custom Queue Item

```php
$queue = \Drupal::queue('stream_media_queue');
$queue->createItem([
  'media_id' => $media_id,
  'timestamp' => time(),
]);
```

## Contributing

Contributions are welcome! Areas for improvement:

- Additional backend plugins (AWS MediaConvert, Azure Media Services, etc.)
- DASH support alongside HLS
- Thumbnail generation
- Multiple quality renditions
- DRM support
- Analytics integration

## License

GPL-2.0-or-later

## Credits

Developed as a flexible alternative to Cloudflare Stream for self-hosted Drupal installations.

## Support

For issues and feature requests, please use the issue queue on Drupal.org.
