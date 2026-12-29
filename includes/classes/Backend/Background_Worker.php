<?php

namespace PolyPlugins\Speedy_Search\Backend;

use PolyPlugins\Speedy_Search\Log;
use PolyPlugins\Speedy_Search\TNTSearch;
use PolyPlugins\Speedy_Search\Utils;
use WP_Query;

if (!defined('ABSPATH')) exit;

class Background_Worker {

  private $tnt;
  private $options;
  
  /**
   * __construct
   *
   * @param mixed $plugin          Unused; accepts loader signature for consistency.
   * @param mixed $version         Unused.
   * @param mixed $plugin_dir_url   Unused.
   * @return void
   */
  public function __construct($plugin = null, $version = null, $plugin_dir_url = null) {
    $this->tnt     = TNTSearch::get_instance()->tnt();
    $this->options = Utils::get_options();
  }
  
  /**
   * init
   *
   * @return void
   */
  public function init() {
    Log::debug('Snappy Search background cron hooks registered.');

    add_action('wp', array($this, 'maybe_add_cron'));
    add_action('snappy_search_background_worker', array($this, 'background_worker'));
    add_action('snappy_search_orders_background_worker', array($this, 'orders_background_worker'));
    add_action('snappy_search_daily_background_worker', array($this, 'daily_background_worker'));
    add_action('cron_schedules', array($this, 'add_cron_schedules'));
  }

  /**
   * Maybe add cron
   *
   * @return void
   */
  public function maybe_add_cron() {
    if (!wp_next_scheduled('snappy_search_background_worker')) {
      wp_schedule_event(time(), 'every_minute', 'snappy_search_background_worker');
    }

    if (!wp_next_scheduled('snappy_search_daily_background_worker')) {
      wp_schedule_event(time(), 'daily', 'snappy_search_daily_background_worker');
    }

    if (!wp_next_scheduled('snappy_search_orders_background_worker')) {
      wp_schedule_event(time() + 30, 'every_minute', 'snappy_search_orders_background_worker');
    }
  }

  /**
   * Background worker
   *
   * @return void
   */
  public function background_worker() {
    if (CLI::cli_reindex_in_progress()) {
      return;
    }

    $enabled               = Utils::get_option('enabled');
    $is_missing_extensions = Utils::is_missing_extensions();

    // Don't continue if missing extensions
    if ($is_missing_extensions) {
      return;
    }

    if (!$enabled) {
      return;
    }

    $this->indexer();
  }

  /**
   * Orders-only background worker (separate cron so heavy wc_get_orders batches do not run in the same tick as content indexes).
   *
   * @return void
   */
  public function orders_background_worker() {
    if (CLI::cli_reindex_in_progress()) {
      return;
    }

    $enabled               = Utils::get_option('enabled');
    $is_missing_extensions = Utils::is_missing_extensions();

    if ($is_missing_extensions) {
      return;
    }

    if (!$enabled) {
      return;
    }

    if (!class_exists('WooCommerce')) {
      return;
    }

    $this->maybe_index_orders();
  }

  /**
   * Background worker
   *
   * @return void
   */
  public function daily_background_worker() {
    $enabled = Utils::get_option('enabled');

    if (!$enabled) {
      return;
    }

    $this->cleanup_old_term_logs();
  }
  
  /**
   * Indexer
   *
   * @return void
   */
  public function indexer() {
    $this->maybe_index('post');
    $this->maybe_index('page');

    if (class_exists('WooCommerce')) {
      $this->maybe_index('product');
      $this->maybe_index_admin_products();
    }

    if (class_exists('Easy_Digital_Downloads')) {
      $this->maybe_index('download');
    }
  }

  /**
   * Cleanup old term logs
   *
   * @return void
   */
  public function cleanup_old_term_logs() {
    $popular_options = Utils::get_option('popular');
    $enabled         = isset($popular_options['enabled']) ? $popular_options['enabled'] : false;

    if (!$enabled) {
      return;
    }

    $days = isset($popular_options['days']) ? $popular_options['days'] : 30;

    DB::delete_terms_older_than_x_days($days);
  }

  /**
   * Add cron schedules
   * @param  array $schedules The schedules array
   * @return array $schedules The schedules array
   */
  public function add_cron_schedules($schedules) {
    if (!isset($schedules['every_minute'])) {
      $schedules['every_minute'] = array(
        'interval' => 60,
        'display'  => __('Every Minute', 'speedy-search')
      );
    }
    
    return $schedules;
  }

