# Changelog

All notable changes to the Stream Media module will be documented in this file.

## [1.0.0] - 2024-12-10

### Added
- Initial release of Stream Media module
- Pluggable backend architecture using Drupal Plugin API
- StreamMediaBackendInterface and StreamMediaBackendBase
- Backend Manager service for managing streaming backends
- Local FFmpeg backend with HLS segment generation
- Nginx RTMP backend example
- Queue-based video processing via Drupal Queue API
- StreamMediaQueue worker for cron-based processing
- Custom field formatter (StreamMediaFormatter) for displaying videos
- Video.js player integration with HLS support
- Automatic video processing on media entity upload/update
- Status tracking fields (field_streaming_url, field_streaming_status)
- Admin configuration page at /admin/config/media/stream-media
- Backend-specific configuration forms with AJAX updates
- Comprehensive README with architecture diagram
- Installation hooks for automatic field creation
- Requirements check for FFmpeg availability
- Logging support for debugging
- Full Drupal 10/11 compatibility

### Features
- Automatic enqueuing of videos on upload
- Configurable backend selection
- HLS playlist and segment generation
- Video.js with responsive player
- Status indicators (pending, processing, ready, failed)
- Backend validation and configuration
- Extensible plugin system for third-party backends

### Documentation
- Complete README.md with usage examples
- Backend plugin creation guide
- Troubleshooting section
- API usage examples
- Example implementations for Cloudflare Stream and Nginx RTMP
