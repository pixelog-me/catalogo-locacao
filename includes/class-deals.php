<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Deals {
	public static function outcomes() {
		return array( 'won' => 'Fechou', 'deciding' => 'Decidindo', 'lost' => 'Não fechou' );
	}

	public static function kinds() {
		return apply_filters( 'clv_deal_kinds', array( 'rental' => 'Aluguel', 'sale' => 'Venda', 'custom' => 'Sob medida' ) );
	}

	public static function reasons() {
		return apply_filters( 'clv_lost_reasons', array( 'price' => 'Preço', 'model' => 'Não encontrou o modelo', 'size' => 'Tamanho ou ajuste', 'date' => 'Peça indisponível na data', 'competitor' => 'Fechou em outra loja', 'cancelled' => 'Desistiu do evento', 'other' => 'Outro motivo' ) );
	}

	public static function money( $amount ) {
		return null === $amount ? 'Valor não informado' : 'R$ ' . number_format( (float) $amount, 2, ',', '.' );
	}

	public static function amount( $value ) {
		$value = trim( preg_replace( '/^R\$|\s/u', '', trim( $value ) ) );
		if ( '' === $value ) { return null; }
		if ( preg_match( '/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/D', $value ) || preg_match( '/^\d{1,8},\d{1,2}$/D', $value ) ) { $value = str_replace( array( '.', ',' ), array( '', '.' ), $value ); }
		return preg_match( '/^\d{1,8}(?:\.\d{1,2})?$/D', $value ) ? number_format( (float) $value, 2, '.', '' ) : false;
	}

	public static function of( $appointment ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}clv_deals WHERE appointment_id = %d ORDER BY id ASC", $appointment ) );
	}

	public static function can_register( $visit ) {
		return 'completed' === $visit->status || ( in_array( $visit->status, array( 'pending', 'confirmed' ), true ) && CLV_Booking::local( $visit->starts_at )->format( 'Y-m-d' ) <= current_time( 'Y-m-d' ) );
	}

	private static function error( $message, $status = 400 ) {
		return new WP_Error( 'clv_result', $message, array( 'status' => $status ) );
	}

	private static function items( $input ) {
		$items = array();
		$used = array();
		foreach ( $input as $item ) {
			$product = (int) $item['product'];
			$name = mb_substr( sanitize_text_field( $item['name'] ), 0, 190 );
			$code = '';
			if ( $product ) {
				if ( CLV_Products::TYPE !== get_post_type( $product ) || isset( $used[ $product ] ) ) { return self::error( isset( $used[ $product ] ) ? 'A mesma peça aparece duas vezes. Deixe só uma linha para ela.' : 'Uma das peças não existe mais. Atualize a página.' ); }
				$used[ $product ] = true;
				$name = mb_substr( get_post( $product )->post_title, 0, 190 );
				$code = mb_substr( (string) get_post_meta( $product, '_clv_code', true ), 0, 100 );
			} elseif ( '' === $name ) {
				return self::error( 'Escolha a peça de cada linha ou escreva o nome da que está fora do catálogo.' );
			}
			if ( ! isset( self::kinds()[ $item['kind'] ] ) ) { return self::error( 'Escolha se foi aluguel, venda ou sob medida.' ); }
			$amount = self::amount( $item['amount'] );
			if ( false === $amount ) { return self::error( 'Confira o valor de “' . $name . '”. Exemplo: 1.500,00' ); }
			$items[] = array( 'product_id' => $product, 'product_name' => $name, 'product_code' => $code, 'kind' => $item['kind'], 'amount' => $amount );
		}
		return $items ?: self::error( 'Informe pelo menos uma peça fechada.' );
	}

	public static function save( $input ) {
		return CLV_Rentals::locked( function () use ( $input ) { return self::store( $input ); } );
	}

	private static function store( $input ) {
		global $wpdb;
		$outcome = $input['outcome'];
		if ( ! isset( self::outcomes()[ $outcome ] ) ) { return self::error( 'Escolha como a visita terminou.' ); }
		$reason = '';
		$items = array();
		if ( 'lost' === $outcome ) {
			$reason = $input['reason'];
			if ( ! isset( self::reasons()[ $reason ] ) ) { return self::error( 'Escolha o motivo.' ); }
		}
		if ( 'won' === $outcome ) {
			$items = self::items( $input['items'] );
			if ( is_wp_error( $items ) ) { return $items; }
		}
		$date = $input['event_date'];
		$parsed = $date ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date ) : null;
		if ( $date && ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date ) ) { return self::error( 'Confira a data do evento.' ); }
		$table = $wpdb->prefix . 'clv_appointments';
		$deals = $wpdb->prefix . 'clv_deals';
		$id = (int) $input['id'];
		$wpdb->query( 'START TRANSACTION' );
		$visit = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d FOR UPDATE", $id ) );
		if ( ! $visit || ! self::can_register( $visit ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'O resultado só pode ser registrado a partir do dia da visita. Atualize a página.', 409 );
		}
		$now = current_time( 'mysql', true );
		$changes = array( 'status' => 'completed', 'outcome' => $outcome, 'outcome_reason' => $reason, 'outcome_notes' => mb_substr( sanitize_textarea_field( $input['notes'] ), 0, 500 ), 'outcome_at' => $visit->outcome_at && $visit->outcome === $outcome ? $visit->outcome_at : $now, 'updated_at' => $now );
		if ( $date ) { $changes['event_date'] = $date; }
		$stored = false !== $wpdb->update( $table, $changes, array( 'id' => $id ) ) && false !== $wpdb->delete( $deals, array( 'appointment_id' => $id ) );
		foreach ( $items as $item ) {
			$stored = $stored && $wpdb->insert( $deals, array_merge( $item, array( 'appointment_id' => $id, 'closed_at' => $changes['outcome_at'], 'created_by' => get_current_user_id() ) ) );
		}
		$rented = array();
		foreach ( $items as $item ) { if ( 'rental' === $item['kind'] && $item['product_id'] ) { $rented[] = $item['product_id']; } }
		$synced = $stored ? CLV_Rentals::sync( $visit, $rented, $date ?: (string) $visit->event_date ) : true;
		if ( is_wp_error( $synced ) ) {
			$wpdb->query( 'ROLLBACK' );
			return $synced;
		}
		if ( ! $stored || false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'Não foi possível salvar o resultado. Tente novamente.', 500 );
		}
		if ( 'completed' !== $visit->status ) { do_action( 'clv_appointment_status_changed', $id, 'completed', $visit->status ); }
		do_action( 'clv_result_saved', $id, $outcome );
		return true;
	}

	public static function clear( $id ) {
		global $wpdb;
		return false !== $wpdb->delete( $wpdb->prefix . 'clv_deals', array( 'appointment_id' => $id ) ) && CLV_Rentals::release( $id );
	}
}
