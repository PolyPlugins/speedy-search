<?php

namespace PolyPlugins\Speedy_Search\Backend;

use PolyPlugins\Speedy_Search\Log;
use PolyPlugins\Speedy_Search\TNTSearch;
use PolyPlugins\Speedy_Search\Utils;

if (!defined('ABSPATH')) exit;

class Index_Updater {

  private $plugin;
  private $version;
  private $plugin_dir_url;
  private $index_path;
  private $tnt;

  public function __construct($plugin, $version, $plugin_dir_url) {
    $this->index_path     = TNTSearch::get_instance()->get_index_path();
    $this->plugin         = $plugin;
    $this->version        = $version;
    $this->plugin_dir_url = $plugin_dir_url;
    $this->tnt            = TNTSearch::get_instance()->tnt();
  }

  public function init() {
    Log::debug('Snappy Search live index updater hooks registered.');

    add_action('save_post', array($this, 'update_index'), 10, 3);
    add_action('save_post_product', array($this, 'sync_admin_product_index'), 20, 2);
    add_action('before_delete_post', array($this, 'remove_admin_product_from_index'));
    add_action('delete_post', array($this, 'remove_from_index'));
    add_action('transition_post_status', array($this, 'handle_status_transition'), 10, 3);
    add_action('woocommerce_thankyou', array($this, 'maybe_add_new_order_to_index'));
    add_action('woocommerce_save_product_variation', array($this, 'sync_variation_parent_facets'), 10, 1);
  }

  /**
   * Update or add post/page/product/download to the index
   *
   * @param int     $post_id
   * @param WP_Post $post
   * @param bool    $update
   * @return void
   */
  public function update_index($post_id, $post, $update) {
    $post_type = $post->post_type;

    // Only index published posts
    if ($post->post_status !== 'publish') {
      // If post is no longer published, remove from index
      $this->remove_from_index($post_id);

      if ($post_type === 'product') {
        Product_Facets::forget_product($post_id);
      }

      return;
    }

    // Allowed post types for indexing
    $allowed_types = Utils::get_allowed_post_types();

    if (!array_key_exists($post_type, $allowed_types)) {
      return;
    }
    
    $type    = $post_type . 's';
    $options = Utils::get_option($type);
    $enabled = isset($options['enabled']) ? $options['enabled'] : 1;

    if (!$enabled) {
      return;
    }

    // Select or create the appropriate index
    $index_name = Utils::get_index_name($post_type);

    try {
      $this->tnt->selectIndex($index_name);
    } catch (\TeamTNT\TNTSearch\Exceptions\IndexNotFoundException $e) {
      Log::debug(sprintf('Index missing for post_type %s; creating %s.', $post_type, $index_name));

      $this->tnt->createIndex($index_name);
      $this->tnt->selectIndex($index_name);
    }

    $index = $this->tnt->getIndex();
    $index->disableOutput(true);

    // Prepare data for indexing
    $title   = sanitize_text_field($post->post_title);
    $content = sanitize_text_field($post->post_content);

    $data = array(
      'id'      => intval($post_id),
      'title'   => $title,
      'content' => $content,
      'author'  => Utils::get_index_author_text($post_id),
    );

    $data = Utils::add_taxonomy_terms_to_document($post_id, $data);

    if ($post_type === 'product' && class_exists('WooCommerce')) {
      $product                = wc_get_product($post_id);
      $sku                    = get_post_meta($post_id, '_sku', true);
      $data['sku']            = sanitize_text_field($sku);
      $data['sku_normalized'] = sanitize_text_field(strtolower(str_replace('-', '', $sku)));
      $data                   = Utils::add_product_custom_fields_to_document($post_id, $data, $product);
    }

    $data = Utils::apply_index_field_settings_to_document($post_type, $data);
    $data = Utils::sanitize_index_document($data, 255);

    // Replace the old document so renamed titles do not leave stale terms searchable.
    try {
      $index->delete($post_id);
    } catch (\Throwable $e) {
      Log::debug(sprintf('Index had no row to replace for post_id %d.', $post_id));
    }

    try {
      $index->insert($data);
    } catch (\Throwable $e) {
      Log::error(sprintf('Index insert failed for post_id %d: %s', $post_id, $e->getMessage()));
    }

    if ($post_type === 'product') {
      Product_Facets::sync_product($post_id);
    }
  }

  /**
   * Variation edits change the parent product's filter values.
   *
   * @param int $variation_id
   * @return void
   */
  public function sync_variation_parent_facets($variation_id) {
    $parent_id = (int) wp_get_post_parent_id($variation_id);

    if ($parent_id < 1) {
      return;
    }

    Product_Facets::sync_product($parent_id);
  }

  /**
   * Remove a post/page/product/download from the index when deleted or unpublished
   *
   * @param int $post_id
   * @return void
   */
  public function remove_from_index($post_id) {
    $post = get_post($post_id);

    if (!$post) {
      return;
    }

    $post_type = $post->post_type;

    $allowed_types = Utils::get_allowed_post_types();

    if (!array_key_exists($post_type, $allowed_types)) {
      return;
    }
    
    $type    = $post_type . 's';
    $options = Utils::get_option($type);
    $enabled = isset($options['enabled']) ? $options['enabled'] : 1;

    if (!$enabled) {
      return;
    }

    if ($post_type === 'product' && (doing_action('delete_post') || doing_action('wp_trash_post') || get_post_status($post_id) !== 'publish')) {
      Product_Facets::forget_product($post_id);
    }

    $index_name = Utils::get_index_name($post_type);

    try {
      $this->tnt->selectIndex($index_name);
    } catch (\TeamTNT\TNTSearch\Exceptions\IndexNotFoundException $e) {
      Log::debug(sprintf('remove_from_index: index missing for post_type %s; skip delete.', $post_type));

      return;
    }

    $index = $this->tnt->getIndex();
    $index->disableOutput(true);

    try {
      $index->delete($post_id);
    } catch (\Throwable $e) {
      Log::error(sprintf('Index delete failed for post_id %d: %s', $post_id, $e->getMessage()));
    }
  }

