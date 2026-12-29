<?php defined( 'ABSPATH' ) || exit; ?>
<dialog class="clva-confirm clva-dialog" id="clva-return" aria-labelledby="clva-return-title">
	<h2 id="clva-return-title">Registrar devolução</h2>
	<form class="clva-form clva-dialog-form" data-save="rental-return">
		<fieldset class="clva-field"><legend>Como a peça voltou?</legend><ul class="clva-returned" data-return-list></ul></fieldset>
		<template data-return-row><li><label><input type="checkbox" checked><span></span></label><select aria-label="Como voltou"><?php foreach ( CLV_Rentals::states() as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></li></template>
		<div class="clva-field-grid">
			<div class="clva-field"><label for="clva-return-date">Voltou em</label><input required type="date" id="clva-return-date" name="date" max="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></div>
			<div class="clva-field"><label for="clva-return-free">Livre a partir de</label><input required type="date" id="clva-return-free" name="free_on"></div>
		</div>
		<p class="clva-help clva-return-help">Já conta os dias de preparo. Se der para alugar antes, mude a data.</p>
		<div class="clva-field"><label for="clva-return-notes">Observação</label><textarea rows="2" id="clva-return-notes" name="notes" maxlength="500" placeholder="Ex.: barra descosturada"></textarea></div>
		<div class="clva-form-error" role="alert" hidden></div>
		<div class="clva-dialog-actions"><button class="clva-button clva-button-outline" type="button" data-close-dialog>Voltar</button><button class="clva-button" type="submit"><?php echo self::icon( 'check' ); ?> Salvar devolução</button></div>
	</form>
</dialog>
