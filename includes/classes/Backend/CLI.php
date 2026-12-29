<?php

namespace PolyPlugins\Speedy_Search\Backend;

use PolyPlugins\Speedy_Search\Log;
use PolyPlugins\Speedy_Search\TNTSearch;
use PolyPlugins\Speedy_Search\Utils;
use WP_Query;

if (!defined('ABSPATH')) exit;

class CLI {

  /**
   * Option that records which CLI process owns the current reindex.
   */
  private const REINDEX_LOCK_OPTION = 'speedy_search_cli_reindex_lock';

  /**
   * Shutdown is registered once so a replaced run cannot clear the new lock twice.
   *
   * @var bool
   */
  private static $reindex_lock_shutdown_registered = false;

  /**
   * Register WP-CLI commands when WP-CLI is available.
   *
   * @return void
   */
  public static function register() {
    if (!defined('WP_CLI') || !WP_CLI) {
      return;
    }

    \WP_CLI::add_command('snappy-search', __CLASS__);

    Log::debug('Snappy Search WP-CLI commands registered.');
  }

  /**
   * Rebuild all Snappy Search indexes from scratch (runs to completion in this process).
   *
   * Stops any other Snappy Search reindex first so two reindexers do not write the same index.
   *
   * ## OPTIONS
   *
   * [--batch=<count>]
   * : Posts, pages, products, and downloads indexed per batch. Default: 500.
   *
   * [--batch-orders=<count>]
   * : WooCommerce orders per batch. Default: same as --batch.
   *
   * [--orders-only]
   * : Rebuild only the WooCommerce orders index. Does not clear or rebuild posts, pages, products, or downloads.
   *
   * ## EXAMPLES
   *
   *     wp snappy-search reindex
   *     wp snappy-search reindex --batch=500
   *     wp snappy-search reindex --batch=2000 --batch-orders=500
   *     wp snappy-search reindex --orders-only
   *     wp snappy-search reindex --orders-only --batch-orders=1000
   *
   * @when after_wp_load
   *
   * @param array $args       Positional arguments.
   * @param array $assoc_args Associative arguments.
   * @return void
   */
  public function reindex($args, $assoc_args) {
    $missing = Utils::is_missing_extensions();

    if ($missing !== false) {
      Log::error(sprintf('CLI reindex aborted: missing PHP extensions: %s', implode(', ', $missing)));

      \WP_CLI::error(sprintf('Missing PHP extensions: %s', implode(', ', $missing)));
    }

    $batch_default = 500;
    $batch         = isset($assoc_args['batch']) ? (int) $assoc_args['batch'] : $batch_default;
    $batch         = max(1, $batch);

    $batch_orders = isset($assoc_args['batch-orders']) ? (int) $assoc_args['batch-orders'] : $batch;
    $batch_orders = max(1, $batch_orders);

    $orders_only = !empty($assoc_args['orders-only']);

    if ($orders_only && !class_exists('WooCommerce')) {
      Log::error('CLI reindex aborted: --orders-only requires WooCommerce.');

      \WP_CLI::error('--orders-only requires WooCommerce to be active.');
    }

    $this->replace_other_reindexers();

    if ($orders_only) {
      \WP_CLI::log('Clearing orders index only...');
      $this->cli_flush_orders_index();
      $this->cli_reset_orders_index_option();

      $tnt = TNTSearch::get_instance()->tnt();
      $this->cli_reindex_orders($tnt, $batch_orders);

      \WP_CLI::success('Orders reindexing finished.');

      return;
    }

    \WP_CLI::log('Clearing indexes...');
    Utils::reindex();
    $this->cli_flush_orders_index();

    $tnt = TNTSearch::get_instance()->tnt();

    $this->cli_reindex_posts($tnt, $batch);
    $this->cli_reindex_pages($tnt, $batch);

    if (class_exists('WooCommerce')) {
      $this->cli_reindex_products($tnt, $batch);
      $this->cli_reindex_admin_products($tnt, $batch);
    }

    if (class_exists('Easy_Digital_Downloads')) {
      $this->cli_reindex_downloads($tnt, $batch);
    }

    if (class_exists('WooCommerce')) {
      $this->cli_reindex_orders($tnt, $batch_orders);
    }

    \WP_CLI::success('Reindexing finished.');
  }

