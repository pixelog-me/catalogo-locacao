<?php
defined( 'ABSPATH' ) || exit;
$can_register = CLV_Deals::can_register( $visit );
$rentals = CLV_Rentals::of( $visit->id );
$reserved = array_map( 'intval', wp_list_pluck( $rentals, 'product_id' ) );
$taken = array();
if ( $visit->event_date && $visit->event_date >= current_time( 'Y-m-d' ) && $visit->products ) {
	list( $from, $until ) = CLV_Rentals::window( $visit->event_date );
	$taken = array_filter( CLV_Rentals::busy( $from, $until, 0, wp_list_pluck( $visit->products, 'product_id' ) ), function ( $rental ) use ( $visit ) { return (int) $rental->appointment_id !== (int) $visit->id; } );
}
$undated = array_filter( $deals, function ( $deal ) use ( $reserved ) { return 'rental' === $deal->kind && $deal->product_id && ! in_array( (int) $deal->product_id, $reserved, true ); } );
$movable = in_array( $visit->status, array( 'pending', 'confirmed', 'missed' ), true );
$history = CLV_Appointments::history( $visit );
$message = CLV_Appointments::message( $visit );
?>
<div class="clva-action-bar">
	<a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-appointments' ) ); ?>">← Todas as visitas</a>
	<div class="clva-head-end"><?php self::visit_actions( $visit, 'topo' ); ?></div>
