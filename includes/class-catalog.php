<?php
defined( 'ABSPATH' ) || exit;

/** Public, read-only catalog. Private products and visit data are never exposed. */
final class CLV_Catalog {
	const API = 'catalogo-locacao/v1';

	public static function boot() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_shortcode( 'catalogo_locacao', array( __CLASS__, 'shortcode' ) );
		add_filter( 'posts_search', array( __CLASS__, 'search' ), 10, 2 );
		add_filter( 'posts_clauses', array( __CLASS__, 'price_order' ), 10, 2 );
		add_filter( 'posts_where', array( __CLASS__, 'only_visible' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'theme_page_templates', array( __CLASS__, 'page_templates' ) );
		add_filter( 'template_include', array( __CLASS__, 'page_template' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'canvas_assets' ), 100 );
	}

	public static function page_templates( $templates ) {
		$templates['clv-catalog-canvas.php'] = 'Catálogo — Layout próprio';
		return $templates;
	}

	public static function is_canvas() {
		return is_page() && 'clv-catalog-canvas.php' === get_page_template_slug( get_queried_object_id() );
	}

	public static function page_template( $template ) {
		if ( ! self::is_canvas() ) {
			return $template;
		}
		remove_action( 'wp_head', '_wp_render_title_tag', 1 );
		return CLV_PATH . 'templates/canvas.php';
	}