  /**
   * Remove shop_orders progress from options without touching other index keys (for --orders-only).
   *
   * @return void
   */
  private function cli_reset_orders_index_option() {
    $indexes = Utils::get_indexes();

    if (!isset($indexes['shop_orders'])) {
      return;
    }

    unset($indexes['shop_orders']);

    update_option('speedy_search_indexes_polyplugins', $indexes);
  }

  /**
   * Drop persisted WooCommerce order index data (Utils::reindex does not cover shop_order).
   *
   * @return void
   */
  private function cli_flush_orders_index() {
    if (!class_exists('WooCommerce')) {
      return;
    }

    $database_type = Utils::get_option('database_type') ?: 'mysql';

    if ($database_type === 'mysql') {
      Utils::delete_db_index('shop_order');
    } else {
      $index_path = TNTSearch::get_instance()->get_index_path();
      Utils::delete_index($index_path, Utils::get_index_name('shop_order'));
    }
  }

  /**
   * @param object $tnt   TNT indexer instance.
   * @param int    $batch Batch size.
   * @return void
   */
  private function cli_reindex_posts($tnt, $batch) {
    $this->cli_reindex_single_post_type($tnt, 'post', __('Posts', 'speedy-search'), $batch);
  }

  /**
   * @param object $tnt   TNT indexer instance.
   * @param int    $batch Batch size.
   * @return void
   */
  private function cli_reindex_pages($tnt, $batch) {
    $this->cli_reindex_single_post_type($tnt, 'page', __('Pages', 'speedy-search'), $batch);
  }

  /**
   * @param object $tnt   TNT indexer instance.
   * @param int    $batch Batch size.
   * @return void
   */
  private function cli_reindex_products($tnt, $batch) {
    $this->cli_reindex_single_post_type($tnt, 'product', __('Products', 'speedy-search'), $batch);
  }

  /**
   * @param object $tnt   TNT indexer instance.
   * @param int    $batch Batch size.
   * @return void
   */
  private function cli_reindex_downloads($tnt, $batch) {
    $this->cli_reindex_single_post_type($tnt, 'download', __('Downloads', 'speedy-search'), $batch);
  }

  /**
   * CLI-only full index build for one content post type (does not use Background_Worker).
   *
   * @param object $tnt            TNT indexer instance.
   * @param string $post_type      Post type slug.
   * @param string $phase_label    Label for status lines.
   * @param int    $posts_per_page Batch size.
   * @return void
   */
  private function cli_reindex_single_post_type($tnt, $post_type, $phase_label, $posts_per_page) {
    $type    = $post_type . 's';
    $options = Utils::get_option($type);
    $enabled = isset($options['enabled']) ? $options['enabled'] : 1;

    if (!$enabled) {
      Utils::update_index($type, 'complete', true);
      \WP_CLI::log(sprintf('%s: skipped (disabled in settings).', $phase_label));

      return;
    }

    $counts    = wp_count_posts($post_type);
    $published = isset($counts->publish) ? (int) $counts->publish : 0;

    \WP_CLI::log(sprintf('%s: starting (%d published)...', $phase_label, $published));

    $index_name = Utils::get_index_name($post_type);
    $index_meta = Utils::get_index($type);

    if (!$index_meta) {
      $tnt->createIndex($index_name);
    }

    $tnt->selectIndex($index_name);

    $progress = (is_array($index_meta) && isset($index_meta['progress'])) ? $index_meta['progress'] : 1;

    while (true) {
      $this->ensure_this_reindex_owns_lock();

      $query_args = array(
        'post_type'      => $post_type,
        'posts_per_page' => $posts_per_page,
        'offset'         => $progress - 1,
        'orderby'        => 'date',
        'order'          => 'ASC',
        'post_status'    => 'publish',
      );

      $query = new WP_Query($query_args);

      if (!$query->have_posts()) {
        Utils::update_index($type, 'complete', true);

        if ($post_type === 'product') {
          Product_Facets::finish_reindex();
        }

        \WP_CLI::log(sprintf('%s: complete (finished at position %d).', $phase_label, max(0, $progress - 1)));
        wp_reset_postdata();

        break;
      }

      $index_engine           = $tnt->getIndex();
      $progress_before_batch  = $progress;

      while ($query->have_posts()) {
        $query->the_post();

        $post_id = get_the_ID();

        if ($post_type === 'product') {
          Product_Facets::sync_product($post_id, false);
        }

        $title   = get_the_title();
        $content = get_the_content();

        $doc = array(
          'id'      => intval($post_id),
          'title'   => sanitize_text_field($title),
          'content' => sanitize_text_field($content),
          'author'  => Utils::get_index_author_text($post_id),
        );

        $doc = Utils::add_taxonomy_terms_to_document($post_id, $doc);

        if ($post_type === 'product') {
          $product = wc_get_product($post_id);

          if (!$product) {
            $progress++;
            Utils::update_index($type, 'progress', $progress);

            continue;
          }

          $visibility = $product->get_catalog_visibility();

          // If product does not have search visibility remove it
          if ($visibility === 'hidden' || $visibility === 'catalog') {
            $progress++;
            Utils::update_index($type, 'progress', $progress);

            continue;
          }

          $sku                         = get_post_meta($post_id, '_sku', true);
          $doc['sku']                  = sanitize_text_field($sku);
          $doc['sku_normalized']       = sanitize_text_field(strtolower(str_replace('-', '', $sku)));
          $doc                         = Utils::add_product_custom_fields_to_document($post_id, $doc, $product);
        }

        $doc = Utils::apply_index_field_settings_to_document($post_type, $doc);
        $doc = Utils::sanitize_index_document($doc, 255);
        $index_engine->insert($doc);

        $progress++;

        Utils::update_index($type, 'progress', $progress);
      }

      wp_reset_postdata();

      $rows_this_batch = $progress - $progress_before_batch;

      \WP_CLI::log(sprintf(
        '%s: processed %d rows this batch — %d offset / %d published.',
        $phase_label,
        $rows_this_batch,
        max(0, $progress - 1),
        $published
      ));
    }
  }

