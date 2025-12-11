# Stream Media - DDEV Installation Guide

This guide is specific to your DDEV Drupal 11 setup at **practicespace.ddev.site**

## ✅ Module Location

The module has been installed at:
```
web/modules/custom/stream_media/
```

## Installation Steps

### 1. Install FFmpeg in DDEV Container

First, install FFmpeg inside your DDEV web container:

```bash
ddev ssh
sudo apt-get update
sudo apt-get install -y ffmpeg
exit
```

Or create a custom DDEV config to install FFmpeg automatically:

```bash
# Create .ddev/web-build/Dockerfile.stream_media
mkdir -p .ddev/web-build
cat > .ddev/web-build/Dockerfile.stream_media << 'EOF'
ARG BASE_IMAGE
FROM $BASE_IMAGE
RUN apt-get update && apt-get install -y ffmpeg && apt-get clean
EOF

# Restart DDEV to apply changes
ddev restart
```

### 2. Enable the Module

```bash
ddev drush en stream_media -y
```

### 3. Configure the Module

Visit the configuration page in your browser:
```
https://practicespace.ddev.site/admin/config/media/stream-media
```

Or via DDEV command:
```bash
ddev launch /admin/config/media/stream-media
```

Configuration settings:
- ✅ Enable automatic video processing
- Backend: **Local FFmpeg**
- FFmpeg Path: `/usr/bin/ffmpeg`
- Output Directory: `public://stream-media`
- Click **Save configuration**

### 4. Verify FFmpeg Installation

Check that FFmpeg is available:
```bash
ddev exec which ffmpeg
# Should output: /usr/bin/ffmpeg

ddev exec ffmpeg -version
# Should show FFmpeg version info
```

### 5. Configure Video Media Type

Set up the field formatter:
```bash
# Open in browser
ddev launch /admin/structure/media/manage/video/display

# Or via drush
ddev drush config:edit core.entity_view_display.media.video.default
```

Change the video field formatter to **Stream Media Player**

### 6. Test Video Upload

Upload a test video:
```bash
# Open media add page
ddev launch /media/add/video
```

Or programmatically:
```bash
ddev drush php:eval "
\$media = \Drupal\media\Entity\Media::create([
  'bundle' => 'video',
  'name' => 'Test Video',
  'field_media_video_file' => [
    'target_id' => YOUR_FILE_ID,
  ],
]);
\$media->save();
"
```

### 7. Process the Video Queue

Run cron to process videos:
```bash
# Process queue items
ddev drush cron

# Or run queue directly
ddev drush queue:run stream_media_queue
```

### 8. View Processed Videos

Check HLS output:
```bash
# List processed videos
ddev exec ls -la web/sites/default/files/stream-media/

# View a specific video's HLS files
ddev exec ls -la web/sites/default/files/stream-media/1/
```

View in browser:
```bash
ddev launch /media/1  # Replace 1 with your media ID
```

## Troubleshooting

### FFmpeg Not Found

```bash
# SSH into container
ddev ssh

# Check if FFmpeg is installed
which ffmpeg

# If not, install it
sudo apt-get update && sudo apt-get install -y ffmpeg
exit
```

### Queue Not Processing

```bash
# Check queue status
ddev drush queue:list

# Manually process queue
ddev drush queue:run stream_media_queue --time-limit=300

# Check logs
ddev drush watchdog:show --type=stream_media
```

### Permission Issues

```bash
# Fix file permissions
ddev exec chmod -R 775 web/sites/default/files/stream-media
```

### Clear Cache

```bash
ddev drush cr
```

## File Locations in DDEV

| Type | Location |
|------|----------|
| Module files | `web/modules/custom/stream_media/` |
| HLS output | `web/sites/default/files/stream-media/` |
| Drupal logs | View at `/admin/reports/dblog` |
| DDEV logs | `ddev logs` |

## Development Commands

```bash
# Watch logs in real-time
ddev logs -f

# Access database
ddev mysql

# Run Drush commands
ddev drush status
ddev drush config:get stream_media.settings

# SSH into container
ddev ssh

# Import database backup
ddev import-db --file=backup.sql.gz

# Export database
ddev export-db --file=backup.sql.gz
```

## Performance Tips for DDEV

### Speed Up File Processing

For large video files in DDEV:

1. **Increase PHP memory limit**:
```bash
# Create .ddev/php/memory.ini
mkdir -p .ddev/php
echo "memory_limit = 512M" > .ddev/php/memory.ini
ddev restart
```

2. **Increase PHP execution time**:
```bash
echo "max_execution_time = 600" >> .ddev/php/memory.ini
ddev restart
```

3. **Use background processing**:
```bash
# Set up a cron job to process queue every minute
ddev drush cron
```

### Optimize Mutagen Performance

Your DDEV is using Mutagen for file sync. For better performance:

```bash
# Check mutagen status
ddev mutagen status

# Reset mutagen if having issues
ddev mutagen reset
```

## Production Deployment

When deploying to production:

1. Copy module to production: `web/modules/custom/stream_media/`
2. Install FFmpeg on production server
3. Enable module: `drush en stream_media -y`
4. Configure backend settings
5. Set up proper cron: `drush cron` every minute
6. Consider using CDN for HLS segments

## Next Steps

- Create custom backend plugins for external services
- Set up automated testing with `ddev phpunit`
- Configure CI/CD pipeline
- Add thumbnail generation
- Implement multiple quality renditions

## Quick Commands Reference

| Task | Command |
|------|---------|
| Enable module | `ddev drush en stream_media -y` |
| Configure | `ddev launch /admin/config/media/stream-media` |
| Run cron | `ddev drush cron` |
| Process queue | `ddev drush queue:run stream_media_queue` |
| View logs | `ddev drush watchdog:show --type=stream_media` |
| Clear cache | `ddev drush cr` |
| SSH into container | `ddev ssh` |
| View site | `ddev launch` |
| Check FFmpeg | `ddev exec ffmpeg -version` |

## Support

- Module README: `web/modules/custom/stream_media/README.md`
- Quick start: `web/modules/custom/stream_media/QUICKSTART.md`
- DDEV docs: https://ddev.readthedocs.io/

Your DDEV site: **https://practicespace.ddev.site**
