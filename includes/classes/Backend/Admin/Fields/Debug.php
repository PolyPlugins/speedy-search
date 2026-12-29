<?php

namespace PolyPlugins\Speedy_Search\Backend\Admin\Fields;

use PolyPlugins\Speedy_Search\Log;
use PolyPlugins\Speedy_Search\Utils;

if (!defined('ABSPATH')) exit;

class Debug {

  /**
	 * Full path and filename of plugin.
	 *
	 * @var string $version Full path and filename of plugin.
	 */
  private $plugin;

	/**
	 * The version of this plugin.
	 *
	 * @var   string $version The current version of this plugin.
	 */
	private $version;

  /**
   * The URL to the plugin directory.
   *
   * @var string $plugin_dir_url URL to the plugin directory.
   */
	private $plugin_dir_url;

  /**
   * __construct
   *
   * @return void
   */
  public function __construct($plugin, $version, $plugin_dir_url) {
    $this->plugin         = $plugin;
    $this->version        = $version;
    $this->plugin_dir_url = $plugin_dir_url;
  }

  /**
   * Init
   *
   * @return void
   */
  public function init() {
    Log::debug(sprintf('Snappy Search settings fields: %s', __CLASS__));

		$this->add_section();
    $this->add_settings();
  }

  /**
   * Add section
   *
   * @return void
   */
  public function add_section() {
    add_settings_section(
      'speedy_search_debug_section_polyplugins',
      '',
      null,
      'speedy_search_debug_polyplugins'
    );
  }

  /**
   * Add settings
   *
   * @return void
   */
  public function add_settings() {
		add_settings_field(
			'debug_enabled',
			__('Debug logging?', 'speedy-search'),
			array($this, 'debug_enabled_render'),
			'speedy_search_debug_polyplugins',
			'speedy_search_debug_section_polyplugins'
		);

		add_settings_field(
			'show_fetch_time',
			__('Show fetch time?', 'speedy-search'),
			array($this, 'show_fetch_time_render'),
			'speedy_search_debug_polyplugins',
			'speedy_search_debug_section_polyplugins'
		);
  }

	/**
	 * Render debug logging toggle (feeds Log when enabled)
	 *
	 * @return void
	 */
	public function debug_enabled_render()
	{
		$options = Utils::get_option('debug');
		$option  = isset($options['enabled']) ? $options['enabled'] : 0;
		?>
		<div class="form-check form-switch">
			<input type="checkbox" name="speedy_search_settings_polyplugins[debug][enabled]" class="form-check-input" role="switch" <?php checked(1, $option, true); ?> /> <?php esc_html_e('Yes', 'speedy-search'); ?>
		</div>
		<p><strong><?php esc_html_e('When enabled, Snappy Search writes debug detail to the log folder under uploads.', 'speedy-search'); ?></strong></p>
		<?php
	}

	/**
	 * Render the results fetch time toggle.
	 *
	 * @return void
	 */
	public function show_fetch_time_render()
	{
		$option = Utils::get_option('show_fetch_time') ? 1 : 0;
		?>
		<div class="form-check form-switch">
			<input type="checkbox" name="speedy_search_settings_polyplugins[show_fetch_time]" class="form-check-input" role="switch" <?php checked(1, $option, true); ?> /> <?php esc_html_e('Yes', 'speedy-search'); ?>
		</div>
		<p><strong><?php esc_html_e('When enabled, the bottom of the results shows how long the last results request took.', 'speedy-search'); ?></strong></p>
		<?php
	}
}
