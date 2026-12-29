<?php

namespace PolyPlugins\Speedy_Search\Backend;

use PolyPlugins\Speedy_Search\Log;
use PolyPlugins\Speedy_Search\Utils;

if (!defined('ABSPATH')) exit;

class Enqueue {

  /**
	 * Full path and filename of plugin.
	 *
	 * @var string $version Full path and filename of plugin.
	 */
  private $plugin;

	/**
	 * The version of this plugin.
	 *
	 * @var string $version The current version of this plugin.
	 */
	private $version;
  
  /**
   * __construct
   *
   * @return void
   */
  public function __construct($plugin, $version) {
    $this->plugin  = $plugin;
    $this->version = $version;
  }
  
  /**
   * Init
   *
   * @return void
   */
  public function init() {
    add_action('admin_enqueue_scripts', array($this, 'enqueue'));
  }
  
  /**
   * Enqueue scripts and styles
   *
   * @return void
   */
  public function enqueue($hook_suffix) {
    $this->enqueue_dismiss_notices();
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    $is_orders_screen = $hook_suffix === 'woocommerce_page_wc-orders' || ($screen && $screen->id === 'edit-shop_order');

    if ($hook_suffix === 'toplevel_page_speedy-search') {
      Log::debug('Snappy Search admin assets enqueued.');

      wp_enqueue_style('speedy-search-terms', plugins_url('/assets/css/backend/terms.css', $this->plugin), array(), $this->version);
      $this->enqueue_styles();
      $this->enqueue_scripts();
      $this->enqueue_wordpress();
    }

    if ($hook_suffix === 'plugins_page_repo-advanced-search') {
      $repo_enabled = Utils::get_option('repo_enabled');

      if (!$repo_enabled) {
        return;
      }
      
      $this->enqueue_repo_search_styles();
      $this->enqueue_repo_search_scripts();
    }

    if ($is_orders_screen) {
      $order_options  = Utils::get_option('orders');
      $orders_enabled = isset($order_options['enabled']) ? $order_options['enabled'] : 0;

      if ($orders_enabled && !Utils::is_indexing() && Utils::is_orders_index_complete()) {
        $this->enqueue_order_styles();
        $this->enqueue_order_scripts();
      }
    }

    $is_products_screen = $screen && $screen->id === 'edit-product';

    if ($is_products_screen && Utils::is_admin_products_enabled() && Utils::is_admin_products_index_complete()) {
      $this->enqueue_order_styles();
      $this->enqueue_admin_product_scripts();
    }
  }
  
