<?php
defined( 'ABSPATH' ) || exit;

/** Custom administrative workspace. All mutations use authenticated WP REST. */
final class CLV_Workspace {
	private static $pages = array( 'clv', 'clv-stats', 'clv-products', 'clv-categories', 'clv-appointments', 'clv-rentals', 'clv-settings' );

	public static function boot() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 100, 3 );
		add_filter( 'admin_body_class', function ( $classes ) { return self::is_workspace() ? $classes . ' clva-workspace' : $classes; } );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function is_workspace() {
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return self::is_page( $page );
	}

	public static function is_page( $page ) {
		return in_array( $page, self::$pages, true );
	}

	public static function assets() {
		if ( ! self::is_workspace() ) { return; }
		wp_enqueue_style( 'clva-workspace', CLV_URL . 'assets/css/workspace.css', array(), CLV_VERSION );
		wp_enqueue_script( 'clva-workspace', CLV_URL . 'assets/js/workspace.js', array(), CLV_VERSION, true );
		if ( isset( $_GET['page'] ) && in_array( $_GET['page'], array( 'clv', 'clv-stats' ), true ) ) { wp_enqueue_script( 'clva-panel', CLV_URL . 'assets/js/panel.js', array(), CLV_VERSION, true ); }
		if ( isset( $_GET['page'] ) && 'clv-products' === $_GET['page'] && ( isset( $_GET['edit'] ) || isset( $_GET['new'] ) ) ) { wp_enqueue_media(); }
	}

	public static function url( $page, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	/** Lucide icons (see assets/images/lucide-LICENSE.txt). */
	public static function icon( $name ) {
		$paths = array(
			'home' => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
			'box' => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23"/>',
			'category' => '<path d="M13.172 2a2 2 0 0 1 1.414.586l6.71 6.71a2.4 2.4 0 0 1 0 3.408l-4.592 4.592a2.4 2.4 0 0 1-3.408 0l-6.71-6.71A2 2 0 0 1 6 9.172V3a1 1 0 0 1 1-1z"/><path d="M2 7v6.172a2 2 0 0 0 .586 1.414l6.71 6.71a2.4 2.4 0 0 0 3.191.193"/><circle cx="10.5" cy="6.5" r=".5" fill="currentColor"/>',
			'calendar' => '<path d="M8 2v3"/><path d="M16 2v3"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M8 13h.01"/><path d="M12 13h.01"/><path d="M16 13h.01"/><path d="M8 17h.01"/><path d="M12 17h.01"/><path d="M16 17h.01"/>',
			'settings' => '<path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915"/><circle cx="12" cy="12" r="3"/>',
			'arrow' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
			'ellipsis' => '<circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/>',
			'copy' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
			'grip' => '<circle cx="9" cy="12" r="1"/><circle cx="9" cy="5" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="19" r="1"/>',
			'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
			'chevron-up' => '<path d="m18 15-6-6-6 6"/>',
			'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
			'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
			'search' => '<path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/>',
			'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
			'check' => '<path d="M20 6 9 17l-5-5"/>',
			'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
			'chart-no-axes-combined' => '<path d="M12 16v5"/><path d="M16 14.639V21"/><path d="M20 10.656V21"/><path d="m22 3-8.646 8.646a.5.5 0 0 1-.708 0L9.354 8.354a.5.5 0 0 0-.707 0L2 15"/><path d="M4 18.463V21"/><path d="M8 14.656V21"/>',
			'inbox' => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11"/>',
			'message-circle' => '<path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"/>',
			'handshake' => '<path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3"/><path d="M3 4h8"/>',
			'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
			'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
			'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
			'trending-up' => '<path d="M16 7h6v6"/><path d="m22 7-8.5 8.5-5-5L2 17"/>',
			'trending-down' => '<path d="M16 17h6v-6"/><path d="m22 17-8.5-8.5-5 5L2 7"/>',
			'clipboard-list' => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
			'image' => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
			'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
			'map-pin' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
			'banknote' => '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
			'percent' => '<line x1="19" x2="5" y1="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
			'download' => '<path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/>',
			'menu' => '<path d="M4 5h16"/><path d="M4 12h16"/><path d="M4 19h16"/>',
			'panel-left-close' => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m16 15-3-3 3-3"/>',
			'panel-left-open' => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m14 9 3 3-3 3"/>',
			'log-out' => '<path d="m16 17 5-5-5-5"/><path d="M21 12H9"/><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>',
			'circle-check' => '<circle cx="12" cy="12" r="10"/><path d="m16 9-5.5 5.5L8 12"/>',
			'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
			'user-x' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="17" x2="22" y1="8" y2="13"/><line x1="22" x2="17" y1="8" y2="13"/>',
			'circle-x' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
			'palette' => '<path d="M12 22a1 1 0 0 1 0-20 10 9 0 0 1 10 9 5 5 0 0 1-5 5h-2.25a1.75 1.75 0 0 0-1.4 2.8l.3.4a1.75 1.75 0 0 1-1.4 2.8z"/><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/>',
			'mail' => '<path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/>',
			'calendar-clock' => '<path d="M16 2v3"/><path d="M17 15.5v1.7l1 .625"/><path d="M21 8.936V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.935"/><path d="M3 9h9.873"/><path d="M8 2v3"/><circle cx="17" cy="17" r="5"/>',
			'calendar-check' => '<path d="M8 2v3"/><path d="M16 2v3"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="m9 15 2 2 4-4"/>',
			'calendar-off' => '<path d="M16 2v3"/><path d="m2 2 20 20"/><path d="M21 9h-5.5"/><path d="M3 9h6"/><path d="M3.586 3.586A2 2 0 0 0 3 5v14a2 2 0 0 0 2 2h14a2 2 0 0 0 1.414-.586"/><path d="M8.656 3H19a2 2 0 0 1 2 2v10.344"/>',
		);
		return '<svg class="clva-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $paths[ $name ] ?? $paths['info'] ) . '</svg>';
	}

	/** Signing in opens this panel. Links to a specific screen keep their destination. */
	public static function login_redirect( $redirect_to, $requested, $user ) {
		$path = untrailingslashit( (string) wp_parse_url( (string) $requested, PHP_URL_PATH ) );
		$default = untrailingslashit( (string) wp_parse_url( admin_url(), PHP_URL_PATH ) );
		$generic = '' === (string) $requested || ( in_array( $path, array( $default, $default . '/index.php' ), true ) && ! wp_parse_url( $requested, PHP_URL_QUERY ) );
		return $user instanceof WP_User && $user->has_cap( CLV_Access::CAP ) && $generic ? self::url( 'clv' ) : $redirect_to;
	}

	/** Public page that shows the catalog, or the home page when there is none. */
	public static function catalog_url() {
		$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'meta_key' => '_wp_page_template', 'meta_value' => 'clv-catalog-canvas.php', 'posts_per_page' => 1, 'fields' => 'ids' ) );
		return $pages ? get_permalink( $pages[0] ) : '';
	}

	private static function start( $active, $title, $subtitle ) {
		if ( ! current_user_can( CLV_Access::CAP ) ) { wp_die( 'Acesso não autorizado.', '', array( 'response' => 403 ) ); }
		include CLV_PATH . 'templates/admin/shell-start.php';
	}

	private static function end() {
		include CLV_PATH . 'templates/admin/shell-end.php';
	}

	public static function dashboard() {
		self::start( 'clv', 'Início', '' );
		$data = CLV_Stats::home();
		include CLV_PATH . 'templates/admin/dashboard.php';
		self::end();
	}

	public static function stats() {
		$period = CLV_Stats::period( $_GET['periodo'] ?? '' );
		$view = isset( $_GET['ver'] ) && is_string( $_GET['ver'] ) && isset( CLV_Stats::views()[ $_GET['ver'] ] ) ? $_GET['ver'] : 'resumo';
		self::start( 'clv-stats', 'Estatísticas', '' );
		$report = CLV_Stats::report( $period );
		include CLV_PATH . 'templates/admin/stats.php';
		self::end();
	}

	public static function money( $value ) {
		return 'R$ ' . number_format( $value, 0 === (int) round( $value * 100 ) % 100 ? 0 : 2, ',', '.' );
	}

	public static function find( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'q' ), 'properties' => array( 'q' => array( 'type' => 'string', 'maxLength' => 100 ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$q = sanitize_text_field( $data['q'] );
		if ( mb_strlen( $q ) < 2 ) { return rest_ensure_response( array( 'visits' => array(), 'products' => array() ) ); }
		$visits = array_map( function ( $visit ) {
			return array( 'title' => $visit->customer_name, 'detail' => CLV_Appointments::when( $visit->starts_at ) . ' · ' . CLV_Appointments::badge( $visit )[0], 'url' => self::url( 'clv-appointments', array( 'view' => $visit->id ) ) );
		}, array_slice( CLV_Appointments::search( 'all', 'all', $q, 1 )['visits'], 0, 5 ) );
		$base = array( 'post_type' => CLV_Products::TYPE, 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 5, 'fields' => 'ids', 'no_found_rows' => true );
		$ids = array_slice( array_unique( array_merge( get_posts( $base + array( 's' => $q, 'suppress_filters' => false ) ), get_posts( $base + array( 'meta_query' => array( array( 'key' => '_clv_code', 'value' => $q, 'compare' => 'LIKE' ) ) ) ) ) ), 0, 5 );
		$products = array_map( function ( $id ) {
			return array( 'title' => get_post( $id )->post_title, 'detail' => get_post_meta( $id, '_clv_code', true ) ?: 'Sem código', 'image' => (string) get_the_post_thumbnail_url( $id, 'thumbnail' ), 'url' => self::url( 'clv-products', array( 'edit' => $id ) ) );
		}, $ids );
		return rest_ensure_response( compact( 'visits', 'products' ) );
	}

	public static function products() {
		$is_editor = isset( $_GET['edit'] ) || isset( $_GET['new'] );
		self::start( 'clv-products', $is_editor ? ( isset( $_GET['edit'] ) ? 'Editar peça' : 'Nova peça' ) : 'Peças', '' );
		if ( $is_editor ) {
			$id = isset( $_GET['edit'] ) && is_scalar( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
			$product = $id ? get_post( $id ) : null;
			if ( $id && ( ! $product || CLV_Products::TYPE !== $product->post_type || 'trash' === $product->post_status ) ) {
				echo '<div class="clva-alert">Peça não encontrada. Volte para a lista de peças.</div>';
			} else {
				$tree = CLV_Categories::tree();
				$source = $product;
				if ( ! $id && isset( $_GET['copiar'] ) && is_scalar( $_GET['copiar'] ) ) {
					$copy = get_post( absint( $_GET['copiar'] ) );
					if ( $copy && CLV_Products::TYPE === $copy->post_type && 'trash' !== $copy->post_status ) { $source = $copy; }
				}
				$selected = $source ? wp_get_object_terms( $source->ID, CLV_Products::CATEGORY, array( 'fields' => 'ids' ) ) : ( isset( $_GET['categorias'] ) && is_string( $_GET['categorias'] ) ? wp_parse_id_list( $_GET['categorias'] ) : array() );
				if ( is_wp_error( $selected ) ) { $selected = array(); }
				$asked = isset( $_GET['situacao'] ) && in_array( $_GET['situacao'], array( 'site', 'off', 'draft' ), true ) ? $_GET['situacao'] : 'draft';
				$situation = $id ? CLV_Products::situation( $product ) : $asked;
				$colors = CLV_Products::values( 'color' );
				$sizes = CLV_Products::values( 'size' );
				include CLV_PATH . 'templates/admin/product-form.php';
			}
		} else {
			$search = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
			$status = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'all';
			if ( ! in_array( $status, array( 'all', 'site', 'off', 'draft', 'trash' ), true ) ) { $status = 'all'; }
			$page = isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
			$issue = isset( $_GET['falta'] ) && 'foto' === $_GET['falta'] ? 'foto' : '';
			$tree = CLV_Categories::tree();
			$loose = 'sem' === ( $_GET['categoria'] ?? '' ) || 'categoria' === ( $_GET['falta'] ?? '' );
			$category = ! $loose && isset( $_GET['categoria'] ) && is_scalar( $_GET['categoria'] ) ? absint( $_GET['categoria'] ) : 0;
			if ( ! isset( $tree[ $category ] ) ) { $category = 0; }
			$filter = array( 'meta_query' => array() );
			$colors = CLV_Products::values( 'color' );
			$sizes = CLV_Products::values( 'size' );
			$chosen = function ( $key, $values ) {
				$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : '';
				return in_array( $value, $values, true ) ? $value : '';
			};
			$color = $chosen( 'cor', $colors );
			$size = $chosen( 'tamanho', $sizes );
			if ( $issue ) { $filter['meta_query'][] = array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ); }
			foreach ( array( 'color' => $color, 'size' => $size ) as $key => $value ) { if ( '' !== $value ) { $filter['meta_query'][] = array( 'key' => '_clv_' . $key, 'value' => $value ); } }
			if ( 'site' === $status ) { $filter['meta_query'][] = array( 'key' => '_clv_active', 'value' => '1' ); }
			if ( 'off' === $status ) { $filter['meta_query'][] = array( 'relation' => 'OR', array( 'key' => '_clv_active', 'value' => '1', 'compare' => '!=' ), array( 'key' => '_clv_active', 'compare' => 'NOT EXISTS' ) ); }
			if ( $loose ) { $filter['tax_query'] = array( array( 'taxonomy' => CLV_Products::CATEGORY, 'operator' => 'NOT EXISTS' ) ); }
			if ( $category ) { $filter['tax_query'] = array( array( 'taxonomy' => CLV_Products::CATEGORY, 'field' => 'term_id', 'terms' => CLV_Categories::branch( $category, $tree ), 'include_children' => false ) ); }
			$kept = array_filter( array( 'q' => $search, 'falta' => $issue, 'categoria' => $loose ? 'sem' : ( $category ?: '' ), 'cor' => $color, 'tamanho' => $size ), 'strlen' );
			$query = new WP_Query( array( 'post_type' => CLV_Products::TYPE, 'post_status' => array( 'all' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 'site' => 'publish', 'off' => 'publish', 'draft' => array( 'draft', 'private', 'pending', 'future' ), 'trash' => 'trash' )[ $status ], 'clv_panel' => true, 's' => $search, 'posts_per_page' => 40, 'paged' => $page, 'orderby' => 'modified', 'order' => 'DESC' ) + $filter );
			$availability = CLV_Rentals::availability( wp_list_pluck( $query->posts, 'ID' ) );
			include CLV_PATH . 'templates/admin/products.php';
		}
		self::end();
	}

	public static function categories() {
		self::start( 'clv-categories', 'Categorias', '' );
		$tree = CLV_Categories::tree();
		$summary = CLV_Categories::summary( $tree );
		$loose = ( new WP_Query( array( 'post_type' => CLV_Products::TYPE, 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 'posts_per_page' => 1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => CLV_Products::CATEGORY, 'operator' => 'NOT EXISTS' ) ) ) ) )->found_posts;
		include CLV_PATH . 'templates/admin/categories.php';
		self::end();
	}

	private static function visit_views( $current ) {
		echo '<nav class="clva-tabs" aria-label="Modo de ver">';
		foreach ( array( 'list' => array( 'Lista', array() ), 'week' => array( 'Semana', array( 'ver' => 'semana' ) ) ) as $key => $view ) { echo '<a ' . ( $key === $current ? 'aria-current="page" ' : '' ) . 'href="' . esc_url( self::url( 'clv-appointments', $view[1] ) ) . '">' . esc_html( $view[0] ) . '</a>'; }
		echo '</nav>';
	}

	private static function visit_photos( $products ) {
		echo '<span class="clva-stack">';
		foreach ( array_slice( $products ?: array( 0 ), 0, 3 ) as $product ) { echo '<span class="clva-product-photo">' . ( ( $product ? wp_get_attachment_image( (int) get_post_meta( $product, '_thumbnail_id', true ), 'thumbnail', false, array( 'alt' => '' ) ) : '' ) ?: self::icon( 'box' ) ) . '</span>'; }
		echo '</span>';
	}

	private static function visit_actions( $visit, $place ) {
		$top = 'topo' === $place;
		$class = $top ? 'clva-button' : ( 'lista' === $place ? 'clva-text-link' : 'clva-button clva-button-outline clva-button-s' );
		$url = self::url( 'clv-appointments', array( 'view' => $visit->id ) );
		$next = CLV_Booking::next_statuses( $visit );
		$link = function ( $label, $target, $class ) { return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $target ) . '">' . esc_html( $label ) . '</a>'; };
		$change = function ( $status, $label, $class ) use ( $visit ) { return '<button class="' . esc_attr( $class ) . '" type="button" data-visit-status="' . esc_attr( $status ) . '" data-id="' . (int) $visit->id . '"' . ( 'completed' === $visit->status && $visit->outcome ? ' data-has-result' : '' ) . '>' . esc_html( $label ) . '</button>'; };
		$result = function ( $label ) use ( $top, $class, $url, $link ) { return $top ? '<button class="' . esc_attr( $class ) . '" type="button" data-open-dialog="clva-result">' . esc_html( $label ) . '</button>' : $link( $label, add_query_arg( 'resultado', 1, $url ), $class ); };
		if ( in_array( 'missed', $next, true ) ) { echo $result( 'Compareceu' ); }
		elseif ( 'pending' === $visit->status ) { echo $change( 'confirmed', $top ? 'Confirmar visita' : 'Confirmar', $class ); }
		elseif ( 'completed' === $visit->status && ! $visit->outcome ) { echo $result( 'Registrar resultado' ); }
		elseif ( 'completed' === $visit->status && 'deciding' === $visit->outcome ) { echo $result( $top ? 'Atualizar resultado' : 'Atualizar' ); }
		elseif ( 'confirmed' === $visit->status && CLV_Deals::can_register( $visit ) ) { echo $result( 'Compareceu' ); }
		elseif ( ! $top ) { echo $link( 'Abrir', $url, $class ); }
		$message = CLV_Appointments::message( $visit );
		$menu = array();
		if ( in_array( 'missed', $next, true ) ) { $menu[] = $change( 'missed', 'Não veio', '' ); }
		$menu[] = '<a href="' . esc_url( $message[1] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $message[0] ) . '</a>';
		if ( ! $top ) { $menu[] = $link( 'Abrir visita', $url, '' ); }
		$menu[] = $link( 'Editar dados', add_query_arg( 'editar', 1, $url ), '' );
		if ( in_array( $visit->status, array( 'pending', 'confirmed', 'missed' ), true ) ) { $menu[] = $top ? '<button type="button" data-open-dialog="clva-reschedule">Remarcar</button>' : $link( 'Remarcar', add_query_arg( 'remarcar', 1, $url ), '' ); }
		if ( in_array( $visit->status, array( 'completed', 'missed' ), true ) ) { $menu[] = $change( 'confirmed', 'Voltar para confirmada', '' ); }
		if ( 'cancelled' === $visit->status ) { $menu[] = $change( 'pending', 'Reabrir visita', '' ); }
		if ( in_array( 'cancelled', $next, true ) ) { $menu[] = $change( 'cancelled', 'Cancelar visita', 'is-danger' ); }
		$id = 'clva-visit-menu-' . $place . '-' . (int) $visit->id;
		echo '<button class="clva-more-button" type="button" popovertarget="' . esc_attr( $id ) . '" aria-label="' . esc_attr( 'Mais ações: ' . $visit->customer_name ) . '" title="Mais ações">' . self::icon( 'ellipsis' ) . '</button><div class="clva-menu" id="' . esc_attr( $id ) . '" popover>' . implode( '', $menu ) . '</div>';
	}

	public static function appointments() {
		$id = isset( $_GET['view'] ) && is_scalar( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
		$visit = $id ? CLV_Appointments::find( $id ) : null;
		$new = ! $id && isset( $_GET['new'] );
		$editing = $visit && isset( $_GET['editar'] );
		self::start( 'clv-appointments', $new ? 'Nova visita' : ( $visit ? $visit->customer_name : 'Agendamentos' ), $visit ? CLV_Appointments::soon( $visit->starts_at ) : '' );
		if ( $new || $editing ) {
			$products = get_posts( array( 'post_type' => CLV_Products::TYPE, 'post_status' => 'publish', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) );
			if ( $editing ) {
				$missing = array_diff( array_map( 'intval', wp_list_pluck( $visit->products, 'product_id' ) ), wp_list_pluck( $products, 'ID' ) );
				foreach ( $missing as $product ) { $products[] = get_post( $product ) ?: new WP_Post( (object) array( 'ID' => $product, 'post_title' => array_column( $visit->products, 'product_name', 'product_id' )[ $product ] ) ); }
			}
			include CLV_PATH . 'templates/admin/visit-form.php';
		} elseif ( $id ) {
			$deals = CLV_Deals::of( $id );
			if ( $visit ) { include CLV_PATH . 'templates/admin/appointment.php'; } else { echo '<div class="clva-alert">Agendamento não encontrado. Volte para a lista de agendamentos.</div>'; }
		} elseif ( isset( $_GET['ver'] ) && 'semana' === $_GET['ver'] ) {
			$day = isset( $_GET['dia'] ) && CLV_Rentals::is_date( $_GET['dia'] ) ? $_GET['dia'] : current_time( 'Y-m-d' );
			$monday = ( new DateTimeImmutable( $day, wp_timezone() ) )->modify( 'monday this week' );
			$week = CLV_Booking::week( $monday );
			include CLV_PATH . 'templates/admin/appointments-week.php';
		} else {
			$choice = function ( $key, $allowed, $default ) {
				$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_key( $_GET[ $key ] ) : $default;
				return in_array( $value, $allowed, true ) ? $value : $default;
			};
			$status = $choice( 'status', array_merge( array( 'all', 'overdue', 'deciding' ), array_keys( CLV_Appointments::statuses() ) ), 'all' );
			$period = $choice( 'period', array_keys( CLV_Appointments::periods() ), 'upcoming' );
			$search = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
			$page = isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
			$figure = null;
			if ( isset( $_GET['numeros'] ) ) {
				$figure_args = array( 'numeros' => sanitize_key( is_string( $_GET['numeros'] ) ? $_GET['numeros'] : '' ), 'periodo' => CLV_Stats::period( $_GET['periodo'] ?? '' ), 'origem' => '-' === ( $_GET['origem'] ?? '' ) ? '-' : CLV_Tracking::source( $_GET['origem'] ?? '' ), 'campanha' => CLV_Tracking::campaign( wp_unslash( $_GET['campanha'] ?? '' ) ) );
				$figure = CLV_Stats::group( $figure_args['numeros'], $figure_args['periodo'], $figure_args['origem'], $figure_args['campanha'] );
			}
			$result = $figure ? CLV_Appointments::search( 'all', 'all', '', $page, $figure['where'] ) : CLV_Appointments::search( $status, $period, $search, $page );
			$desk = $figure ? array() : CLV_Appointments::desk();
			include CLV_PATH . 'templates/admin/appointments.php';
		}
		self::end();
	}

	public static function rentals() {
		$id = isset( $_GET['view'] ) && is_scalar( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
		$new = ! $id && isset( $_GET['new'] );
		self::start( 'clv-rentals', $new ? 'Nova reserva' : ( $id ? 'Reserva' : 'Reservas' ), '' );
		if ( $new || $id ) {
			$rental = $id ? CLV_Rentals::find( $id ) : null;
			if ( $id && ! $rental ) {
				echo '<div class="clva-alert">Reserva não encontrada. Volte para a lista de reservas.</div>';
			} else {
				$with = ! $id && isset( $_GET['junto'] ) && is_scalar( $_GET['junto'] ) ? CLV_Rentals::find( absint( $_GET['junto'] ) ) : null;
				$rows = $id ? CLV_Rentals::group( $rental ) : array();
				$visit_id = $id ? (int) $rental->appointment_id : ( isset( $_GET['visita'] ) && is_scalar( $_GET['visita'] ) ? absint( $_GET['visita'] ) : 0 );
				$visit = $visit_id ? CLV_Appointments::find( $visit_id ) : null;
				$products = $id ? array() : get_posts( array( 'post_type' => CLV_Products::TYPE, 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) );
				include CLV_PATH . 'templates/admin/rental-form.php';
			}
		} elseif ( isset( $_GET['ver'] ) && 'calendario' === $_GET['ver'] ) {
			self::occupancy();
		} else {
			$tab = isset( $_GET['status'] ) && is_string( $_GET['status'] ) && isset( CLV_Rentals::tabs()[ $_GET['status'] ] ) ? $_GET['status'] : 'active';
			$search = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
			$page = isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
			$result = CLV_Rentals::search( $tab, $search, $page );
			$today = CLV_Rentals::today();
			$next = $today['late'] || $today['pickups'] || $today['returns'] ? null : CLV_Rentals::upcoming();
			include CLV_PATH . 'templates/admin/rentals.php';
		}
		self::end();
	}

	private static function rental_views( $current ) {
		echo '<nav class="clva-tabs" aria-label="Modo de ver">';
		foreach ( array( 'list' => array( 'Lista', array() ), 'calendar' => array( 'Calendário', array( 'ver' => 'calendario' ) ) ) as $key => $view ) { echo '<a ' . ( $key === $current ? 'aria-current="page" ' : '' ) . 'href="' . esc_url( self::url( 'clv-rentals', $view[1] ) ) . '">' . esc_html( $view[0] ) . '</a>'; }
		echo '</nav>';
	}

	private static function rental_actions( $rows, $place ) {
		$rental = $rows[0];
		$status = $rental->status;
		$ids = implode( ',', wp_list_pluck( $rows, 'id' ) );
		$top = 'topo' === $place;
		$class = $top ? 'clva-button' : ( 'hoje' === $place ? 'clva-button clva-button-outline clva-button-s' : 'clva-text-button' );
		$change = function ( $to, $label, $class, $icon = '' ) use ( $ids ) { return '<button class="' . esc_attr( $class ) . '" type="button" data-rental-status="' . esc_attr( $to ) . '" data-ids="' . esc_attr( $ids ) . '">' . $icon . esc_html( $label ) . '</button>'; };
		$today = current_time( 'Y-m-d' );
		$back = wp_json_encode( array( 'items' => array_map( function ( $row ) { return array( 'id' => (int) $row->id, 'name' => $row->product_name, 'state' => $row->return_state ?: 'ok' ); }, $rows ), 'prep' => (int) $rental->prep_days, 'date' => $rental->returned_on ?: $today, 'free' => $rental->returned_on ? CLV_Rentals::shift( $rental->ends_on, 1 ) : '', 'notes' => (string) $rental->return_notes ) );
		$give = function ( $label, $class ) use ( $back ) { return '<button class="' . esc_attr( $class ) . '" type="button" data-return="' . esc_attr( $back ) . '">' . esc_html( $label ) . '</button>'; };
		if ( 'reserved' === $status ) { echo $change( 'out', $top ? 'Cliente retirou' : 'Retirou', $class ); }
		elseif ( 'out' === $status ) { echo $give( $top ? 'Registrar devolução' : 'Devolveu', $class ); }
		$menu = array();
		$reminder = CLV_Rentals::reminder( $rows );
		if ( $reminder && 'peca' !== $place ) { $menu[] = '<a href="' . esc_url( $reminder[1] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $reminder[0] ) . '</a>'; }
		if ( ! $top && 'peca' !== $place ) { $menu[] = '<a href="' . esc_url( self::url( 'clv-rentals', array( 'view' => $rental->id ) ) ) . '">Abrir reserva</a>'; }
		if ( 'out' === $status ) { $menu[] = $change( 'reserved', 'Ainda não retirou', '' ); }
		if ( 'returned' === $status ) { $menu[] = $give( 'Editar devolução', '' ); $menu[] = $change( 'out', 'Ainda está com ela', '' ); }
		if ( 'cancelled' === $status ) { $menu[] = $change( 'reserved', 'Reativar reserva', '' ); }
		if ( 'reserved' === $status ) { $menu[] = $change( 'cancelled', 'peca' === $place ? 'Cancelar esta peça' : 'Cancelar reserva', 'is-danger' ); }
		if ( ! $menu ) { return; }
		$id = 'clva-menu-' . $place . '-' . (int) $rental->id;
		echo '<button class="clva-more-button" type="button" popovertarget="' . esc_attr( $id ) . '" aria-label="' . esc_attr( 'Mais ações: ' . $rental->customer_name ) . '" title="Mais ações">' . self::icon( 'ellipsis' ) . '</button><div class="clva-menu" id="' . esc_attr( $id ) . '" popover>' . implode( '', $menu ) . '</div>';
	}

	private static function occupancy() {
		$month = isset( $_GET['mes'] ) && is_string( $_GET['mes'] ) && preg_match( '/^20\d\d-(?:0[1-9]|1[0-2])$/D', $_GET['mes'] ) ? $_GET['mes'] : current_time( 'Y-m' );
		$search = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$page = isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$tree = CLV_Categories::tree();
		$category = isset( $_GET['categoria'] ) && is_scalar( $_GET['categoria'] ) ? absint( $_GET['categoria'] ) : 0;
		if ( ! isset( $tree[ $category ] ) ) { $category = 0; }
		$args = array( 'post_type' => CLV_Products::TYPE, 'post_status' => array( 'publish', 'draft' ), 'clv_panel' => true, 's' => $search, 'posts_per_page' => 30, 'paged' => $page, 'orderby' => 'title', 'order' => 'ASC' );
		if ( $category ) { $args['tax_query'] = array( array( 'taxonomy' => CLV_Products::CATEGORY, 'field' => 'term_id', 'terms' => CLV_Categories::branch( $category, $tree ), 'include_children' => false ) ); }
		$query = new WP_Query( $args );
		$first = $month . '-01';
		$last = gmdate( 'Y-m-t', strtotime( $first . ' UTC' ) );
		$bars = CLV_Rentals::between( $first, $last, wp_list_pluck( $query->posts, 'ID' ) );
		include CLV_PATH . 'templates/admin/rentals-calendar.php';
	}

	public static function save_rental( $request ) {
		$text = function ( $max ) { return array( 'type' => 'string', 'maxLength' => $max ); };
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'id', 'visit', 'products', 'name', 'phone', 'event_date', 'starts_on', 'return_on', 'prep_days', 'notes' ), 'properties' => array(
			'id' => array( 'type' => 'integer', 'minimum' => 0 ), 'visit' => array( 'type' => 'integer', 'minimum' => 0 ), 'with' => array( 'type' => 'integer', 'minimum' => 0 ), 'name' => $text( 190 ), 'phone' => $text( 40 ), 'event_date' => $text( 10 ), 'starts_on' => $text( 10 ), 'return_on' => $text( 10 ), 'prep_days' => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 60 ), 'notes' => $text( 500 ),
			'products' => array( 'type' => 'array', 'maxItems' => 30, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) ),
		) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$result = $data['id'] ? CLV_Rentals::update( $data['id'], $data ) : CLV_Rentals::create( $data );
		if ( is_wp_error( $result ) ) { return $result; }
		$target = $data['visit'] ? self::url( 'clv-appointments', array( 'view' => $data['visit'] ) ) : self::url( 'clv-rentals', array( 'view' => $data['id'] ?: $result[0] ) );
		return rest_ensure_response( array( 'message' => $data['id'] ? 'Reserva atualizada.' : ( 1 === count( $result ) ? 'Peça reservada.' : 'Peças reservadas.' ), 'redirect' => $data['id'] ? self::url( 'clv-rentals', array( 'view' => $data['id'] ) ) : $target ) );
	}

	public static function rental_status( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'status' ), 'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'ids' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => 30, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) ), 'status' => array( 'type' => 'string', 'enum' => array_keys( CLV_Rentals::statuses() ) ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$ids = $data['ids'] ?? ( isset( $data['id'] ) ? array( $data['id'] ) : array() );
		if ( ! $ids ) { return new WP_Error( 'clva_input', 'Escolha a reserva.', array( 'status' => 400 ) ); }
		$result = CLV_Rentals::set_status( $ids, $data['status'] );
		if ( is_wp_error( $result ) ) { return $result; }
		$many = count( $ids ) > 1;
		return rest_ensure_response( array( 'message' => array( 'out' => $many ? 'Registrado: as peças estão com a cliente.' : 'Registrado: a peça está com a cliente.', 'returned' => $many ? 'Peças devolvidas.' : 'Peça devolvida.', 'reserved' => $many ? 'As peças voltaram para reservadas.' : 'A peça voltou para reservada.', 'cancelled' => 'Reserva cancelada. O período está livre.' )[ $data['status'] ] ) );
	}

	public static function rental_return( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'items', 'date', 'free_on', 'notes' ), 'properties' => array( 'items' => array( 'type' => 'array', 'maxItems' => 30, 'items' => array( 'type' => 'object', 'required' => array( 'id', 'state' ), 'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'state' => array( 'type' => 'string', 'enum' => array_keys( CLV_Rentals::states() ) ) ) ) ), 'date' => array( 'type' => 'string', 'maxLength' => 10 ), 'free_on' => array( 'type' => 'string', 'maxLength' => 10 ), 'notes' => array( 'type' => 'string', 'maxLength' => 500 ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$states = array_column( $data['items'], 'state', 'id' );
		$result = CLV_Rentals::give_back( $states, $data['date'], $data['free_on'], $data['notes'] );
		if ( is_wp_error( $result ) ) { return $result; }
		$next = CLV_Rentals::waiting( array_keys( $states ) );
		return rest_ensure_response( array( 'message' => 'Devolução registrada.' . ( $next ? ' Atenção: “' . $next->product_name . '” está reservada para ' . $next->customer_name . ' a partir de ' . CLV_Rentals::day( $next->starts_on ) . '.' : '' ) ) );
	}

	public static function availability( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'from', 'until' ), 'properties' => array( 'from' => array( 'type' => 'string', 'maxLength' => 10 ), 'until' => array( 'type' => 'string', 'maxLength' => 10 ), 'except' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		if ( ! CLV_Rentals::is_date( $data['from'] ) || ! CLV_Rentals::is_date( $data['until'] ) || $data['from'] > $data['until'] ) { return new WP_Error( 'clva_dates', 'Confira as datas.', array( 'status' => 400 ) ); }
		$own = empty( $data['except'] ) ? null : CLV_Rentals::find( $data['except'] );
		return rest_ensure_response( array( 'busy' => (object) array_map( array( 'CLV_Rentals', 'describe' ), CLV_Rentals::busy( $data['from'], $data['until'], $own ? wp_list_pluck( CLV_Rentals::group( $own ), 'id' ) : 0 ) ) ) );
	}

	public static function settings() {
		self::start( 'clv-settings', 'Configurações', '' );
		$s = CLV_Settings::get();
		include CLV_PATH . 'templates/admin/settings.php';
		self::end();
	}

	public static function routes() {
		foreach ( array( 'product' => 'save_product', 'product-state' => 'product_state', 'product-bulk' => 'product_bulk', 'code-check' => 'code_check', 'category' => 'save_category', 'category-order' => 'order_categories', 'category-delete' => 'delete_category', 'product-categories' => 'assign_categories', 'settings' => 'save_settings', 'appointment-status' => 'appointment_status', 'visit' => 'save_visit', 'reschedule' => 'reschedule', 'result' => 'save_result', 'day' => 'day', 'find' => 'find', 'rental' => 'save_rental', 'rental-status' => 'rental_status', 'rental-return' => 'rental_return', 'availability' => 'availability' ) as $route => $callback ) {
			register_rest_route( CLV_Catalog::API, '/admin/' . $route, array( 'methods' => WP_REST_Server::CREATABLE, 'permission_callback' => function () { return current_user_can( CLV_Access::CAP ); }, 'callback' => array( __CLASS__, $callback ) ) );
		}
	}

	private static function input( $request, $schema ) {
		$data = $request->get_json_params();
		if ( ! is_array( $data ) ) { return new WP_Error( 'clva_input', 'Dados inválidos.', array( 'status' => 400 ) ); }
		$valid = rest_validate_value_from_schema( $data, $schema );
		if ( is_wp_error( $valid ) ) { return new WP_Error( 'clva_input', 'Revise os campos informados. ' . $valid->get_error_message(), array( 'status' => 400 ) ); }
		return rest_sanitize_value_from_schema( $data, $schema );
	}

	/** Validate all fields before changing posts, metadata or taxonomy links. */
	public static function save_product( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'id', 'title', 'description', 'status', 'active', 'code', 'price', 'cover', 'gallery', 'categories' ), 'properties' => array(
			'id' => array( 'type' => 'integer', 'minimum' => 0 ), 'title' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 190 ),
			'description' => array( 'type' => 'string', 'maxLength' => 20000 ), 'status' => array( 'type' => 'string', 'enum' => array( 'publish', 'draft' ) ), 'active' => array( 'type' => 'boolean' ),
			'code' => array( 'type' => 'string', 'maxLength' => 100 ), 'size' => array( 'type' => 'string', 'maxLength' => 100 ), 'color' => array( 'type' => 'string', 'maxLength' => 100 ),
			'colors' => array( 'type' => 'array', 'maxItems' => 10, 'items' => array( 'type' => 'string', 'maxLength' => 100 ) ), 'sizes' => array( 'type' => 'array', 'maxItems' => 20, 'items' => array( 'type' => 'string', 'maxLength' => 100 ) ), 'tones' => array( 'type' => 'object' ),
			'price' => array( 'type' => 'string', 'pattern' => '^(?:|\d{1,8}(?:[.,]\d{1,2})?)$' ), 'cover' => array( 'type' => 'integer', 'minimum' => 0 ),
			'gallery' => array( 'type' => 'array', 'maxItems' => 50, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) ), 'categories' => array( 'type' => 'array', 'maxItems' => 50, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) ),
		) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$title = sanitize_text_field( $data['title'] );
		if ( '' === $title ) { return new WP_Error( 'clva_title', 'Informe o nome da peça.', array( 'status' => 400 ) ); }
		$id = $data['id'];
		$post = $id ? get_post( $id ) : null;
		if ( $id && ( ! $post || CLV_Products::TYPE !== $post->post_type || ! current_user_can( 'edit_post', $id ) || ! in_array( $post->post_status, array( 'publish', 'draft', 'auto-draft' ), true ) ) ) { return new WP_Error( 'clva_product', 'Esta peça não pode ser editada por aqui.', array( 'status' => 404 ) ); }
		foreach ( array_unique( array_merge( $data['gallery'], $data['cover'] ? array( $data['cover'] ) : array() ) ) as $image ) {
			if ( ! wp_attachment_is_image( $image ) ) { return new WP_Error( 'clva_image', 'Selecione imagens válidas na biblioteca.', array( 'status' => 400 ) ); }
		}
		foreach ( $data['categories'] as $term ) {
			if ( ! term_exists( $term, CLV_Products::CATEGORY ) ) { return new WP_Error( 'clva_category', 'Uma das categorias não existe mais. Atualize a página.', array( 'status' => 400 ) ); }
		}
		$id = wp_insert_post( wp_slash( array( 'ID' => $id, 'post_type' => CLV_Products::TYPE, 'post_title' => $title, 'post_content' => wp_kses_post( $data['description'] ), 'post_status' => $data['status'] ) ), true );
		if ( is_wp_error( $id ) ) { return $id; }
		update_post_meta( $id, '_clv_code', wp_slash( sanitize_text_field( $data['code'] ) ) );
		$colors = CLV_Products::split( $data['colors'] ?? ( $data['color'] ?? '' ), 'color' );
		CLV_Products::store_list( $id, 'color', $colors );
		CLV_Products::store_list( $id, 'size', CLV_Products::split( $data['sizes'] ?? ( $data['size'] ?? '' ), 'size' ) );
		if ( ! empty( $data['tones'] ) ) { CLV_Products::save_tones( $data['tones'], $colors ); }
		if ( '' === $data['price'] ) { delete_post_meta( $id, '_clv_price' ); } else { update_post_meta( $id, '_clv_price', number_format( (float) str_replace( ',', '.', $data['price'] ), 2, '.', '' ) ); }
		update_post_meta( $id, '_clv_active', $data['active'] ? '1' : '0' );
		update_post_meta( $id, '_clv_gallery', array_values( array_unique( $data['gallery'] ) ) );
		if ( $data['cover'] ) { update_post_meta( $id, '_thumbnail_id', $data['cover'] ); } else { delete_post_meta( $id, '_thumbnail_id' ); }
		$result = wp_set_object_terms( $id, array_map( 'intval', $data['categories'] ), CLV_Products::CATEGORY );
		if ( is_wp_error( $result ) ) { return $result; }
		return rest_ensure_response( array( 'id' => $id, 'message' => 'Peça salva com sucesso.', 'edit_url' => self::url( 'clv-products', array( 'edit' => $id ) ) ) );
	}

	public static function product_state( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'id', 'operation' ), 'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'operation' => array( 'type' => 'string', 'enum' => array( 'trash', 'restore', 'activate', 'deactivate' ) ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$post = self::changeable( $data['id'], $data['operation'] );
		$result = is_wp_error( $post ) ? $post : self::change( $post, $data['operation'] );
		if ( is_wp_error( $result ) ) { return $result; }
		return rest_ensure_response( array( 'message' => array( 'trash' => 'Peça movida para a lixeira.', 'restore' => 'Peça restaurada como rascunho.', 'activate' => 'A peça está no site.', 'deactivate' => 'A peça saiu do site.' )[ $data['operation'] ] ) );
	}

	public static function product_bulk( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'ids', 'operation' ), 'properties' => array( 'ids' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => 100, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) ), 'operation' => array( 'type' => 'string', 'enum' => array( 'trash', 'activate', 'deactivate' ) ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$posts = array();
		foreach ( array_unique( $data['ids'] ) as $id ) {
			$post = self::changeable( $id, $data['operation'] );
			if ( is_wp_error( $post ) ) { return $post; }
			$posts[] = $post;
		}
		foreach ( $posts as $post ) {
			$result = self::change( $post, $data['operation'] );
			if ( is_wp_error( $result ) ) { return $result; }
		}
		$count = count( $posts );
		$message = array( 'trash' => array( '1 peça foi para a lixeira.', '%d peças foram para a lixeira.' ), 'activate' => array( '1 peça está no site.', '%d peças estão no site.' ), 'deactivate' => array( '1 peça saiu do site.', '%d peças saíram do site.' ) )[ $data['operation'] ];
		return rest_ensure_response( array( 'message' => sprintf( $message[ 1 === $count ? 0 : 1 ], $count ) ) );
	}

	private static function changeable( $id, $operation ) {
		$post = get_post( $id );
		if ( ! $post || CLV_Products::TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) { return new WP_Error( 'clva_product', 'Peça não encontrada. Atualize a lista.', array( 'status' => 404 ) ); }
		if ( ( 'restore' === $operation ) !== ( 'trash' === $post->post_status ) ) { return new WP_Error( 'clva_state', 'A situação da peça mudou. Atualize a lista.', array( 'status' => 409 ) ); }
		if ( 'trash' === $operation && ( ! defined( 'EMPTY_TRASH_DAYS' ) || EMPTY_TRASH_DAYS < 1 ) ) { return new WP_Error( 'clva_trash', 'A lixeira está desativada no WordPress. Nenhuma peça foi excluída.', array( 'status' => 409 ) ); }
		return $post;
	}

	private static function change( $post, $operation ) {
		if ( 'trash' === $operation ) { return current_user_can( 'delete_post', $post->ID ) && wp_trash_post( $post->ID ) ? true : new WP_Error( 'clva_trash', 'Não foi possível mover a peça para a lixeira.', array( 'status' => 500 ) ); }
		if ( 'restore' === $operation ) { return wp_untrash_post( $post->ID ) ? true : new WP_Error( 'clva_restore', 'Não foi possível restaurar a peça.', array( 'status' => 500 ) ); }
		if ( 'activate' === $operation && 'publish' !== $post->post_status ) {
			$result = wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'publish' ), true );
			if ( is_wp_error( $result ) ) { return new WP_Error( 'clva_state', 'Não foi possível colocar a peça no site.', array( 'status' => 500 ) ); }
		}
		update_post_meta( $post->ID, '_clv_active', 'activate' === $operation ? '1' : '0' );
		return true;
	}

	public static function code_check( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'code', 'id' ), 'properties' => array( 'code' => array( 'type' => 'string', 'maxLength' => 100 ), 'id' => array( 'type' => 'integer', 'minimum' => 0 ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$post = CLV_Products::with_code( sanitize_text_field( $data['code'] ), $data['id'] );
		return rest_ensure_response( array( 'title' => $post ? $post->post_title : '' ) );
	}

	public static function day( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'date' ), 'properties' => array( 'date' => array( 'type' => 'string', 'maxLength' => 10 ), 'except' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		return rest_ensure_response( CLV_Booking::staff_day( $data['date'], $data['except'] ?? 0 ) );
	}

	public static function save_visit( $request ) {
		$text = function ( $max ) { return array( 'type' => 'string', 'maxLength' => $max ); };
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'name', 'phone', 'email', 'source', 'event_type', 'event_date', 'event_place', 'notes', 'date', 'time', 'products', 'force' ), 'properties' => array(
			'id' => array( 'type' => 'integer', 'minimum' => 0 ), 'name' => $text( 190 ), 'phone' => $text( 40 ), 'email' => $text( 190 ), 'source' => $text( 40 ), 'event_type' => $text( 40 ), 'event_date' => $text( 10 ), 'event_place' => $text( 190 ), 'notes' => $text( 1000 ), 'date' => $text( 10 ), 'time' => $text( 5 ), 'force' => array( 'type' => 'boolean' ),
			'products' => array( 'type' => 'array', 'maxItems' => 50, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) ),
		) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$editing = ! empty( $data['id'] );
		$id = $editing ? CLV_Booking::edit( $data['id'], $data ) : CLV_Booking::schedule( $data );
		if ( is_wp_error( $id ) ) { return $id; }
		return rest_ensure_response( array( 'message' => $editing ? 'Dados da visita atualizados.' : 'Visita agendada e confirmada.', 'redirect' => self::url( 'clv-appointments', array( 'view' => $id ) ) ) );
	}

	public static function reschedule( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'id', 'date', 'time', 'force' ), 'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'date' => array( 'type' => 'string', 'maxLength' => 10 ), 'time' => array( 'type' => 'string', 'maxLength' => 5 ), 'force' => array( 'type' => 'boolean' ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$result = CLV_Booking::reschedule( $data['id'], $data['date'], $data['time'], $data['force'] );
		if ( is_wp_error( $result ) ) { return $result; }
		return rest_ensure_response( array( 'message' => 'Visita remarcada e confirmada.', 'redirect' => self::url( 'clv-appointments', array( 'view' => $data['id'] ) ) ) );
	}

	public static function save_result( $request ) {
		$text = function ( $max ) { return array( 'type' => 'string', 'maxLength' => $max ); };
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'id', 'outcome', 'reason', 'notes', 'event_date', 'items' ), 'properties' => array(
			'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'outcome' => $text( 20 ), 'reason' => $text( 40 ), 'notes' => $text( 500 ), 'event_date' => $text( 10 ),
			'items' => array( 'type' => 'array', 'maxItems' => 30, 'items' => array( 'type' => 'object', 'required' => array( 'product', 'name', 'kind', 'amount' ), 'properties' => array( 'product' => array( 'type' => 'integer', 'minimum' => 0 ), 'name' => $text( 190 ), 'kind' => $text( 20 ), 'amount' => $text( 20 ) ) ) ),
		) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$result = CLV_Deals::save( $data );
		if ( is_wp_error( $result ) ) { return $result; }
		return rest_ensure_response( array( 'message' => 'Resultado da visita salvo.', 'redirect' => self::url( 'clv-appointments', array( 'view' => $data['id'] ) ) ) );
	}

	public static function appointment_status( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'id', 'status' ), 'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'status' => array( 'type' => 'string', 'enum' => array_keys( CLV_Appointments::statuses() ) ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$result = CLV_Booking::set_status( $data['id'], $data['status'] );
		if ( is_wp_error( $result ) ) { return $result; }
		return rest_ensure_response( array( 'message' => array( 'confirmed' => 'Visita confirmada.', 'completed' => 'Visita concluída.', 'missed' => 'Registrado: a cliente não compareceu.', 'cancelled' => 'Visita cancelada. O horário voltou a ficar livre.', 'pending' => 'Visita reaberta como pendente.' )[ $data['status'] ] ) );
	}

	public static function save_category( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'id', 'name' ), 'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 0 ), 'name' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 100 ), 'parent' => array( 'type' => 'integer', 'minimum' => 0 ), 'visible' => array( 'type' => 'boolean' ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$id = CLV_Categories::save( $data );
		return is_wp_error( $id ) ? $id : rest_ensure_response( array( 'id' => $id, 'message' => 'Categoria salva com sucesso.', 'redirect' => self::url( 'clv-categories' ) ) );
	}

	public static function order_categories( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'parent', 'ids' ), 'properties' => array( 'parent' => array( 'type' => 'integer', 'minimum' => 0 ), 'ids' => array( 'type' => 'array', 'maxItems' => 500, 'uniqueItems' => true, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$result = CLV_Categories::reorder( $data['parent'], $data['ids'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( array( 'message' => 'Ordem salva.' ) );
	}

	public static function delete_category( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'id', 'to' ), 'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'to' => array( 'type' => 'integer', 'minimum' => 0 ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$result = CLV_Categories::remove( $data['id'], $data['to'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( array( 'message' => 'Categoria excluída. As peças continuam no sistema.', 'redirect' => self::url( 'clv-categories' ) ) );
	}

	public static function assign_categories( $request ) {
		$data = self::input( $request, array( 'type' => 'object', 'required' => array( 'ids', 'operation', 'category' ), 'properties' => array( 'ids' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => 100, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) ), 'operation' => array( 'type' => 'string', 'enum' => array( 'add', 'move', 'remove' ) ), 'category' => array( 'type' => 'integer', 'minimum' => 1 ), 'from' => array( 'type' => 'integer', 'minimum' => 0 ) ) ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$count = CLV_Categories::assign( $data );
		return is_wp_error( $count ) ? $count : rest_ensure_response( array( 'message' => 1 === $count ? '1 peça atualizada.' : $count . ' peças atualizadas.' ) );
	}

	public static function save_settings( $request ) {
		require_once ABSPATH . 'wp-admin/includes/template.php';
		$data = $request->get_json_params();
		global $wp_settings_errors;
		// Removed controls retain their existing values; an omitted field is not zero.
		if ( is_array( $data ) ) {
			$current = CLV_Settings::get();
			foreach ( array( 'duration', 'interval', 'capacity' ) as $key ) {
				if ( ! array_key_exists( $key, $data ) ) { $data[ $key ] = $current[ $key ]; }
			}
		}
		$previous = $wp_settings_errors ?? array();
		$wp_settings_errors = array();
		$clean = CLV_Settings::sanitize( $data );
		$errors = get_settings_errors( 'clv_settings' );
		$wp_settings_errors = $previous;
		if ( $errors ) { return new WP_Error( 'clva_settings', $errors[0]['message'], array( 'status' => 400 ) ); }
		update_option( 'clv_settings', $clean, false );
		return rest_ensure_response( array( 'message' => 'Configurações salvas com sucesso.' ) );
	}
}
