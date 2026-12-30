<?php

namespace PolyPlugins\Speedy_Search;

use PolyPlugins\Speedy_Search\Utils;

if (!defined('ABSPATH')) exit;

class Updater {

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

  public function init() {
    Log::debug('Snappy Search version migration hook registered.');

    add_action('wp', array($this, 'maybe_update'));
  }

  public function maybe_update() {
    $version_before = Utils::get_current_version();

    $stored_version = Utils::get_current_version();

    if (!$stored_version) {
      $stored_version = $this->version;

      Utils::update_current_version($this->version);
    }

    if (version_compare($stored_version, '1.2.0', '<')) {
      $stored_version = '1.2.0';

      $this->update_to_120();

      Utils::update_current_version($stored_version);
    }

    if (version_compare($stored_version, '1.3.0', '<')) {
      $stored_version = '1.3.0';

      $this->update_to_130();

      Utils::update_current_version($stored_version);
    }

    if (version_compare($stored_version, '1.4.0', '<')) {
      $stored_version = '1.4.0';

      $this->update_to_140();

      Utils::update_current_version($stored_version);
    }

    if (version_compare($stored_version, '1.4.2', '<')) {
      $stored_version = '1.4.2';

      $this->update_to_142();

      Utils::update_current_version($stored_version);
    }

    if (version_compare($stored_version, '1.4.3', '<')) {
      $stored_version = '1.4.3';

      $this->update_to_143();

      Utils::update_current_version($stored_version);
    }

    if (version_compare($stored_version, '1.5.0', '<')) {
      $stored_version = '1.5.0';

      $this->update_to_150();

      Utils::update_current_version($stored_version);
    }

    if (version_compare($stored_version, '1.5.1', '<')) {
      $stored_version = '1.5.1';

      $this->update_to_151();

      Utils::update_current_version($stored_version);
    }

    if (version_compare($stored_version, '1.6.0', '<')) {
      $stored_version = '1.6.0';

      $this->update_to_160();

      Utils::update_current_version($stored_version);
    }

    if (version_compare($stored_version, '1.7.0', '<')) {
      $stored_version = '1.7.0';

      $this->update_to_170();

      Utils::update_current_version($stored_version);
    }

    if (version_compare($stored_version, '1.8.0', '<')) {
      $stored_version = '1.8.0';

      $this->update_to_180();

      Utils::update_current_version($stored_version);
    }

    $version_after = Utils::get_current_version();

    if ($version_before !== $version_after && $version_after !== false) {
      Log::info(sprintf(
        'Snappy Search database version updated from %s to %s.',
        $version_before ? $version_before : '(none)',
        $version_after
      ));
    }
  }

  private function update_to_120() {
    global $wpdb;

    wp_clear_scheduled_hook('speedy_search_background_worker');
    
    if (!wp_next_scheduled('snappy_search_background_worker')) {
      wp_schedule_event(time(), 'every_minute', 'snappy_search_background_worker');
    }
    
    if (!wp_next_scheduled('snappy_search_daily_background_worker')) {
      wp_schedule_event(time(), 'daily', 'snappy_search_daily_background_worker');
    }

    $table_name      = $wpdb->prefix . 'ss_term_logs';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "
      CREATE TABLE IF NOT EXISTS $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        term VARCHAR(255) NOT NULL,
        post_type VARCHAR(20) NOT NULL,
        result_count BIGINT UNSIGNED NOT NULL,
        searched_at DATETIME DEFAULT '0000-00-00 00:00:00' NOT NULL,
        PRIMARY KEY  (id),
        KEY term (term),
        KEY post_type (post_type),
        KEY result_count (result_count),
        KEY searched_at (searched_at)
      ) $charset_collate;
    ";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    dbDelta($sql);
  }

  private function update_to_130() {
    update_option('speedy_search_notice_dismissed_polyplugins', false);
    
    Utils::update_option('database_type', 'sqlite');
  }

  private function update_to_140() {
    update_option('speedy_search_notice_dismissed_polyplugins', false);
  }

  private function update_to_142() {
    update_option('speedy_search_notice_dismissed_polyplugins', false);
  }

  private function update_to_143() {
    $options          = Utils::get_options();
    $advanced_enabled = isset($options['advanced']['enabled']) ? sanitize_text_field($options['advanced']['enabled']) : false;

    if ($advanced_enabled) {
      $options['advanced']['enabled'] = 0;

      update_option('speedy_search_advanced_notice_polyplugins', true);
      update_option('speedy_search_settings_polyplugins', $options);
    }

    update_option('speedy_search_notice_dismissed_polyplugins', false);
  }

  private function update_to_150() {
    delete_option('speedy_search_advanced_notice_polyplugins');
    update_option('speedy_search_notice_dismissed_polyplugins', false);
  }

  private function update_to_151() {
    update_option('speedy_search_notice_dismissed_polyplugins', false);
  }

  private function update_to_160() {
    update_option('speedy_search_notice_dismissed_polyplugins', false);
  }

  private function update_to_170() {
    update_option('speedy_search_notice_dismissed_polyplugins', false);
  }

  private function update_to_180() {
    update_option('speedy_search_notice_dismissed_polyplugins', false);
  }

}