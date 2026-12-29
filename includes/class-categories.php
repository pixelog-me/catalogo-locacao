<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Categories {
	const ORDER = '_clv_order';
	const HIDDEN = '_clv_hidden';

	public static function name( $term ) {
		return html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
	}

	public static function tree() {
		$terms = get_terms( array( 'taxonomy' => CLV_Products::CATEGORY, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) { return array(); }
		$terms = array_column( $terms, null, 'term_id' );
		$groups = array();
		foreach ( $terms as $id => $term ) {
			$root = $id;
			$seen = array();
			while ( isset( $terms[ $terms[ $root ]->parent ] ) && ! isset( $seen[ $root ] ) ) {
				$seen[ $root ] = true;
				$root = $terms[ $root ]->parent;
			}
			$parent = $root === $id ? 0 : $root;
			$groups[ $parent ][] = array( 'id' => (int) $id, 'name' => self::name( $term ), 'slug' => $term->slug, 'parent' => (int) $parent, 'order' => (int) get_term_meta( $id, self::ORDER, true ), 'hidden' => '1' === get_term_meta( $id, self::HIDDEN, true ) );
		}
		foreach ( $groups as &$group ) {
			usort( $group, function ( $a, $b ) { return $a['order'] <=> $b['order'] ?: strnatcasecmp( remove_accents( $a['name'] ), remove_accents( $b['name'] ) ); } );
		}
		unset( $group );
		$out = array();
		foreach ( $groups[0] ?? array() as $item ) {
			$children = $groups[ $item['id'] ] ?? array();
			$out[ $item['id'] ] = $item + array( 'concealed' => $item['hidden'], 'children' => array_column( $children, 'id' ) );
			foreach ( $children as $child ) { $out[ $child['id'] ] = $child + array( 'concealed' => $item['hidden'] || $child['hidden'], 'children' => array() ); }
		}
		return $out;
	}

	public static function branch( $id, $tree = null ) {
		$tree = $tree ?? self::tree();
		return isset( $tree[ $id ] ) ? array_merge( array( (int) $id ), $tree[ $id ]['children'] ) : array();
	}

	public static function visible( $tree = null ) {
		return array_filter( $tree ?? self::tree(), function ( $item ) { return ! $item['concealed']; } );
	}

	public static function concealed( $product ) {
		$terms = get_the_terms( $product, CLV_Products::CATEGORY );
		return $terms && ! is_wp_error( $terms ) && ! array_intersect_key( self::visible(), array_column( $terms, null, 'term_id' ) );
	}

	public static function of( $product ) {
		$terms = get_the_terms( $product, CLV_Products::CATEGORY );
		return ! $terms || is_wp_error( $terms ) ? array() : array_intersect_key( self::tree(), array_column( $terms, null, 'term_id' ) );
	}

	public static function public_sql( $column ) {
		global $wpdb;
		$hidden = array_diff( array_keys( self::tree() ), array_keys( self::visible() ) );
		if ( ! $hidden ) { return ''; }
		$link = $wpdb->prepare( "SELECT 1 FROM {$wpdb->term_relationships} clv_r INNER JOIN {$wpdb->term_taxonomy} clv_t ON clv_t.term_taxonomy_id = clv_r.term_taxonomy_id WHERE clv_r.object_id = $column AND clv_t.taxonomy = %s", CLV_Products::CATEGORY );
		return " AND (NOT EXISTS ($link) OR EXISTS ($link AND clv_t.term_id NOT IN (" . implode( ',', array_map( 'intval', $hidden ) ) . ')))';
	}

	public static function link( $item ) {
		$url = CLV_Workspace::catalog_url();
		return $url ? add_query_arg( 'categoria', $item['slug'], $url ) : '';
	}

	public static function summary( $tree ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT t.term_id, p.ID, p.post_status, a.meta_value AS active, i.meta_value AS image FROM {$wpdb->term_taxonomy} t INNER JOIN {$wpdb->term_relationships} r ON r.term_taxonomy_id = t.term_taxonomy_id INNER JOIN {$wpdb->posts} p ON p.ID = r.object_id LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_clv_active' LEFT JOIN {$wpdb->postmeta} i ON i.post_id = p.ID AND i.meta_key = '_thumbnail_id' WHERE t.taxonomy = %s AND p.post_type = %s AND p.post_status IN ('publish','draft','private','pending','future') ORDER BY p.ID ASC", CLV_Products::CATEGORY, CLV_Products::TYPE ) );
		$out = array_fill_keys( array_keys( $tree ), array( 'all' => array(), 'live' => array(), 'image' => 0 ) );
		foreach ( $rows as $row ) {
			if ( ! isset( $tree[ $row->term_id ] ) ) { continue; }
			foreach ( array_filter( array( (int) $row->term_id, $tree[ $row->term_id ]['parent'] ) ) as $id ) {
				$out[ $id ]['all'][ $row->ID ] = true;
				if ( 'publish' === $row->post_status && '1' === $row->active ) { $out[ $id ]['live'][ $row->ID ] = true; }
				if ( $row->image ) { $out[ $id ]['image'] = (int) $row->image; }
			}
		}
		return array_map( function ( $item ) { return array( 'all' => count( $item['all'] ), 'live' => count( $item['live'] ), 'image' => $item['image'] ); }, $out );
	}

	private static function fail( $message, $status = 400 ) {
		return new WP_Error( 'clva_category', $message, array( 'status' => $status ) );
	}

	public static function save( $data ) {
		$tree = self::tree();
		$id = $data['id'];
		if ( $id && ! isset( $tree[ $id ] ) ) { return self::fail( 'Esta categoria não existe mais. Atualize a página.', 404 ); }
		$name = sanitize_text_field( $data['name'] );
		if ( '' === $name ) { return self::fail( 'Informe o nome da categoria.' ); }
		$parent = $data['parent'] ?? ( $id ? $tree[ $id ]['parent'] : 0 );
		if ( $parent ) {
			if ( $parent === $id || ! isset( $tree[ $parent ] ) || $tree[ $parent ]['parent'] ) { return self::fail( 'Escolha uma categoria principal.' ); }
			if ( $id && $tree[ $id ]['children'] ) { return self::fail( 'Esta categoria tem subcategorias, então precisa continuar como principal.' ); }
		}
		foreach ( $tree as $item ) {
			if ( $item['id'] !== $id && $item['parent'] === $parent && mb_strtolower( $item['name'] ) === mb_strtolower( $name ) ) { return self::fail( sprintf( 'Já existe uma categoria chamada "%s" aqui.', $item['name'] ) ); }
		}
		$moved = ! $id || $tree[ $id ]['parent'] !== $parent;
		$result = $id ? wp_update_term( $id, CLV_Products::CATEGORY, compact( 'name', 'parent' ) ) : wp_insert_term( $name, CLV_Products::CATEGORY, compact( 'parent' ) );
		if ( is_wp_error( $result ) ) { return self::fail( 'Não foi possível salvar a categoria. Tente outro nome.' ); }
		$id = (int) $result['term_id'];
		if ( $moved ) {
			$orders = array_column( array_filter( $tree, function ( $item ) use ( $parent ) { return $item['parent'] === $parent; } ), 'order' );
			update_term_meta( $id, self::ORDER, $orders ? max( $orders ) + 1 : 1 );
		}
		if ( isset( $data['visible'] ) ) {
			if ( $data['visible'] ) { delete_term_meta( $id, self::HIDDEN ); } else { update_term_meta( $id, self::HIDDEN, '1' ); }
		}
		return $id;
	}

	public static function reorder( $parent, $ids ) {
		$current = array_column( array_filter( self::tree(), function ( $item ) use ( $parent ) { return $item['parent'] === $parent; } ), 'id' );
		if ( count( $ids ) !== count( $current ) || array_diff( $current, $ids ) ) { return self::fail( 'A lista de categorias mudou. Atualize a página.', 409 ); }
		foreach ( array_values( $ids ) as $index => $id ) { update_term_meta( $id, self::ORDER, $index + 1 ); }
		return true;
	}

	public static function remove( $id, $to ) {
		$tree = self::tree();
		if ( ! isset( $tree[ $id ] ) ) { return self::fail( 'Esta categoria não existe mais. Atualize a página.', 404 ); }
		if ( $to && ( $to === $id || ! isset( $tree[ $to ] ) ) ) { return self::fail( 'Escolha outra categoria para receber as peças.' ); }
		if ( $to ) {
			$products = get_objects_in_term( $id, CLV_Products::CATEGORY );
			if ( is_wp_error( $products ) ) { return self::fail( 'Não foi possível mover as peças. Nada foi excluído.', 500 ); }
			foreach ( $products as $product ) {
				if ( is_wp_error( wp_add_object_terms( (int) $product, $to, CLV_Products::CATEGORY ) ) ) { return self::fail( 'Não foi possível mover as peças. Nada foi excluído.', 500 ); }
			}
		}
		$parent = $to && ! $tree[ $to ]['parent'] ? $to : 0;
		$orders = array_column( array_filter( $tree, function ( $item ) use ( $parent ) { return $item['parent'] === $parent; } ), 'order' );
		$order = $orders ? max( $orders ) : 0;
		foreach ( $tree[ $id ]['children'] as $child ) {
			if ( is_wp_error( wp_update_term( $child, CLV_Products::CATEGORY, array( 'parent' => $parent ) ) ) ) { return self::fail( 'Não foi possível mover as subcategorias. A categoria não foi excluída.', 500 ); }
			update_term_meta( $child, self::ORDER, ++$order );
			if ( $tree[ $id ]['hidden'] ) { update_term_meta( $child, self::HIDDEN, '1' ); }
		}
		return true === wp_delete_term( $id, CLV_Products::CATEGORY ) ? true : self::fail( 'Não foi possível excluir a categoria.', 500 );
	}

	public static function assign( $data ) {
		$tree = self::tree();
		$target = $data['category'];
		$from = $data['from'] ?? 0;
		$ids = array_values( array_unique( $data['ids'] ) );
		if ( ! isset( $tree[ $target ] ) || ( $from && ! isset( $tree[ $from ] ) ) ) { return self::fail( 'Esta categoria não existe mais. Atualize a página.', 404 ); }
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || CLV_Products::TYPE !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $id ) ) { return self::fail( 'Uma das peças não existe mais. Atualize a página.', 404 ); }
		}
		foreach ( $ids as $id ) {
			$before = wp_get_object_terms( $id, CLV_Products::CATEGORY, array( 'fields' => 'ids' ) );
			if ( is_wp_error( $before ) ) { return self::fail( 'Não foi possível ler as categorias da peça.', 500 ); }
			if ( 'remove' === $data['operation'] ) { $after = array_diff( $before, self::branch( $target, $tree ) ); }
			else { $after = array_merge( 'move' === $data['operation'] ? ( $from ? array_diff( $before, self::branch( $from, $tree ) ) : array() ) : $before, array( $target ) ); }
			$result = wp_set_object_terms( $id, array_map( 'intval', array_values( array_unique( $after ) ) ), CLV_Products::CATEGORY );
			if ( is_wp_error( $result ) ) { return self::fail( 'Não foi possível atualizar todas as peças. Atualize a página e confira.', 500 ); }
		}
		return count( $ids );
	}
}