</div>
<div class="clva-two-col">
	<section class="clva-panel">
		<div class="clva-panel-heading"><h2>Dados da visita</h2><?php $badge = CLV_Appointments::badge( $visit ); ?><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span></div>
		<dl class="clva-details">
			<div><dt>Data e horário</dt><dd><?php echo esc_html( CLV_Appointments::when( $visit->starts_at ) ); ?></dd></div>
			<div><dt>Telefone</dt><dd><?php echo esc_html( $visit->customer_phone ); ?> <a class="clva-text-link" href="<?php echo esc_url( $message[1] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $message[0] ); ?></a></dd></div>
			<?php if ( $visit->customer_email ) : ?><div><dt>E-mail</dt><dd><a class="clva-text-link" href="<?php echo esc_url( 'mailto:' . $visit->customer_email ); ?>"><?php echo esc_html( $visit->customer_email ); ?></a></dd></div><?php endif; ?>
			<?php foreach ( array( 'Evento' => $visit->event_type, 'Data do evento' => $visit->event_date ? mysql2date( 'd/m/Y', $visit->event_date ) : '', 'Local do evento' => $visit->event_place, 'Observações' => $visit->notes, 'Origem' => $visit->source ? CLV_Tracking::label( $visit->source ) . ( $visit->campaign ? ' · campanha ' . $visit->campaign : '' ) : '', 'Agendada por' => $visit->created_by ? ( get_userdata( $visit->created_by )->display_name ?? 'Equipe' ) : '' ) as $label => $value ) : if ( ! $value ) { continue; } ?>
				<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo nl2br( esc_html( $value ) ); ?></dd></div>
			<?php endforeach; ?>
			<div><dt>Solicitado em</dt><dd><?php echo esc_html( CLV_Booking::local( $visit->created_at )->format( 'd/m/Y H:i' ) ); ?></dd></div>
		</dl>
	</section>
	<div>
	<?php if ( $visit->outcome ) : $total = array_sum( array_map( 'floatval', wp_list_pluck( $deals, 'amount' ) ) ); ?>
	<section class="clva-panel">
		<div class="clva-panel-heading"><h2>Resultado</h2><button class="clva-text-button" type="button" data-open-dialog="clva-result"><?php echo 'deciding' === $visit->outcome ? 'Atualizar' : 'Editar'; ?></button></div>
		<?php if ( $deals ) : ?><ul class="clva-deals"><?php foreach ( $deals as $deal ) : ?><li><div><strong><?php echo esc_html( $deal->product_name ); ?></strong><small><?php echo esc_html( implode( ' · ', array_filter( array( CLV_Deals::kinds()[ $deal->kind ] ?? $deal->kind, $deal->product_code ) ) ) ); ?></small></div><span><?php echo esc_html( CLV_Deals::money( $deal->amount ) ); ?></span></li><?php endforeach; ?><?php if ( count( $deals ) > 1 && $total ) : ?><li class="clva-deals-total"><strong>Total</strong><span><?php echo esc_html( CLV_Deals::money( $total ) ); ?></span></li><?php endif; ?></ul><?php endif; ?>
		<?php if ( 'deciding' === $visit->outcome ) : ?><p>A cliente ainda está decidindo.</p><?php endif; ?>
		<?php if ( $visit->outcome_reason ) : ?><p>Motivo: <strong><?php echo esc_html( CLV_Deals::reasons()[ $visit->outcome_reason ] ?? $visit->outcome_reason ); ?></strong></p><?php endif; ?>
		<?php if ( $visit->outcome_notes ) : ?><p class="clva-help"><?php echo nl2br( esc_html( $visit->outcome_notes ) ); ?></p><?php endif; ?>
	</section>
	<?php endif; ?>
	<?php if ( 'cancelled' !== $visit->status ) : ?>
	<section class="clva-panel">
		<div class="clva-panel-heading"><h2>Reservas</h2><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-rentals', array( 'new' => 1, 'visita' => $visit->id ) ) ); ?>">Reservar peça</a></div>
		<?php if ( $undated && ! $visit->event_date ) : ?><p class="clva-help">Falta a data do evento para reservar o que foi alugado. Edite o resultado e preencha a data.</p><?php elseif ( ! $rentals ) : ?><p class="clva-help"><?php echo $undated ? 'O aluguel registrado ainda não tem reserva.' : 'Nenhuma peça reservada. Ao registrar um aluguel com a data do evento, a reserva é criada sozinha.'; ?></p><?php endif; ?>
		<?php if ( $rentals ) : ?><ul class="clva-deals"><?php foreach ( $rentals as $rental ) : $badge = CLV_Rentals::badge( $rental ); ?><li><div><strong><a href="<?php echo esc_url( self::url( 'clv-rentals', array( 'view' => $rental->id ) ) ); ?>"><?php echo esc_html( $rental->product_name ); ?></a></strong><small>Retirada e devolução: <?php echo esc_html( CLV_Rentals::period( $rental ) ); ?></small></div><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span></li><?php endforeach; ?></ul><?php endif; ?>
	</section>
	<?php endif; ?>
	<section class="clva-panel">
		<div class="clva-panel-heading"><h2>Peças para provar (<?php echo esc_html( count( $visit->products ) ); ?>)</h2><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-appointments', array( 'view' => $visit->id, 'editar' => 1 ) ) ); ?>">Mudar peças</a></div>
		<?php if ( ! $visit->products ) : ?><p class="clva-help">A cliente não escolheu peças antes da visita.</p><?php endif; ?>
		<ul class="clva-visit-products">
			<?php foreach ( $visit->products as $item ) : $image = wp_get_attachment_image( (int) get_post_meta( $item->product_id, '_thumbnail_id', true ), 'medium' ); $editable = in_array( get_post_status( $item->product_id ), array( 'publish', 'draft' ), true ); ?>
				<li class="clva-product-cell"><span class="clva-product-photo"><?php echo $image ?: self::icon( 'box' ); ?></span><div><?php if ( $editable ) : ?><a href="<?php echo esc_url( self::url( 'clv-products', array( 'edit' => $item->product_id ) ) ); ?>"><?php echo esc_html( $item->product_name ); ?></a><?php else : ?><strong><?php echo esc_html( $item->product_name ); ?></strong><?php endif; ?><small><?php echo esc_html( $item->product_code ?: 'Sem código' ); ?></small><?php if ( isset( $taken[ (int) $item->product_id ] ) ) : ?><small class="clva-taken">Na data do evento está <?php echo esc_html( CLV_Rentals::describe( $taken[ (int) $item->product_id ] ) ); ?></small><?php endif; ?></div></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php if ( $history ) : ?>
	<section class="clva-panel">
		<div class="clva-panel-heading"><h2>Outras visitas dela</h2></div>
		<ul class="clva-deals"><?php foreach ( $history as $other ) : $badge = CLV_Appointments::badge( $other ); ?><li><div><strong><a href="<?php echo esc_url( self::url( 'clv-appointments', array( 'view' => $other->id ) ) ); ?>"><?php echo esc_html( CLV_Appointments::when( $other->starts_at ) ); ?></a></strong><small><?php echo esc_html( $other->customer_name === $visit->customer_name ? ( $other->event_type ?: 'Evento não informado' ) : $other->customer_name ); ?></small></div><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span></li><?php endforeach; ?></ul>
	</section>
	<?php endif; ?>
	</div>
</div>
<?php if ( $can_register ) { include CLV_PATH . 'templates/admin/result-dialog.php'; } ?>
<?php if ( $movable ) : $except = $visit->id; ?>
<dialog class="clva-confirm clva-dialog" id="clva-reschedule" aria-labelledby="clva-reschedule-title" <?php if ( isset( $_GET['remarcar'] ) ) : ?>data-auto-open<?php endif; ?>><form class="clva-form" data-save="reschedule">
	<input type="hidden" name="id" value="<?php echo esc_attr( $visit->id ); ?>">
	<h2 id="clva-reschedule-title">Remarcar visita</h2><p class="clva-dialog-lead">Hoje está em <?php echo esc_html( CLV_Appointments::when( $visit->starts_at ) ); ?>. Ao salvar, a visita fica confirmada no novo horário<?php echo CLV_Settings::get()['notify_client'] && $visit->customer_email ? ' e a cliente recebe um e-mail' : ''; ?>.</p>
	<div class="clva-form-error" role="alert" hidden></div>
	<?php include CLV_PATH . 'templates/admin/schedule-fields.php'; ?>
	<div class="clva-dialog-actions"><button class="clva-button clva-button-outline" type="button" data-close-dialog>Voltar</button><button class="clva-button" type="submit">Remarcar</button></div>
</form></dialog>
<?php endif; ?>
