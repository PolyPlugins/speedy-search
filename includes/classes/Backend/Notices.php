<?php

namespace PolyPlugins\Speedy_Search\Backend;

use PolyPlugins\Speedy_Search\Log;
use PolyPlugins\Speedy_Search\Utils;

if (!defined('ABSPATH')) exit;

class Notices {

  private $plugin;
  private $version;
  private $plugin_dir_url;
  private $notice_key = 'speedy_search_dismiss_notice';

  public function __construct($plugin, $version, $plugin_dir_url) {
    $this->plugin         = $plugin;
    $this->version        = $version;
    $this->plugin_dir_url = $plugin_dir_url;
  }

  public function init() {
    Log::debug('Snappy Search admin notices initialized.');

    add_action('admin_notices', array($this, 'maybe_show_notice'));
    add_action('wp_ajax_speedy_search_dismiss_notice_nonce', array($this, 'dismiss_notice'));
  }

  public function maybe_show_notice() {
    $this->maybe_show_standalone_search_notice();

    $is_dismissed = get_option('speedy_search_notice_dismissed_polyplugins');

    if ($is_dismissed) {
      return;
    }
    
    $screen = get_current_screen();

    if ($screen->id != 'toplevel_page_speedy-search') {
      if ($this->version == '1.1.0') {
        $this->notice_110();
      }
      if ($this->version == '1.3.0') {
        $this->notice_130();
      }
      if ($this->version == '1.4.0') {
        $this->notice_140();
      }
      if ($this->version == '1.4.2') {
        $this->notice_142();
      }
      if ($this->version == '1.4.3') {
        $this->notice_143();
      }
      if ($this->version == '1.5.0') {
        $this->notice_150();
      }
      if ($this->version == '1.5.1') {
        $this->notice_151();
      }
      if ($this->version == '1.6.0') {
        $this->notice_160();
      }
      if ($this->version == '1.7.0') {
        $this->notice_170();
      }
      if ($this->version == '1.8.0') {
        $this->notice_180();
      }
    }

    $this->maybe_show_sqlite_notice();
    $this->maybe_show_catalog_facets_notice();
  }

  /**
   * Warn when the standalone search.php file does not match the plugin version.
   *
   * @return void
   */
  public function maybe_show_standalone_search_notice() {
    if (!current_user_can('manage_options')) {
      return;
    }

    $search_file = ABSPATH . 'search.php';

    if (!file_exists($search_file)) {
      return;
    }

    $standalone_version = $this->get_standalone_search_version($search_file);

    if ($standalone_version === $this->version) {
      return;
    }

    ?>
    <div class="notice notice-warning speedy-search speedy-search-standalone-notice">
      <p>
        <?php
        echo esc_html(
          sprintf(
            /* translators: 1: standalone search version or unknown, 2: plugin version */
            __('Standalone Snappy Search is out of date. Update search.php to version %2$s. The current standalone version is %1$s.', 'speedy-search'),
            $standalone_version !== '' ? $standalone_version : __('unknown', 'speedy-search'),
            $this->version
          )
        );
        ?>
      </p>
    </div>
    <?php
  }

  /**
   * Read the VERSION constant from the standalone search.php file.
   *
   * @param  string $search_file Full path to search.php.
   * @return string
   */
  private function get_standalone_search_version($search_file) {
    $contents = file_get_contents($search_file);

    if ($contents === false) {
      return '';
    }

    if (preg_match("/const VERSION = '([^']+)'/", $contents, $matches)) {
      return $matches[1];
    }

    return '';
  }

