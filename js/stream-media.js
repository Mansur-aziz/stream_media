/**
 * @file
 * Stream Media Video.js initialization.
 */

(function (Drupal) {
  'use strict';

  Drupal.behaviors.streamMediaPlayer = {
    attach: function (context, settings) {
      // Initialize all video players
      const players = context.querySelectorAll('.stream-media-player:not(.vjs-initialized)');
      
      players.forEach(function (element) {
        if (typeof videojs !== 'undefined') {
          const player = videojs(element, {
            fluid: true,
            responsive: true,
            preload: 'auto',
            html5: {
              vhs: {
                overrideNative: true,
                enableLowInitialPlaylist: true,
                smoothQualityChange: true
              },
              nativeVideoTracks: false,
              nativeAudioTracks: false,
              nativeTextTracks: false
            },
            controlBar: {
              children: [
                'playToggle',
                'volumePanel',
                'currentTimeDisplay',
                'timeDivider',
                'durationDisplay',
                'progressControl',
                'qualitySelector',
                'fullscreenToggle'
              ]
            }
          });

          // Add quality selector after player is ready
          player.ready(function() {
            addQualitySelector(player);
          });

          // Handle errors
          player.on('error', function() {
            const error = player.error();
            console.error('Video.js error:', error);
          });

          // Mark as initialized
          element.classList.add('vjs-initialized');
        }
      });
    }
  };

  /**
   * Add quality selector to player.
   */
  function addQualitySelector(player) {
    const qualityLevels = player.qualityLevels();
    
    if (qualityLevels.length === 0) {
      return;
    }

    // Wait for quality levels to be populated
    qualityLevels.on('addqualitylevel', function() {
      if (qualityLevels.length > 1 && !player.controlBar.getChild('QualityButton')) {
        createQualityButton(player, qualityLevels);
      }
    });
  }

  /**
   * Create quality selection button.
   */
  function createQualityButton(player, qualityLevels) {
    const MenuButton = videojs.getComponent('MenuButton');
    const MenuItem = videojs.getComponent('MenuItem');

    class QualityButton extends MenuButton {
      constructor(player, options) {
        super(player, options);
        this.controlText('Quality');
      }

      createItems() {
        const items = [];
        
        // Add auto option
        items.push(new MenuItem(this.player_, {
          label: 'Auto',
          selected: true
        }));

        // Add quality options
        for (let i = 0; i < qualityLevels.length; i++) {
          const quality = qualityLevels[i];
          const height = quality.height;
          
          items.push(new MenuItem(this.player_, {
            label: height + 'p',
            selected: false
          }));
        }

        items.forEach((item, index) => {
          item.on('click', () => {
            if (index === 0) {
              // Auto mode
              for (let i = 0; i < qualityLevels.length; i++) {
                qualityLevels[i].enabled = true;
              }
            } else {
              // Manual quality selection
              for (let i = 0; i < qualityLevels.length; i++) {
                qualityLevels[i].enabled = (i === index - 1);
              }
            }
            
            // Update selected state
            items.forEach(i => i.selected(false));
            item.selected(true);
          });
        });

        return items;
      }
    }

    // Register component
    videojs.registerComponent('QualityButton', QualityButton);

    // Add to control bar
    const qualityButton = new QualityButton(player);
    player.controlBar.addChild(qualityButton, {}, 
      player.controlBar.children().indexOf(player.controlBar.getChild('fullscreenToggle'))
    );
  }

})(Drupal);