	/** The optional canvas has its own shell; other pages keep their theme. */
	public static function canvas_assets() {
		if ( ! self::is_canvas() ) {
			return;
		}
		$styles = wp_styles();
		$theme_urls = array( get_template_directory_uri(), get_stylesheet_directory_uri() );
		foreach ( $styles->queue as $handle ) {
			$src = $styles->registered[ $handle ]->src ?? '';
			foreach ( $theme_urls as $theme_url ) {
				if ( is_string( $src ) && $src && 0 === strpos( $src, $theme_url . '/' ) ) {
					wp_dequeue_style( $handle );
				}
			}
		}
		foreach ( array( 'global-styles', 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
		wp_enqueue_style( 'clv-catalog' );
		wp_enqueue_script( 'clv-catalog' );
	}

	/** Lucide icons (ISC/MIT, see assets/images/lucide-LICENSE.txt), shared by templates and catalog.js. */
	private static $icons = array(
		'shopping-bag' => '<path d="M16 10a4 4 0 0 1-8 0"/><path d="M3.103 6.034h17.794"/><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/>',
		'search' => '<path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/>',
		'sliders-horizontal' => '<path d="M10 5H3"/><path d="M12 19H3"/><path d="M14 3v4"/><path d="M16 17v4"/><path d="M21 12h-9"/><path d="M21 19h-5"/><path d="M21 5h-7"/><path d="M8 10v4"/><path d="M8 12H3"/>',
		'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
		'check' => '<path d="M20 6 9 17l-5-5"/>',
		'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
		'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
		'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
		'calendar' => '<path d="M8 2v3"/><path d="M16 2v3"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/>',
		'image' => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
		'trash-2' => '<path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
	);

	public static function icon( $name ) {
		return '<svg class="clv-icon" width="18" height="18" aria-hidden="true"><use href="#clv-i-' . esc_attr( $name ) . '"/></svg>';
	}

	public static function sprite() {
		echo '<svg width="0" height="0" style="position:absolute" aria-hidden="true">';
		foreach ( self::$icons as $name => $paths ) {
			echo '<symbol id="clv-i-' . esc_attr( $name ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</symbol>'; // Static markup above.
		}
		echo '</svg>';
	}

	public static function routes() {
		$args = array(
			'page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 10000, 'default' => 1 ),
			'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 12 ),
			'search' => array( 'type' => 'string', 'maxLength' => 100, 'sanitize_callback' => 'sanitize_text_field' ),
			'category' => array( 'type' => 'integer', 'minimum' => 1 ),
			'size' => array( 'type' => 'string', 'maxLength' => 100, 'sanitize_callback' => 'sanitize_text_field' ),
			'color' => array( 'type' => 'string', 'maxLength' => 100, 'sanitize_callback' => 'sanitize_text_field' ),
			'min_price' => array( 'type' => 'number', 'minimum' => 0, 'maximum' => 99999999.99 ),
			'max_price' => array( 'type' => 'number', 'minimum' => 0, 'maximum' => 99999999.99 ),
			'order' => array( 'type' => 'string', 'enum' => array( 'relevance', 'price_asc', 'price_desc' ), 'default' => 'relevance' ),
			'ids' => array( 'type' => 'string', 'pattern' => '^[1-9]\d*(?:,[1-9]\d*){0,49}$', 'maxLength' => 1000 ),
		);
		foreach ( $args as &$arg ) {
			$arg['validate_callback'] = 'rest_validate_request_arg';
		}
		unset( $arg );
		register_rest_route( self::API, '/products', array( 'methods' => WP_REST_Server::READABLE, 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'products' ), 'args' => $args ) );
		register_rest_route( self::API, '/products/(?P<id>\d+)', array( 'methods' => WP_REST_Server::READABLE, 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'product' ), 'args' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ) ) );
		register_rest_route( self::API, '/filters', array( 'methods' => WP_REST_Server::READABLE, 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'filters' ) ) );
	}

	public static function products( $request ) {
		if ( null !== $request['min_price'] && null !== $request['max_price'] && $request['min_price'] > $request['max_price'] ) {
			return new WP_Error( 'clv_price_range', 'O preço mínimo deve ser menor ou igual ao máximo.', array( 'status' => 400 ) );
		}
		$meta = array( 'relation' => 'AND', array( 'key' => '_clv_active', 'value' => '1' ) );
		foreach ( array( 'size', 'color' ) as $field ) {
			if ( null !== $request[ $field ] && '' !== $request[ $field ] ) {
				$meta[] = array( 'key' => '_clv_' . $field, 'value' => $request[ $field ], 'compare' => '=' );
			}
		}
		foreach ( array( 'min_price' => '>=', 'max_price' => '<=' ) as $param => $compare ) {
			if ( null !== $request[ $param ] ) {
				$meta[] = array( 'key' => '_clv_price', 'value' => $request[ $param ], 'compare' => $compare, 'type' => 'DECIMAL(10,2)' );
			}
		}
		$args = array(
			'post_type' => CLV_Products::TYPE, 'post_status' => 'publish', 'has_password' => false,
			'posts_per_page' => $request['per_page'], 'paged' => $request['page'], 'meta_query' => $meta,
			'clv_catalog' => true, 'clv_order' => $request['order'], 'ignore_sticky_posts' => true,
			'orderby' => null !== $request['search'] && '' !== $request['search'] ? array( 'relevance' => 'DESC', 'ID' => 'DESC' ) : array( 'ID' => 'DESC' ),
			's' => $request['search'] ?? '',
		);
		if ( ! empty( $request['category'] ) ) {
			$args['tax_query'] = array( array( 'taxonomy' => CLV_Products::CATEGORY, 'field' => 'term_id', 'terms' => array_intersect( CLV_Categories::branch( $request['category'] ), array_keys( CLV_Categories::visible() ) ) ?: array( 0 ), 'include_children' => false ) );
		}
		if ( ! empty( $request['ids'] ) ) {
			$args['post__in'] = wp_parse_id_list( $request['ids'] );
		}
		$query = new WP_Query( $args );
		return rest_ensure_response( array( 'items' => array_map( array( __CLASS__, 'serialize' ), $query->posts ), 'total' => (int) $query->found_posts, 'pages' => (int) $query->max_num_pages, 'page' => (int) $request['page'] ) );
	}

	public static function is_public( $post ) {
		return $post && CLV_Products::TYPE === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password && '1' === get_post_meta( $post->ID, '_clv_active', true ) && ! CLV_Categories::concealed( $post );
	}

	public static function product( $request ) {
		$post = get_post( $request['id'] );
		if ( ! self::is_public( $post ) ) {
			return new WP_Error( 'clv_not_found', 'Produto não encontrado.', array( 'status' => 404 ) );
		}
		return rest_ensure_response( self::serialize( $post ) );
	}

	public static function serialize( $post ) {
		$price = get_post_meta( $post->ID, '_clv_price', true );
		$ids = array_unique( array_merge( array( (int) get_post_meta( $post->ID, '_thumbnail_id', true ) ), (array) get_post_meta( $post->ID, '_clv_gallery', true ) ) );
		$images = array();
		foreach ( $ids as $id ) {
			if ( ! wp_attachment_is_image( $id ) ) {
				continue;
			}
			$large = wp_get_attachment_image_url( $id, 'large' );
			if ( $large ) {
				$images[] = array( 'url' => esc_url_raw( $large ), 'thumbnail' => esc_url_raw( wp_get_attachment_image_url( $id, 'medium_large' ) ?: $large ), 'srcset' => (string) wp_get_attachment_image_srcset( $id, 'large' ), 'alt' => get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			}
		}
		return array(
			'id' => (int) $post->ID,
			'name' => html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES, 'UTF-8' ),
			'description' => html_entity_decode( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), ENT_QUOTES, 'UTF-8' ),
			'code' => get_post_meta( $post->ID, '_clv_code', true ), 'size' => implode( ', ', CLV_Products::sort_sizes( CLV_Products::listed( $post->ID, 'size' ) ) ), 'color' => implode( ', ', CLV_Products::listed( $post->ID, 'color' ) ),
			'price' => '' === $price ? null : $price,
			'categories' => array_values( array_map( function ( $item ) { return array( 'id' => $item['id'], 'name' => $item['name'] ); }, CLV_Categories::visible( CLV_Categories::of( $post ) ) ) ),
			'images' => $images,
		);
	}

	/** Scoped SQL filters also support searching a product by its code. */
	public static function search( $search, $query ) {
		if ( ( ! $query->get( 'clv_catalog' ) && ! $query->get( 'clv_panel' ) ) || '' === (string) $query->get( 's' ) ) {
			return $search;
		}
		global $wpdb;
		$parts = array();
		foreach ( preg_split( '/\s+/', trim( $query->get( 's' ) ), 10 ) as $term ) {
			$like = '%' . $wpdb->esc_like( $term ) . '%';
			$parts[] = $wpdb->prepare( "({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} clv_code WHERE clv_code.post_id = {$wpdb->posts}.ID AND clv_code.meta_key = '_clv_code' AND clv_code.meta_value LIKE %s))", $like, $like, $like );
		}
		return ' AND (' . implode( ' AND ', $parts ) . ')' . ( $query->get( 'clv_catalog' ) ? " AND {$wpdb->posts}.post_password = '' " : ' ' );
	}

	public static function only_visible( $where, $query ) {
		global $wpdb;
		return $query->get( 'clv_catalog' ) ? $where . CLV_Categories::public_sql( $wpdb->posts . '.ID' ) : $where;
	}

	public static function price_order( $clauses, $query ) {
		if ( ! $query->get( 'clv_catalog' ) || ! in_array( $query->get( 'clv_order' ), array( 'price_asc', 'price_desc' ), true ) ) {
			return $clauses;
		}
		global $wpdb;
		$direction = 'price_asc' === $query->get( 'clv_order' ) ? 'ASC' : 'DESC';
		$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} clv_sort_price ON ({$wpdb->posts}.ID = clv_sort_price.post_id AND clv_sort_price.meta_key = '_clv_price') ";
		$clauses['orderby'] = "CASE WHEN clv_sort_price.meta_value IS NULL OR clv_sort_price.meta_value = '' THEN 1 ELSE 0 END ASC, CAST(clv_sort_price.meta_value AS DECIMAL(10,2)) $direction, {$wpdb->posts}.ID DESC";
		return $clauses;
	}

	public static function filters() {
		global $wpdb;
		// Only attributes of public, active products belong in the public filters.
		$visibility = $wpdb->prepare( "FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_clv_active' AND a.meta_value = '1' WHERE p.post_type = %s AND p.post_status = 'publish' AND p.post_password = ''", CLV_Products::TYPE ) . CLV_Categories::public_sql( 'p.ID' );
		$out = array();
		foreach ( array( 'size', 'color' ) as $field ) {
			$out[ $field . 's' ] = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT m.meta_value FROM {$wpdb->postmeta} m WHERE m.meta_key = %s AND m.meta_value <> '' AND m.post_id IN (SELECT p.ID $visibility) ORDER BY m.meta_value ASC", '_clv_' . $field ) );
		}
		$out['sizes'] = CLV_Products::sort_sizes( $out['sizes'] );
		$out['tones'] = (object) array_filter( array_combine( $out['colors'], array_map( array( 'CLV_Products', 'tone' ), $out['colors'] ) ) );
		$used = array_flip( $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT tt.term_id FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s", CLV_Products::CATEGORY ) . " AND tr.object_id IN (SELECT p.ID $visibility)" ) );
		$out['categories'] = array();
		foreach ( CLV_Categories::visible() as $item ) {
			if ( isset( $used[ $item['id'] ] ) || array_intersect_key( $used, CLV_Categories::visible( array_intersect_key( CLV_Categories::tree(), array_flip( $item['children'] ) ) ) ) ) { $out['categories'][] = array( 'id' => $item['id'], 'name' => $item['name'], 'slug' => $item['slug'], 'parent' => $item['parent'] ); }
		}
		$range = $wpdb->get_row( "SELECT MIN(CAST(m.meta_value AS DECIMAL(10,2))) AS min, MAX(CAST(m.meta_value AS DECIMAL(10,2))) AS max FROM {$wpdb->postmeta} m WHERE m.meta_key = '_clv_price' AND m.meta_value <> '' AND m.post_id IN (SELECT p.ID $visibility)" );
		$out['price'] = $range && null !== $range->min ? array( 'min' => $range->min, 'max' => $range->max ) : null;
		return rest_ensure_response( $out );
	}

	public static function register_assets() {
		wp_register_style( 'clv-catalog', CLV_URL . 'assets/css/catalog.css', array(), CLV_VERSION );
		wp_register_script( 'clv-catalog', CLV_URL . 'assets/js/catalog.js', array(), CLV_VERSION, true );
		wp_register_script( 'clv-booking', CLV_URL . 'assets/js/booking.js', array(), CLV_VERSION, true );
		// Styles must be queued before wp_head on normal pages. Builder rendering is
		// also covered by shortcode() when content is not stored in post_content.
		$content = is_singular() ? (string) get_post_field( 'post_content', get_queried_object_id() ) : '';
		if ( has_shortcode( $content, 'catalogo_locacao' ) || has_shortcode( $content, 'agendamento_visita' ) ) {
			wp_enqueue_style( 'clv-catalog' );
		}
	}

	public static function enqueue() {
		self::register_assets_if_needed();
		wp_enqueue_style( 'clv-catalog' );
		wp_enqueue_script( 'clv-booking' );
		add_action( 'wp_footer', array( __CLASS__, 'sprite' ) );
	}

	public static function shortcode() {
		self::enqueue();
		wp_enqueue_script( 'clv-catalog' );
		$id = wp_unique_id( 'clv-' );
		ob_start();
		include CLV_PATH . 'templates/catalog.php';
		return ob_get_clean();
	}

	private static function register_assets_if_needed() {
		if ( ! wp_script_is( 'clv-catalog', 'registered' ) ) {
			wp_register_style( 'clv-catalog', CLV_URL . 'assets/css/catalog.css', array(), CLV_VERSION );
			wp_register_script( 'clv-catalog', CLV_URL . 'assets/js/catalog.js', array(), CLV_VERSION, true );
			wp_register_script( 'clv-booking', CLV_URL . 'assets/js/booking.js', array(), CLV_VERSION, true );
		}
	}
}