  /**
   * Maybe index
   *
   * @return void
   */
  public function maybe_index($post_type) {
    if (CLI::cli_reindex_in_progress()) {
      return;
    }

    $type    = $post_type . 's';
    $options = Utils::get_option($type);
    $enabled = isset($options['enabled']) ? $options['enabled'] : 1;

    $index                = Utils::get_index($type);
    $is_indexing_complete = isset($index['complete']) ? true : false;

    if ($is_indexing_complete) {
      return;
    }

    if (!$enabled) {
      Utils::update_index($type, 'complete', true);

      return;
    }

    $index_name = Utils::get_index_name($post_type);

    try {
      if (!$index) {
        $this->tnt->createIndex($index_name);
      }

      $this->tnt->selectIndex($index_name);

      $progress = isset($index['progress']) ? $index['progress'] : 1;

      $args = array(
        'post_type'      => $post_type, 
        'posts_per_page' => isset($this->options[$type]['batch']) ? $this->options[$type]['batch'] : 20,
        'offset'         => $progress - 1,
        'orderby'        => 'date',
        'order'          => 'ASC',
        'post_status'    => 'publish'
      );

      $query = new WP_Query($args);

      if ($query->have_posts()) {
        $index = $this->tnt->getIndex();

        while ($query->have_posts()) {
          if (CLI::cli_reindex_in_progress()) {
            break;
          }

          $query->the_post();

          $post_id = get_the_ID();

          if ($post_type === 'product') {
            Product_Facets::sync_product($post_id, false);
          }

          $title   = get_the_title();
          $content = get_the_content();

          $args = array(
            'id'      => intval($post_id),
            'title'   => sanitize_text_field($title),
            'content' => sanitize_text_field($content),
            'author'  => Utils::get_index_author_text($post_id),
          );

          $args = Utils::add_taxonomy_terms_to_document($post_id, $args);

          if ($post_type === 'product') {
            $product    = wc_get_product($post_id);
            $visibility = $product->get_catalog_visibility();

            // If product does not have search visibility remove it
            if ($visibility === 'hidden' || $visibility === 'catalog') {
              continue;
            }

            $sku                    = get_post_meta($post_id, '_sku', true);
            $args['sku']            = sanitize_text_field($sku);
            $args['sku_normalized'] = sanitize_text_field(strtolower(str_replace('-', '', $sku)));
            $args                   = Utils::add_product_custom_fields_to_document($post_id, $args, $product);
          }

          $args = Utils::apply_index_field_settings_to_document($post_type, $args);
          $args = Utils::sanitize_index_document($args, 255);
          $index->insert($args);

          $progress++;

          Utils::update_index($type, 'progress', $progress);
        }
      } else {
        Utils::update_index($type, 'complete', true);

        if ($post_type === 'product') {
          Product_Facets::finish_reindex();
        }
      }

      wp_reset_postdata();
    } catch (\Throwable $e) {
      Log::error(sprintf('Background indexer failed for post_type %s: %s', $post_type, $e->getMessage()));
    }
  }

