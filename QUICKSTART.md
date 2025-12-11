# Stream Media - Quick Start Guide

Get up and running with Stream Media in under 5 minutes.

## Prerequisites

- Drupal 10 or 11 installation
- FFmpeg installed on your server
- Video media type configured

## Installation Steps

### 1. Install FFmpeg

**Ubuntu/Debian:**
```bash
sudo apt-get update
sudo apt-get install ffmpeg
```

**macOS:**
```bash
brew install ffmpeg
```

**Verify installation:**
```bash
ffmpeg -version
```

### 2. Install the Module

```bash
# Copy module to modules/contrib/stream_media
# Then enable it:
drush en stream_media -y
```

### 3. Configure the Module

Navigate to: `/admin/config/media/stream-media`

- ✅ Check "Enable automatic video processing"
- Select backend: **Local FFmpeg**
- Set FFmpeg path: `/usr/bin/ffmpeg` (or your path from `which ffmpeg`)
- Set output directory: `public://stream-media`
- Click **Save configuration**

### 4. Configure Video Display

Go to: `/admin/structure/media/manage/video/display`

Find your video file field and:
- Change formatter to **Stream Media Player**
- Configure settings:
  - Width: `100%`
  - Height: `auto`
  - ✅ Show controls
  - ⬜ Autoplay
- Click **Save**

### 5. Upload a Video

1. Go to: `/media/add/video`
2. Fill in the name
3. Upload a video file (MP4 recommended)
4. Click **Save**

### 6. Process the Video

Run cron to process the video:
```bash
drush cron
```

Or process the queue directly:
```bash
drush queue:run stream_media_queue
```

### 7. View the Video

Navigate to your video's page. You should see:
- **While processing**: "Video is being processed... Status: processing"
- **When ready**: A Video.js player with your video streaming via HLS

## Verification

Check that everything is working:

```bash
# View queue status
drush queue:list

# Check logs
drush watchdog:show --type=stream_media

# Verify HLS files were created
ls -la sites/default/files/stream-media/
```

## Troubleshooting

### Video stuck at "pending"
```bash
# Manually run cron
drush cron

# Or force queue processing
drush queue:run stream_media_queue
```

### FFmpeg not found
```bash
# Find FFmpeg path
which ffmpeg

# Update configuration at /admin/config/media/stream-media
```

### No video player showing
```bash
# Clear Drupal cache
drush cr

# Check browser console for JavaScript errors
```

## Next Steps

- Create custom backend plugins for external services
- Configure multiple quality renditions
- Set up CDN delivery for HLS segments
- Implement thumbnail generation
- Add analytics tracking

## Quick Reference

| Task | Command |
|------|---------|
| Enable module | `drush en stream_media` |
| Run cron | `drush cron` |
| Process queue | `drush queue:run stream_media_queue` |
| View logs | `drush watchdog:show --type=stream_media` |
| Clear cache | `drush cr` |
| Check requirements | Navigate to `/admin/reports/status` |

## Default Paths

- **Configuration**: `/admin/config/media/stream-media`
- **Video display settings**: `/admin/structure/media/manage/video/display`
- **Add video**: `/media/add/video`
- **Status report**: `/admin/reports/status`
- **HLS output**: `sites/default/files/stream-media/[media_id]/`

## Support

For detailed documentation, see [README.md](README.md)

For issues, check the troubleshooting section in README.md or review logs with:
```bash
drush watchdog:show --type=stream_media --count=50
```
