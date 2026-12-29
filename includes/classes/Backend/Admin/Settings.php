<?php

namespace PolyPlugins\Speedy_Search\Backend\Admin;

use PolyPlugins\Speedy_Search\Backend\Product_Facets;
use PolyPlugins\Speedy_Search\Log;
use PolyPlugins\Speedy_Search\Utils;

if (!defined('ABSPATH')) exit;

class Settings {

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
   * Array of setting field instances
   *
   * @var array
   */
  private $field_instances = array();
  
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
    Log::debug('Snappy Search settings admin initialized.');

		add_action('admin_menu', array($this, 'add_admin_menu'));
		add_action('admin_init', array($this, 'register_settings'));
		add_action('admin_init', array($this, 'load_setting_fields'));
    add_action('update_option_speedy_search_settings_polyplugins', array($this, 'maybe_rebuild_product_facets'), 10, 2);
    add_action('add_option_speedy_search_settings_polyplugins', array($this, 'maybe_rebuild_product_facets_on_add'), 10, 2);
    add_filter('plugin_action_links_' . plugin_basename($this->plugin), array($this, 'add_setting_link'));
    
    // $repo_enabled = Utils::get_option('repo_enabled');

    // if ($repo_enabled) {
		//   add_action('admin_menu', array($this, 'advanced_repo_search'));
    // }
  }

	/**
	 * Add admin menu to backend
	 *
	 * @return void
	 */
	public function add_admin_menu() {
    add_action('admin_notices', array($this, 'maybe_show_indexing_notice'));
    add_action('admin_notices', array($this, 'maybe_show_orders_indexing_notice'));
    add_action('admin_notices', array($this, 'maybe_show_admin_products_indexing_notice'));
    add_action('admin_notices', array($this, 'maybe_show_missing_extensions_notice'));
		add_menu_page(__('Snappy Search', 'speedy-search'), __('Snappy Search', 'speedy-search'), 'manage_options', 'speedy-search', array($this, 'options_page'), 'dashicons-search');
    add_submenu_page('speedy-search', __('General', 'speedy-search'), __('General', 'speedy-search'), 'manage_options', 'speedy-search', array($this, 'options_page'));
    add_submenu_page('speedy-search', __('Popular', 'speedy-search'), __('Popular', 'speedy-search'), 'manage_options', 'speedy-search-popular', array($this, 'redirect_to_popular_tab'));
    add_submenu_page('speedy-search', __('Synonyms', 'speedy-search'), __('Synonyms', 'speedy-search'), 'manage_options', 'speedy-search-synonyms', array($this, 'redirect_to_synonyms_tab'));
    add_submenu_page('speedy-search', __('Exclusions', 'speedy-search'), __('Exclusions', 'speedy-search'), 'manage_options', 'speedy-search-exclusions', array($this, 'redirect_to_exclusions_tab'));
    add_submenu_page('speedy-search', __('Posts', 'speedy-search'), __('Posts', 'speedy-search'), 'manage_options', 'speedy-search-posts', array($this, 'redirect_to_posts_tab'));
    add_submenu_page('speedy-search', __('Pages', 'speedy-search'), __('Pages', 'speedy-search'), 'manage_options', 'speedy-search-pages', array($this, 'redirect_to_pages_tab'));
    
    if (class_exists('WooCommerce')) {
      add_submenu_page('speedy-search', __('Products', 'speedy-search'), __('Products', 'speedy-search'), 'manage_options', 'speedy-search-products', array($this, 'redirect_to_products_tab'));
      add_submenu_page('speedy-search', __('Orders', 'speedy-search'), __('Orders', 'speedy-search'), 'manage_options', 'speedy-search-orders', array($this, 'redirect_to_orders_tab'));
      add_submenu_page('speedy-search', __('Filters', 'speedy-search'), __('Filters', 'speedy-search'), 'manage_options', 'speedy-search-filters', array($this, 'redirect_to_filters_tab'));
    }

    if (class_exists('Easy_Digital_Downloads')) {
      add_submenu_page('speedy-search', __('Downloads', 'speedy-search'), __('Downloads', 'speedy-search'), 'manage_options', 'speedy-search-downloads', array($this, 'redirect_to_downloads_tab'));
    }

    add_submenu_page('speedy-search', __('Indexing', 'speedy-search'), __('Indexing', 'speedy-search'), 'manage_options', 'speedy-search-indexing', array($this, 'redirect_to_indexing_tab'));
    add_submenu_page('speedy-search', __('Advanced', 'speedy-search'), __('Advanced', 'speedy-search'), 'manage_options', 'speedy-search-advanced', array($this, 'redirect_to_advanced_tab'));
    add_submenu_page('speedy-search', __('Debug', 'speedy-search'), __('Debug', 'speedy-search'), 'manage_options', 'speedy-search-debug', array($this, 'redirect_to_debug_tab'));
    // add_submenu_page('speedy-search', __('Repo', 'speedy-search'), __('Repo', 'speedy-search'), 'manage_options', 'speedy-search-repo', array($this, 'redirect_to_repo_tab'));
	}
  
  /**
   * Maybe show indexing notice
   *
   * @return void
   */
  public function maybe_show_indexing_notice() {
    $enabled = Utils::get_option('enabled');

    if (!$enabled) {
      return;
    }

    $screen = get_current_screen();
    if ($screen && ($screen->id === 'woocommerce_page_wc-orders' || $screen->id === 'edit-shop_order')) {
      return;
    }

    $is_indexing = Utils::is_indexing();
    ?>
    <?php if ($is_indexing) : ?>
      <div class="notice notice-warning">
        <p><?php esc_html_e('Snappy Search is currently indexing.', 'speedy-search'); ?></p>
      </div>
    <?php endif; ?>
    <?php
  }

  /**
   * Notice on WooCommerce orders list while the orders search index is still building.
   *
   * @return void
   */
  public function maybe_show_orders_indexing_notice() {
    if (!class_exists('WooCommerce')) {
      return;
    }

    if (!current_user_can('edit_shop_orders')) {
      return;
    }

    $enabled = Utils::get_option('enabled');
    if (!$enabled) {
      return;
    }

    $order_options   = Utils::get_option('orders');
    $orders_enabled  = isset($order_options['enabled']) ? $order_options['enabled'] : 0;
    if (!$orders_enabled) {
      return;
    }

    $screen = get_current_screen();
    if (!$screen) {
      return;
    }

    $is_wc_orders_list = ($screen->id === 'woocommerce_page_wc-orders' || $screen->id === 'edit-shop_order');
    if (!$is_wc_orders_list) {
      return;
    }

    if (Utils::is_orders_index_complete()) {
      return;
    }

    ?>
    <div class="notice notice-warning">
      <p><?php esc_html_e('Snappy Search is still building the orders search index. Standard WooCommerce order search is in use until indexing finishes.', 'speedy-search'); ?></p>
    </div>
    <?php
  }

  /**
   * Notice on the products list while the admin product index is still building.
   *
   * @return void
   */
  public function maybe_show_admin_products_indexing_notice() {
    if (!Utils::is_admin_products_enabled()) {
      return;
    }

    if (!current_user_can('edit_products')) {
      return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->id !== 'edit-product') {
      return;
    }

    if (Utils::is_admin_products_index_complete()) {
      return;
    }

    ?>
    <div class="notice notice-warning">
      <p><?php esc_html_e('Snappy Search is still building the admin product index. Standard WordPress product search is in use until indexing finishes.', 'speedy-search'); ?></p>
    </div>
    <?php
  }
  
  /**
   * Maybe show missing extensions notice
   *
   * @return void
   */
  public function maybe_show_missing_extensions_notice() {
    $is_missing_extensions = Utils::is_missing_extensions();
    ?>
    <?php if ($is_missing_extensions) : ?>
      <div class="notice notice-error">
        <p><?php esc_html_e('Snappy Search requires the following extensions:', 'speedy-search'); ?></p>
        <?php foreach($is_missing_extensions as $missing_extension) : ?>
          <li><?php echo esc_html($missing_extension); ?></li>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php
  }
  
	/**
	 * Register Settings
	 *
	 * @return void
	 */
	public function register_settings() {
    // Register the setting page
    register_setting(
      'speedy_search_polyplugins',          // Option group
      'speedy_search_settings_polyplugins', // Option name
      array($this, 'sanitize')
    );
	}
  
	/**
	 * Load setting fields
	 *
	 * @return void
	 */
	public function load_setting_fields() {
    $field_classes = array(
      'advanced'  => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Advanced',
      'debug'     => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Debug',
      'downloads' => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Downloads',
      'exclusions' => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Exclusions',
      'filters'   => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Filters',
      'general'   => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\General',
      'indexing'  => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Indexing',
      'pages'     => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Pages',
      'popular'   => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Popular',
      'orders'    => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Orders',
      'posts'     => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Posts',
      'products'  => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Products',
      // 'repo'      => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Repo',
      'synonyms'  => '\PolyPlugins\Speedy_Search\Backend\Admin\Fields\Synonyms',
    );

    foreach ($field_classes as $key => $class) {
      if (class_exists($class)) {
        $instance = new $class($this->plugin, $this->version, $this->plugin_dir_url);
        $instance->init();

        $this->field_instances[$key] = $instance;
      }
    }
	}

	/**
	 * Render options page
	 *
	 * @return void
	 */
	public function options_page() {
  ?>
    <form action='options.php' method='post'>
      <div class="bootstrap-wrapper">
        <div class="container">
          <div class="row">
            <div class="col-3"></div>
            <div class="col-6">
              <h1><?php esc_html_e('Snappy Search Settings', 'speedy-search'); ?></h1>
            </div>
            <div class="col-3"></div>
          </div>
          <div class="row">
            <div class="nav-links col-12 col-md-6 col-xl-3">
              <ul>
                <li>
                  <a href="javascript:void(0);" class="active" data-section="general">
                    <i class="bi bi-gear-fill"></i>
                    <?php esc_html_e('General', 'speedy-search'); ?>
                  </a>
                </li>
                <li>
                  <a href="javascript:void(0);" data-section="popular">
                    <i class="bi bi-fire"></i>
                    <?php esc_html_e('Popular', 'speedy-search'); ?>
                  </a>
                </li>
                <li>
                  <a href="javascript:void(0);" data-section="synonyms">
                    <i class="bi bi-arrow-left-right"></i>
                    <?php esc_html_e('Synonyms', 'speedy-search'); ?>
                  </a>
                </li>
                <li>
                  <a href="javascript:void(0);" data-section="exclusions">
                    <i class="bi bi-slash-circle"></i>
                    <?php esc_html_e('Exclusions', 'speedy-search'); ?>
                  </a>
                </li>
                <li>
                  <a href="javascript:void(0);" data-section="posts">
                    <i class="bi bi-pencil"></i>
                    <?php esc_html_e('Posts', 'speedy-search'); ?>
                  </a>
                </li>
                <li>
                  <a href="javascript:void(0);" data-section="pages">
                    <i class="bi bi-file-earmark-fill"></i>
                    <?php esc_html_e('Pages', 'speedy-search'); ?>
                  </a>
                </li>
                <?php if (class_exists('WooCommerce')) : ?>
                  <li>
                    <a href="javascript:void(0);" data-section="products">
                      <i class="bi bi-bag-fill"></i>
                      <?php esc_html_e('Products', 'speedy-search'); ?>
                    </a>
                  </li>
                  <li>
                    <a href="javascript:void(0);" data-section="orders">
                      <i class="bi bi-box-seam-fill"></i>
                      <?php esc_html_e('Orders', 'speedy-search'); ?>
                    </a>
                  </li>
                <?php endif; ?>
                <li>
                  <a href="javascript:void(0);" data-section="indexing">
                    <i class="bi bi-ui-checks-grid"></i>
                    <?php esc_html_e('Indexing', 'speedy-search'); ?>
                  </a>
                </li>
                <?php if (class_exists('WooCommerce')) : ?>
                  <li>
                    <a href="javascript:void(0);" data-section="filters">
                      <i class="bi bi-funnel-fill"></i>
                      <?php esc_html_e('Filters', 'speedy-search'); ?>
                    </a>
                  </li>
                <?php endif; ?>
                <?php if (class_exists('Easy_Digital_Downloads')) : ?>
                  <li>
                    <a href="javascript:void(0);" data-section="downloads">
                      <i class="bi bi-file-earmark-arrow-down-fill"></i>
                      <?php esc_html_e('Downloads', 'speedy-search'); ?>
                    </a>
                  </li>
                <?php endif; ?>
                <li>
                  <a href="javascript:void(0);" data-section="advanced">
                    <i class="bi bi-sliders"></i>
                    <?php esc_html_e('Advanced', 'speedy-search'); ?>
                  </a>
                </li>
                <?php /*
                <li>
                  <a href="javascript:void(0);" data-section="repo">
                    <i class="bi bi-plug-fill"></i>
                    <?php esc_html_e('Repo', 'speedy-search'); ?>
                  </a>
                </li>
                */ ?>
                <li>
                  <a href="javascript:void(0);" data-section="debug">
                    <i class="bi bi-bug-fill"></i>
                    <?php esc_html_e('Debug', 'speedy-search'); ?>
                  </a>
                </li>
                <li>
                  <a href="javascript:void(0);" data-section="reindex">
                    <i class="bi bi-database-fill"></i>
                    <?php esc_html_e('Reindex', 'speedy-search'); ?>
                  </a>
                </li>
              </ul>
            </div>
            <div class="tabs col-12 col-md-6 col-xl-6">
              <?php settings_errors(); ?>
              <div class="tab general">
                <?php if (!wp_using_ext_object_cache()) : ?>
                  <div class="danger">
                    <?php esc_html_e('You do not currently have a persistent object cache enabled. For best Snappy Search performance, we recommend enabling a persistent object cache (Redis/Memcached). Snappy Search will still work without it, but caching may be less effective.', 'speedy-search'); ?>
                  </div>
                <?php endif; ?>
                <?php
                do_settings_sections('speedy_search_general_polyplugins');
                ?>
              </div>

              <div class="tab popular" style="display: none;">
                <?php
                do_settings_sections('speedy_search_popular_polyplugins');
                ?>
              </div>

              <div class="tab synonyms" style="display: none;">
                <?php
                do_settings_sections('speedy_search_synonyms_polyplugins');
                ?>
              </div>

              <div class="tab exclusions" style="display: none;">
                <?php
                do_settings_sections('speedy_search_exclusions_polyplugins');
                ?>
              </div>

              <div class="tab posts" style="display: none;">
                <?php
                do_settings_sections('speedy_search_posts_polyplugins');
                ?>
              </div>

              <div class="tab pages" style="display: none;">
                <?php
                do_settings_sections('speedy_search_pages_polyplugins');
                ?>
              </div>

              <?php if (class_exists('WooCommerce')) : ?>
                <div class="tab products" style="display: none;">
                  <?php
                  do_settings_sections('speedy_search_products_polyplugins');
                  ?>
                </div>
                <div class="tab orders" style="display: none;">
                  <?php
                  do_settings_sections('speedy_search_orders_polyplugins');
                  ?>
                </div>
              <?php endif; ?>

              <div class="tab indexing" style="display: none;">
                
                <div class="warning">
                  <?php esc_html_e('Choose which parts of posts, pages, products, and downloads are written into the search index. At least one option must stay enabled. After changing these settings, the index is rebuilt automatically.', 'speedy-search'); ?>
                </div>
                <?php
                do_settings_sections('speedy_search_indexing_polyplugins');
                ?>
              </div>

              <?php if (class_exists('WooCommerce')) : ?>
                <div class="tab filters" style="display: none;">
                  <?php
                  do_settings_sections('speedy_search_filters_polyplugins');
                  ?>
                </div>
              <?php endif; ?>

              <?php if (class_exists('Easy_Digital_Downloads')) : ?>
                <div class="tab downloads" style="display: none;">
                  <?php
                  do_settings_sections('speedy_search_downloads_polyplugins');
                  ?>
                </div>
              <?php endif; ?>

              <div class="tab advanced" style="display: none;">
                <div class="warning">
                  <?php esc_html_e('Due to the layout differences of various themes, this more than likely will require a developer to add and customize the snappy-search-advanced-search-form.php template in your theme.', 'speedy-search'); ?> If you need a developer you can <a href="https://www.polyplugins.com/contact/" target="_blank">hire us</a> to help.
                </div>
                <?php
                do_settings_sections('speedy_search_advanced_polyplugins');
                ?>
              </div>

              <div class="tab repo" style="display: none;">
                <?php
                do_settings_sections('speedy_search_repo_polyplugins');
                ?>
              </div>

              <div class="tab debug" style="display: none;">
                <?php
                do_settings_sections('speedy_search_debug_polyplugins');
                ?>
              </div>
            
              <?php
              settings_fields('speedy_search_polyplugins');
              submit_button();
              ?>
              
            </div>

            <div class="ctas col-12 col-md-12 col-xl-3">
              <div class="cta">
                <h2 style="color: #fff;">Something Not Working?</h2>
                <p>We pride ourselves on quality, so if something isn't working or you have a suggestion, feel free to call or email us. We're based out of Tennessee in the USA.
                <p><a href="https://www.polyplugins.com/contact/" class="button button-primary" style="text-decoration: none; color: #fff; font-weight: 700; text-transform: uppercase; background-color: #333; border-color: #333;" target="_blank">Email Us</a></p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </form>
  <?php
  }

  public function redirect_to_advanced_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=advanced'));

    exit;
  }

  public function redirect_to_debug_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=debug'));

    exit;
  }

  public function redirect_to_downloads_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=downloads'));
    
    exit;
  }

  public function redirect_to_orders_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=orders'));
    
    exit;
  }

  public function redirect_to_filters_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=filters'));

    exit;
  }

  public function redirect_to_indexing_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=indexing'));

    exit;
  }

  public function redirect_to_pages_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=pages'));
    
    exit;
  }

  public function redirect_to_popular_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=popular'));
    
    exit;
  }

  public function redirect_to_synonyms_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=synonyms'));

    exit;
  }

  public function redirect_to_exclusions_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=exclusions'));

    exit;
  }

  public function redirect_to_posts_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=posts'));
    
    exit;
  }

  public function redirect_to_products_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=products'));
    
    exit;
  }

  public function redirect_to_repo_tab() {
    wp_safe_redirect(admin_url('admin.php?page=speedy-search&tab=repo'));
    
    exit;
  }

  /**
   * Sanitize Options
   *
   * @param  array $input Array of option inputs
   * @return array $sanitary_values Array of sanitized options
   */
  public function sanitize($input) {
		$sanitary_values    = array();
    $allowed_types      = Utils::get_allowed_types();
    $allowed_post_types = Utils::get_allowed_post_types();

    if (isset($input['enabled']) && $input['enabled']) {
      $sanitary_values['enabled'] = $input['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['enabled'] = false;
    }

    if (isset($input['debug']['enabled']) && $input['debug']['enabled']) {
      $sanitary_values['debug']['enabled'] = $input['debug']['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['debug']['enabled'] = false;
    }

    if (isset($input['show_fetch_time']) && $input['show_fetch_time']) {
      $sanitary_values['show_fetch_time'] = $input['show_fetch_time'] === 'on' ? true : false;
    } else {
      $sanitary_values['show_fetch_time'] = false;
    }

    $result_part_keys = array(
      'show_result_image',
      'show_result_excerpt',
      'show_result_rating',
      'show_result_price',
      'show_result_sku',
      'show_result_stock',
      'show_result_cart',
    );

    foreach ($result_part_keys as $result_part_key) {
      if (isset($input[$result_part_key]) && $input[$result_part_key]) {
        $sanitary_values[$result_part_key] = $input[$result_part_key] === 'on' ? true : false;
      } else {
        $sanitary_values[$result_part_key] = false;
      }
    }

    if (isset($input['default_result_type']) && $input['default_result_type']) {
      if (array_key_exists($input['default_result_type'], $allowed_post_types)) {
			  $sanitary_values['default_result_type'] = sanitize_text_field($input['default_result_type']);
      } else {
        $sanitary_values['default_result_type'] = $allowed_post_types[0];
      }
		}

    if (isset($input['database_type'])) {
      $allowed_db_types      = array('mysql', 'sqlite');
      $database_type         = sanitize_text_field($input['database_type']);
		  $current_database_type = Utils::get_option('database_type') ?: 'mysql';

      if (in_array($database_type, $allowed_db_types, true)) {
        $sanitary_values['database_type'] = $database_type;
      } else {
        $sanitary_values['database_type'] = 'mysql';
      }

      if ($current_database_type !== $database_type) {
        Utils::reindex();
      }
    }

    if (isset($input['characters']) && is_numeric($input['characters'])) {
			$characters = (int) $input['characters'];
			$min        = Utils::get_min_search_characters();

			if ($characters < $min) {
				$characters = $min;
			}

			$sanitary_values['characters'] = $characters;
		}

    if (isset($input['max_characters']) && is_numeric($input['max_characters'])) {
			$sanitary_values['max_characters'] = sanitize_text_field($input['max_characters']);
		}

    if (isset($input['typing_delay']) && is_numeric($input['typing_delay'])) {
			$sanitary_values['typing_delay'] = sanitize_text_field($input['typing_delay']);
		}

    if (isset($input['shortcode_filters_enabled']) && $input['shortcode_filters_enabled']) {
      $sanitary_values['shortcode_filters_enabled'] = $input['shortcode_filters_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['shortcode_filters_enabled'] = false;
    }

    if (isset($input['selector_filters_enabled']) && $input['selector_filters_enabled']) {
      $sanitary_values['selector_filters_enabled'] = $input['selector_filters_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['selector_filters_enabled'] = false;
    }

    if (isset($input['selector']) && $input['selector']) {
			$sanitary_values['selector'] = sanitize_text_field($input['selector']);
		}

    if (isset($input['filters_custom_fields']) && $input['filters_custom_fields']) {
			$sanitary_values['filters_custom_fields'] = sanitize_text_field($input['filters_custom_fields']);
		}

    if (isset($input['filters_attributes']) && $input['filters_attributes']) {
      $sanitary_values['filters_attributes'] = sanitize_text_field($input['filters_attributes']);
    }

    if (isset($input['filters_acf_fields']) && $input['filters_acf_fields']) {
      $sanitary_values['filters_acf_fields'] = sanitize_text_field($input['filters_acf_fields']);
    }

    if (isset($input['filters_rating_enabled']) && $input['filters_rating_enabled']) {
      $sanitary_values['filters_rating_enabled'] = $input['filters_rating_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['filters_rating_enabled'] = false;
    }

    if (isset($input['filters_price_range_enabled']) && $input['filters_price_range_enabled']) {
      $sanitary_values['filters_price_range_enabled'] = $input['filters_price_range_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['filters_price_range_enabled'] = false;
    }

    if (isset($input['filters_category_enabled']) && $input['filters_category_enabled']) {
      $sanitary_values['filters_category_enabled'] = $input['filters_category_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['filters_category_enabled'] = false;
    }

    if (isset($input['filters_catalog_enabled']) && $input['filters_catalog_enabled']) {
      $sanitary_values['filters_catalog_enabled'] = $input['filters_catalog_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['filters_catalog_enabled'] = false;
    }

    if (isset($input['popular']['enabled']) && $input['popular']['enabled']) {
      $sanitary_values['popular']['enabled'] = $input['popular']['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['popular']['enabled'] = false;
    }

    $popular_positions = array('under_input', 'above_tabs', 'below_tabs', 'below_results');
    $popular_position  = isset($input['popular']['position']) ? sanitize_key($input['popular']['position']) : 'under_input';

    if (!in_array($popular_position, $popular_positions, true)) {
      $popular_position = 'under_input';
    }

    $sanitary_values['popular']['position'] = $popular_position;

    $popular_term_sources = array('manual', 'automatic', 'both');
    $popular_term_source  = isset($input['popular']['term_source']) ? sanitize_key($input['popular']['term_source']) : 'automatic';

    if (!in_array($popular_term_source, $popular_term_sources, true)) {
      $popular_term_source = 'automatic';
    }

    $sanitary_values['popular']['term_source'] = $popular_term_source;

    if (isset($input['popular']['heading'])) {
      $sanitary_values['popular']['heading'] = sanitize_text_field($input['popular']['heading']);
    }

    if (isset($input['popular']['manual_enabled']) && $input['popular']['manual_enabled']) {
      $sanitary_values['popular']['manual_enabled'] = $input['popular']['manual_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['popular']['manual_enabled'] = false;
    }

    if (isset($input['popular']['limit']) && is_numeric($input['popular']['limit'])) {
			$sanitary_values['popular']['limit'] = sanitize_text_field($input['popular']['limit']);
		}

    if (isset($input['popular']['days']) && is_numeric($input['popular']['days'])) {
			$sanitary_values['popular']['days'] = sanitize_text_field($input['popular']['days']);
		}

    if (isset($input['popular']['delay']) && is_numeric($input['popular']['delay'])) {
			$sanitary_values['popular']['delay'] = sanitize_text_field($input['popular']['delay']);
		}

    if (isset($input['popular']['characters']) && is_numeric($input['popular']['characters'])) {
			$sanitary_values['popular']['characters'] = sanitize_text_field($input['popular']['characters']);
		}

    if (isset($input['popular']['result_count']) && is_numeric($input['popular']['result_count'])) {
			$sanitary_values['popular']['result_count'] = sanitize_text_field($input['popular']['result_count']);
		}

    $sanitary_values['synonyms'] = array();

    if (isset($input['synonyms']) && is_array($input['synonyms'])) {
      foreach ($input['synonyms'] as $row) {
        if (!is_array($row)) {
          continue;
        }

        $word          = isset($row['word']) ? sanitize_text_field($row['word']) : '';
        $synonyms_raw  = isset($row['synonyms']) ? sanitize_text_field($row['synonyms']) : '';
        $synonym_items = array_filter(array_map('trim', explode(',', $synonyms_raw)));
        $synonym_items = array_unique(array_map('sanitize_text_field', $synonym_items));

        if ($word === '' || empty($synonym_items)) {
          continue;
        }

        $sanitary_values['synonyms'][] = array(
          'word'     => $word,
          'synonyms' => implode(', ', $synonym_items),
        );
      }
    }

    $sanitary_values['exclusions'] = array();

    if (isset($input['exclusions']) && is_array($input['exclusions'])) {
      foreach ($input['exclusions'] as $row) {
        if (!is_array($row)) {
          continue;
        }

        $when_raw      = isset($row['when']) ? sanitize_text_field($row['when']) : '';
        $when          = preg_replace('/\s+/', ' ', trim($when_raw));
        $exclude_raw   = isset($row['exclude']) ? sanitize_text_field($row['exclude']) : '';
        $exclude_items = array_filter(array_map('trim', explode(',', $exclude_raw)));
        $exclude_items = array_unique(array_map('sanitize_text_field', $exclude_items));

        if ($when === '' || empty($exclude_items)) {
          continue;
        }

        $sanitary_values['exclusions'][] = array(
          'when'    => $when,
          // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Settings key name, not a WP_Query parameter.
          'exclude' => implode(', ', $exclude_items),
        );
      }
    }

    if (isset($input['posts']['enabled']) && $input['posts']['enabled']) {
      $sanitary_values['posts']['enabled'] = $input['posts']['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['posts']['enabled'] = false;
    }

    if (isset($input['posts']['tab_enabled']) && $input['posts']['tab_enabled']) {
      $sanitary_values['posts']['tab_enabled'] = $input['posts']['tab_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['posts']['tab_enabled'] = false;
    }

    if (isset($input['posts']['title_only_search']) && $input['posts']['title_only_search']) {
      $sanitary_values['posts']['title_only_search'] = $input['posts']['title_only_search'] === 'on' ? true : false;
    } else {
      $sanitary_values['posts']['title_only_search'] = false;
    }

    if (isset($input['posts']['boolean_search']) && $input['posts']['boolean_search']) {
      $sanitary_values['posts']['boolean_search'] = $input['posts']['boolean_search'] === 'on' ? true : false;
    } else {
      $sanitary_values['posts']['boolean_search'] = false;
    }

    if (isset($input['posts']['batch']) && is_numeric($input['posts']['batch'])) {
			$sanitary_values['posts']['batch'] = sanitize_text_field($input['posts']['batch']);
		}

    if (isset($input['posts']['result_limit']) && is_numeric($input['posts']['result_limit'])) {
			$sanitary_values['posts']['result_limit'] = sanitize_text_field($input['posts']['result_limit']);
		}

    if (isset($input['pages']['enabled']) && $input['pages']['enabled']) {
      $sanitary_values['pages']['enabled'] = $input['pages']['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['pages']['enabled'] = false;
    }

    if (isset($input['pages']['tab_enabled']) && $input['pages']['tab_enabled']) {
      $sanitary_values['pages']['tab_enabled'] = $input['pages']['tab_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['pages']['tab_enabled'] = false;
    }

    if (isset($input['pages']['title_only_search']) && $input['pages']['title_only_search']) {
      $sanitary_values['pages']['title_only_search'] = $input['pages']['title_only_search'] === 'on' ? true : false;
    } else {
      $sanitary_values['pages']['title_only_search'] = false;
    }

    if (isset($input['pages']['boolean_search']) && $input['pages']['boolean_search']) {
      $sanitary_values['pages']['boolean_search'] = $input['pages']['boolean_search'] === 'on' ? true : false;
    } else {
      $sanitary_values['pages']['boolean_search'] = false;
    }

    if (isset($input['pages']['batch']) && is_numeric($input['pages']['batch'])) {
			$sanitary_values['pages']['batch'] = sanitize_text_field($input['pages']['batch']);
		}

    if (isset($input['pages']['result_limit']) && is_numeric($input['pages']['result_limit'])) {
			$sanitary_values['pages']['result_limit'] = sanitize_text_field($input['pages']['result_limit']);
		}

    if (isset($input['products']['enabled']) && $input['products']['enabled']) {
      $sanitary_values['products']['enabled'] = $input['products']['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['enabled'] = false;
    }

    if (isset($input['products']['tab_enabled']) && $input['products']['tab_enabled']) {
      $sanitary_values['products']['tab_enabled'] = $input['products']['tab_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['tab_enabled'] = false;
    }

    if (isset($input['products']['title_only_search']) && $input['products']['title_only_search']) {
      $sanitary_values['products']['title_only_search'] = $input['products']['title_only_search'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['title_only_search'] = false;
    }

    if (isset($input['products']['boolean_search']) && $input['products']['boolean_search']) {
      $sanitary_values['products']['boolean_search'] = $input['products']['boolean_search'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['boolean_search'] = false;
    }

    if (isset($input['products']['batch']) && is_numeric($input['products']['batch'])) {
			$sanitary_values['products']['batch'] = sanitize_text_field($input['products']['batch']);
		}

    if (isset($input['products']['result_limit']) && is_numeric($input['products']['result_limit'])) {
			$sanitary_values['products']['result_limit'] = sanitize_text_field($input['products']['result_limit']);
		}

    if (isset($input['products']['out_of_stock_last']) && $input['products']['out_of_stock_last']) {
      $sanitary_values['products']['out_of_stock_last'] = $input['products']['out_of_stock_last'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['out_of_stock_last'] = false;
    }

    if (isset($input['products']['out_of_stock_fallback']) && $input['products']['out_of_stock_fallback']) {
      $sanitary_values['products']['out_of_stock_fallback'] = $input['products']['out_of_stock_fallback'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['out_of_stock_fallback'] = false;
    }

    if (isset($input['products']['top_sellers_first']) && $input['products']['top_sellers_first']) {
      $sanitary_values['products']['top_sellers_first'] = $input['products']['top_sellers_first'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['top_sellers_first'] = false;
    }

    if (isset($input['products']['sort_by_rating']) && $input['products']['sort_by_rating']) {
      $sanitary_values['products']['sort_by_rating'] = $input['products']['sort_by_rating'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['sort_by_rating'] = false;
    }

    if (isset($input['products']['featured_first']) && $input['products']['featured_first']) {
      $sanitary_values['products']['featured_first'] = $input['products']['featured_first'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['featured_first'] = false;
    }

    if (isset($input['products']['admin_enabled']) && $input['products']['admin_enabled']) {
      $sanitary_values['products']['admin_enabled'] = $input['products']['admin_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['products']['admin_enabled'] = false;
    }

    if (isset($input['orders']['enabled']) && $input['orders']['enabled']) {
      $sanitary_values['orders']['enabled'] = $input['orders']['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['orders']['enabled'] = false;
    }

    if (isset($input['orders']['batch']) && is_numeric($input['orders']['batch'])) {
			$sanitary_values['orders']['batch'] = sanitize_text_field($input['orders']['batch']);
		}

    if (isset($input['orders']['result_limit']) && is_numeric($input['orders']['result_limit'])) {
			$sanitary_values['orders']['result_limit'] = sanitize_text_field($input['orders']['result_limit']);
		}

    if (isset($input['orders']['boolean_search']) && $input['orders']['boolean_search']) {
      $sanitary_values['orders']['boolean_search'] = $input['orders']['boolean_search'] === 'on' ? true : false;
    } else {
      $sanitary_values['orders']['boolean_search'] = false;
    }

    if (isset($input['downloads']['enabled']) && $input['downloads']['enabled']) {
      $sanitary_values['downloads']['enabled'] = $input['downloads']['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['downloads']['enabled'] = false;
    }

    if (isset($input['downloads']['tab_enabled']) && $input['downloads']['tab_enabled']) {
      $sanitary_values['downloads']['tab_enabled'] = $input['downloads']['tab_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['downloads']['tab_enabled'] = false;
    }

    if (isset($input['downloads']['title_only_search']) && $input['downloads']['title_only_search']) {
      $sanitary_values['downloads']['title_only_search'] = $input['downloads']['title_only_search'] === 'on' ? true : false;
    } else {
      $sanitary_values['downloads']['title_only_search'] = false;
    }

    if (isset($input['downloads']['boolean_search']) && $input['downloads']['boolean_search']) {
      $sanitary_values['downloads']['boolean_search'] = $input['downloads']['boolean_search'] === 'on' ? true : false;
    } else {
      $sanitary_values['downloads']['boolean_search'] = false;
    }

    if (isset($input['downloads']['batch']) && is_numeric($input['downloads']['batch'])) {
			$sanitary_values['downloads']['batch'] = sanitize_text_field($input['downloads']['batch']);
		}

    if (isset($input['downloads']['result_limit']) && is_numeric($input['downloads']['result_limit'])) {
			$sanitary_values['downloads']['result_limit'] = sanitize_text_field($input['downloads']['result_limit']);
		}

    if (isset($input['advanced']['enabled']) && $input['advanced']['enabled']) {
      $sanitary_values['advanced']['enabled'] = $input['advanced']['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['advanced']['enabled'] = false;
    }

    if (isset($input['advanced']['enabled_types']) && is_array($input['advanced']['enabled_types'])) {
      // Only keep allowed types
      $sanitary_values['advanced']['enabled_types'] = array();

      foreach ($input['advanced']['enabled_types'] as $type) {
        if (array_key_exists($type, $allowed_types)) {
          $sanitary_values['advanced']['enabled_types'][] = sanitize_text_field($type);
        }
      }
    } else {
      foreach ($allowed_types as $key => $label) {
        $sanitary_values['advanced']['enabled_types'][] = $key;
      }
    }

    if (isset($input['advanced']['title']) && $input['advanced']['title']) {
			$sanitary_values['advanced']['title'] = sanitize_text_field($input['advanced']['title']);
		}

    if (isset($input['advanced']['placeholder']) && $input['advanced']['placeholder']) {
			$sanitary_values['advanced']['placeholder'] = sanitize_text_field($input['advanced']['placeholder']);
		}

    if (isset($input['advanced']['filters_enabled']) && $input['advanced']['filters_enabled']) {
      $sanitary_values['advanced']['filters_enabled'] = $input['advanced']['filters_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['advanced']['filters_enabled'] = false;
    }

    if (isset($input['repo_enabled']) && $input['repo_enabled']) {
      $sanitary_values['repo_enabled'] = $input['repo_enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['repo_enabled'] = false;
    }

    $prev_opts = Utils::get_options();

    if (!is_array($prev_opts)) {
      $prev_opts = array();
    }

    $prev_indexing = isset($prev_opts['indexing']) && is_array($prev_opts['indexing']) ? $prev_opts['indexing'] : array();

    $indexing_input = isset($input['indexing']) && is_array($input['indexing']) ? $input['indexing'] : array();

    $idx_defaults = array(
      'title'                 => true,
      'content'               => true,
      'categories'            => true,
      'tags'                  => true,
      'author'                => true,
      'product_sku'           => true,
      'product_custom_fields' => true,
    );

    $sanitary_idx = array(
      'title'      => isset($indexing_input['title']) && $indexing_input['title'] === 'on',
      'content'    => isset($indexing_input['content']) && $indexing_input['content'] === 'on',
      'categories' => isset($indexing_input['categories']) && $indexing_input['categories'] === 'on',
      'tags'       => isset($indexing_input['tags']) && $indexing_input['tags'] === 'on',
      'author'     => isset($indexing_input['author']) && $indexing_input['author'] === 'on',
    );

    if (class_exists('WooCommerce')) {
      $sanitary_idx['product_sku']           = isset($indexing_input['product_sku']) && $indexing_input['product_sku'] === 'on';
      $sanitary_idx['product_custom_fields'] = isset($indexing_input['product_custom_fields']) && $indexing_input['product_custom_fields'] === 'on';
    } else {
      $sanitary_idx['product_sku']           = array_key_exists('product_sku', $prev_indexing) ? (bool) $prev_indexing['product_sku'] : true;
      $sanitary_idx['product_custom_fields'] = array_key_exists('product_custom_fields', $prev_indexing) ? (bool) $prev_indexing['product_custom_fields'] : true;
    }

    $n = Utils::count_enabled_indexing_sources($sanitary_idx);

    if ($n === 0) {
      add_settings_error('speedy_search_messages', 'speedy_indexing_none', __('Keep at least one source enabled for indexing.', 'speedy-search'), 'error');

      Log::warning('Indexing settings save rejected: all sources were disabled; restored defaults or previous values.');

      $restore = array();

      foreach ($idx_defaults as $k => $def) {
        $restore[$k] = array_key_exists($k, $prev_indexing) ? (bool) $prev_indexing[$k] : $def;
      }

      if (Utils::count_enabled_indexing_sources($restore) === 0) {
        $sanitary_values['indexing'] = $idx_defaults;
      } else {
        $sanitary_values['indexing'] = $restore;
      }
    } else {
      $sanitary_values['indexing'] = $sanitary_idx;

      $old_flat = array();

      foreach ($idx_defaults as $k => $def) {
        $old_flat[$k] = array_key_exists($k, $prev_indexing) ? (bool) $prev_indexing[$k] : $def;
      }

      $changed = false;

      foreach ($idx_defaults as $k => $_) {
        if ($old_flat[$k] !== $sanitary_idx[$k]) {
          $changed = true;
          break;
        }
      }

      if ($changed) {
        Utils::reindex();
      }
    }

    $prev_admin_enabled = isset($prev_opts['products']['admin_enabled']) ? !empty($prev_opts['products']['admin_enabled']) : false;
    $new_admin_enabled  = isset($sanitary_values['products']['admin_enabled']) ? !empty($sanitary_values['products']['admin_enabled']) : false;

    if ($new_admin_enabled && !$prev_admin_enabled) {
      Utils::reset_admin_products_index();
    }

    return $sanitary_values;
  }

  /**
   * Rebuild catalog facets after settings save when catalog filters are on and facets need a refresh.
   *
   * @param  mixed $old_value Previous settings.
   * @param  mixed $new_value Saved settings.
   * @return void
   */
  public function maybe_rebuild_product_facets($old_value, $new_value) {
    // Result limit and other search settings are not part of every cache key, so a save must drop cached REST payloads.
    Utils::clear_api_cache();

    if (!is_array($new_value) || empty($new_value['filters_catalog_enabled'])) {
      return;
    }

    $old_value = is_array($old_value) ? $old_value : array();

    // Category and other facet lists are stored only while those filters are on, so a later enable must rebuild.
    if (Product_Facets::is_ready() && !$this->facet_filter_settings_changed($old_value, $new_value)) {
      return;
    }

    Product_Facets::rebuild();
    Utils::clear_api_cache();
  }

  /**
   * Whether catalog facet source settings changed.
   *
   * @param  array $old_value Previous settings.
   * @param  array $new_value Saved settings.
   * @return bool
   */
  private function facet_filter_settings_changed($old_value, $new_value) {
    $bool_keys = array(
      'filters_catalog_enabled',
      'filters_category_enabled',
    );

    foreach ($bool_keys as $key) {
      $old = !empty($old_value[$key]);
      $new = !empty($new_value[$key]);

      if ($old !== $new) {
        return true;
      }
    }

    $string_keys = array(
      'filters_attributes',
      'filters_custom_fields',
      'filters_acf_fields',
    );

    foreach ($string_keys as $key) {
      $old = isset($old_value[$key]) ? trim((string) $old_value[$key]) : '';
      $new = isset($new_value[$key]) ? trim((string) $new_value[$key]) : '';

      if ($old !== $new) {
        return true;
      }
    }

    return false;
  }

  /**
   * Rebuild catalog facets when settings are first saved with catalog filters on.
   *
   * @param  string $option    Option name.
   * @param  mixed  $new_value Saved settings.
   * @return void
   */
  public function maybe_rebuild_product_facets_on_add($option, $new_value) {
    $this->maybe_rebuild_product_facets(array(), $new_value);
  }
  
  /**
   * Add setting link
   *
   * @return void
   */
  public function add_setting_link($links) {
    $settings_link = '<a href="admin.php?page=speedy-search">Settings</a>';
    array_unshift($links, $settings_link);
    return $links;
  }

  public function advanced_repo_search() {
    add_submenu_page(
      'plugins.php',
      'Advanced Search',
      'Advanced Search',
      'manage_options',
      'repo-advanced-search',
      array($this, 'repo_advanced_search_page')
    );
  }

  public function repo_advanced_search_page() {
    include plugin_dir_path($this->plugin) . 'templates/repo-advanced-search.php';
  }

}