<?php
defined( 'ABSPATH' ) || exit;
$editing = isset( $visit ) && $visit;
$settings = CLV_Settings::get();
$value = function ( $key ) use ( $editing, $visit ) { return $editing ? (string) $visit->$key : ''; };
$chosen = $editing ? array_map( 'intval', wp_list_pluck( $visit->products, 'product_id' ) ) : array();
$locked = $editing && CLV_Rentals::of( $visit->id );
$except = 0;
if ( $chosen ) { usort( $products, function ( $a, $b ) use ( $chosen ) { return array( ! in_array( $a->ID, $chosen, true ), $a->post_title ) <=> array( ! in_array( $b->ID, $chosen, true ), $b->post_title ); } ); }
?>
<form class="clva-form" data-save="visit" data-before="<?php echo esc_attr( $settings['rental_before'] ); ?>" data-after="<?php echo esc_attr( $settings['rental_after'] + $settings['rental_prep'] ); ?>">
	<input type="hidden" name="id" value="<?php echo esc_attr( $editing ? $visit->id : 0 ); ?>">
	<div class="clva-action-bar"><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-appointments', $editing ? array( 'view' => $visit->id ) : array() ) ); ?>">← <?php echo $editing ? 'Voltar à visita' : 'Todas as visitas'; ?></a><button class="clva-button" type="submit" data-main><?php echo self::icon( 'check' ); ?> <?php echo $editing ? 'Salvar alterações' : 'Marcar visita'; ?></button></div>
	<div class="clva-form-error" role="alert" hidden></div>
	<div class="clva-rental-grid">
		<div>
			<?php if ( ! $editing ) : ?>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Data e horário</h2></div>
				<?php include CLV_PATH . 'templates/admin/schedule-fields.php'; ?>
			</section>
			<?php endif; ?>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Evento</h2></div>
				<div class="clva-field-grid">
					<div class="clva-field"><label for="clva-visit-event">Tipo</label><select id="clva-visit-event" name="event_type"><option value="">Não informado</option><?php foreach ( CLV_Booking::EVENTS as $event ) : ?><option <?php selected( $value( 'event_type' ), $event ); ?>><?php echo esc_html( $event ); ?></option><?php endforeach; ?></select></div>
					<div class="clva-field"><label for="clva-visit-event-date">Data do evento</label><input type="date" id="clva-visit-event-date" name="event_date" value="<?php echo esc_attr( $value( 'event_date' ) ); ?>" min="<?php echo esc_attr( min( current_time( 'Y-m-d' ), $value( 'event_date' ) ?: '9999' ) ); ?>" <?php if ( $locked ) : ?>readonly<?php endif; ?>></div>
				</div>
				<?php if ( $locked ) : ?><p class="clva-help clva-return-help">Já existe peça reservada para esta data. Para mudar, abra a reserva ou edite o resultado.</p><?php endif; ?>
				<div class="clva-field"><label for="clva-visit-place">Local do evento</label><input type="text" id="clva-visit-place" name="event_place" maxlength="190" value="<?php echo esc_attr( $value( 'event_place' ) ); ?>"></div>
				<div class="clva-field"><label for="clva-visit-notes">Observações</label><textarea rows="3" id="clva-visit-notes" name="notes" maxlength="1000"><?php echo esc_textarea( $value( 'notes' ) ); ?></textarea></div>
			</section>
		</div>
		<section class="clva-panel">
			<div class="clva-panel-heading"><h2>Cliente</h2></div>
			<div class="clva-field"><label for="clva-visit-name">Nome <span>*</span></label><input required type="text" id="clva-visit-name" name="name" minlength="2" maxlength="190" autocomplete="off" value="<?php echo esc_attr( $value( 'customer_name' ) ); ?>"></div>
			<div class="clva-field"><label for="clva-visit-phone">WhatsApp com DDD <span>*</span></label><input required type="text" inputmode="tel" id="clva-visit-phone" name="phone" maxlength="40" autocomplete="off" value="<?php echo esc_attr( $value( 'customer_phone' ) ); ?>"></div>
			<div class="clva-field"><label for="clva-visit-email">E-mail</label><input type="email" id="clva-visit-email" name="email" maxlength="190" autocomplete="off" value="<?php echo esc_attr( $value( 'customer_email' ) ); ?>"></div>
			<?php if ( ! $editing ) : ?>
			<div class="clva-field"><label for="clva-visit-source">Como chegou</label><select id="clva-visit-source" name="source"><?php foreach ( CLV_Tracking::manual_sources() as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( 'whatsapp', $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></div>
			<p class="clva-help"><?php echo $settings['notify_client'] ? 'Com o e-mail preenchido, a cliente recebe a confirmação da visita.' : 'A cliente não recebe e-mail: esse aviso está desligado em Configurações.'; ?></p>
			<?php endif; ?>
		</section>
		<section class="clva-panel clva-rental-pieces">
			<div class="clva-panel-heading"><div><h2>Peças para provar</h2><p>Com a data do evento preenchida, o sistema avisa o que já está reservado.</p></div></div>
			<?php if ( ! $products ) : ?><p class="clva-help">Nenhuma peça no site.</p><?php else : ?>
			<div class="clva-field clva-pick-search"><label class="screen-reader-text" for="clva-visit-filter">Filtrar peças</label><input type="search" id="clva-visit-filter" placeholder="Nome ou código" data-filter-list="clva-visit-products"></div>
			<div class="clva-pick-grid" id="clva-visit-products"><?php foreach ( $products as $product ) : $image = wp_get_attachment_image( (int) get_post_meta( $product->ID, '_thumbnail_id', true ), 'medium', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?><label data-try><input type="checkbox" name="products[]" value="<?php echo esc_attr( $product->ID ); ?>" <?php checked( in_array( $product->ID, $chosen, true ) ); ?>><i><?php echo $image ?: self::icon( 'image' ); ?></i><span><?php echo esc_html( $product->post_title ); ?></span><em><?php echo esc_html( get_post_meta( $product->ID, '_clv_code', true ) ); ?></em><small></small></label><?php endforeach; ?></div>
			<?php endif; ?>
		</section>
	</div>
</form>
