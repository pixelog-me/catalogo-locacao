<?php defined( 'ABSPATH' ) || exit; ?>
<div class="clva-field-grid" data-schedule data-except="<?php echo esc_attr( $except ); ?>" data-time="<?php echo esc_attr( $except || ! isset( $_GET['hora'] ) || ! is_string( $_GET['hora'] ) ? '' : sanitize_text_field( wp_unslash( $_GET['hora'] ) ) ); ?>">
	<div class="clva-field"><label for="clva-visit-date">Data <span>*</span></label><input required type="date" id="clva-visit-date" name="date" value="<?php echo esc_attr( ! $except && isset( $_GET['data'] ) && CLV_Rentals::is_date( $_GET['data'] ) ? $_GET['data'] : '' ); ?>" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></div>
	<div class="clva-field"><label for="clva-visit-slot">Horário <span>*</span></label><select required id="clva-visit-slot" name="slot" disabled><option value="">Escolha a data</option></select></div>
	<div class="clva-field" data-other-time hidden><label for="clva-visit-time">Outro horário <span>*</span></label><input type="time" id="clva-visit-time" name="time"></div>
</div>
<p class="clva-help" data-schedule-help>Aparecem os horários livres do dia. Para encaixar fora deles, escolha “Outro horário”.</p>
