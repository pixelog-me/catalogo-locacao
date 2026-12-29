<?php
defined( 'ABSPATH' ) || exit;
$settings = CLV_Settings::get();
$source = $rental ?: $visit;
$event = (string) ( $source->event_date ?? '' );
if ( ! $rental && $event && $event < current_time( 'Y-m-d' ) ) { $event = ''; }
list( $from, $until ) = $rental ? array( $rental->starts_on, $rental->ends_on ) : ( $event ? CLV_Rentals::window( $event ) : array( '', '' ) );
$chosen = isset( $_GET['peca'] ) && is_scalar( $_GET['peca'] ) ? array( absint( $_GET['peca'] ) ) : array();
$tried = $visit && ! $rental ? array_map( 'intval', wp_list_pluck( $visit->products, 'product_id' ) ) : array();
if ( $tried ) { usort( $products, function ( $a, $b ) use ( $tried ) { return array( ! in_array( $a->ID, $tried, true ), $a->post_title ) <=> array( ! in_array( $b->ID, $tried, true ), $b->post_title ); } ); }
$labels = array( 'out' => $rental && 'returned' === $rental->status ? 'Ainda está com a cliente' : 'Cliente retirou', 'returned' => 'Cliente devolveu', 'cancelled' => 'Cancelar reserva', 'reserved' => $rental && 'cancelled' === $rental->status ? 'Reativar reserva' : 'Ainda não retirou' );
$back = $visit && ! $rental ? self::url( 'clv-appointments', array( 'view' => $visit->id ) ) : self::url( 'clv-rentals' );
?>
<form class="clva-form" data-save="rental" data-before="<?php echo esc_attr( $settings['rental_before'] ); ?>" data-after="<?php echo esc_attr( $settings['rental_after'] ); ?>" data-product="<?php echo esc_attr( $rental->product_id ?? 0 ); ?>">
	<input type="hidden" name="id" value="<?php echo esc_attr( $rental->id ?? 0 ); ?>"><input type="hidden" name="visit" value="<?php echo esc_attr( $rental ? 0 : ( $visit->id ?? 0 ) ); ?>">
	<div class="clva-action-bar"><a class="clva-text-link" href="<?php echo esc_url( $back ); ?>">← <?php echo $visit && ! $rental ? 'Voltar à visita' : 'Todas as reservas'; ?></a><div class="clva-row-actions">
		<?php if ( $rental ) : foreach ( array_reverse( CLV_Rentals::next_statuses( $rental ) ) as $next ) : ?><button class="clva-button clva-button-outline" type="button" data-rental-status="<?php echo esc_attr( $next ); ?>" data-id="<?php echo esc_attr( $rental->id ); ?>"><?php echo esc_html( $labels[ $next ] ); ?></button><?php endforeach; endif; ?>
		<button class="clva-button" type="submit"><?php echo self::icon( 'check' ); ?> <?php echo $rental ? 'Salvar reserva' : 'Reservar'; ?></button>
	</div></div>
	<div class="clva-form-error" role="alert" hidden></div>
	<div class="clva-two-col">
		<div>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Datas</h2><?php if ( $rental ) : $badge = CLV_Rentals::badge( $rental ); ?><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span><?php endif; ?></div>
				<div class="clva-field"><label for="clva-rental-event">Data do evento <span>*</span></label><input required type="date" id="clva-rental-event" name="event_date" value="<?php echo esc_attr( $event ); ?>"></div>
				<div class="clva-field-grid">
					<div class="clva-field"><label for="clva-rental-from">Bloqueada desde <span>*</span></label><input required type="date" id="clva-rental-from" name="starts_on" value="<?php echo esc_attr( $from ); ?>"></div>
					<div class="clva-field"><label for="clva-rental-until">Até <span>*</span></label><input required type="date" id="clva-rental-until" name="ends_on" value="<?php echo esc_attr( $until ); ?>"></div>
				</div>
				<p class="clva-help">Ao escolher o evento, o período já vem com a folga de Configurações. Ajuste se precisar.</p>
				<p class="clva-taken" role="status" data-rental-busy hidden></p>
			</section>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Cliente</h2><?php if ( $rental && $visit ) : ?><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-appointments', array( 'view' => $visit->id ) ) ); ?>">Ver a visita</a><?php elseif ( $rental && $rental->customer_phone ) : ?><a class="clva-text-link" href="<?php echo esc_url( CLV_Appointments::whatsapp( $rental->customer_phone ) ); ?>" target="_blank" rel="noopener noreferrer">Abrir WhatsApp</a><?php endif; ?></div>
				<div class="clva-field-grid">
					<div class="clva-field"><label for="clva-rental-name">Nome <span>*</span></label><input required type="text" id="clva-rental-name" name="name" minlength="2" maxlength="190" autocomplete="off" value="<?php echo esc_attr( $source->customer_name ?? '' ); ?>"></div>
					<div class="clva-field"><label for="clva-rental-phone">Telefone com DDD</label><input type="text" inputmode="tel" id="clva-rental-phone" name="phone" maxlength="40" autocomplete="off" value="<?php echo esc_attr( $source->customer_phone ?? '' ); ?>"></div>
				</div>
				<div class="clva-field"><label for="clva-rental-notes">Observações</label><textarea rows="3" id="clva-rental-notes" name="notes" maxlength="500"><?php echo esc_textarea( $rental->notes ?? '' ); ?></textarea></div>
			</section>
		</div>
		<section class="clva-panel">
			<?php if ( $rental ) : $image = wp_get_attachment_image( (int) get_post_meta( $rental->product_id, '_thumbnail_id', true ), 'medium' ); ?>
			<div class="clva-panel-heading"><h2>Peça</h2></div>
			<div class="clva-product-cell"><span class="clva-product-photo"><?php echo $image ?: self::icon( 'box' ); ?></span><div><?php if ( in_array( get_post_status( $rental->product_id ), array( 'publish', 'draft' ), true ) ) : ?><a href="<?php echo esc_url( self::url( 'clv-products', array( 'edit' => $rental->product_id ) ) ); ?>"><?php echo esc_html( $rental->product_name ); ?></a><?php else : ?><strong><?php echo esc_html( $rental->product_name ); ?></strong><?php endif; ?><small><?php echo esc_html( $rental->product_code ?: 'Sem código' ); ?></small></div></div>
			<?php else : ?>
			<div class="clva-panel-heading"><h2>Peças</h2></div>
			<?php if ( ! $products ) : ?><p class="clva-help">Nenhuma peça cadastrada.</p><?php else : ?>
			<div class="clva-field"><label class="screen-reader-text" for="clva-rental-filter">Filtrar peças</label><input type="search" id="clva-rental-filter" placeholder="Nome ou código" data-filter-list="clva-rental-products"></div>
			<div class="clva-check-list" id="clva-rental-products"><?php foreach ( $products as $product ) : $code = get_post_meta( $product->ID, '_clv_code', true ); ?><label data-piece><input type="checkbox" name="products[]" value="<?php echo esc_attr( $product->ID ); ?>" <?php checked( in_array( $product->ID, $chosen, true ) ); ?>><span><?php echo esc_html( $product->post_title . ( $code ? ' · ' . $code : '' ) ); ?></span><small class="clva-taken"></small></label><?php endforeach; ?></div>
			<?php endif; endif; ?>
		</section>
	</div>
</form>