  /**
   * Handle post status changes for indexing
   *
   * @param string $new_status
   * @param string $old_status
   * @param WP_Post $post
   * @return void
   */
  public function handle_status_transition($new_status, $old_status, $post) {
    if ($old_status == $new_status) {
      return;
    }

    $post_type = $post->post_type;

    $allowed_types = Utils::get_allowed_post_types();

    if (!array_key_exists($post_type, $allowed_types)) {
      return;
    }
    
    $type    = $post_type . 's';
    $options = Utils::get_option($type);
    $enabled = isset($options['enabled']) ? $options['enabled'] : 1;

    if (!$enabled) {
      return;
    }

    // If going from any status TO publish — add/update index
    if ($new_status === 'publish') {
      // If type is product
      if (get_post_type($post->ID) === 'product') {
        $product    = wc_get_product($post->ID);
        $visibility = $product->get_catalog_visibility();

        // If product does not have search visibility remove it
        if ($visibility === 'hidden' || $visibility === 'catalog') {
          $this->remove_from_index($post->ID);
        }
      } else {
        $this->update_index($post->ID, $post, true);
      }
    }

    // If going FROM publish TO any other status — remove from index
    if ($new_status !== 'publish') {
      $this->remove_from_index($post->ID);
    }
  }

  

  /**
   * Update or add post/page/product/download to the index
   *
   * @param int     $post_id
   * @param WP_Post $post
   * @param bool    $update
   * @return void
   */
  public function maybe_add_new_order_to_index($order_id) {
    $options = Utils::get_option('orders');
    $enabled = isset($options['enabled']) ? $options['enabled'] : 1;

    if (!$enabled) {
      return;
    }

    $order = wc_get_order($order_id);

    // Select or create the appropriate index
    $index_name = Utils::get_index_name('shop_order');

    try {
      $this->tnt->selectIndex($index_name);
    } catch (\TeamTNT\TNTSearch\Exceptions\IndexNotFoundException $e) {
      Log::debug(sprintf('Orders index missing; creating %s.', $index_name));

      $this->tnt->createIndex($index_name);
      $this->tnt->selectIndex($index_name);
    }

    $index = $this->tnt->getIndex();
    $index->disableOutput(true);

    $args = array(
      'id'                  => intval($order_id),
      'order_number'        => sanitize_text_field($order->get_order_number()),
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

    // Replace the old document so updated order fields do not leave stale terms searchable.
    try {
      $index->delete($order_id);
    } catch (\Throwable $e) {
      Log::debug(sprintf('Orders index had no row to replace for order_id %d.', $order_id));
    }

    try {
      $index->insert($args);
    } catch (\Throwable $e) {
      Log::error(sprintf('Orders index insert failed for order_id %d: %s', $order_id, $e->getMessage()));
    }
  }

  /**
   * Keep one product current in the admin index only.
   *
   * @param int     $post_id Product ID.
   * @param WP_Post $post    Product post.
   * @return void
   */
  public function sync_admin_product_index($post_id, $post) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
      return;
    }

    if (!Utils::is_admin_products_enabled()) {
      return;
    }

    if (!$post || $post->post_type !== 'product') {
      return;
    }

    if (!in_array($post->post_status, Utils::admin_product_statuses(), true)) {
      $this->delete_admin_product_row($post_id);

      return;
    }

    $document = Utils::admin_product_index_document($post_id);

    if (empty($document)) {
      $this->delete_admin_product_row($post_id);

      return;
    }

    $index_name = Utils::get_index_name('admin_product');

    try {
      $this->tnt->selectIndex($index_name);
    } catch (\Throwable $e) {
      $this->tnt->createIndex($index_name);
      $this->tnt->selectIndex($index_name);
    }

    $index = $this->tnt->getIndex();
    $document = Utils::sanitize_index_document($document, 255);

    if (!Utils::admin_product_document_has_text($document)) {
      $this->delete_admin_product_row($post_id);

      return;
    }

    try {
      $index->delete($post_id);
    } catch (\Throwable $e) {
      Log::debug(sprintf('Admin product index had no row to replace for post_id %d.', $post_id));
    }

    try {
      $index->insert($document);
    } catch (\Throwable $e) {
      Log::error(sprintf('Admin product index insert failed for post_id %d: %s', $post_id, $e->getMessage()));
    }
  }

  /**
   * Drop a product from the admin index when it is deleted.
   *
   * @param int $post_id Post ID.
   * @return void
   */
  public function remove_admin_product_from_index($post_id) {
    if (get_post_type($post_id) !== 'product') {
      return;
    }

    $this->delete_admin_product_row($post_id);
  }

  /**
   * Delete one row from the admin product index.
   *
   * @param int $post_id Product ID.
   * @return void
   */
  private function delete_admin_product_row($post_id) {
    $index_name = Utils::get_index_name('admin_product');

    try {
      $this->tnt->selectIndex($index_name);
    } catch (\Throwable $e) {
      return;
    }

    $index = $this->tnt->getIndex();

    try {
      $index->delete($post_id);
    } catch (\Throwable $e) {
      Log::error(sprintf('Admin product index delete failed for post_id %d: %s', $post_id, $e->getMessage()));
    }
  }

}
