<?php
defined( 'ABSPATH' ) || exit;
$except = 0;
?>
<form class="clva-form" data-save="visit">
	<div class="clva-action-bar"><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-appointments' ) ); ?>">← Todos os agendamentos</a><button class="clva-button" type="submit"><?php echo self::icon( 'check' ); ?> Agendar visita</button></div>
	<div class="clva-form-error" role="alert" hidden></div>
	<div class="clva-two-col">
		<div>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Data e horário</h2></div>
				<?php include CLV_PATH . 'templates/admin/schedule-fields.php'; ?>
			</section>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Cliente</h2></div>
				<div class="clva-field-grid">
					<div class="clva-field"><label for="clva-visit-name">Nome <span>*</span></label><input required type="text" id="clva-visit-name" name="name" minlength="2" maxlength="190" autocomplete="off"></div>
					<div class="clva-field"><label for="clva-visit-phone">Telefone com DDD <span>*</span></label><input required type="text" inputmode="tel" id="clva-visit-phone" name="phone" maxlength="40" autocomplete="off"></div>
					<div class="clva-field"><label for="clva-visit-email">E-mail</label><input type="email" id="clva-visit-email" name="email" maxlength="190" autocomplete="off"></div>
					<div class="clva-field"><label for="clva-visit-source">Como chegou</label><select id="clva-visit-source" name="source"><?php foreach ( CLV_Tracking::manual_sources() as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( 'whatsapp', $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></div>
				</div>
				<p class="clva-help"><?php echo CLV_Settings::get()['notify_client'] ? 'Com o e-mail preenchido, a cliente recebe a confirmação da visita.' : 'O envio de e-mails para a cliente está desligado em Configurações.'; ?></p>
			</section>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Evento</h2></div>
				<div class="clva-field-grid">
					<div class="clva-field"><label for="clva-visit-event">Tipo</label><select id="clva-visit-event" name="event_type"><option value="">Não informado</option><?php foreach ( CLV_Booking::EVENTS as $event ) : ?><option><?php echo esc_html( $event ); ?></option><?php endforeach; ?></select></div>
					<div class="clva-field"><label for="clva-visit-event-date">Data do evento</label><input type="date" id="clva-visit-event-date" name="event_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></div>
				</div>
				<div class="clva-field"><label for="clva-visit-place">Local do evento</label><input type="text" id="clva-visit-place" name="event_place" maxlength="190"></div>
				<div class="clva-field"><label for="clva-visit-notes">Observações</label><textarea rows="4" id="clva-visit-notes" name="notes" maxlength="1000"></textarea></div>
			</section>
		</div>
		<section class="clva-panel">
			<div class="clva-panel-heading"><h2>Peças para provar</h2></div>
			<?php if ( ! $products ) : ?><p class="clva-help">Nenhuma peça publicada.</p><?php else : ?>
			<div class="clva-field"><label class="screen-reader-text" for="clva-visit-filter">Filtrar peças</label><input type="search" id="clva-visit-filter" placeholder="Nome ou código" data-filter-list="clva-visit-products"></div>
			<div class="clva-check-list" id="clva-visit-products"><?php foreach ( $products as $product ) : $code = get_post_meta( $product->ID, '_clv_code', true ); ?><label><input type="checkbox" name="products[]" value="<?php echo esc_attr( $product->ID ); ?>"><?php echo esc_html( $product->post_title . ( $code ? ' · ' . $code : '' ) ); ?></label><?php endforeach; ?></div>
			<?php endif; ?>
		</section>
	</div>
</form>
