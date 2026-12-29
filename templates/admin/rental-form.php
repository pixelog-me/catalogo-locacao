<?php
defined( 'ABSPATH' ) || exit;
$settings = CLV_Settings::get();
$source = $rental ?: ( $with ?: $visit );
$today = current_time( 'Y-m-d' );
$event = (string) ( $source->event_date ?? '' );
if ( ! $source && isset( $_GET['evento'] ) && CLV_Rentals::is_date( $_GET['evento'] ) ) { $event = $_GET['evento']; }
if ( ! $rental && $event && $event < $today ) { $event = ''; }
$copied = $rental ?: ( $event ? $with : null );
list( $from, $until, $return ) = $copied ? array( $copied->starts_on, $copied->ends_on, $copied->return_on ) : ( $event ? CLV_Rentals::window( $event ) : array( '', '', '' ) );
$prep = $copied ? (int) $copied->prep_days : (int) $settings['rental_prep'];
$chosen = isset( $_GET['peca'] ) && is_scalar( $_GET['peca'] ) ? array( absint( $_GET['peca'] ) ) : array();
$tried = $visit && ! $rental ? array_map( 'intval', wp_list_pluck( $visit->products, 'product_id' ) ) : array();
$first = array_merge( $chosen, $tried );
if ( $first ) { usort( $products, function ( $a, $b ) use ( $first ) { return array( ! in_array( $a->ID, $first, true ), $a->post_title ) <=> array( ! in_array( $b->ID, $first, true ), $b->post_title ); } ); }
$open = array_values( array_filter( $rows, function ( $row ) { return in_array( $row->status, array( 'reserved', 'out' ), true ); } ) );
$fixed = $rental && ! $open;
$same = $rental ? array_values( array_filter( $rows, function ( $row ) use ( $rental, $open ) { return $row->status === ( $open ? $open[0]->status : $rental->status ); } ) ) : array();
$back = $visit && ! $rental ? self::url( 'clv-appointments', array( 'view' => $visit->id ) ) : ( $with ? self::url( 'clv-rentals', array( 'view' => $with->id ) ) : self::url( 'clv-rentals' ) );
?>
<form class="clva-form" data-save="rental" data-before="<?php echo esc_attr( $settings['rental_before'] ); ?>" data-after="<?php echo esc_attr( $settings['rental_after'] ); ?>" data-products="<?php echo esc_attr( implode( ',', wp_list_pluck( $open, 'product_id' ) ) ); ?>">
	<input type="hidden" name="id" value="<?php echo esc_attr( $rental->id ?? 0 ); ?>"><input type="hidden" name="visit" value="<?php echo esc_attr( $rental ? 0 : ( $visit->id ?? 0 ) ); ?>"><input type="hidden" name="with" value="<?php echo esc_attr( $with->id ?? 0 ); ?>">
	<div class="clva-action-bar"><a class="clva-text-link" href="<?php echo esc_url( $back ); ?>">← <?php echo $visit && ! $rental ? 'Voltar à visita' : ( $with ? 'Voltar à reserva' : 'Todas as reservas' ); ?></a><div class="clva-head-end">
		<?php if ( $rental ) { self::rental_actions( $same, 'topo' ); } ?>
		<button class="clva-button <?php echo $rental ? 'clva-button-outline' : ''; ?>" type="submit" data-main><?php echo self::icon( 'check' ); ?> <?php echo $rental ? 'Salvar alterações' : 'Reservar'; ?></button>
	</div></div>
	<div class="clva-form-error" role="alert" hidden></div>
	<div class="clva-rental-grid">
		<section class="clva-panel">
			<div class="clva-panel-heading"><h2>Datas</h2></div>
			<fieldset <?php disabled( $fixed ); ?>>
				<div class="clva-field"><label for="clva-rental-event">Data do evento <span>*</span></label><input required type="date" id="clva-rental-event" name="event_date" value="<?php echo esc_attr( $event ); ?>"></div>
				<div class="clva-field-grid">
					<div class="clva-field"><label for="clva-rental-from">Retirada <span>*</span></label><input required type="date" id="clva-rental-from" name="starts_on" value="<?php echo esc_attr( $from ); ?>"></div>
					<div class="clva-field"><label for="clva-rental-return">Devolução <span>*</span></label><input required type="date" id="clva-rental-return" name="return_on" value="<?php echo esc_attr( $return ); ?>"></div>
				</div>
				<div class="clva-field"><label for="clva-rental-prep">Dias de preparo depois</label><input required type="number" min="0" max="60" step="1" id="clva-rental-prep" name="prep_days" value="<?php echo esc_attr( $prep ); ?>"></div>
			</fieldset>
			<p class="clva-help" data-rental-free><?php echo $fixed ? 'Esta reserva já terminou, por isso as datas não mudam.' : ( $event ? '' : 'Escolha o evento e o sistema sugere a retirada e a devolução.' ); ?></p>
			<p class="clva-taken" role="status" data-rental-busy hidden></p>
		</section>
		<section class="clva-panel">
			<div class="clva-panel-heading"><h2>Cliente</h2><?php if ( $rental && $visit ) : ?><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-appointments', array( 'view' => $visit->id ) ) ); ?>">Ver a visita</a><?php endif; ?></div>
			<div class="clva-field"><label for="clva-rental-name">Nome <span>*</span></label><input required type="text" id="clva-rental-name" name="name" minlength="2" maxlength="190" autocomplete="off" value="<?php echo esc_attr( $source->customer_name ?? '' ); ?>"></div>
			<div class="clva-field"><label for="clva-rental-phone">WhatsApp com DDD</label><input type="text" inputmode="tel" id="clva-rental-phone" name="phone" maxlength="40" autocomplete="off" value="<?php echo esc_attr( $source->customer_phone ?? '' ); ?>"></div>
			<div class="clva-field"><label for="clva-rental-notes">Observações</label><textarea rows="2" id="clva-rental-notes" name="notes" maxlength="500"><?php echo esc_textarea( $rental || $with ? ( $source->notes ?? '' ) : '' ); ?></textarea></div>
		</section>
		<section class="clva-panel clva-rental-pieces">
			<?php if ( $rental ) : ?>
			<div class="clva-panel-heading"><h2><?php echo 1 === count( $rows ) ? 'Peça' : 'Peças'; ?></h2><?php if ( $open ) : ?><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-rentals', array( 'new' => 1, 'junto' => $rental->id ) ) ); ?>"><?php echo self::icon( 'plus' ); ?> Adicionar peça</a><?php endif; ?></div>
			<ul class="clva-rental-list"><?php foreach ( $rows as $row ) : $badge = CLV_Rentals::badge( $row ); $image = wp_get_attachment_image( (int) get_post_meta( $row->product_id, '_thumbnail_id', true ), 'thumbnail', false, array( 'alt' => '' ) ); $story = array_filter( array( $row->picked_on ? 'Saiu em ' . CLV_Rentals::day( $row->picked_on ) : '', $row->returned_on ? 'Voltou em ' . CLV_Rentals::day( $row->returned_on ) . ( isset( CLV_Rentals::states()[ $row->return_state ] ) ? ', ' . mb_strtolower( CLV_Rentals::states()[ $row->return_state ] ) : '' ) : '', 'returned' === $row->status && $row->ends_on >= $today ? 'Livre a partir de ' . CLV_Rentals::day( CLV_Rentals::shift( $row->ends_on, 1 ) ) : '' ) ); ?>
				<li><span class="clva-product-photo"><?php echo $image ?: self::icon( 'box' ); ?></span><div><?php if ( in_array( get_post_status( $row->product_id ), array( 'publish', 'draft' ), true ) ) : ?><a href="<?php echo esc_url( self::url( 'clv-products', array( 'edit' => $row->product_id ) ) ); ?>"><?php echo esc_html( $row->product_name ); ?></a><?php else : ?><strong><?php echo esc_html( $row->product_name ); ?></strong><?php endif; ?><small><?php echo esc_html( implode( ' · ', array_merge( array( $row->product_code ?: 'Sem código' ), $story ) ) ); ?></small><?php if ( $row->return_notes ) : ?><small><?php echo esc_html( $row->return_notes ); ?></small><?php endif; ?></div><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span><div class="clva-row-actions"><?php if ( count( $rows ) > 1 ) { self::rental_actions( array( $row ), 'peca' ); } ?></div></li>
			<?php endforeach; ?></ul>
			<?php else : ?>
			<div class="clva-panel-heading"><div><h2>Peças</h2><p data-free-count>Escolha a data do evento para ver o que está livre.</p></div></div>
			<?php if ( ! $products ) : ?><p class="clva-help">Nenhuma peça cadastrada.</p><?php else : ?>
			<div class="clva-field clva-pick-search"><label class="screen-reader-text" for="clva-rental-filter">Filtrar peças</label><input type="search" id="clva-rental-filter" placeholder="Nome ou código" data-filter-list="clva-rental-products"></div>
			<div class="clva-pick-grid" id="clva-rental-products"><?php foreach ( $products as $product ) : $code = get_post_meta( $product->ID, '_clv_code', true ); $image = wp_get_attachment_image( (int) get_post_meta( $product->ID, '_thumbnail_id', true ), 'medium', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?><label data-piece><input type="checkbox" name="products[]" value="<?php echo esc_attr( $product->ID ); ?>" <?php checked( in_array( $product->ID, $chosen, true ) ); ?>><i><?php echo $image ?: self::icon( 'image' ); ?></i><span><?php echo esc_html( $product->post_title ); ?></span><em><?php echo esc_html( $code ); ?></em><small></small></label><?php endforeach; ?></div>
			<?php endif; endif; ?>
		</section>
	</div>
</form>
<?php if ( $rental ) { include CLV_PATH . 'templates/admin/rental-return.php'; } ?>
