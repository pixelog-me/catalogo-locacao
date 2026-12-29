<?php
defined( 'ABSPATH' ) || exit;
$next_statuses = CLV_Booking::next_statuses( $visit );
$can_register = CLV_Deals::can_register( $visit );
$next_statuses = array_values( array_diff( $next_statuses, array( 'completed' ) ) );
$movable = in_array( $visit->status, array( 'pending', 'confirmed', 'missed' ), true );
$labels = array( 'confirmed' => in_array( $visit->status, array( 'completed', 'missed' ), true ) ? 'Voltar para confirmado' : 'Confirmar visita', 'missed' => 'Não compareceu', 'cancelled' => 'Cancelar visita', 'pending' => 'Reabrir visita' );
?>
<div class="clva-action-bar">
	<a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-appointments' ) ); ?>">← Todos os agendamentos</a>
	<div class="clva-row-actions">
		<?php if ( $movable ) : ?><button class="clva-button clva-button-outline" type="button" data-open-dialog="clva-reschedule">Remarcar</button><?php endif; ?>
		<?php foreach ( array_reverse( $next_statuses ) as $next ) : ?>
			<button class="clva-button <?php echo in_array( $next, array( 'cancelled', 'missed' ), true ) || 'completed' === $visit->status ? 'clva-button-outline' : ''; ?>" type="button" data-visit-status="<?php echo esc_attr( $next ); ?>" data-id="<?php echo esc_attr( $visit->id ); ?>" <?php if ( 'completed' === $visit->status && $visit->outcome ) : ?>data-has-result<?php endif; ?>><?php echo esc_html( $labels[ $next ] ); ?></button>
		<?php endforeach; ?>
		<?php if ( $can_register && ! $visit->outcome ) : ?><button class="clva-button" type="button" data-open-dialog="clva-result"><?php echo 'completed' === $visit->status ? 'Registrar resultado' : 'Compareceu'; ?></button><?php endif; ?>
	</div>
</div>
<div class="clva-two-col">
	<section class="clva-panel">
		<div class="clva-panel-heading"><h2><?php echo esc_html( CLV_Appointments::when( $visit->starts_at ) ); ?></h2><?php $badge = CLV_Appointments::badge( $visit ); ?><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span></div>
		<dl class="clva-details">
			<div><dt>Cliente</dt><dd><?php echo esc_html( $visit->customer_name ); ?></dd></div>
			<div><dt>Telefone</dt><dd><?php echo esc_html( $visit->customer_phone ); ?> <a class="clva-text-link" href="<?php echo esc_url( CLV_Appointments::whatsapp( $visit->customer_phone ) ); ?>" target="_blank" rel="noopener noreferrer">Abrir WhatsApp</a></dd></div>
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
	<section class="clva-panel">
		<div class="clva-panel-heading"><h2>Peças para provar (<?php echo esc_html( count( $visit->products ) ); ?>)</h2></div>
		<?php if ( ! $visit->products ) : ?><p class="clva-help">A cliente não escolheu peças antes da visita.</p><?php endif; ?>
		<ul class="clva-visit-products">
			<?php foreach ( $visit->products as $item ) : $image = wp_get_attachment_image( (int) get_post_meta( $item->product_id, '_thumbnail_id', true ), 'medium' ); $editable = in_array( get_post_status( $item->product_id ), array( 'publish', 'draft' ), true ); ?>
				<li class="clva-product-cell"><span class="clva-product-photo"><?php echo $image ?: self::icon( 'box' ); ?></span><div><?php if ( $editable ) : ?><a href="<?php echo esc_url( self::url( 'clv-products', array( 'edit' => $item->product_id ) ) ); ?>"><?php echo esc_html( $item->product_name ); ?></a><?php else : ?><strong><?php echo esc_html( $item->product_name ); ?></strong><?php endif; ?><small><?php echo esc_html( $item->product_code ?: 'Sem código' ); ?></small></div></li>
			<?php endforeach; ?>
		</ul>
	</section>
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
