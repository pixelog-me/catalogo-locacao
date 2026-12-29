<?php defined( 'ABSPATH' ) || exit; ?>
<form class="clva-form" data-save="settings">
	<div class="clva-action-bar clva-action-bar-end"><button class="clva-button" type="submit"><?php echo self::icon( 'check' ); ?> Salvar configurações</button></div>
	<div class="clva-form-error" role="alert" hidden></div>
	<div class="clva-two-col">
		<section class="clva-panel">
			<div class="clva-panel-heading"><h2>Dias e horários</h2></div>
			<p class="clva-help clva-hours-help">Desligue os dias em que a loja não atende. Use o segundo período quando houver pausa.</p>
			<div class="clva-hours">
				<?php $hours = CLV_Settings::hours( $s ); foreach ( array( 1 => 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 0 => 'Domingo' ) as $day => $label ) : $ranges = $hours[ $day ]; $second = isset( $ranges[1] ); ?>
				<div class="clva-hours-row" data-day="<?php echo esc_attr( $day ); ?>">
					<label class="clva-hours-day"><input class="clva-switch" type="checkbox" data-open <?php checked( (bool) $ranges ); ?>><span><?php echo esc_html( $label ); ?></span></label>
					<div class="clva-hours-times" <?php if ( ! $ranges ) : ?>hidden<?php endif; ?>>
						<div data-range><input type="time" aria-label="<?php echo esc_attr( $label ); ?>, abre" value="<?php echo esc_attr( $ranges[0][0] ?? $s['opens'] ); ?>"><span>às</span><input type="time" aria-label="<?php echo esc_attr( $label ); ?>, fecha" value="<?php echo esc_attr( $ranges[0][1] ?? $s['closes'] ); ?>"></div>
						<div data-range data-second <?php if ( ! $second ) : ?>hidden<?php endif; ?>><input type="time" aria-label="<?php echo esc_attr( $label ); ?>, reabre" value="<?php echo esc_attr( $ranges[1][0] ?? '14:00' ); ?>"><span>às</span><input type="time" aria-label="<?php echo esc_attr( $label ); ?>, fecha no segundo período" value="<?php echo esc_attr( $ranges[1][1] ?? '18:00' ); ?>"></div>
						<button class="clva-text-button" type="button" data-toggle-second><?php echo $second ? 'Tirar pausa' : 'Adicionar pausa'; ?></button>
					</div>
					<span class="clva-hours-closed" <?php if ( $ranges ) : ?>hidden<?php endif; ?>>Fechado</span>
				</div>
				<?php endforeach; ?>
			</div>
			<button class="clva-text-button" type="button" data-copy-hours>Copiar segunda para terça a sexta</button>
		</section>
		<section class="clva-panel">
			<div class="clva-panel-heading"><h2>Aviso por e-mail</h2></div>
			<div class="clva-field"><label for="clva-notify-email">E-mails que recebem os agendamentos</label><input type="text" inputmode="email" id="clva-notify-email" name="notify_email" maxlength="500" value="<?php echo esc_attr( $s['notify_email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" aria-describedby="clva-notify-help"><p class="clva-help" id="clva-notify-help">Até 5 endereços, separados por vírgula.</p></div>
			<div class="clva-switch-row"><div><strong id="clva-notify-label">Avisar a loja a cada novo agendamento</strong><small>Chega com os dados da cliente e as peças escolhidas. O envio usa o WP Mail SMTP.</small></div><input class="clva-switch" type="checkbox" name="notify" value="1" aria-labelledby="clva-notify-label" <?php checked( $s['notify'] ); ?>></div>
			<div class="clva-switch-row"><div><strong id="clva-client-label">Enviar e-mails para a cliente</strong><small>Pedido recebido, visita confirmada e visita cancelada. Só quando ela informa o e-mail no agendamento.</small></div><input class="clva-switch" type="checkbox" name="notify_client" value="1" aria-labelledby="clva-client-label" <?php checked( $s['notify_client'] ); ?>></div>
		</section>
		<section class="clva-panel">
			<div class="clva-panel-heading"><div><h2>Reservas</h2><p>Dias em que a peça fica bloqueada além da data do evento.</p></div></div>
			<div class="clva-field-grid">
				<div class="clva-field"><label for="clva-rental-before">Dias antes</label><input required type="number" min="0" max="60" step="1" id="clva-rental-before" name="rental_before" value="<?php echo esc_attr( $s['rental_before'] ); ?>"><p class="clva-help">Ajustes e retirada.</p></div>
				<div class="clva-field"><label for="clva-rental-after">Dias depois</label><input required type="number" min="0" max="60" step="1" id="clva-rental-after" name="rental_after" value="<?php echo esc_attr( $s['rental_after'] ); ?>"><p class="clva-help">Devolução e limpeza.</p></div>
			</div>
			<p class="clva-help">Vale para as próximas reservas. Dá para mudar as datas em cada uma.</p>
		</section>
		<section class="clva-panel" data-accent>
			<div class="clva-panel-heading"><div><h2>Cor do painel</h2><p>Aparece nos botões, nos destaques e nos gráficos. Não muda o site.</p></div></div>
			<input type="hidden" name="accent" value="<?php echo esc_attr( $s['accent'] ); ?>">
			<div class="clva-colors"><?php foreach ( CLV_Settings::accents() as $color => $name ) : ?><button type="button" data-color="<?php echo esc_attr( $color ); ?>" style="--c:<?php echo esc_attr( $color ); ?>" aria-pressed="<?php echo $color === $s['accent'] ? 'true' : 'false'; ?>"><i></i><?php echo esc_html( $name ); ?></button><?php endforeach; ?><label class="<?php echo isset( CLV_Settings::accents()[ $s['accent'] ] ) ? '' : 'is-on'; ?>"><input type="color" value="<?php echo esc_attr( $s['accent'] ); ?>">Outra cor</label></div>
			<div class="clva-color-try"><span>Como fica:</span><span class="clva-button" aria-hidden="true"><?php echo self::icon( 'check' ); ?> Confirmar</span><span class="clva-button clva-button-outline" aria-hidden="true">Remarcar</span></div>
		</section>
		<section class="clva-panel">
			<div class="clva-panel-heading"><h2>Datas bloqueadas</h2></div>
			<div class="clva-field"><label for="clva-dates">Uma data por linha</label><textarea rows="6" id="clva-dates" name="blocked_dates" placeholder="25-12-2026&#10;01-01-2027" aria-describedby="clva-dates-help"><?php echo esc_textarea( CLV_Settings::display_blocked_dates( $s['blocked_dates'] ) ); ?></textarea><p class="clva-help" id="clva-dates-help">Use DD-MM-AAAA. Para bloquear um período, inclua cada dia.</p></div>
		</section>
	</div>
</form>
