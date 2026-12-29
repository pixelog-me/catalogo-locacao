<?php defined( 'ABSPATH' ) || exit; ?>
<form class="clva-form" data-save="settings">
	<div class="clva-action-bar clva-action-bar-end"><button class="clva-button" type="submit"><?php echo self::icon( 'check' ); ?> Salvar configurações</button></div>
	<div class="clva-form-error" role="alert" hidden></div>
	<div class="clva-settings">
		<div>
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
			<div class="clva-panel-heading"><div><h2>Reservas</h2><p>As datas que o sistema sugere a partir do dia do evento.</p></div></div>
			<div class="clva-field-grid clva-field-three">
				<?php foreach ( array( 'rental_before' => array( 'Retirada', 'dias antes do evento' ), 'rental_after' => array( 'Devolução', 'dias depois do evento' ), 'rental_prep' => array( 'Preparo', 'dias para limpar e ajustar' ) ) as $key => $label ) : ?>
				<div class="clva-field"><label for="clva-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label[0] ); ?></label><input required type="number" min="0" max="60" step="1" id="clva-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>"><p class="clva-help"><?php echo esc_html( $label[1] ); ?></p></div>
				<?php endforeach; ?>
			</div>
			<p class="clva-help">Vale para as próximas reservas. Dá para mudar em cada uma.</p>
		</section>
		</div>
		<div>
		<section class="clva-panel" data-closed-days data-today="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
			<div class="clva-panel-heading"><div><h2>Dias em que a loja não abre</h2><p>Feriados, férias ou folgas. Nesses dias, ninguém consegue marcar visita pelo site.</p></div></div>
			<input type="hidden" name="blocked_dates" value="<?php echo esc_attr( implode( ',', $s['blocked_dates'] ) ); ?>">
			<div class="clva-add-days">
				<div class="clva-field"><label for="clva-day-from">Dia</label><input type="date" id="clva-day-from" data-from></div>
				<div class="clva-field"><label for="clva-day-until">Até <small>(se for mais de um)</small></label><input type="date" id="clva-day-until" data-until disabled></div>
				<button class="clva-button clva-button-outline" type="button" data-add>Bloquear</button>
			</div>
			<p class="clva-unsaved" data-unsaved hidden>Falta salvar para valer. <button class="clva-text-button" type="submit">Salvar agora</button></p>
			<ul class="clva-entries" data-list aria-label="Dias bloqueados"></ul>
			<p class="clva-help" data-empty hidden>Nenhum dia bloqueado.</p>
			<p class="clva-help">Visitas que já estavam marcadas continuam na agenda.</p>
			<template data-row><li><div><strong></strong><small></small></div><button class="clva-remove" type="button"><?php echo self::icon( 'x' ); ?></button></li></template>
		</section>
		</div>
		<div>
		<section class="clva-panel" data-recipients>
			<div class="clva-panel-heading"><h2>Avisos por e-mail</h2></div>
			<div class="clva-switch-row"><div><strong id="clva-notify-label">Avisar a loja quando alguém marcar visita</strong><small>O e-mail chega com os dados da cliente e as peças que ela escolheu.</small></div><input class="clva-switch" type="checkbox" name="notify" value="1" aria-labelledby="clva-notify-label" <?php checked( $s['notify'] ); ?>></div>
			<div class="clva-recipients" data-when-on>
				<input type="hidden" name="notify_email" value="<?php echo esc_attr( $s['notify_email'] ); ?>">
				<label for="clva-new-email">Quem recebe o aviso</label>
				<ul class="clva-entries" data-list aria-label="E-mails que recebem o aviso"></ul>
				<p class="clva-help" data-empty hidden>Por enquanto, o aviso vai para <?php echo esc_html( get_option( 'admin_email' ) ); ?>. Adicione um e-mail para trocar.</p>
				<div class="clva-add-email" data-add-row><input type="text" inputmode="email" autocomplete="off" autocapitalize="none" spellcheck="false" id="clva-new-email" placeholder="nome@exemplo.com"><button class="clva-button clva-button-outline" type="button" data-add>Adicionar</button></div>
				<p class="clva-help" data-full hidden>Dá para avisar até 5 e-mails. Remova um para colocar outro.</p>
				<p class="clva-unsaved" data-unsaved hidden>Falta salvar para valer. <button class="clva-text-button" type="submit">Salvar agora</button></p>
				<template data-row><li><div><strong></strong><small></small></div><button class="clva-remove" type="button"><?php echo self::icon( 'x' ); ?></button></li></template>
			</div>
			<div class="clva-switch-row"><div><strong id="clva-client-label">Avisar a cliente sobre a visita dela</strong><small>Ela recebe um e-mail quando faz o pedido e quando a visita é confirmada, remarcada ou cancelada. Só funciona se ela tiver informado o e-mail.</small></div><input class="clva-switch" type="checkbox" name="notify_client" value="1" aria-labelledby="clva-client-label" <?php checked( $s['notify_client'] ); ?>></div>
		</section>
		</div>
	</div>
</form>