  /**
   * Enqueue scripts
   *
   * @return void
   */
  private function enqueue_dismiss_notices() {
    wp_enqueue_style('speedy-search-notices', plugins_url('/assets/css/backend/notices.css', $this->plugin), array(), $this->version);
    wp_enqueue_script('speedy-search-dismiss-notices', plugins_url('/assets/js/backend/dismiss-notices.js', $this->plugin), array('jquery'), $this->version, true);
    wp_localize_script(
      'speedy-search-dismiss-notices',
      'speedy_search_object',
      array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('speedy_search_dismiss_notice_nonce')
      )
    );
  }
  
  /**
   * Enqueue styles
   *
   * @return void
   */
  private function enqueue_styles() {
    wp_enqueue_style('speedy-search-settings', plugins_url('/assets/css/backend/settings.css', $this->plugin), array(), $this->version);
    wp_enqueue_style('bootstrap', plugins_url('/assets/css/backend/bootstrap-wrapper.min.css', $this->plugin), array(), $this->version);
    wp_enqueue_style('bootstrap-icons', plugins_url('/assets/css/bootstrap-icons.min.css', $this->plugin), array(), $this->version);
    wp_enqueue_style('select2', plugins_url('/assets/css/backend/select2.min.css', $this->plugin), array(), $this->version);
    wp_enqueue_style('sweetalert2', plugins_url('/assets/css/backend/sweetalert2.min.css', $this->plugin), array(), $this->version);
  }
  
  /**
   * Enqueue scripts
   *
   * @return void
   */
  private function enqueue_scripts() {
    wp_enqueue_script('speedy-search-settings', plugins_url('/assets/js/backend/settings.js', $this->plugin), array('jquery', 'jquery-ui-sortable', 'wp-color-picker', 'wp-i18n'), $this->version, true);
    wp_localize_script(
      'speedy-search-settings',
      'snappy_search_object',
      array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('speedy_search_reindex_nonce')
      )
    );
    wp_set_script_translations('speedy-search-settings', 'speedy-search', plugin_dir_path($this->plugin) . '/languages/');
    wp_enqueue_script('bootstrap', plugins_url('/assets/js/bootstrap.min.js', $this->plugin), array('jquery', 'wp-color-picker'), $this->version, true);
    wp_enqueue_script('select2', plugins_url('/assets/js/backend/select2.min.js', $this->plugin), array('jquery'), $this->version, true);
    wp_enqueue_script('sweetalert2', plugins_url('/assets/js/backend/sweetalert2.all.min.js', $this->plugin), array('jquery'), $this->version, true);
  }
  
  /**
   * Enqueue styles
   *
   * @return void
   */
  private function enqueue_repo_search_styles() {
    wp_enqueue_style('speedy-search-settings', plugins_url('/assets/css/backend/repo.css', $this->plugin), array(), $this->version);
    wp_enqueue_style('bootstrap', plugins_url('/assets/css/backend/bootstrap-wrapper.min.css', $this->plugin), array(), $this->version);
    wp_enqueue_style('bootstrap-icons', plugins_url('/assets/css/bootstrap-icons.min.css', $this->plugin), array(), $this->version);
  }
  
  /**
   * Enqueue scripts
   *
   * @return void
   */
  private function enqueue_repo_search_scripts() {
    wp_enqueue_script('speedy-search-settings', plugins_url('/assets/js/backend/repo.js', $this->plugin), array('jquery', 'wp-color-picker', 'wp-i18n'), $this->version, true);
    wp_enqueue_script('bootstrap', plugins_url('/assets/js/bootstrap.min.js', $this->plugin), array('jquery', 'wp-color-picker'), $this->version, true);
    wp_enqueue_script('select2', plugins_url('/assets/js/backend/select2.min.js', $this->plugin), array('jquery'), $this->version, true);
  }

  /**
   * Enqueue order styles
   *
   * @return void
   */
  private function enqueue_order_styles() {
    if (!class_exists('WooCommerce')) {
      return;
    }

    wp_enqueue_style('speedy-search-orders', plugins_url('/assets/css/backend/orders.css', $this->plugin), array(), $this->version);
    wp_enqueue_style('sweetalert2', plugins_url('/assets/css/backend/sweetalert2.min.css', $this->plugin), array(), $this->version);
  }
  
  /**
   * Enqueue order scripts
   *
   * @return void
   */
  private function enqueue_order_scripts() {
    if (!class_exists('WooCommerce')) {
      return;
    }

    $options = get_option('speedy_search_settings_polyplugins');

    wp_enqueue_script('speedy-search-orders', plugins_url('/assets/js/backend/orders.js', $this->plugin), array('jquery', 'wp-i18n'), $this->version, true);
    wp_localize_script(
      'speedy-search-orders',
      'speedy_search_object',
      array(
        'options'  => $options,
        'currency' => get_woocommerce_currency_symbol(),
        'nonce'    => wp_create_nonce('wp_rest'),
        'endpoints' => Utils::get_api_endpoints(),
      )
    );
    wp_set_script_translations('speedy-search-orders', 'speedy-search', plugin_dir_path($this->plugin) . '/languages/');
    wp_enqueue_script('sweetalert2', plugins_url('/assets/js/backend/sweetalert2.all.min.js', $this->plugin), array('jquery'), $this->version, true);
  }

  /**
   * Enqueue the products list search script.
   *
   * @return void
   */
  private function enqueue_admin_product_scripts() {
    if (!class_exists('WooCommerce')) {
      return;
    }

    $options = get_option('speedy_search_settings_polyplugins');

    wp_enqueue_script('speedy-search-products-admin', plugins_url('/assets/js/backend/products-admin.js', $this->plugin), array('jquery'), $this->version, true);
    wp_localize_script(
      'speedy-search-products-admin',
      'speedy_search_object',
      array(
        'options'   => $options,
        'nonce'     => wp_create_nonce('wp_rest'),
        'endpoints' => Utils::get_api_endpoints(),
      )
    );
    wp_enqueue_script('sweetalert2', plugins_url('/assets/js/backend/sweetalert2.all.min.js', $this->plugin), array('jquery'), $this->version, true);
  }
  
  /**
   * Enqueue WordPress related styles and scripts
   *
   * @return void
   */
  private function enqueue_wordpress() {
    wp_enqueue_media();
    wp_enqueue_editor();
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_style('wp-components');
  }

}