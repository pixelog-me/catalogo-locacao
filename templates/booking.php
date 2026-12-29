<?php
/** Visit request. Shared by the catalog dialog and [agendamento_visita]. Expects $id. */
defined( 'ABSPATH' ) || exit;
$field = function ( $name ) use ( $id ) { return esc_attr( $id . 'visit-' . $name ); };
?>
<div class="clv-booking" data-clv-booking data-api="<?php echo esc_url( rest_url( CLV_Catalog::API . '/' ) ); ?>">
	<aside class="clv-booking-side">
		<h2 id="<?php echo $field( 'title' ); ?>">Agendar visita</h2>
		<p class="clv-booking-when" hidden><?php echo CLV_Catalog::icon( 'calendar' ); ?><span></span></p>
		<p class="clv-booking-count"></p>
		<ul class="clv-booking-items"></ul>
	</aside>
	<form class="clv-booking-form" novalidate>
		<ol class="clv-steps"><li aria-current="step">Seus dados</li><li>Data e horário</li><li>Confirmar</li></ol>
		<div class="clv-booking-body">
			<section data-step tabindex="-1" aria-label="Seus dados">
				<div class="clv-fields">
					<div class="clv-field clv-field-wide"><label for="<?php echo $field( 'name' ); ?>">Nome</label><input id="<?php echo $field( 'name' ); ?>" name="name" type="text" maxlength="190" autocomplete="name" aria-required="true"></div>
					<div class="clv-field"><label for="<?php echo $field( 'phone' ); ?>">Telefone ou WhatsApp</label><input id="<?php echo $field( 'phone' ); ?>" name="phone" type="tel" maxlength="20" autocomplete="tel" placeholder="(00) 00000-0000" aria-required="true"></div>
					<div class="clv-field"><label for="<?php echo $field( 'email' ); ?>">E-mail <span>opcional</span></label><input id="<?php echo $field( 'email' ); ?>" name="email" type="email" maxlength="190" autocomplete="email"></div>
					<div class="clv-field"><label for="<?php echo $field( 'event' ); ?>">Qual é o evento? <span>opcional</span></label><span class="clv-select"><select id="<?php echo $field( 'event' ); ?>" name="event_type"><option value="">Selecione</option><?php foreach ( CLV_Booking::EVENTS as $event ) : ?><option><?php echo esc_html( $event ); ?></option><?php endforeach; ?></select><?php echo CLV_Catalog::icon( 'chevron-down' ); ?></span></div>
					<div class="clv-field"><label for="<?php echo $field( 'date' ); ?>">Data do evento <span>opcional</span></label><input id="<?php echo $field( 'date' ); ?>" name="event_date" type="date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></div>
					<div class="clv-field clv-field-wide"><label for="<?php echo $field( 'place' ); ?>">Local do evento <span>opcional</span></label><input id="<?php echo $field( 'place' ); ?>" name="event_place" type="text" maxlength="190"></div>
					<div class="clv-field clv-field-wide"><label for="<?php echo $field( 'notes' ); ?>">Observações <span>opcional</span></label><textarea id="<?php echo $field( 'notes' ); ?>" name="notes" rows="3" maxlength="1000"></textarea></div>
				</div>
				<div class="clv-trap" aria-hidden="true"><label>Não preencha <input name="website" type="text" tabindex="-1" autocomplete="off"></label></div>
			</section>
			<section data-step tabindex="-1" aria-label="Data e horário" hidden>
				<p class="clv-agenda-status" role="status"></p>
				<button class="clv-btn clv-btn-line clv-agenda-retry" type="button" hidden>Tentar novamente</button>
				<div class="clv-agenda" hidden>
					<div class="clv-calendar">
						<div class="clv-calendar-head"><button class="clv-icon-btn clv-prev" type="button" aria-label="Mês anterior"><?php echo CLV_Catalog::icon( 'chevron-left' ); ?></button><strong aria-live="polite"></strong><button class="clv-icon-btn clv-next" type="button" aria-label="Próximo mês"><?php echo CLV_Catalog::icon( 'chevron-right' ); ?></button></div>
						<div class="clv-weekdays" aria-hidden="true"><span>D</span><span>S</span><span>T</span><span>Q</span><span>Q</span><span>S</span><span>S</span></div>
						<div class="clv-days"></div>
					</div>
					<div class="clv-times" aria-live="polite"></div>
				</div>
			</section>
			<section data-step tabindex="-1" aria-label="Confirmar" hidden><dl class="clv-specs clv-review"></dl><p class="clv-booking-note">Escolher peças para provar não reserva a locação.</p></section>
			<section class="clv-booking-done" tabindex="-1" hidden><span class="clv-done-mark"><?php echo CLV_Catalog::icon( 'check' ); ?></span><h3>Visita solicitada</h3><p></p></section>
		</div>
		<p class="clv-booking-error" role="alert" hidden></p>
		<div class="clv-booking-actions"><button class="clv-btn clv-btn-line clv-back" type="button">Voltar</button><button class="clv-btn clv-btn-solid clv-forward" type="submit">Continuar</button></div>
	</form>
</div>
