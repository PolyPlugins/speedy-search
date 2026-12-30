<?php

namespace PolyPlugins\Speedy_Search\Backend;

use PolyPlugins\Speedy_Search\Log;
use PolyPlugins\Speedy_Search\TNTSearch;
use PolyPlugins\Speedy_Search\Utils;
use WP_REST_Request;
use WP_REST_Response;

if (!defined('ABSPATH')) exit;

class API {
  
  /**
   * Init
   *
   * @return void
   */
  public function init() {
    Log::debug('Snappy Search REST API module initialized.');

    add_action('rest_api_init', array($this, 'add_endpoints'));
    add_action('rest_api_init', array($this, 'add_new_endpoints'));
  }

  /**
	 * Add endpoint for webhooks to connect to
	 *
	 * @return void
	 */
	public function add_endpoints() {
    if (!Utils::get_option('enabled')) {
      return;
    }

    $products         = Utils::get_option('products');
    $products_enabled = isset($products['enabled']) ? $products['enabled'] : 0;

    if ($products_enabled) {
      register_rest_route(
        'speedy-search/v1',
        '/products/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_products'),
          'permission_callback' => '__return_true',
        )
      );
    }

    $downloads         = Utils::get_option('downloads');
    $downloads_enabled = isset($downloads['enabled']) ? $downloads['enabled'] : 0;

    if ($downloads_enabled) {
      register_rest_route(
        'speedy-search/v1',
        '/downloads/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_downloads'),
          'permission_callback' => '__return_true',
        )
      );
    }

    $posts         = Utils::get_option('posts');
    $posts_enabled = isset($posts['enabled']) ? $posts['enabled'] : 1;

    if ($posts_enabled) {
      register_rest_route(
        'speedy-search/v1',
        '/posts/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_posts'),
          'permission_callback' => '__return_true',
        )
      );
    }

    $pages         = Utils::get_option('pages');
    $pages_enabled = isset($pages['enabled']) ? $pages['enabled'] : 0;

    if ($pages_enabled) {
      register_rest_route(
        'speedy-search/v1',
        '/pages/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_pages'),
          'permission_callback' => '__return_true',
        )
      );
	  }

    if ($posts_enabled || $pages_enabled || $products_enabled || $downloads_enabled) {
      register_rest_route(
        'speedy-search/v1',
        '/search/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_search'),
          'permission_callback' => '__return_true',
        )
      );

      register_rest_route(
        'speedy-search/v1',
        '/preload/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_preload'),
          'permission_callback' => '__return_true',
        )
      );

      register_rest_route(
        'speedy-search/v1',
        '/latest/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_latest'),
          'permission_callback' => '__return_true',
          'args' => array(
            'catalog_filters' => array(
              'required' => false,
              'type'     => 'string',
            ),
          ),
        )
      );
    }
    
    $orders         = Utils::get_option('orders');
    $orders_enabled = isset($orders['enabled']) ? $orders['enabled'] : 0;

    if ($orders_enabled) {
      register_rest_route(
        'speedy-search-search/v1',
        '/orders/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_orders'),
          'permission_callback' => array($this, 'check_permissions')
        )
      );
    }

    if (Utils::is_admin_products_enabled()) {
      register_rest_route(
        'speedy-search-search/v1',
        '/admin-products/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_admin_products'),
          'permission_callback' => array($this, 'check_product_permissions')
        )
      );
    }
	}

  /**
	 * Add endpoint for webhooks to connect to
	 *
	 * @return void
	 */
	public function add_new_endpoints() {
    if (!Utils::get_option('enabled')) {
      return;
    }

    $products         = Utils::get_option('products');
    $products_enabled = isset($products['enabled']) ? $products['enabled'] : 0;

    if ($products_enabled) {
      register_rest_route(
        'snappy-search/v1',
        '/products/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_products'),
          'permission_callback' => '__return_true',
        )
      );
    }

    $downloads         = Utils::get_option('downloads');
    $downloads_enabled = isset($downloads['enabled']) ? $downloads['enabled'] : 0;

    if ($downloads_enabled) {
      register_rest_route(
        'snappy-search/v1',
        '/downloads/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_downloads'),
          'permission_callback' => '__return_true',
        )
      );
    }

    $posts         = Utils::get_option('posts');
    $posts_enabled = isset($posts['enabled']) ? $posts['enabled'] : 1;

    if ($posts_enabled) {
      register_rest_route(
        'snappy-search/v1',
        '/posts/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_posts'),
          'permission_callback' => '__return_true',
        )
      );
    }

    $pages         = Utils::get_option('pages');
    $pages_enabled = isset($pages['enabled']) ? $pages['enabled'] : 0;

    if ($pages_enabled) {
      register_rest_route(
        'snappy-search/v1',
        '/pages/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_pages'),
          'permission_callback' => '__return_true',
        )
      );
	  }

    if ($posts_enabled || $pages_enabled || $products_enabled || $downloads_enabled) {
      register_rest_route(
        'snappy-search/v1',
        '/search/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_search'),
          'permission_callback' => '__return_true',
        )
      );

      register_rest_route(
        'snappy-search/v1',
        '/preload/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_preload'),
          'permission_callback' => '__return_true',
        )
      );

      register_rest_route(
        'snappy-search/v1',
        '/latest/',
        array(
          'methods' => 'GET',
          'callback' => array($this, 'get_latest'),
          'permission_callback' => '__return_true',
        )
      );
    }
	}

  /**
   * Get combined search results
   *
   * @param  mixed $request
   * @return void
   */
  public function get_search(WP_REST_Request $request) {
    $get_search_query = $request->get_param('search');
    $search_query     = $get_search_query ? sanitize_text_field($get_search_query) : '';

    if ($search_query === '') {
      return new WP_REST_Response(array(
        'error' => 'Search query is required.'
      ), 400);
    }

    $expanded_query   = $this->expand_search_query($search_query);
    $search_key       = strtolower(trim($expanded_query));
    $posts_title_only_search      = $this->is_title_only_search_enabled('posts');
    $pages_title_only_search      = $this->is_title_only_search_enabled('pages');
    $products_title_only_search   = $this->is_title_only_search_enabled('products');
    $downloads_title_only_search  = $this->is_title_only_search_enabled('downloads');
    $posts_boolean_search         = $this->is_boolean_search_enabled('posts');
    $pages_boolean_search         = $this->is_boolean_search_enabled('pages');
    $products_boolean_search      = $this->is_boolean_search_enabled('products');
    $downloads_boolean_search     = $this->is_boolean_search_enabled('downloads');
    $products_options_for_cache   = Utils::get_option('products');
    $products_top_sellers_first   = !empty($products_options_for_cache['top_sellers_first']);
    $products_sort_by_rating      = !isset($products_options_for_cache['sort_by_rating']) || !empty($products_options_for_cache['sort_by_rating']);
    $products_featured_first      = !isset($products_options_for_cache['featured_first']) || !empty($products_options_for_cache['featured_first']);
    $exclusions_sig               = Utils::get_exclusions_cache_signature();
    $cache_key        = 'speedy_search_combined_sku_v2_' . md5($search_key . '|' . (int) $posts_title_only_search . '|' . (int) $pages_title_only_search . '|' . (int) $products_title_only_search . '|' . (int) $downloads_title_only_search . '|' . (int) $posts_boolean_search . '|' . (int) $pages_boolean_search . '|' . (int) $products_boolean_search . '|' . (int) $downloads_boolean_search . '|' . (int) $products_top_sellers_first . '|' . (int) $products_sort_by_rating . '|' . (int) $products_featured_first . '|' . $exclusions_sig);
    $cached_results   = Utils::get_api_cache($cache_key);

    if ($cached_results !== false) {
      return new WP_REST_Response($cached_results, 200);
    }

    $results = array();
    $types   = array(
      'posts' => array(
        'option' => 'posts',
        'method' => 'get_posts',
      ),
      'pages' => array(
        'option' => 'pages',
        'method' => 'get_pages',
      ),
      'products' => array(
        'option' => 'products',
        'method' => 'get_products',
      ),
      'downloads' => array(
        'option' => 'downloads',
        'method' => 'get_downloads',
      ),
    );

    foreach ($types as $type => $args) {
      $options = Utils::get_option($args['option']);
      $enabled = isset($options['enabled']) ? $options['enabled'] : false;

      if (!$enabled) {
        $results[$type] = array();
        continue;
      }

      $response = call_user_func(array($this, $args['method']), $request);

      if ($response instanceof WP_REST_Response) {
        if ($response->get_status() >= 400) {
          Log::warning(sprintf(
            'Combined search sub-request failed for %s with HTTP %d.',
            $type,
            $response->get_status()
          ));

          return $response;
        }

        $results[$type] = $response->get_data();
      } else {
        $results[$type] = array();
      }
    }

    Utils::set_api_cache($cache_key, $results, 600);

    return new WP_REST_Response($results, 200);
  }

  /**
   * Get preload data for empty search state
   *
   * @param WP_REST_Request $request
   * @return WP_REST_Response
   */
  public function get_preload(WP_REST_Request $request) {
    return $this->get_latest($request);
  }

  /**
   * Get latest data for empty search state
   *
   * @param WP_REST_Request $request
   * @return WP_REST_Response
   */
  public function get_latest(WP_REST_Request $request) {
    $products_opts         = Utils::get_option('products');
    $featured_latest       = !isset($products_opts['featured_first']) || !empty($products_opts['featured_first']);
    $out_of_stock_fallback = is_array($products_opts) && !empty($products_opts['out_of_stock_fallback']);
    $catalog_enabled       = Product_Facets::is_enabled() ? 1 : 0;
    $result_limit          = isset($products_opts['result_limit']) ? (int) $products_opts['result_limit'] : 10;
    $posts_opts            = Utils::get_option('posts');
    $pages_opts            = Utils::get_option('pages');
    $downloads_opts        = Utils::get_option('downloads');
    $posts_limit           = isset($posts_opts['result_limit']) ? (int) $posts_opts['result_limit'] : 10;
    $pages_limit           = isset($pages_opts['result_limit']) ? (int) $pages_opts['result_limit'] : 10;
    $downloads_limit       = isset($downloads_opts['result_limit']) ? (int) $downloads_opts['result_limit'] : 10;
    $filters               = Product_Facets::sanitize_filters($request->get_param('catalog_filters'));
    $cache_key             = 'speedy_search_latest_v9_' . (int) $featured_latest . '_' . (int) $out_of_stock_fallback . '_' . $catalog_enabled . '_' . $result_limit . '_' . $posts_limit . '_' . $pages_limit . '_' . $downloads_limit . '_' . md5(wp_json_encode($filters));
    $cached_results   = Utils::get_api_cache($cache_key);

    if ($cached_results !== false) {
      return new WP_REST_Response($cached_results, 200);
    }

    $results = $this->get_latest_enabled_results($filters);

    if ($catalog_enabled) {
      $facets = Product_Facets::public_payload();

      if ($facets !== null) {
        $results['product_facets'] = $facets;
      }
    }

    Utils::set_api_cache($cache_key, $results, 600);

    return new WP_REST_Response($results, 200);
  }
  
  /**
   * Get posts
   *
   * @param  mixed $request
   * @return void
   */
  public function get_posts(WP_REST_Request $request) {
		$options          = Utils::get_option('posts');
		$result_limit     = isset($options['result_limit']) ? $options['result_limit'] : 10;
		$max_characters   = Utils::get_option('max_characters') ?: 100;
    $title_only_search  = $this->is_title_only_search_enabled('posts');
    $boolean_search     = $this->is_boolean_search_enabled('posts');
    $get_search_query = $request->get_param('search');
    $search_query     = $get_search_query ? sanitize_text_field($get_search_query) : '';

    if (empty($search_query)) {
      return new WP_REST_Response(array(
        'error' => 'Search query is required.'
      ), 400);
    }

    if (strlen($search_query) > $max_characters) {
      return new WP_REST_Response(array(
        'error' => 'Too many characters in search query.'
      ), 400);
    }

    $expanded_query = $this->expand_search_query($search_query);

    // Generate a unique cache key for this search
    $cache_key = 'speedy_search_posts_pw_v2_' . md5($expanded_query . '|' . (int) $title_only_search . '|' . (int) $boolean_search . '|' . Utils::get_exclusions_cache_signature());

    // Check if results exist in WordPress Object Cache
    $cached_results = Utils::get_api_cache($cache_key);

    if ($cached_results !== false) {
      return new WP_REST_Response($cached_results, 200);
    }

    $results = $this->search_index('post', $expanded_query, $result_limit, $boolean_search, $search_query);

    if (empty($results['ids'])) {
      return new WP_REST_Response([], 200); // No results found
    }

    // Fetch all posts in a single query
    if (!$cached_results) {
      $posts = get_posts(array(
        'post_type'      => 'post',
        'post__in'       => $results['ids'],
        'orderby'        => 'post__in', // Maintain order from TNTSearch
        'posts_per_page' => count($results['ids']),
      ));

      $posts_data = array();

      foreach ($posts as $post) {
        $title = get_the_title($post->ID);

        if ($title_only_search && !$this->title_contains_search_terms($title, $search_query)) {
          continue;
        }

        $posts_data[] = array(
          'id'        => $post->ID,
          'title'     => $title,
          'thumbnail' => get_the_post_thumbnail_url($post->ID, 'medium') ?: '',
          'excerpt'   => $this->get_excerpt($post),
          'permalink' => get_permalink($post->ID)
        );
      }

      $posts_data = Utils::filter_search_results_by_exclusions($search_query, $posts_data);

      Utils::set_api_cache($cache_key, $posts_data, 600);

      return new WP_REST_Response($posts_data, 200);
    }
  }
  
  /**
   * Get pages
   *
   * @param  mixed $request
   * @return void
   */
  public function get_pages(WP_REST_Request $request) {
		$options          = Utils::get_option('pages');
		$result_limit     = isset($options['result_limit']) ? $options['result_limit'] : 10;
		$max_characters   = Utils::get_option('max_characters') ?: 100;
    $title_only_search = $this->is_title_only_search_enabled('pages');
    $boolean_search    = $this->is_boolean_search_enabled('pages');
    $get_search_query = $request->get_param('search');
    $search_query     = $get_search_query ? sanitize_text_field($get_search_query) : '';

    if (empty($search_query)) {
      return new WP_REST_Response(array(
        'error' => 'Search query is required.'
      ), 400);
    }

    if (strlen($search_query) > $max_characters) {
      return new WP_REST_Response(array(
        'error' => 'Too many characters in search query.'
      ), 400);
    }

    $expanded_query = $this->expand_search_query($search_query);

    // Generate a unique cache key for this search
    $cache_key = 'speedy_search_pages_pw_v2_' . md5($expanded_query . '|' . (int) $title_only_search . '|' . (int) $boolean_search . '|' . Utils::get_exclusions_cache_signature());

    // Check if results exist in WordPress Object Cache
    $cached_results = Utils::get_api_cache($cache_key);

    if ($cached_results !== false) {
      return new WP_REST_Response($cached_results, 200);
    }

    $results = $this->search_index('page', $expanded_query, $result_limit, $boolean_search, $search_query);

    if (empty($results['ids'])) {
      return new WP_REST_Response([], 200); // No results found
    }

    // Fetch all posts in a single query
    if (!$cached_results) {
      $posts = get_posts(array(
        'post_type'      => 'page',
        'post__in'       => $results['ids'],
        'orderby'        => 'post__in', // Maintain order from TNTSearch
        'posts_per_page' => count($results['ids']),
      ));

      $posts_data = array();

      foreach ($posts as $post) {
        $title = get_the_title($post->ID);

        if ($title_only_search && !$this->title_contains_search_terms($title, $search_query)) {
          continue;
        }

        $posts_data[] = array(
          'id'        => $post->ID,
          'title'     => $title,
          'thumbnail' => get_the_post_thumbnail_url($post->ID, 'medium') ?: '',
          'excerpt'   => $this->get_excerpt($post),
          'permalink' => get_permalink($post->ID)
        );
      }

      $posts_data = Utils::filter_search_results_by_exclusions($search_query, $posts_data);

      Utils::set_api_cache($cache_key, $posts_data, 600);

      return new WP_REST_Response($posts_data, 200);
    }
  }
  
  /**
   * Get products
   *
   * @param  mixed $request
   * @return void
   */
  public function get_products(WP_REST_Request $request) {
		$options          = Utils::get_option('products');
		$result_limit     = isset($options['result_limit']) ? $options['result_limit'] : 10;
		$max_characters   = Utils::get_option('max_characters') ?: 100;
    $out_of_stock_last = isset($options['out_of_stock_last']) ? (bool) $options['out_of_stock_last'] : false;
    $top_sellers_first = !empty($options['top_sellers_first']);
    $sort_by_rating    = !isset($options['sort_by_rating']) || !empty($options['sort_by_rating']);
    $featured_first    = !isset($options['featured_first']) || !empty($options['featured_first']);
    $title_only_search = $this->is_title_only_search_enabled('products');
    $boolean_search    = $this->is_boolean_search_enabled('products');
    $custom_fields_raw = Utils::get_option('filters_custom_fields');
    $custom_fields     = $custom_fields_raw ? array_filter(array_map('trim', explode(',', $custom_fields_raw))) : array();
    $acf_fields_raw    = Utils::get_option('filters_acf_fields');
    $acf_fields        = $acf_fields_raw ? array_filter(array_map('trim', explode(',', $acf_fields_raw))) : array();
    $filters_attributes_allowed = Utils::get_filters_attributes_allowed_keys();
    $get_search_query = $request->get_param('search');
    $search_query     = $get_search_query ? sanitize_text_field($get_search_query) : '';

    if (empty($search_query)) {
      return new WP_REST_Response(array(
        'error' => 'Search query is required.'
      ), 400);
    }

    if (strlen($search_query) > $max_characters) {
      return new WP_REST_Response(array(
        'error' => 'Too many characters in search query.'
      ), 400);
    }

    $expanded_query = $this->expand_search_query($search_query);

    // Generate a unique cache key for this search
    $cache_key = 'speedy_search_products_sku_v2_' . md5($expanded_query . '|' . (int) $out_of_stock_last . '|' . (int) $title_only_search . '|' . (int) $boolean_search . '|' . (int) $top_sellers_first . '|' . (int) $sort_by_rating . '|' . (int) $featured_first . '|' . Utils::get_exclusions_cache_signature());

    // Check if results exist in WordPress Object Cache
    $cached_results = Utils::get_api_cache($cache_key);

    if ($cached_results !== false) {
      return new WP_REST_Response($cached_results, 200);
    }

    $results = $this->search_index('product', $expanded_query, $result_limit, $boolean_search, $search_query);

    if (empty($results['ids'])) {
      return new WP_REST_Response([], 200); // No results found
    }

    // Fetch all posts in a single query
    if (!$cached_results) {
      $posts = get_posts(array(
        'post_type'      => 'product',
        'post__in'       => $results['ids'],
        'orderby'        => 'post__in', // Maintain order from TNTSearch
        'posts_per_page' => count($results['ids']),
      ));

      $posts_data    = array();
      $relevance_idx = 0;

      foreach ($posts as $post) {
        $product = wc_get_product($post->ID);
        $title   = get_the_title($post->ID);

        if ($product && $product->get_catalog_visibility() === 'hidden') {
          continue;
        }

        if ($title_only_search && !$this->title_contains_search_terms($title, $search_query)) {
          continue;
        }

        try {
          if (Utils::is_product_excluded_for_search_query($post->ID, $search_query)) {
            continue;
          }
        } catch (\Throwable $e) {
          Log::error(sprintf('Product exclusion check failed for product %d: %s', (int) $post->ID, $e->getMessage()));
        }

        $average_rating = get_post_meta($post->ID, '_wc_average_rating', true) ?: 0;
        $is_featured = $featured_first && $product && $product->is_featured();
        $is_variable = $product ? $product->is_type('variable') : false;
        $is_in_stock = $product ? $product->is_in_stock() : true;
        $add_to_cart_url = $product ? $product->add_to_cart_url() : get_permalink($post->ID);
        $product_custom_fields = array();
        $product_acf_fields    = array();

        $tags = array(
          'div'  => array('class' => array(), 'role' => array(), 'aria-label' => array()),
          'span' => array('class' => array(), 'style' => array()),
        );

        if (!empty($custom_fields)) {
          foreach ($custom_fields as $custom_field) {
            $meta_key   = sanitize_key($custom_field);
            $meta_values = $this->get_product_custom_field_values($post->ID, $meta_key, $product);
            $product_custom_fields[$meta_key] = $meta_values;
          }
        }

        if (!empty($acf_fields)) {
          foreach ($acf_fields as $acf_field) {
            $meta_key   = sanitize_key($acf_field);
            $meta_values = $this->get_product_custom_field_values($post->ID, $meta_key, $product);
            $product_acf_fields[$meta_key] = $meta_values;
          }
        }
        
        $data = array(
          'id'             => $post->ID,
          'title'          => $title,
          'sku'            => $product ? sanitize_text_field((string) $product->get_sku()) : '',
          'price'          => $product ? $product->get_price() : '',
          'thumbnail'      => get_the_post_thumbnail_url($post->ID, 'medium') ?: '',
          'excerpt'        => $this->get_excerpt($post),
          'average_rating' => $average_rating ? (float) $average_rating : 0,
          'rating'         => $average_rating ? wp_kses(wc_get_rating_html((float) $average_rating), $tags) : wp_kses('<div class="star-rating"><span style="width:0%">No rating</span></div>', $tags),
          'is_featured'    => (bool) $is_featured,
          'is_variable'    => (bool) $is_variable,
          'is_in_stock'    => (bool) $is_in_stock,
          'add_to_cart_url' => esc_url_raw($add_to_cart_url),
          'permalink'      => get_permalink($post->ID),
          'custom_fields'  => $product_custom_fields,
          'acf_fields'     => $product_acf_fields,
          'categories'     => Utils::get_product_categories_for_filter($post->ID),
          'attributes'     => Utils::get_product_attributes_for_filter($post->ID, $filters_attributes_allowed, $product),
          'title_match'      => $this->title_contains_search_terms(get_the_title($post->ID), $search_query),
          'total_sales'      => (int) get_post_meta($post->ID, '_total_sales', true),
          'relevance_order'  => $relevance_idx,
        );
        $posts_data[] = $data;
        $relevance_idx++;
      }

      usort($posts_data, function($a, $b) use ($out_of_stock_last, $featured_first, $top_sellers_first, $sort_by_rating) {
        if ($out_of_stock_last && $a['is_in_stock'] !== $b['is_in_stock']) {
          return $a['is_in_stock'] ? -1 : 1;
        }

        if ($featured_first && $a['is_featured'] !== $b['is_featured']) {
          return $a['is_featured'] ? -1 : 1;
        }

        if ($a['title_match'] !== $b['title_match']) {
          return $a['title_match'] ? -1 : 1;
        }

        if ($top_sellers_first) {
          $by_sales = $b['total_sales'] <=> $a['total_sales'];

          if ($by_sales !== 0) {
            return $by_sales;
          }
        }

        if ($sort_by_rating) {
          $by_rating = $b['average_rating'] <=> $a['average_rating'];

          if ($by_rating !== 0) {
            return $by_rating;
          }
        }

        return $a['relevance_order'] <=> $b['relevance_order'];
      });

      foreach ($posts_data as $index => $item) {
        unset($posts_data[$index]['title_match']);
        unset($posts_data[$index]['total_sales']);
        unset($posts_data[$index]['relevance_order']);
      }

      $posts_data = Utils::filter_search_results_by_exclusions($search_query, $posts_data);

      Utils::set_api_cache($cache_key, $posts_data, 600);

      return new WP_REST_Response($posts_data, 200);
    }
  }
  
  /**
   * Get downloads
   *
   * @param  mixed $request
   * @return void
   */
  public function get_downloads(WP_REST_Request $request) {
		$options          = Utils::get_option('downloads');
		$result_limit     = isset($options['result_limit']) ? $options['result_limit'] : 10;
		$max_characters   = Utils::get_option('max_characters') ?: 100;
    $title_only_search = $this->is_title_only_search_enabled('downloads');
    $boolean_search    = $this->is_boolean_search_enabled('downloads');
    $get_search_query = $request->get_param('search');
    $search_query     = $get_search_query ? sanitize_text_field($get_search_query) : '';

    if (empty($search_query)) {
      return new WP_REST_Response(array(
        'error' => 'Search query is required.'
      ), 400);
    }

    if (strlen($search_query) > $max_characters) {
      return new WP_REST_Response(array(
        'error' => 'Too many characters in search query.'
      ), 400);
    }

    $expanded_query = $this->expand_search_query($search_query);

    // Generate a unique cache key for this search
    $cache_key = 'speedy_search_downloads_pw_v2_' . md5($expanded_query . '|' . (int) $title_only_search . '|' . (int) $boolean_search . '|' . Utils::get_exclusions_cache_signature());

    // Check if results exist in WordPress Object Cache
    $cached_results = Utils::get_api_cache($cache_key);

    if ($cached_results !== false) {
      return new WP_REST_Response($cached_results, 200);
    }

    $results = $this->search_index('download', $expanded_query, $result_limit, $boolean_search, $search_query);

    if (empty($results['ids'])) {
      return new WP_REST_Response([], 200); // No results found
    }

    // Fetch all posts in a single query
    if (!$cached_results) {
      $posts = get_posts(array(
        'post_type'      => 'download',
        'post__in'       => $results['ids'],
        'orderby'        => 'post__in', // Maintain order from TNTSearch
        'posts_per_page' => count($results['ids']),
      ));

      $posts_data = array();

      foreach ($posts as $post) {
        $price = get_post_meta($post->ID, 'edd_price', true);
        $title = get_the_title($post->ID);

        if ($title_only_search && !$this->title_contains_search_terms($title, $search_query)) {
          continue;
        }

        $posts_data[] = array(
          'id'        => $post->ID,
          'title'     => $title,
          'price'     => is_array($price) ? sanitize_text_field(implode(', ', $price)) : sanitize_text_field($price),
          'thumbnail' => get_the_post_thumbnail_url($post->ID, 'medium') ?: '',
          'excerpt'   => $this->get_excerpt($post),
          'permalink' => get_permalink($post->ID)
        );
      }

      $posts_data = Utils::filter_search_results_by_exclusions($search_query, $posts_data);

      Utils::set_api_cache($cache_key, $posts_data, 600);

      return new WP_REST_Response($posts_data, 200);
    }
  }

  /**
   * Get orders
   *
   * @param  mixed $request
   * @return void
   */
  public function get_orders(WP_REST_Request $request) {
		$options          = Utils::get_option('orders');
		$result_limit     = isset($options['result_limit']) ? $options['result_limit'] : 100;
		$max_characters   = Utils::get_option('max_characters') ?: 100;
    $boolean_search   = $this->is_boolean_search_enabled('orders');
    $get_search_query = $request->get_param('search');
    $search_query     = $get_search_query ? sanitize_text_field($get_search_query) : '';

    if (empty($search_query)) {
      return new WP_REST_Response(array(
        'error' => 'Search query is required.'
      ), 400);
    }

    if (strlen($search_query) > $max_characters) {
      return new WP_REST_Response(array(
        'error' => 'Too many characters in search query.'
      ), 400);
    }

    $expanded_query = $this->expand_search_query($search_query);

    // Generate a unique cache key for this search
    $cache_key = 'speedy_search_orders_v2_' . md5($expanded_query . '|' . (int) $boolean_search . '|' . Utils::get_exclusions_cache_signature());

    // Check if results exist in WordPress Object Cache
    $cached_results = Utils::get_api_cache($cache_key);

    if ($cached_results !== false) {
      return new WP_REST_Response($cached_results, 200);
    }

    $results    = $this->search_index('shop_order', $expanded_query, $result_limit, $boolean_search, $search_query);
    $result_ids = isset($results['ids']) ? array_map('absint', $results['ids']) : array();

    if (empty($result_ids)) {
      return new WP_REST_Response([], 200); // No results found
    }

    $orders_data = array();

    foreach ($result_ids as $order_id) {
      $order = wc_get_order($order_id);

      $orders_data[] = array(
        'id'                  => $order->get_id(),
        'order_number'        => sanitize_text_field($order->get_order_number()),
        'order_date'          => sanitize_text_field($order->get_date_created()->date('Y-m-d H:i:s')),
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
        'order_status'        => sanitize_text_field($order->get_status()),
        'total'               => sanitize_text_field($order->get_total()),
        'origin'              => Utils::get_order_origin_label(
          $order->get_meta('_wc_order_attribution_source_type'),
          $order->get_meta('_wc_order_attribution_utm_source')
        ),
      );
    }

    $orders_data = Utils::filter_search_results_by_exclusions($search_query, $orders_data);

    Utils::set_api_cache($cache_key, $orders_data, 600);

    return new WP_REST_Response($orders_data, 200);
  }

  public function check_permissions() {
    return current_user_can('manage_woocommerce');
  }

  /**
   * Products list search is limited to users who can edit products.
   *
   * @return bool
   */
  public function check_product_permissions() {
    return current_user_can('edit_products');
  }

  /**
   * Search the admin product index for the products list.
   *
   * @param WP_REST_Request $request Request.
   * @return WP_REST_Response
   */
  public function get_admin_products(WP_REST_Request $request) {
    $per_page       = Utils::admin_products_per_page();
    $page           = absint($request->get_param('page'));
    $page           = $page > 0 ? $page : 1;
    $boolean_search = $this->is_boolean_search_enabled('products');
    $search_query   = sanitize_text_field((string) $request->get_param('search'));

    if ($search_query === '') {
      return new WP_REST_Response(array(
        'error' => 'Search query is required.'
      ), 400);
    }

    $max_characters = Utils::get_option('max_characters') ?: 100;

    if (strlen($search_query) > $max_characters) {
      return new WP_REST_Response(array(
        'error' => 'Too many characters in search query.'
      ), 400);
    }

    $expanded_query = $this->expand_search_query($search_query);
    $scheme         = is_ssl() ? 'https' : 'http';
    $cache_key      = 'speedy_search_admin_products_' . md5($expanded_query . '|' . (int) $boolean_search . '|' . $per_page . '|' . $page . '|' . $scheme);
    $cached_results = Utils::get_api_cache($cache_key);

    if ($cached_results !== false) {
      return new WP_REST_Response($this->admin_products_current_scheme($cached_results), 200);
    }

    $payload = $this->admin_products_page($expanded_query, $search_query, $boolean_search, $per_page, $page);

    Utils::set_api_cache($cache_key, $payload, 600);

    return new WP_REST_Response($this->admin_products_current_scheme($payload), 200);
  }

  /**
   * Rewrite cached admin product URLs to the current request scheme.
   *
   * @param array $payload Admin products payload.
   * @return array
   */
  private function admin_products_current_scheme($payload) {
    if (!is_array($payload) || empty($payload['products']) || !is_array($payload['products'])) {
      return $payload;
    }

    foreach ($payload['products'] as $index => $row) {
      if (!empty($row['edit_link'])) {
        $payload['products'][$index]['edit_link'] = set_url_scheme($row['edit_link']);
      }

      if (!empty($row['thumbnail'])) {
        $payload['products'][$index]['thumbnail'] = set_url_scheme($row['thumbnail']);
      }
    }

    return $payload;
  }

  /**
   * One page of admin product matches, sized like the products list.
   *
   * @param string $expanded_query Expanded query.
   * @param string $search_query   Raw query.
   * @param bool   $boolean_search Whether boolean search is on.
   * @param int    $per_page       Page size.
   * @param int    $page           Page number.
   * @return array
   */
  private function admin_products_page($expanded_query, $search_query, $boolean_search, $per_page, $page) {
    $empty = array(
      'products' => array(),
      'total'    => 0,
      'per_page' => $per_page,
      'page'     => 1,
    );

    $tnt        = TNTSearch::get_instance()->tnt();
    $index_name = Utils::get_index_name('admin_product');
    $fetch      = $per_page * $page;

    try {
      $tnt->selectIndex($index_name);
      $tnt->fuzziness(true);
      $results = $this->perform_tnt_search($tnt, $expanded_query, $fetch, $boolean_search, $search_query);
    } catch (\Throwable $e) {
      Log::error(sprintf('Admin product search failed: %s', $e->getMessage()));

      return $empty;
    }

    $result_ids = isset($results['ids']) ? array_map('absint', $results['ids']) : array();
    $total      = isset($results['hits']) ? (int) $results['hits'] : count($result_ids);
    $pages      = $total > 0 ? (int) ceil($total / $per_page) : 1;

    if ($page > $pages) {
      $page = $pages;
    }

    $offset = ($page - 1) * $per_page;
    $rows   = array();

    foreach (array_slice($result_ids, $offset, $per_page) as $product_id) {
      $row = Utils::admin_product_search_row($product_id);

      if (!empty($row)) {
        $rows[] = $row;
      }
    }

    return array(
      'products' => $rows,
      'total'    => $total,
      'per_page' => $per_page,
      'page'     => $page,
    );
  }

  /**
   * Expand query with configured synonyms.
   *
   * @param string $search_query
   * @return string
   */
  private function expand_search_query($search_query) {
    $search_query = sanitize_text_field((string) $search_query);
    $normalized   = strtolower(trim($search_query));

    if ($normalized === '') {
      return $search_query;
    }

    $synonym_map = $this->get_synonym_map();
    $additions   = array();

    if (isset($synonym_map[$normalized])) {
      $additions[] = $synonym_map[$normalized];
    }

    $tokens = preg_split('/\s+/', $normalized);

    if (is_array($tokens)) {
      foreach ($tokens as $token) {
        if ($token === '' || !isset($synonym_map[$token])) {
          continue;
        }

        $additions[] = $synonym_map[$token];
      }
    }

    $additions = array_filter(array_unique(array_map('trim', $additions)));

    if (empty($additions)) {
      return $search_query;
    }

    return trim($search_query . ' ' . implode(' ', $additions));
  }

  /**
   * Build synonym map from settings.
   *
   * @return array
   */
  private function get_synonym_map() {
    $rows = Utils::get_option('synonyms');
    $map  = array();

    if (!is_array($rows)) {
      return $map;
    }

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }

      $word_raw     = isset($row['word']) ? $row['word'] : '';
      $synonyms_raw = isset($row['synonyms']) ? $row['synonyms'] : '';
      $word         = strtolower(trim(sanitize_text_field((string) $word_raw)));
      $synonyms     = array_filter(array_map('trim', explode(',', (string) $synonyms_raw)));
      $synonyms     = array_unique(array_map('sanitize_text_field', $synonyms));

      if ($word === '' || empty($synonyms)) {
        continue;
      }

      $map[$word] = implode(' ', $synonyms);
    }

    return $map;
  }

  /**
   * Title-only filter: every whitespace-separated query token must appear in the title (AND).
   * Per token, the literal token or any synonym word from settings counts as a match (OR).
   *
   * @param string $title
   * @param string $search_query
   * @return bool
   */
  private function title_contains_search_terms($title, $search_query) {
    $title        = strtolower(trim(sanitize_text_field((string) $title)));
    $search_query = strtolower(trim(sanitize_text_field((string) $search_query)));

    if ($title === '' || $search_query === '') {
      return false;
    }

    $synonym_map = $this->get_synonym_map();
    $tokens      = preg_split('/\s+/', $search_query);

    if (!is_array($tokens)) {
      return false;
    }

    $had_token = false;

    foreach ($tokens as $token) {
      $token = trim($token);

      if ($token === '') {
        continue;
      }

      $had_token = true;

      if (strpos($title, $token) !== false) {
        continue;
      }

      $matched_synonym = false;

      if (isset($synonym_map[$token])) {
        $syn_parts = preg_split('/\s+/', strtolower(trim($synonym_map[$token])));

        if (is_array($syn_parts)) {
          foreach ($syn_parts as $syn) {
            $syn = trim($syn);

            if ($syn !== '' && strpos($title, $syn) !== false) {
              $matched_synonym = true;
              break;
            }
          }
        }
      }

      if (!$matched_synonym) {
        return false;
      }
    }

    return $had_token;
  }

  /**
   * Get custom field values from a product and its variations
   *
   * @param int $product_id
   * @param string $meta_key
   * @param mixed $product
   * @return array
   */
  private function get_product_custom_field_values($product_id, $meta_key, $product) {
    $values = $this->normalize_custom_field_values(get_post_meta($product_id, $meta_key, true));

    if ($product && $product->is_type('variable')) {
      $variation_ids = $product->get_children();

      if (!empty($variation_ids)) {
        foreach ($variation_ids as $variation_id) {
          $variation_values = $this->normalize_custom_field_values(get_post_meta($variation_id, $meta_key, true));

          if (!empty($variation_values)) {
            $values = array_merge($values, $variation_values);
          }
        }
      }
    }

    return array_values(array_unique($values));
  }

  /**
   * Normalize custom field values to a sanitized array
   *
   * @param mixed $meta_value
   * @return array
   */
  private function normalize_custom_field_values($meta_value) {
    $values = array();

    if (is_array($meta_value)) {
      foreach ($meta_value as $value) {
        if (is_array($value)) {
          continue;
        }

        $sanitized_value = sanitize_text_field((string) $value);

        if ($sanitized_value !== '') {
          $values[] = $sanitized_value;
        }
      }
    } else {
      $sanitized_value = sanitize_text_field((string) $meta_value);

      if ($sanitized_value !== '') {
        $values[] = $sanitized_value;
      }
    }

    return $values;
  }

  /**
   * Get latest post type entries for preload rendering
   *
   * @param string $post_type
   * @param array $options
   * @return array
   */
  private function get_latest_content_items($post_type, $options) {
    $result_limit = isset($options['result_limit']) ? (int) $options['result_limit'] : 10;
    $safe_limit   = $result_limit > 0 ? $result_limit : 10;
    $posts        = get_posts(array(
      'post_type'      => $post_type,
      'post_status'    => 'publish',
      'orderby'        => 'date',
      'order'          => 'DESC',
      'posts_per_page' => $safe_limit,
    ));
    $posts_data    = array();

    foreach ($posts as $post) {
      $posts_data[] = array(
        'id'        => $post->ID,
        'title'     => get_the_title($post->ID),
        'thumbnail' => get_the_post_thumbnail_url($post->ID, 'medium') ?: '',
        'excerpt'   => $this->get_excerpt($post),
        'permalink' => get_permalink($post->ID),
      );
    }

    return $posts_data;
  }

  /**
   * Get latest enabled post type entries for preload/latest rendering
   *
   * @param array $filters Catalog filters. Empty for the unfiltered latest list.
   * @return array
   */
  private function get_latest_enabled_results($filters = array()) {
    $posts_options     = Utils::get_option('posts');
    $pages_options     = Utils::get_option('pages');
    $products_options  = Utils::get_option('products');
    $downloads_options = Utils::get_option('downloads');
    $posts_enabled     = isset($posts_options['enabled']) ? $posts_options['enabled'] : 1;
    $pages_enabled     = isset($pages_options['enabled']) ? $pages_options['enabled'] : 0;
    $products_enabled  = isset($products_options['enabled']) ? $products_options['enabled'] : 0;
    $downloads_enabled = isset($downloads_options['enabled']) ? $downloads_options['enabled'] : 0;
    $results           = array();

    if ($posts_enabled) {
      $results['posts'] = $this->get_latest_content_items('post', $posts_options);
    }

    if ($pages_enabled) {
      $results['pages'] = $this->get_latest_content_items('page', $pages_options);
    }

    if ($products_enabled) {
      $results['products'] = $this->get_latest_products($products_options, $filters);
    }

    if ($downloads_enabled) {
      $results['downloads'] = $this->get_latest_content_items('download', $downloads_options);
    }

    return $results;
  }

  /**
   * Get latest published products for preload/latest rendering
   *
   * @param array $options
   * @param array $filters
   * @return array
   */
  private function get_latest_products($options, $filters = array()) {
    if (!class_exists('WooCommerce')) {
      return array();
    }

    $featured_first   = !isset($options['featured_first']) || !empty($options['featured_first']);
    $catalog_mode     = Product_Facets::is_enabled();
    $used_fallback    = false;

    if ($catalog_mode) {
      $result_limit = isset($options['result_limit']) ? (int) $options['result_limit'] : 10;
      $safe_limit   = $result_limit > 0 ? $result_limit : 10;
      $ids          = Product_Facets::query_product_ids($filters, $safe_limit, $featured_first, true);

      if (empty($ids) && !empty($options['out_of_stock_fallback']) && !Product_Facets::has_visible_in_stock()) {
        $ids           = Product_Facets::query_product_ids($filters, $safe_limit, $featured_first, false);
        $used_fallback = true;
      }

      $posts = empty($ids) ? array() : get_posts(array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'post__in'       => $ids,
        'orderby'        => 'post__in',
        'posts_per_page' => count($ids),
      ));
    } else {
      $result_limit = isset($options['result_limit']) ? (int) $options['result_limit'] : 10;
      $safe_limit   = $result_limit > 0 ? $result_limit : 10;
      $query_limit  = max(48, $safe_limit * 4);
      $posts       = get_posts(array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
        'posts_per_page' => $query_limit,
      ));
    }
    $custom_fields_raw = Utils::get_option('filters_custom_fields');
    $custom_fields     = $custom_fields_raw ? array_filter(array_map('trim', explode(',', $custom_fields_raw))) : array();
    $acf_fields_raw    = Utils::get_option('filters_acf_fields');
    $acf_fields        = $acf_fields_raw ? array_filter(array_map('trim', explode(',', $acf_fields_raw))) : array();
    $filters_attributes_allowed = Utils::get_filters_attributes_allowed_keys();
    $posts_data = array();
    $tags = array(
      'div'  => array('class' => array(), 'role' => array(), 'aria-label' => array()),
      'span' => array('class' => array(), 'style' => array()),
    );

    foreach ($posts as $post) {
      $product = wc_get_product($post->ID);

      if (!$product || $product->get_catalog_visibility() === 'hidden') {
        continue;
      }

      if (!$used_fallback && !$product->is_in_stock()) {
        continue;
      }

      $average_rating = get_post_meta($post->ID, '_wc_average_rating', true) ?: 0;
      $is_featured    = $featured_first && $product->is_featured();
      $is_variable    = $product->is_type('variable');
      $add_to_cart_url = $product->add_to_cart_url();
      $product_custom_fields = array();
      $product_acf_fields    = array();

      if (!empty($custom_fields)) {
        foreach ($custom_fields as $custom_field) {
          $meta_key   = sanitize_key($custom_field);
          $meta_values = $this->get_product_custom_field_values($post->ID, $meta_key, $product);
          $product_custom_fields[$meta_key] = $meta_values;
        }
      }

      if (!empty($acf_fields)) {
        foreach ($acf_fields as $acf_field) {
          $meta_key   = sanitize_key($acf_field);
          $meta_values = $this->get_product_custom_field_values($post->ID, $meta_key, $product);
          $product_acf_fields[$meta_key] = $meta_values;
        }
      }

      $posts_data[] = array(
        'id'              => $post->ID,
        'title'           => get_the_title($post->ID),
        'sku'             => $product ? sanitize_text_field((string) $product->get_sku()) : '',
        'price'           => $product ? $product->get_price() : '',
        'thumbnail'       => get_the_post_thumbnail_url($post->ID, 'medium') ?: '',
        'excerpt'         => $this->get_excerpt($post),
        'average_rating'  => $average_rating ? (float) $average_rating : 0,
        'rating'          => $average_rating ? wp_kses(wc_get_rating_html((float) $average_rating), $tags) : wp_kses('<div class="star-rating"><span style="width:0%">No rating</span></div>', $tags),
        'is_featured'     => (bool) $is_featured,
        'is_variable'     => (bool) $is_variable,
        'is_in_stock'     => (bool) $product->is_in_stock(),
        'add_to_cart_url' => esc_url_raw($add_to_cart_url),
        'permalink'       => get_permalink($post->ID),
        'custom_fields'   => $product_custom_fields,
        'acf_fields'      => $product_acf_fields,
        'categories'      => Utils::get_product_categories_for_filter($post->ID),
        'attributes'      => Utils::get_product_attributes_for_filter($post->ID, $filters_attributes_allowed, $product),
      );

      if (!$featured_first && count($posts_data) >= $safe_limit) {
        break;
      }
    }

    if ($catalog_mode) {
      return $posts_data;
    }

    if (empty($posts_data)) {
      $allow_fallback = !empty($options['out_of_stock_fallback']);

      if (!$allow_fallback || $this->has_visible_in_stock_product()) {
        return $posts_data;
      }

      $posts_data = $this->get_latest_out_of_stock_products($options, $safe_limit, $custom_fields, $acf_fields, $filters_attributes_allowed, $tags);

      if (empty($posts_data)) {
        return $posts_data;
      }
    }

    if (!$featured_first) {
      return array_slice($posts_data, 0, $safe_limit);
    }

    $featured_posts = array();
    $regular_posts  = array();

    foreach ($posts_data as $post_data) {
      if (!empty($post_data['is_featured'])) {
        $featured_posts[] = $post_data;
      } else {
        $regular_posts[] = $post_data;
      }
    }

    return array_slice(array_merge($featured_posts, $regular_posts), 0, $safe_limit);
  }

  /**
   * True when a published, non-hidden, in-stock product exists.
   * On backorder counts as in stock. Hidden means both catalog and search are excluded.
   *
   * @return bool
   */
  private function has_visible_in_stock_product() {
    global $wpdb;

    $product_id = $wpdb->get_var($wpdb->prepare(
      "SELECT p.ID
      FROM %i p
      WHERE p.post_type = %s
      AND p.post_status = 'publish'
      AND NOT EXISTS (
        SELECT 1 FROM %i stock
        WHERE stock.post_id = p.ID
        AND stock.meta_key = %s
        AND stock.meta_value = %s
      )
      AND NOT (
        EXISTS (
          SELECT 1
          FROM %i tr
          INNER JOIN %i tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
          INNER JOIN %i t ON tt.term_id = t.term_id
          WHERE tr.object_id = p.ID
          AND tt.taxonomy = %s
          AND t.slug = %s
        )
        AND EXISTS (
          SELECT 1
          FROM %i tr2
          INNER JOIN %i tt2 ON tr2.term_taxonomy_id = tt2.term_taxonomy_id
          INNER JOIN %i t2 ON tt2.term_id = t2.term_id
          WHERE tr2.object_id = p.ID
          AND tt2.taxonomy = %s
          AND t2.slug = %s
        )
      )
      LIMIT 1",
      $wpdb->posts,
      'product',
      $wpdb->postmeta,
      '_stock_status',
      'outofstock',
      $wpdb->term_relationships,
      $wpdb->term_taxonomy,
      $wpdb->terms,
      'product_visibility',
      'exclude-from-catalog',
      $wpdb->term_relationships,
      $wpdb->term_taxonomy,
      $wpdb->terms,
      'product_visibility',
      'exclude-from-search'
    ));

    return !empty($product_id);
  }

  /**
   * Newest out of stock products for the opening list when nothing is in stock.
   *
   * @param array $options
   * @param int   $safe_limit
   * @param array $custom_fields
   * @param array $acf_fields
   * @param array $filters_attributes_allowed
   * @param array $tags
   * @return array
   */
  private function get_latest_out_of_stock_products($options, $safe_limit, $custom_fields, $acf_fields, $filters_attributes_allowed, $tags) {
    global $wpdb;

    $featured_first = !isset($options['featured_first']) || !empty($options['featured_first']);
    $product_ids    = $wpdb->get_col($wpdb->prepare(
      "SELECT DISTINCT p.ID, p.post_date
      FROM %i p
      INNER JOIN %i stock ON p.ID = stock.post_id AND stock.meta_key = %s AND stock.meta_value = %s
      WHERE p.post_type = %s
      AND p.post_status = 'publish'
      AND NOT (
        EXISTS (
          SELECT 1
          FROM %i tr
          INNER JOIN %i tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
          INNER JOIN %i t ON tt.term_id = t.term_id
          WHERE tr.object_id = p.ID
          AND tt.taxonomy = %s
          AND t.slug = %s
        )
        AND EXISTS (
          SELECT 1
          FROM %i tr2
          INNER JOIN %i tt2 ON tr2.term_taxonomy_id = tt2.term_taxonomy_id
          INNER JOIN %i t2 ON tt2.term_id = t2.term_id
          WHERE tr2.object_id = p.ID
          AND tt2.taxonomy = %s
          AND t2.slug = %s
        )
      )
      ORDER BY p.post_date DESC
      LIMIT %d",
      $wpdb->posts,
      $wpdb->postmeta,
      '_stock_status',
      'outofstock',
      'product',
      $wpdb->term_relationships,
      $wpdb->term_taxonomy,
      $wpdb->terms,
      'product_visibility',
      'exclude-from-catalog',
      $wpdb->term_relationships,
      $wpdb->term_taxonomy,
      $wpdb->terms,
      'product_visibility',
      'exclude-from-search',
      $safe_limit
    ));
    $posts_data = array();

    if (!is_array($product_ids)) {
      return $posts_data;
    }

    foreach ($product_ids as $product_id) {
      $post    = get_post((int) $product_id);
      $product = wc_get_product((int) $product_id);

      if (!$post || !$product || $product->get_catalog_visibility() === 'hidden' || $product->is_in_stock()) {
        continue;
      }

      $average_rating = get_post_meta($post->ID, '_wc_average_rating', true) ?: 0;
      $is_featured    = $featured_first && $product->is_featured();
      $is_variable    = $product->is_type('variable');
      $add_to_cart_url = $product->add_to_cart_url();
      $product_custom_fields = array();
      $product_acf_fields    = array();

      if (!empty($custom_fields)) {
        foreach ($custom_fields as $custom_field) {
          $meta_key   = sanitize_key($custom_field);
          $meta_values = $this->get_product_custom_field_values($post->ID, $meta_key, $product);
          $product_custom_fields[$meta_key] = $meta_values;
        }
      }

      if (!empty($acf_fields)) {
        foreach ($acf_fields as $acf_field) {
          $meta_key   = sanitize_key($acf_field);
          $meta_values = $this->get_product_custom_field_values($post->ID, $meta_key, $product);
          $product_acf_fields[$meta_key] = $meta_values;
        }
      }

      $posts_data[] = array(
        'id'              => $post->ID,
        'title'           => get_the_title($post->ID),
        'sku'             => $product ? sanitize_text_field((string) $product->get_sku()) : '',
        'price'           => $product ? $product->get_price() : '',
        'thumbnail'       => get_the_post_thumbnail_url($post->ID, 'medium') ?: '',
        'excerpt'         => $this->get_excerpt($post),
        'average_rating'  => $average_rating ? (float) $average_rating : 0,
        'rating'          => $average_rating ? wp_kses(wc_get_rating_html((float) $average_rating), $tags) : wp_kses('<div class="star-rating"><span style="width:0%">No rating</span></div>', $tags),
        'is_featured'     => (bool) $is_featured,
        'is_variable'     => (bool) $is_variable,
        'is_in_stock'     => false,
        'add_to_cart_url' => esc_url_raw($add_to_cart_url),
        'permalink'       => get_permalink($post->ID),
        'custom_fields'   => $product_custom_fields,
        'acf_fields'      => $product_acf_fields,
        'categories'      => Utils::get_product_categories_for_filter($post->ID),
        'attributes'      => Utils::get_product_attributes_for_filter($post->ID, $filters_attributes_allowed, $product),
      );

      if (count($posts_data) >= $safe_limit) {
        break;
      }
    }

    return $posts_data;
  }

  /**
   * Get top selling, in stock products for preload rendering
   *
   * @param array $options
   * @return array
   */
  private function get_top_selling_in_stock_products($options) {
    if (!class_exists('WooCommerce')) {
      return array();
    }

    $featured_first = !isset($options['featured_first']) || !empty($options['featured_first']);
    $result_limit = isset($options['result_limit']) ? (int) $options['result_limit'] : 10;
    $safe_limit   = $result_limit > 0 ? $result_limit : 10;
    $posts        = get_posts(array(
      'post_type'      => 'product',
      'post_status'    => 'publish',
      'posts_per_page' => $safe_limit,
      'meta_key'       => 'total_sales',
      'orderby'        => 'meta_value_num',
      'order'          => 'DESC',
      'meta_query'     => array(
        array(
          'key'     => '_stock_status',
          'value'   => 'instock',
          'compare' => '=',
        ),
      ),
    ));
    $posts_data = array();
    $filters_attributes_allowed = Utils::get_filters_attributes_allowed_keys();
    $tags = array(
      'div'  => array('class' => array(), 'role' => array(), 'aria-label' => array()),
      'span' => array('class' => array(), 'style' => array()),
    );

    foreach ($posts as $post) {
      $product = wc_get_product($post->ID);

      if (!$product || $product->get_catalog_visibility() === 'hidden' || !$product->is_in_stock()) {
        continue;
      }

      $average_rating = get_post_meta($post->ID, '_wc_average_rating', true) ?: 0;
      $is_featured    = $featured_first && $product->is_featured();
      $is_variable    = $product->is_type('variable');
      $add_to_cart_url = $product->add_to_cart_url();

      $posts_data[] = array(
        'id'              => $post->ID,
        'title'           => get_the_title($post->ID),
        'sku'             => $product ? sanitize_text_field((string) $product->get_sku()) : '',
        'price'           => $product ? $product->get_price() : '',
        'thumbnail'       => get_the_post_thumbnail_url($post->ID, 'medium') ?: '',
        'excerpt'         => $this->get_excerpt($post),
        'average_rating'  => $average_rating ? (float) $average_rating : 0,
        'rating'          => $average_rating ? wp_kses(wc_get_rating_html((float) $average_rating), $tags) : wp_kses('<div class="star-rating"><span style="width:0%">No rating</span></div>', $tags),
        'is_featured'     => (bool) $is_featured,
        'is_variable'     => (bool) $is_variable,
        'is_in_stock'     => true,
        'add_to_cart_url' => esc_url_raw($add_to_cart_url),
        'permalink'       => get_permalink($post->ID),
        'custom_fields'   => array(),
        'categories'      => Utils::get_product_categories_for_filter($post->ID),
        'attributes'      => Utils::get_product_attributes_for_filter($post->ID, $filters_attributes_allowed, $product),
      );
    }

    return $posts_data;
  }

  /**
   * Get a trimmed excerpt
   *
   * Shared result caches do not vary by the password cookie, so any protected post returns an empty excerpt.
   *
   * @param WP_Post $post
   * @return string
   */
  private function get_excerpt($post) {
    if (!$post instanceof \WP_Post || $post->post_password !== '') {
      return '';
    }

    $plain = wp_strip_all_tags((string) $post->post_content);
    $text  = function_exists('mb_substr') ? trim(mb_substr($plain, 0, 150)) : trim(substr($plain, 0, 150));

    if ($text === '') {
      return '';
    }

    return $text . '...';
  }

  /**
   * Is title only search enabled
   *
   * @return bool
   */
  private function is_title_only_search_enabled($type) {
    $options = Utils::get_option($type);

    if (!is_array($options) || !isset($options['title_only_search'])) {
      return false;
    }

    return !empty($options['title_only_search']);
  }

  /**
   * Whether boolean AND search is enabled for a settings group (posts, pages, products, downloads, orders).
   *
   * @param string $type Settings key.
   * @return bool
   */
  private function is_boolean_search_enabled($type) {
    $options = Utils::get_option($type);

    if (!is_array($options) || !isset($options['boolean_search'])) {
      return false;
    }

    return !empty($options['boolean_search']);
  }

  /**
   * Run a TNT index search, returning no hits if the index is missing during a reindex.
   *
   * @param string $post_type         Indexed post type.
   * @param string $expanded_query    Query after synonym expansion.
   * @param int    $result_limit      Max results.
   * @param bool   $boolean_search    Settings flag.
   * @param string $user_search_query Raw user query.
   * @return array
   */
  private function search_index($post_type, $expanded_query, $result_limit, $boolean_search, $user_search_query) {
    $tnt        = TNTSearch::get_instance()->tnt();
    $index_name = Utils::get_index_name($post_type);

    try {
      $tnt->selectIndex($index_name);
      $tnt->fuzziness(true);

      return $this->perform_tnt_search($tnt, $expanded_query, $result_limit, $boolean_search, $user_search_query);
    } catch (\Throwable $e) {
      Log::error(sprintf('Search index "%s" is unavailable: %s', $index_name, $e->getMessage()));

      return array(
        'ids' => array(),
      );
    }
  }

  /**
   * Run TNTSearch relevance search or boolean AND when enabled (multi-word user query).
   *
   * @param object $tnt               TeamTNT TNTSearch instance.
   * @param string $expanded_query    Query after synonym expansion (single-token path).
   * @param int    $result_limit      Max results.
   * @param bool   $boolean_search    Settings flag.
   * @param string $user_search_query Raw user query for token boundaries (AND operands).
   * @return array                    Same shape as $tnt->search().
   */
  private function perform_tnt_search($tnt, $expanded_query, $result_limit, $boolean_search, $user_search_query) {
    if (!$boolean_search) {
      return $tnt->search($expanded_query, $result_limit);
    }

    $user_search_query = trim((string) $user_search_query);

    if ($user_search_query === '') {
      return $tnt->search($expanded_query, $result_limit);
    }

    $tokens = array_values(array_filter($tnt->breakIntoTokens($user_search_query)));

    if (count($tokens) < 2) {
      return $tnt->search($expanded_query, $result_limit);
    }

    $safe = array();

    foreach ($tokens as $token) {
      $token = (string) $token;

      if ($token === '') {
        continue;
      }

      if (preg_match('/[&|~()]/', $token)) {
        continue;
      }

      $safe[] = $token;
    }

    if (count($safe) < 2) {
      return $tnt->search($expanded_query, $result_limit);
    }

    // Expression::lex() turns every space into '&', so "a & b" becomes invalid extra operators — join with '&' only.
    $phrase  = implode('&', $safe);
    $results = $tnt->searchBoolean($phrase, $result_limit);

    if (isset($results['ids']) && is_array($results['ids'])) {
      $results['ids'] = array_values(array_filter(array_map('absint', $results['ids'])));
    }

    return $results;
  }

}