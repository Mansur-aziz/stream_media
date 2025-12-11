# Stream Media Module Structure

Complete file structure and organization of the Stream Media module.

## Directory Tree

```
stream_media/
├── config/
│   ├── install/
│   │   └── stream_media.settings.yml          # Default configuration
│   └── schema/
│       └── stream_media.schema.yml            # Configuration schema
├── js/
│   └── stream-media.js                        # Video.js initialization
├── src/
│   ├── Annotation/
│   │   └── StreamMediaBackend.php             # Plugin annotation class
│   ├── Form/
│   │   └── SettingsForm.php                   # Admin configuration form
│   ├── Plugin/
│   │   ├── Field/
│   │   │   └── FieldFormatter/
│   │   │       └── StreamMediaFormatter.php   # Field formatter plugin
│   │   ├── QueueWorker/
│   │   │   └── StreamMediaQueue.php           # Queue worker plugin
│   │   ├── StreamMediaBackend/
│   │   │   ├── LocalFfmpeg.php                # FFmpeg backend implementation
│   │   │   └── NginxRtmp.php                  # Nginx RTMP backend implementation
│   │   ├── StreamMediaBackendBase.php         # Base class for backends
│   │   ├── StreamMediaBackendInterface.php    # Backend interface
│   │   └── StreamMediaBackendPluginManager.php # Plugin manager
│   └── Service/
│       └── BackendManager.php                 # Backend management service
├── templates/
│   └── stream-media-player.html.twig          # Video player template
├── CHANGELOG.md                                # Version history
├── composer.json                               # Composer metadata
├── QUICKSTART.md                               # Quick start guide
├── README.md                                   # Main documentation
├── stream_media.info.yml                       # Module metadata
├── stream_media.install                        # Install/uninstall hooks
├── stream_media.libraries.yml                  # Asset libraries
├── stream_media.module                         # Module hooks
├── stream_media.permissions.yml                # Permissions
├── stream_media.routing.yml                    # Route definitions
├── stream_media.services.yml                   # Service definitions
└── STRUCTURE.md                                # This file
```

## File Descriptions

### Root Files

**stream_media.info.yml**
- Module metadata (name, description, dependencies)
- Drupal core version requirements

**stream_media.module**
- Hook implementations (hook_media_insert, hook_media_update, hook_theme)
- Helper functions for video processing

**stream_media.install**
- Installation and uninstallation hooks
- Field creation for streaming URL and status
- System requirements checks

**stream_media.routing.yml**
- Route definitions for admin pages
- Settings form route

**stream_media.permissions.yml**
- Permission definitions for module administration

**stream_media.services.yml**
- Service container definitions
- Backend manager and plugin manager services

**stream_media.libraries.yml**
- Asset library definitions
- Video.js CDN integration

**composer.json**
- Composer package metadata
- Dependencies and requirements

### Configuration (config/)

**config/install/stream_media.settings.yml**
- Default configuration values
- Initial backend selection

**config/schema/stream_media.schema.yml**
- Configuration structure definition
- Type definitions for settings

### Source Code (src/)

#### Annotations (src/Annotation/)

**StreamMediaBackend.php**
- Annotation class for backend plugins
- Defines plugin metadata structure

#### Forms (src/Form/)

**SettingsForm.php**
- Admin configuration form
- Backend selection and configuration
- AJAX-enabled backend options

#### Plugins (src/Plugin/)

**StreamMediaBackendInterface.php**
- Interface defining required backend methods
- upload(), process(), getPlaybackUrl(), getStatus()

**StreamMediaBackendBase.php**
- Abstract base class for backend plugins
- Helper methods for file access and field management
- Dependency injection setup

**StreamMediaBackendPluginManager.php**
- Plugin manager for discovering and instantiating backends
- Handles plugin caching and alterations

##### Backend Implementations (src/Plugin/StreamMediaBackend/)

**LocalFfmpeg.php**
- FFmpeg-based local processing
- HLS playlist and segment generation
- Configurable output directory and settings

**NginxRtmp.php**
- Nginx RTMP module integration
- File copying to HLS directory
- Configuration with Nginx examples

##### Field Formatter (src/Plugin/Field/FieldFormatter/)

**StreamMediaFormatter.php**
- Custom field formatter for video display
- Video.js player integration
- Configurable player settings

##### Queue Worker (src/Plugin/QueueWorker/)

**StreamMediaQueue.php**
- Cron-based queue worker
- Processes videos asynchronously
- Integrates with backend manager

#### Services (src/Service/)

**BackendManager.php**
- Central service for backend management
- Retrieves active backend
- Processes media entities
- Gets playback URLs and status

### JavaScript (js/)

**stream-media.js**
- Video.js initialization
- Player setup with HLS configuration
- Error handling

### Templates (templates/)

**stream-media-player.html.twig**
- Twig template for video player
- HTML5 video element with Video.js classes
- HLS source configuration

### Documentation

**README.md**
- Comprehensive module documentation
- Architecture overview
- Usage instructions
- Plugin development guide

**QUICKSTART.md**
- Fast setup guide
- Step-by-step installation
- Common troubleshooting

**CHANGELOG.md**
- Version history
- Feature additions
- Bug fixes

**STRUCTURE.md**
- This file
- Module organization
- File purposes

## Key Concepts

### Plugin Architecture

The module uses Drupal's Plugin API to provide extensible streaming backends:

1. **Interface** (StreamMediaBackendInterface) - Defines the contract
2. **Base Class** (StreamMediaBackendBase) - Provides common functionality
3. **Implementations** - Specific backend implementations
4. **Plugin Manager** - Discovers and manages plugins
5. **Service** - Provides high-level API access

### Data Flow

```
Media Upload → Hook → Queue → Cron → Worker → Backend Manager → Backend Plugin → Processing → Storage → Field Formatter → Display
```

### Field Storage

The module creates two fields on the video media type:

- `field_streaming_url` - Stores the HLS playlist URL
- `field_streaming_status` - Tracks processing status

### Service Container

Services defined in `stream_media.services.yml`:

- `stream_media.backend_manager` - Main service for backend operations
- `plugin.manager.stream_media_backend` - Plugin discovery and instantiation

### Hooks Used

- `hook_media_insert()` - Enqueue new videos
- `hook_media_update()` - Re-process updated videos
- `hook_theme()` - Register player template
- `hook_install()` - Create fields on installation
- `hook_requirements()` - Check system requirements

## Extension Points

### Adding Custom Backends

1. Create class in custom module: `src/Plugin/StreamMediaBackend/MyBackend.php`
2. Extend `StreamMediaBackendBase`
3. Implement required interface methods
4. Add annotation with plugin metadata
5. Clear cache

### Altering Backend Info

Use `hook_stream_media_backend_info_alter()` to modify backend definitions.

### Custom Processing Logic

Extend or override the `BackendManager` service in a custom module.

### Theming

Override the `stream-media-player.html.twig` template in your theme.

## Dependencies

### Required (Module)
- drupal:media (core)
- drupal:file (core)
- drupal:field (core)

### Required (Server)
- PHP 8.1+
- FFmpeg (for Local FFmpeg backend)

### Optional
- Nginx with RTMP module (for Nginx RTMP backend)
- External transcoding services

## Performance Considerations

- Queue-based processing prevents blocking
- HLS segments enable adaptive streaming
- Cron-based processing handles large files
- File system caching for processed videos

## Security

- Permission-based admin access
- File validation through Drupal's file system
- XSS protection in templates
- CORS headers for HLS delivery
