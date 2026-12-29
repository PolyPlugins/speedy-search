<?php

namespace PolyPlugins\Speedy_Search\Frontend;

use PolyPlugins\Speedy_Search\Backend\DB;
use PolyPlugins\Speedy_Search\Backend\Product_Facets;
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
	 * The options of this plugin.
	 *
	 * @var array $options The options array
	 */
  private $options;

  /**
	 * The popular options of this plugin.
	 *
	 * @var array $popular_options The popular options array
	 */
  private $popular_options;

  /**
	 * The advanced options of this plugin.
	 *
	 * @var array $advanced_options The advanced options array
	 */
  private $advanced_options;

  /**
	 * Is Snappy Search indexing?
	 *
	 * @var bool $is_indexing True if indexing, false if not
	 */
  private $is_indexing;

  /**
   * Shared instance so shortcodes can enqueue assets after wp_enqueue_scripts.
   *
   * @var Enqueue|null
   */
  private static $instance = null;
  
  /**
   * __construct
   *
   * @return void
   */
  public function __construct($plugin, $version) {
    $this->options          = Utils::get_options();
    $this->popular_options  = isset($this->options['popular']) ? $this->options['popular'] : array();
    $this->advanced_options = isset($this->options['advanced']) ? $this->options['advanced'] : array();
    $this->is_indexing      = Utils::is_indexing();
    $this->plugin           = $plugin;
    $this->version          = $version;
    self::$instance         = $this;
  }
  
  /**
   * Init
   *
   * @return void
   */
  public function init() {
    Log::debug('Snappy Search frontend asset hooks registered.');

    add_action('wp_enqueue_scripts', array($this, 'enqueue'));
  }
  
  /**
   * Enqueue scripts and styles
   *
   * @return void
   */
  public function enqueue() {
    $enabled = isset($this->options['enabled']) ? $this->options['enabled'] : false;

    if (!$enabled) {
      return;
    }

    $selector = isset($this->options['selector']) ? $this->options['selector'] : '';

    // Shortcode assets load only when a shortcode is rendered, so pages without a Snappy input stay clean.
    if ($selector || $this->is_current_page_advanced_search_template()) {
      $this->enqueue_styles();
    }

    $this->enqueue_scripts();
  }

  /**
   * Enqueue shortcode assets when a Snappy Search shortcode is rendered.
   *
   * @return void
   */
  public static function enqueue_for_shortcode() {
    if (!self::$instance) {
      return;
    }

    self::$instance->enqueue_shortcode_page_assets();
  }

  /**
   * Load shortcode styles and scripts for the current request.
   *
   * @return void
   */
  private function enqueue_shortcode_page_assets() {
    $enabled  = isset($this->options['enabled']) ? $this->options['enabled'] : false;
    $selector = isset($this->options['selector']) ? $this->options['selector'] : '';

    if (!$enabled || $selector || $this->is_current_page_advanced_search_template()) {
      return;
    }

    $this->enqueue_styles();
    $this->enqueue_shortcode_search();
  }
  
  /**
   * Enqueue styles
   *
   * @return void
   */
  private function enqueue_styles() {
    wp_enqueue_style('style', plugins_url('/assets/css/frontend/style.css', $this->plugin), array(), $this->version);
  }
  
  /**
   * Enqueue scripts
   *
   * @return void
   */
  private function enqueue_scripts() {
    $selector         = isset($this->options['selector']) ? $this->options['selector'] : '';
    $advanced_enabled = isset($this->advanced_options['enabled']) ? $this->advanced_options['enabled'] : '';

    // Advanced template pages use their own script/input; loading selector/shortcode breaks the header widget on those URLs.
    if ($this->is_current_page_advanced_search_template()) {
      $this->enqueue_advanced_search();

      return;
    }

    if ($selector) {
      $this->enqueue_selector_search();
    }

    if ($advanced_enabled) {
      $this->enqueue_advanced_search();
    }
  }

  /**
   * Whether the main query is a Page using the Advanced Snappy Search template.
   *
   * @return bool
   */
  private function is_current_page_advanced_search_template() {
    if (!is_singular('page')) {
      return false;
    }

    $slug = (string) get_page_template_slug();

    return $slug === 'snappy-search-advanced-search-form.php'
      || $slug === 'snappy-search-advanced-search-form-stacked.php';
  }
  
  /**
   * Options passed to frontend scripts (includes ordered filter keys for UI).
   *
   * @return array
   */
  private function get_script_options() {
    $options               = $this->options;
    $options['characters'] = Utils::get_search_characters();

    return array_merge(
      $options,
      array(
        'filters_attributes_ordered_keys'   => Utils::get_filters_attributes_allowed_keys(),
        'filters_custom_fields_ordered_keys' => Utils::get_filters_custom_fields_ordered_keys(),
        'filters_acf_fields_ordered_keys' => Utils::get_filters_acf_fields_ordered_keys(),
        'filters_catalog_ready' => Product_Facets::is_ready(),
        'show_result_sku' => !empty($this->options['show_result_sku']),
      )
    );
  }

  /**
   * Enqueue selector search
   *
   * @return void
   */
  private function enqueue_selector_search() {
    // Fallback to default search when indexing
    if (!$this->is_indexing) {
      wp_enqueue_script('snappy-search-selector', plugins_url('/assets/js/frontend/selector.js', $this->plugin), array('jquery', 'wp-i18n'), $this->version, true);
      wp_localize_script(
        'snappy-search-selector',
        'snappy_search_object',
        array(
          'options'  => $this->get_script_options(),
          'popular'  => DB::get_top_terms_last_x_days(),
          'currency' => class_exists('WooCommerce') ? get_woocommerce_currency_symbol() : '',
          'endpoints' => Utils::get_api_endpoints(),
        )
      );
      wp_set_script_translations('snappy-search-selector', 'speedy-search', plugin_dir_path($this->plugin) . '/languages/');
      
      if ($this->popular_options['enabled']) {
        $this->enqueue_popular_search();
      }
    }
  }
  
  /**
   * Enqueue shortcode search
   *
   * @return void
   */
  private function enqueue_shortcode_search() {
    // Fallback to default search when indexing
    if (!$this->is_indexing) {
      wp_enqueue_script('snappy-search-shortcode', plugins_url('/assets/js/frontend/shortcode.js', $this->plugin), array('jquery', 'wp-i18n'), $this->version, true);
      wp_localize_script(
        'snappy-search-shortcode',
        'snappy_search_object',
        array(
          'options'  => $this->get_script_options(),
          'popular'  => DB::get_top_terms_last_x_days(),
          'currency' => class_exists('WooCommerce') ? get_woocommerce_currency_symbol() : '',
          'endpoints' => Utils::get_api_endpoints(),
        )
      );
      wp_set_script_translations('snappy-search-shortcode', 'speedy-search', plugin_dir_path($this->plugin) . '/languages/');
      
      if ($this->popular_options['enabled']) {
        $this->enqueue_popular_search();
      }
    }
  }
  
  /**
   * Enqueue advanced search
   *
   * @return void
   */
  private function enqueue_advanced_search() {
    // Fallback to default search when indexing
    if (!$this->is_indexing) {
      
      $page_template = get_page_template_slug();

      if (str_contains($page_template, 'stacked')) {
        wp_enqueue_script('snappy-search-advanced-stacked', plugins_url('/assets/js/frontend/advanced-stacked.js', $this->plugin), array('jquery', 'wp-i18n'), $this->version, true);
        wp_localize_script(
          'snappy-search-advanced-stacked',
          'snappy_search_object',
          array(
            'options'  => $this->get_script_options(),
            'popular'  => DB::get_top_terms_last_x_days(),
            'currency' => class_exists('WooCommerce') ? get_woocommerce_currency_symbol() : '',
            'endpoints' => Utils::get_api_endpoints(),
          )
        );
        wp_set_script_translations('snappy-search-advanced-stacked', 'speedy-search', plugin_dir_path($this->plugin) . '/languages/');
      } else {
        wp_enqueue_script('snappy-search-advanced', plugins_url('/assets/js/frontend/advanced.js', $this->plugin), array('jquery', 'wp-i18n'), $this->version, true);
        wp_localize_script(
          'snappy-search-advanced',
          'snappy_search_object',
          array(
            'options'  => $this->get_script_options(),
            'popular'  => DB::get_top_terms_last_x_days(),
            'currency' => class_exists('WooCommerce') ? get_woocommerce_currency_symbol() : '',
            'endpoints' => Utils::get_api_endpoints(),
          )
        );
        wp_set_script_translations('snappy-search-advanced', 'speedy-search', plugin_dir_path($this->plugin) . '/languages/');
      }
      if ($this->popular_options['enabled']) {
        $this->enqueue_popular_search();
      }
    }
  }
  
  /**
   * Enqueue popular search
   *
   * @return void
   */
  private function enqueue_popular_search() {
    wp_enqueue_script('snappy-search-analytics', plugins_url('/assets/js/frontend/analytics.js', $this->plugin), array('jquery'), $this->version, true);
    wp_localize_script(
      'snappy-search-analytics',
      'snappy_search_analytics_object',
      array(
        'options'  => $this->options,
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('speedy_search_analytics_nonce')
      )
    );
  }
  
}