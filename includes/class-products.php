<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Products {
	const TYPE = 'clv_product';
	const CATEGORY = 'clv_category';

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . self::TYPE, array( __CLASS__, 'save' ) );
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	public static function register() {
		register_post_type( self::TYPE, array(
			'labels' => array( 'name' => 'Produtos', 'singular_name' => 'Produto', 'add_new_item' => 'Adicionar produto', 'edit_item' => 'Editar produto', 'not_found' => 'Nenhum produto encontrado.', 'all_items' => 'Produtos' ),
			'public' => false,
			'show_ui' => true,
			'show_in_menu' => false,
			'show_in_rest' => false,
			'rewrite' => false,
			'supports' => array( 'title', 'editor' ),
			'capabilities' => array( 'edit_posts' => CLV_Access::CAP, 'edit_others_posts' => CLV_Access::CAP, 'publish_posts' => CLV_Access::CAP, 'read_private_posts' => CLV_Access::CAP, 'delete_posts' => CLV_Access::CAP, 'delete_private_posts' => CLV_Access::CAP, 'delete_published_posts' => CLV_Access::CAP, 'delete_others_posts' => CLV_Access::CAP, 'edit_private_posts' => CLV_Access::CAP, 'edit_published_posts' => CLV_Access::CAP, 'create_posts' => CLV_Access::CAP ),
			'map_meta_cap' => true,
		) );
		register_taxonomy( self::CATEGORY, self::TYPE, array(
			'labels' => array( 'name' => 'Categorias', 'singular_name' => 'Categoria', 'add_new_item' => 'Adicionar categoria' ),
			'hierarchical' => true, 'public' => false, 'show_ui' => true, 'show_admin_column' => true, 'rewrite' => false,
			'capabilities' => array( 'manage_terms' => CLV_Access::CAP, 'edit_terms' => CLV_Access::CAP, 'delete_terms' => CLV_Access::CAP, 'assign_terms' => CLV_Access::CAP ),
		) );
	}

	public static function meta_boxes() {
		add_meta_box( 'clv-details', 'Dados do produto', array( __CLASS__, 'fields' ), self::TYPE, 'normal', 'high' );
		add_meta_box( 'clv-images', 'Imagens do produto', array( __CLASS__, 'images' ), self::TYPE, 'normal' );
	}

	public static function fields( $post ) {
		wp_nonce_field( 'clv_save_product', 'clv_product_nonce' );
		echo '<div class="clv-admin">';
		foreach ( array( 'code' => 'Código', 'size' => 'Tamanho', 'color' => 'Cor', 'price' => 'Preço (R$)' ) as $key => $label ) {
			$value = get_post_meta( $post->ID, '_clv_' . $key, true );
			echo '<p><label for="clv-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><br>';
			echo '<input class="regular-text" id="clv-' . esc_attr( $key ) . '" name="clv[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" ' . ( 'price' === $key ? 'type="number" min="0" max="99999999.99" step="0.01"' : 'type="text" maxlength="100"' ) . '></p>';
		}
		$active = get_post_meta( $post->ID, '_clv_active', true );
		echo '<p><label><input type="checkbox" name="clv[active]" value="1" ' . checked( '1', $active, false ) . '> Ativo no catálogo</label></p>';
		echo '<p class="description">Somente produtos publicados e ativos serão exibidos no catálogo. Selecionar uma peça para experimentar não representa reserva de locação.</p></div>';
	}

	public static function situation( $post ) {
		if ( 'trash' === $post->post_status ) { return 'trash'; }
		if ( 'publish' !== $post->post_status ) { return 'draft'; }
		return '1' === get_post_meta( $post->ID, '_clv_active', true ) ? 'site' : 'off';
	}

	public static function values( $field ) {
		global $wpdb;
		$values = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT BINARY m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND m.meta_value <> '' AND p.post_type = %s AND p.post_status NOT IN ('trash', 'auto-draft')", '_clv_' . $field, self::TYPE ) );
		usort( $values, function ( $a, $b ) { return strnatcasecmp( remove_accents( $a ), remove_accents( $b ) ); } );
		return $values;
	}

	public static function with_code( $code, $except ) {
		$code = trim( $code );
		$ids = '' === $code ? array() : get_posts( array( 'post_type' => self::TYPE, 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 'posts_per_page' => 1, 'post__not_in' => array( $except ), 'meta_query' => array( array( 'key' => '_clv_code', 'value' => $code ) ) ) );
		return $ids ? $ids[0] : null;
	}

	public static function images( $post ) {
		$cover = (int) get_post_meta( $post->ID, '_thumbnail_id', true );
		$gallery = (array) get_post_meta( $post->ID, '_clv_gallery', true );
		echo '<div class="clv-admin">';
		foreach ( array( 'cover' => array( 'Imagem principal', $cover ? array( $cover ) : array() ), 'gallery' => array( 'Galeria', $gallery ) ) as $kind => $data ) {
			echo '<div class="clv-media" data-kind="' . esc_attr( $kind ) . '"><h4>' . esc_html( $data[0] ) . '</h4><div class="clv-media-preview">';
			foreach ( $data[1] as $id ) {
				echo wp_get_attachment_image( absint( $id ), 'thumbnail' );
			}
			echo '</div><input type="hidden" name="clv[' . esc_attr( $kind ) . ']" value="' . esc_attr( implode( ',', array_map( 'absint', $data[1] ) ) ) . '">';
			echo '<button type="button" class="button clv-media-select">Selecionar imagens</button> <button type="button" class="button-link clv-media-clear">Remover</button></div>';
		}
		echo '</div>';
	}

	public static function save( $post_id ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! current_user_can( CLV_Access::CAP ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['clv_product_nonce'] ) || ! is_string( $_POST['clv_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['clv_product_nonce'] ) ), 'clv_save_product' ) || ! isset( $_POST['clv'] ) || ! is_array( $_POST['clv'] ) ) {
			return;
		}
		$data = wp_unslash( $_POST['clv'] );
		foreach ( array( 'code', 'size', 'color' ) as $key ) {
			update_post_meta( $post_id, '_clv_' . $key, substr( sanitize_text_field( is_scalar( $data[ $key ] ?? null ) ? $data[ $key ] : '' ), 0, 100 ) );
		}
		$price = is_scalar( $data['price'] ?? null ) ? str_replace( ',', '.', (string) $data['price'] ) : '';
		if ( preg_match( '/^\d{1,8}(?:\.\d{1,2})?$/D', $price ) ) {
			update_post_meta( $post_id, '_clv_price', number_format( (float) $price, 2, '.', '' ) );
		} elseif ( '' === $price ) {
			delete_post_meta( $post_id, '_clv_price' );
		} else {
			set_transient( 'clv_product_error_' . get_current_user_id(), true, 60 );
		}
		update_post_meta( $post_id, '_clv_active', isset( $data['active'] ) && '1' === $data['active'] ? '1' : '0' );
		$cover = self::image_ids( $data['cover'] ?? '' );
		if ( $cover ) {
			update_post_meta( $post_id, '_thumbnail_id', $cover[0] );
		} else {
			delete_post_meta( $post_id, '_thumbnail_id' );
		}
		update_post_meta( $post_id, '_clv_gallery', self::image_ids( $data['gallery'] ?? '' ) );
	}

	private static function image_ids( $value ) {
		$ids = is_string( $value ) ? array_unique( array_map( 'absint', explode( ',', $value ) ) ) : array();
		return array_values( array_filter( $ids, function ( $id ) { return wp_attachment_is_image( $id ); } ) );
	}

	public static function columns( $columns ) {
		$columns['clv_code'] = 'Código';
		$columns['clv_price'] = 'Preço';
		$columns['clv_active'] = 'No catálogo';
		return $columns;
	}

	public static function column( $column, $id ) {
		if ( 'clv_code' === $column ) {
			echo esc_html( get_post_meta( $id, '_clv_code', true ) );
		} elseif ( 'clv_price' === $column ) {
			$price = get_post_meta( $id, '_clv_price', true );
			echo '' === $price ? '—' : esc_html( 'R$ ' . number_format_i18n( (float) $price, 2 ) );
		} elseif ( 'clv_active' === $column ) {
			echo '1' === get_post_meta( $id, '_clv_active', true ) ? 'Ativo' : 'Inativo';
		}
	}
}