  /**
   * CLI-only full WooCommerce orders index build.
   *
   * @param object $tnt   TNT indexer instance.
   * @param int    $limit Orders per batch.
   * @return void
   */
  private function cli_reindex_orders($tnt, $limit) {
    $post_type = 'shop_order';
    $type      = $post_type . 's';
    $options   = Utils::get_option('orders');
    $enabled   = isset($options['enabled']) ? $options['enabled'] : 1;

    if (!$enabled) {
      Utils::update_index($type, 'complete', true);
      \WP_CLI::log(sprintf('%s: skipped (disabled in settings).', __('Orders', 'speedy-search')));

      return;
    }

    \WP_CLI::log(__('Orders: starting...', 'speedy-search'));

    $index_name = Utils::get_index_name($post_type);
    $index_meta = Utils::get_index($type);

    if (!$index_meta) {
      $tnt->createIndex($index_name);
    }

    $tnt->selectIndex($index_name);

    $progress = (is_array($index_meta) && isset($index_meta['progress'])) ? $index_meta['progress'] : 1;

    while (true) {
      $this->ensure_this_reindex_owns_lock();

      $order_args = array(
        'limit'   => $limit,
        'offset'  => $progress - 1,
        'type'    => 'shop_order',
        'orderby' => 'date',
        'order'   => 'ASC',
        'return'  => 'objects',
      );

      $orders = wc_get_orders($order_args);

      if (empty($orders)) {
        Utils::update_index($type, 'complete', true);
        /* translators: %d is the final processed order position. */
        \WP_CLI::log(sprintf(__('Orders: complete (finished at position %d).', 'speedy-search'), max(0, $progress - 1)));

        break;
      }

      $index_engine          = $tnt->getIndex();
      $progress_before_batch = $progress;

      foreach ($orders as $order) {
        $order_id = $order->get_id();
        $order_number = method_exists($order, 'get_order_number')
          ? $order->get_order_number()
          : $order_id;

        $doc = array(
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

        $doc = Utils::sanitize_index_document($doc, 255);
        $index_engine->insert($doc);
        $progress++;

        Utils::update_index($type, 'progress', $progress);
      }

      $rows_this_batch = $progress - $progress_before_batch;

      \WP_CLI::log(sprintf(
        /* translators: 1: number of orders processed in this batch, 2: total number of orders indexed so far. */
        __('Orders: processed %1$d orders this batch — %2$d indexed so far.', 'speedy-search'),
        $rows_this_batch,
        max(0, $progress - 1)
      ));
    }
  }

  /**
   * Rebuild the wp-admin product index when that search is turned on.
   *
   * @param object $tnt   TNT indexer instance.
   * @param int    $limit Products per batch.
   * @return void
   */
  private function cli_reindex_admin_products($tnt, $limit) {
    if (!Utils::is_admin_products_enabled()) {
      \WP_CLI::log(__('Admin products: skipped (disabled in settings).', 'speedy-search'));

      return;
    }

    $this->cli_flush_admin_products_index();
    $this->cli_reset_admin_products_index_option();

    \WP_CLI::log(__('Admin products: starting...', 'speedy-search'));

    $type       = 'admin_products';
    $index_name = Utils::get_index_name('admin_product');

    $tnt->createIndex($index_name);
    $tnt->selectIndex($index_name);

    $progress = 1;
    $limit    = max(1, (int) $limit);

    while (true) {
      $this->ensure_this_reindex_owns_lock();

      $query = new \WP_Query(array(
        'post_type'              => 'product',
        'post_status'            => Utils::admin_product_statuses(),
        'posts_per_page'         => $limit,
        'offset'                 => $progress - 1,
        'orderby'                => 'ID',
        'order'                  => 'ASC',
        'fields'                 => 'ids',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
      ));

      if (empty($query->posts)) {
        Utils::update_index($type, 'complete', true);
        \WP_CLI::log(sprintf(
          /* translators: %d is the final processed product position. */
          __('Admin products: complete (finished at position %d).', 'speedy-search'),
          max(0, $progress - 1)
        ));

        break;
      }

      $index_engine          = $tnt->getIndex();
      $progress_before_batch = $progress;

      foreach ($query->posts as $post_id) {
        $doc = Utils::admin_product_index_document($post_id);

        if (!empty($doc)) {
          $doc = Utils::sanitize_index_document($doc, 255);

          if (Utils::admin_product_document_has_text($doc)) {
            try {
              $index_engine->insert($doc);
            } catch (\Throwable $e) {
              Log::error(sprintf('Admin product index insert failed for post_id %d: %s', $post_id, $e->getMessage()));
              \WP_CLI::warning(sprintf('Admin products: skipped product %d.', $post_id));
            }
          }
        }

        $progress++;
        Utils::update_index($type, 'progress', $progress);
      }

      wp_reset_postdata();

      \WP_CLI::log(sprintf(
        /* translators: 1: number of products processed in this batch, 2: total number of products indexed so far. */
        __('Admin products: processed %1$d products this batch — %2$d indexed so far.', 'speedy-search'),
        $progress - $progress_before_batch,
        max(0, $progress - 1)
      ));
    }
  }

  /**
   * Drop the admin product index before a rebuild.
   *
   * @return void
   */
  private function cli_flush_admin_products_index() {
    $database_type = Utils::get_option('database_type') ?: 'mysql';

    if ($database_type === 'mysql') {
      Utils::delete_db_index('admin_product');
    } else {
      $index_path = TNTSearch::get_instance()->get_index_path();
      Utils::delete_index($index_path, Utils::get_index_name('admin_product'));
    }
  }

  /**
   * Clear admin product progress so a rebuild starts at the first product.
   *
   * @return void
   */
  private function cli_reset_admin_products_index_option() {
    $indexes = Utils::get_indexes();

    if (!isset($indexes['admin_products'])) {
      return;
    }

    unset($indexes['admin_products']);

    update_option('speedy_search_indexes_polyplugins', $indexes);
  }

  /**
   * Stop older Snappy Search reindex processes and keep cron from indexing beside this run.
   *
   * Two reindexers insert into the same index and overwrite the same progress option.
   *
   * @return void
   */
  private function replace_other_reindexers() {
    $my_pid = (int) getmypid();

    $this->yield_to_newer_reindexer($my_pid);
    $this->claim_reindex_lock();
    $this->yield_to_newer_reindexer($my_pid);

    foreach ($this->older_reindex_pids($my_pid) as $pid) {
      $this->yield_to_newer_reindexer($my_pid);

      \WP_CLI::log(sprintf('Stopping Snappy Search reindexer %d so this run can replace it.', $pid));
      Log::info(sprintf('CLI reindex stopping other reindexer %d.', $pid));
      $this->stop_reindex_pid($pid);
    }

    $this->yield_to_newer_reindexer($my_pid);
  }

  /**
   * Leave this run when a Snappy Search reindex started after it.
   *
   * The later process is the one that should keep going.
   *
   * @param int $my_pid This process ID.
   * @return void
   */
  private function yield_to_newer_reindexer($my_pid) {
    $newer = $this->newer_reindex_pids($my_pid);

    if (empty($newer)) {
      return;
    }

    \WP_CLI::log(sprintf('Snappy Search reindexer %d replaced this run.', $newer[0]));
    \WP_CLI::halt(0);
  }

  /**
   * Snappy Search reindex processes that started before this one.
   *
   * @param int $my_pid This process ID.
   * @return int[]
   */
  private function older_reindex_pids($my_pid) {
    return $this->reindex_pids_compared($my_pid, true);
  }

  /**
   * Snappy Search reindex processes that started after this one.
   *
   * @param int $my_pid This process ID.
   * @return int[]
   */
  private function newer_reindex_pids($my_pid) {
    return $this->reindex_pids_compared($my_pid, false);
  }

  /**
   * Other snappy-search reindex processes, split by which one started first.
   *
   * @param int  $my_pid This process ID.
   * @param bool $older  True for processes that started before this one.
   * @return int[]
   */
  private function reindex_pids_compared($my_pid, $older) {
    $my_pid   = (int) $my_pid;
    $my_start = self::pid_start_time($my_pid);
    $matched  = array();

    foreach ($this->reindex_pids() as $pid) {
      if ($pid === $my_pid) {
        continue;
      }

      $their_start = self::pid_start_time($pid);
      $is_older    = ($their_start < $my_start) || ($their_start === $my_start && $pid < $my_pid);

      if ($older === $is_older) {
        $matched[] = $pid;
      }
    }

    return $matched;
  }

  /**
   * Process IDs whose command line is a Snappy Search reindex.
   *
   * @return int[]
   */
  private function reindex_pids() {
    $pids = array();
    $dirs = glob('/proc/[0-9]*', GLOB_ONLYDIR);

    if (!is_array($dirs)) {
      return $pids;
    }

    foreach ($dirs as $dir) {
      $pid = (int) basename($dir);

      if ($pid <= 1) {
        continue;
      }

      if (self::pid_is_reindexer($pid)) {
        $pids[] = $pid;
      }
    }

    return $pids;
  }

  /**
   * True when this pid is a live snappy-search reindex process.
   *
   * @param int $pid Process ID.
   * @return bool
   */
  private static function pid_is_reindexer($pid) {
    $pid = (int) $pid;

    if ($pid <= 1 || !self::pid_is_alive($pid)) {
      return false;
    }

    $args = self::pid_args($pid);

    foreach ($args as $index => $arg) {
      if ($arg === 'snappy-search' && isset($args[$index + 1]) && $args[$index + 1] === 'reindex') {
        return true;
      }
    }

    return false;
  }

  /**
   * Process arguments. A shell script that only mentions the command is not a reindex.
   *
   * @param int $pid Process ID.
   * @return string[]
   */
  private static function pid_args($pid) {
    $path = '/proc/' . (int) $pid . '/cmdline';

    if (!is_readable($path)) {
      return array();
    }

    $cmdline = file_get_contents($path);

    if (!is_string($cmdline) || $cmdline === '') {
      return array();
    }

    $args = explode("\0", $cmdline);

    return array_values(array_filter($args, 'strlen'));
  }

  /**
   * False for a missing process or a zombie that has not been reaped yet.
   *
   * @param int $pid Process ID.
   * @return bool
   */
  private static function pid_is_alive($pid) {
    $pid    = (int) $pid;
    $status = '/proc/' . $pid . '/status';

    if ($pid <= 1 || !is_readable($status)) {
      return false;
    }

    $contents = file_get_contents($status);

    if (!is_string($contents)) {
      return false;
    }

    if (preg_match('/^State:\s+(\S+)/m', $contents, $matches)) {
      return $matches[1] !== 'Z';
    }

    return true;
  }

  /**
   * Clock ticks since boot when the process started.
   *
   * Start time decides which reindex is newer when two commands are launched together.
   *
   * @param int $pid Process ID.
   * @return int
   */
  private static function pid_start_time($pid) {
    $path = '/proc/' . (int) $pid . '/stat';

    if (!is_readable($path)) {
      return 0;
    }

    $contents = file_get_contents($path);

    if (!is_string($contents)) {
      return 0;
    }

    $close = strrpos($contents, ')');

    if ($close === false) {
      return 0;
    }

    $fields = preg_split('/\s+/', trim(substr($contents, $close + 1)));

    if (!is_array($fields) || !isset($fields[19])) {
      return 0;
    }

    return (int) $fields[19];
  }

  /**
   * Ask the other reindex to exit, then force it if it is still writing.
   *
   * @param int $pid Process ID to stop.
   * @return void
   */
  private function stop_reindex_pid($pid) {
    $pid = (int) $pid;

    if ($pid <= 1 || $pid === (int) getmypid() || !self::pid_is_reindexer($pid)) {
      return;
    }

    if (!function_exists('posix_kill')) {
      Log::error('CLI reindex could not stop another reindexer because the posix extension is missing.');
      \WP_CLI::error('The posix extension is required to stop the other Snappy Search reindexer.');
    }

    posix_kill($pid, SIGTERM);

    $tries = 0;

    while ($tries < 25 && self::pid_is_alive($pid)) {
      usleep(200000);
      $tries++;
    }

    if (self::pid_is_alive($pid)) {
      posix_kill($pid, SIGKILL);

      $tries = 0;

      while ($tries < 10 && self::pid_is_alive($pid)) {
        usleep(200000);
        $tries++;
      }
    }

    if (self::pid_is_alive($pid)) {
      Log::error(sprintf('CLI reindex could not stop reindexer %d.', $pid));
      \WP_CLI::error(sprintf('Could not stop Snappy Search reindexer %d.', $pid));
    }
  }

  /**
   * Remember this process as the reindex that background cron must not run beside.
   *
   * @return void
   */
  private function claim_reindex_lock() {
    update_option(self::REINDEX_LOCK_OPTION, array(
      'pid'     => (int) getmypid(),
      'started' => time(),
    ), false);

    if (!self::$reindex_lock_shutdown_registered) {
      self::$reindex_lock_shutdown_registered = true;
      register_shutdown_function(array(__CLASS__, 'release_reindex_lock'));
    }
  }

  /**
   * Drop the lock when this process still owns it.
   *
   * A newer reindex overwrites the lock before it stops this process, so this must not delete that row.
   *
   * @return void
   */
  public static function release_reindex_lock() {
    $lock   = self::read_reindex_lock();
    $my_pid = (int) getmypid();

    if (empty($lock['pid']) || (int) $lock['pid'] !== $my_pid) {
      return;
    }

    delete_option(self::REINDEX_LOCK_OPTION);
  }

  /**
   * True when another live CLI reindex owns the lock.
   *
   * @return bool
   */
  public static function cli_reindex_in_progress() {
    $lock = self::read_reindex_lock();

    if (empty($lock['pid'])) {
      return false;
    }

    $pid = (int) $lock['pid'];

    if ($pid === (int) getmypid()) {
      return false;
    }

    if (!self::pid_is_reindexer($pid)) {
      self::delete_stale_reindex_lock($pid);

      return false;
    }

    return true;
  }

  /**
   * Remove a lock whose process is gone so cron can index again.
   *
   * @param int $pid Process ID that no longer looks like a reindex.
   * @return void
   */
  private static function delete_stale_reindex_lock($pid) {
    $lock = self::read_reindex_lock();

    if (empty($lock['pid']) || (int) $lock['pid'] !== (int) $pid) {
      return;
    }

    delete_option(self::REINDEX_LOCK_OPTION);
  }

  /**
   * Lock row from the database, not the options cache, so another process's claim is visible.
   *
   * @return array
   */
  private static function read_reindex_lock() {
    global $wpdb;

    $value = $wpdb->get_var($wpdb->prepare(
      "SELECT option_value FROM %i WHERE option_name = %s LIMIT 1",
      $wpdb->options,
      self::REINDEX_LOCK_OPTION
    ));

    if (!is_string($value) || $value === '') {
      return array();
    }

    $lock = maybe_unserialize($value);

    return is_array($lock) ? $lock : array();
  }

  /**
   * Stop this run on the next batch if a newer CLI reindex took the lock.
   *
   * @return void
   */
  private function ensure_this_reindex_owns_lock() {
    $lock   = self::read_reindex_lock();
    $my_pid = (int) getmypid();

    if (!empty($lock['pid']) && (int) $lock['pid'] === $my_pid) {
      return;
    }

    \WP_CLI::log('Another Snappy Search reindex replaced this run.');
    \WP_CLI::halt(0);
  }

}
