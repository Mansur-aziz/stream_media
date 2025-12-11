<?php

namespace Drupal\stream_media\Annotation;

use Drupal\Component\Annotation\Plugin;

/**
 * Defines a Stream Media backend annotation object.
 *
 * @Annotation
 */
class StreamMediaBackend extends Plugin {

  /**
   * The plugin ID.
   *
   * @var string
   */
  public $id;

  /**
   * The human-readable name of the backend.
   *
   * @var \Drupal\Core\Annotation\Translation
   *
   * @ingroup plugin_translatable
   */
  public $label;

  /**
   * A brief description of the backend.
   *
   * @var \Drupal\Core\Annotation\Translation
   *
   * @ingroup plugin_translatable
   */
  public $description;

}