  /**
   * Maybe index orders
   *
   * @return void
   */
  public function maybe_index_orders() {
    if (CLI::cli_reindex_in_progress()) {
      return;
    }

    $post_type = 'shop_order';
    $type      = $post_type . 's';
    $options   = Utils::get_option('orders');
    $enabled   = isset($options['enabled']) ? $options['enabled'] : 1;

    $index                = Utils::get_index($type);
    $is_indexing_complete = isset($index['complete']) ? true : false;

    if ($is_indexing_complete) {
      return;
    }

    if (!$enabled) {
      Utils::update_index($type, 'complete', true);
      return;
    }

    $index_name = Utils::get_index_name($post_type);

    try {
      if (!$index) {
        $this->tnt->createIndex($index_name);
      }

      $this->tnt->selectIndex($index_name);

      $progress = isset($index['progress']) ? $index['progress'] : 1;
      $batch    = isset($this->options[$type]['batch']) ? $this->options[$type]['batch'] : 100;

      $args = array(
        'limit'     => $batch,
        'offset'    => $progress - 1,
        'type'      => 'shop_order',
        'orderby'   => 'date',
        'order'     => 'ASC',
        'return'    => 'objects',
      );

      $orders = wc_get_orders($args);

      if (!empty($orders)) {
        $index = $this->tnt->getIndex();

        foreach ($orders as $order) {
          if (CLI::cli_reindex_in_progress()) {
            return;
          }

          $order_id = $order->get_id();
          $order_number = method_exists($order, 'get_order_number')
            ? $order->get_order_number()
            : $order_id;

          $args = array(
            'id'                  => intval($order_id),
            'order_number'        => sanitize_text_field((string) $order_number),
            'billing_first_name'  => sanitize_text_field($order->get_billing_first_name()),
            'billing_last_name'   => sanitize_text_field($order->get_billing_last_name()),
            'billing_address_1'   => sanitize_text_field($order->get_billing_address_1()),
            'billing_address_2'   => sanitize_text_field($order->get_billing_address_2()),
            'billing_city'        => sanitize_text_field($order->get_billing_city()),
            'billing_email'       => sanitize_email($order->get_billing_email()),
            'billing_phone'       => sanitize_text_field($order->get_billing_phone()),
            'shipping_first_name' => sanitize_text_field($order->get_shipping_first_name()),
            'shipping_last_name'  => sanitize_text_field($order->get_shipping_last_name()),
            'shipping_address_1'  => sanitize_text_field($order->get_shipping_address_1()),
            'shipping_address_2'  => sanitize_text_field($order->get_shipping_address_2()),
            'shipping_city'       => sanitize_text_field($order->get_shipping_city()),
          );

          $args = Utils::sanitize_index_document($args, 255);
          $index->insert($args);
          $progress++;

          Utils::update_index($type, 'progress', $progress);
        }
      } else {
        Utils::update_index($type, 'complete', true);
      }
    } catch (\Throwable $e) {
      Log::error(sprintf('Background orders indexer failed: %s', $e->getMessage()));
    }
  }

  /**
   * Build the wp-admin product index. Stays incomplete while the switch is off.
   *
   * @return void
   */
  public function maybe_index_admin_products() {
    if (CLI::cli_reindex_in_progress()) {
      return;
    }

    if (!class_exists('WooCommerce') || !Utils::is_admin_products_enabled()) {
      return;
    }

    $type                 = 'admin_products';
    $index                = Utils::get_index($type);
    $is_indexing_complete = isset($index['complete']) ? true : false;

    if ($is_indexing_complete) {
      return;
    }

    $index_name = Utils::get_index_name('admin_product');
    $products   = Utils::get_option('products');
    $batch      = isset($products['batch']) ? (int) $products['batch'] : 100;
    $batch      = $batch > 0 ? $batch : 100;

    try {
      if (!$index) {
        $this->tnt->createIndex($index_name);
      }

      $this->tnt->selectIndex($index_name);

      $progress = isset($index['progress']) ? $index['progress'] : 1;

      $query = new \WP_Query(array(
        'post_type'              => 'product',
        'post_status'            => Utils::admin_product_statuses(),
        'posts_per_page'         => $batch,
        'offset'                 => $progress - 1,
        'orderby'                => 'ID',
        'order'                  => 'ASC',
        'fields'                 => 'ids',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
      ));

      if (!empty($query->posts)) {
        $engine  = $this->tnt->getIndex();
        $indexed = 0;

        foreach ($query->posts as $post_id) {
          if (CLI::cli_reindex_in_progress()) {
            break;
          }

          $document = Utils::admin_product_index_document($post_id);

          if (!empty($document)) {
            $document = Utils::sanitize_index_document($document, 255);

            if (Utils::admin_product_document_has_text($document)) {
              try {
                $engine->insert($document);
              } catch (\Throwable $e) {
                Log::error(sprintf('Admin product index insert failed for post_id %d: %s', $post_id, $e->getMessage()));
              }
            }
          }

          $progress++;
          $indexed++;
          Utils::update_index($type, 'progress', $progress);
        }

        // A short batch means there are no remaining products, so finish now instead of waiting for an empty follow-up run.
        if ($indexed > 0 && $indexed < $batch && !CLI::cli_reindex_in_progress()) {
          Utils::update_index($type, 'complete', true);
        }
      } else {
        Utils::update_index($type, 'complete', true);
      }

      wp_reset_postdata();
    } catch (\Throwable $e) {
      Log::error(sprintf('Background admin product indexer failed: %s', $e->getMessage()));
    }
  }

}