  /**
   * Ask for a product reindex when catalog filters are on and the choice list is missing.
   *
   * @return void
   */
  public function maybe_show_catalog_facets_notice() {
    if (!current_user_can('manage_options')) {
      return;
    }

    if (!Product_Facets::is_enabled() || Product_Facets::is_ready()) {
      return;
    }

    ?>
    <div class="notice notice-warning speedy-search">
      <p><?php echo esc_html__('Filter the full catalog is on, but the product choice list has not been built. Re-index products to use it.', 'speedy-search'); ?></p>
      <a href="admin.php?page=speedy-search"><?php echo esc_html__('Re-index', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function notice_110() {
    ?>
    <div class="notice notice-success is-dismissible speedy-search">
      <p><?php echo esc_html__('Speedy Search is now Snappy Search. We have change a lot including adding support for WooCommerce, EDD, and Pages. Indexes are also now updated when content is added, removed, or updated. We also added the ability to trigger reindexes and reverting the search to default when indexing. Try out the new features by visiting Snappy Search Settings.', 'speedy-search'); ?></p>
      <a href="options-general.php?page=speedy-search"><?php echo esc_html__('Try new features', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function notice_130() {
    ?>
    <div class="notice notice-success is-dismissible speedy-search">
      <p><?php echo esc_html__('Snappy Search can now use MySQL databases, which means search indexes can be stored in your existing WordPress database for better performance.', 'speedy-search'); ?></p>
      <a href="options-general.php?page=speedy-search"><?php echo esc_html__('Switch to MySQL', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function notice_140() {
    ?>
    <div class="notice notice-error is-dismissible speedy-search" style="padding-bottom: 10px;">
      <p><?php echo esc_html__('Starting with version 1.5.0, Snappy Search will include functionality offered by our ', 'speedy-search'); ?>
      <a href="https://wordpress.org/plugins/admin-instant-search/" target="_blank">Admin Instant Search</a>
      <?php echo esc_html__(' plugin. As part of this update, the plugin will gain the ability to index WooCommerce orders, which introduces additional security considerations.', 'speedy-search'); ?>
      <br /><br />
      <?php echo esc_html__('To support this securely and efficiently, we are ', 'speedy-search'); ?><strong><?php echo esc_html__('discontinuing support for SQLite', 'speedy-search'); ?></strong><?php echo esc_html__('. Managing mixed database logic (SQLite and MySQL) adds unnecessary complexity and overhead, particularly when handling sensitive data like order information.', 'speedy-search'); ?>
      <br /><br />
      <strong?><?php echo esc_html__('Before updating to 1.5.0, please ensure your site is using MySQL.', 'speedy-search'); ?></strong>
      <?php echo esc_html__('If your site is still using SQLite, search functionality will be automatically disabled after the update.', 'speedy-search'); ?></p>
      <a href="options-general.php?page=speedy-search"><?php echo esc_html__('Switch to MySQL', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function maybe_show_sqlite_notice() {
    $database_type = Utils::get_option('database_type') ?: 'mysql';

    if ($database_type !== 'mysql') {
      ?>
      <div class="notice notice-error is-dismissible speedy-search" style="padding-bottom: 8px;">
        <p><?php echo esc_html__('Snappy Search has been disabled, because you are currently using SQLite. SQLite is no longer supported.', 'speedy-search'); ?>
        <br /><br />
        <a href="options-general.php?page=speedy-search" target="_blank">Switch to MySQL</a>
      </div>
      <?php
    }
  }
  
  public function notice_142() {
    ?>
    <div class="notice notice-error is-dismissible speedy-search" style="padding-bottom: 10px;">
      <p><?php echo esc_html__('Starting with version 1.5.0, Snappy Search will include functionality offered by our ', 'speedy-search'); ?>
      <a href="https://wordpress.org/plugins/admin-instant-search/" target="_blank">Admin Instant Search</a>
      <?php echo esc_html__(' plugin. As part of this update, the plugin will gain the ability to index WooCommerce orders, which introduces additional security considerations.', 'speedy-search'); ?>
      <br /><br />
      <?php echo esc_html__('To support this securely and efficiently, we are ', 'speedy-search'); ?><strong><?php echo esc_html__('discontinuing support for SQLite', 'speedy-search'); ?></strong><?php echo esc_html__('. Managing mixed database logic (SQLite and MySQL) adds unnecessary complexity and overhead, particularly when handling sensitive data like order information.', 'speedy-search'); ?>
      <br /><br />
      <strong?><?php echo esc_html__('Before updating to 1.5.0, please ensure your site is using MySQL.', 'speedy-search'); ?></strong>
      <?php echo esc_html__('If your site is still using SQLite, search functionality will be automatically disabled after the update.', 'speedy-search'); ?></p>
      <a href="options-general.php?page=speedy-search"><?php echo esc_html__('Switch to MySQL', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function notice_143() {
    $advanced_notice = get_option('speedy_search_advanced_notice_polyplugins');
    ?>
    <div class="notice notice-error is-dismissible speedy-search" style="padding-bottom: 10px;">
      <?php if ($advanced_notice) : ?>
        <p><strong><?php echo esc_html__('Snappy Search Advanced Search has been disabled as it was causing issues as a dedicated page, so to fix these issues we put a page template in place of the dedicated page. This will allow you to customize the title and handle SEO as needed for it. Simply create a page and assign the Advanced Snappy Search template to it. You will need to re-enable Advanced Search, update your templates in your theme, and manually flush permalinks.', 'speedy-search'); ?></strong></p>
      <?php endif; ?>

      <p><?php echo esc_html__('Starting with version 1.5.0, Snappy Search will include functionality offered by our ', 'speedy-search'); ?>
      <a href="https://wordpress.org/plugins/admin-instant-search/" target="_blank">Admin Instant Search</a>
      <?php echo esc_html__(' plugin. As part of this update, the plugin will gain the ability to index WooCommerce orders, which introduces additional security considerations.', 'speedy-search'); ?>
      <br /><br />
      <?php echo esc_html__('To support this securely and efficiently, we are ', 'speedy-search'); ?><strong><?php echo esc_html__('discontinuing support for SQLite', 'speedy-search'); ?></strong><?php echo esc_html__('. Managing mixed database logic (SQLite and MySQL) adds unnecessary complexity and overhead, particularly when handling sensitive data like order information.', 'speedy-search'); ?>
      <br /><br />
      <strong?><?php echo esc_html__('Before updating to 1.5.0, please ensure your site is using MySQL.', 'speedy-search'); ?></strong>
      <?php echo esc_html__('If your site is still using SQLite, search functionality will be automatically disabled after the update.', 'speedy-search'); ?></p>
      <a href="options-general.php?page=speedy-search"><?php echo esc_html__('Switch to MySQL', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function notice_150() {
    ?>
    <div class="notice notice-success is-dismissible speedy-search" style="padding-bottom: 10px;">
      <p><?php echo esc_html__('Snappy Search has new features! You can now index WooCommerce orders. We also added a new Advanced Search template.', 'speedy-search'); ?></p>
      
      <a href="admin.php?page=speedy-search"><?php echo esc_html__('Adjust New Settings', 'speedy-search'); ?></a> | 
      <a href="https://wordpress.org/plugins/speedy-search/#developers" target="_blank"><?php echo esc_html__('View Changelog', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function notice_151() {
    ?>
    <div class="notice notice-success is-dismissible speedy-search" style="padding-bottom: 10px;">
      <p><?php echo esc_html__('Snappy Search has been updated to have better handling of indexing SKUs. Please Re-index if you would like to take advantage of it.', 'speedy-search'); ?></p>
      
      <a href="admin.php?page=speedy-search"><?php echo esc_html__('Settings', 'speedy-search'); ?></a> | 
      <a href="https://wordpress.org/plugins/speedy-search/#developers" target="_blank"><?php echo esc_html__('View Changelog', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function notice_160() {
    ?>
    <div class="notice notice-warning is-dismissible speedy-search">
      <p><?php echo wp_kses_post(__('Snappy Search has been updated to index categories, tags, and custom fields. Please Re-index if you would like to take advantage of it.<br /><br /><a href="https://wordpress.org/plugins/speedy-search/#developers" target="_blank">Changelog</a>', 'speedy-search')); ?></p>
    </div>
    <?php
  }

  public function notice_170() {
    ?>
    <div class="notice notice-success is-dismissible speedy-search" style="padding-bottom: 10px;">
      <p><?php echo esc_html__('Snappy Search has been updated.', 'speedy-search'); ?></p>
      
      <a href="https://wordpress.org/plugins/speedy-search/#developers" target="_blank"><?php echo esc_html__('View Changelog', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function notice_180() {
    ?>
    <div class="notice notice-success is-dismissible speedy-search" style="padding-bottom: 10px;">
      <p><?php echo esc_html__('Snappy Search has been updated.', 'speedy-search'); ?></p>
      
      <a href="https://wordpress.org/plugins/speedy-search/#developers" target="_blank"><?php echo esc_html__('View Changelog', 'speedy-search'); ?></a>
    </div>
    <?php
  }

  public function dismiss_notice() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'speedy_search_dismiss_notice_nonce')) {
      Utils::send_error('Invalid session', 403);
    }

    if (!current_user_can('manage_options')) {
      Utils::send_error('Unauthorized', 401);
    }

    update_option('speedy_search_notice_dismissed_polyplugins', true);
  }

}
