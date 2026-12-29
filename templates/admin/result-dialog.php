<?php
defined( 'ABSPATH' ) || exit;
$chosen = array_map( 'intval', wp_list_pluck( $visit->products, 'product_id' ) );
$catalog = get_posts( array( 'post_type' => CLV_Products::TYPE, 'post_status' => 'publish', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) );
$known = array();
foreach ( $visit->products as $item ) { if ( CLV_Products::TYPE === get_post_type( $item->product_id ) ) { $known[ (int) $item->product_id ] = $item->product_name; } }
$groups = array( 'Escolhidas para a visita' => $known, 'Outras do catálogo' => array() );
foreach ( $catalog as $product ) { if ( ! isset( $known[ $product->ID ] ) ) { $code = get_post_meta( $product->ID, '_clv_code', true ); $groups['Outras do catálogo'][ $product->ID ] = $product->post_title . ( $code ? ' · ' . $code : '' ); } }
foreach ( $deals as $deal ) { if ( $deal->product_id && ! isset( $groups['Escolhidas para a visita'][ $deal->product_id ] ) && ! isset( $groups['Outras do catálogo'][ $deal->product_id ] ) && CLV_Products::TYPE === get_post_type( $deal->product_id ) ) { $groups['Outras do catálogo'][ (int) $deal->product_id ] = $deal->product_name; } }
$row = function ( $deal ) use ( $groups ) { ?>
	<div class="clva-deal" data-deal>
		<div class="clva-field"><label>Peça <select data-deal-product><option value="">Escolha</option><?php foreach ( $groups as $label => $options ) : if ( ! $options ) { continue; } ?><optgroup label="<?php echo esc_attr( $label ); ?>"><?php foreach ( $options as $id => $name ) : ?><option value="<?php echo esc_attr( $id ); ?>" <?php selected( (int) $deal->product_id, $id ); ?>><?php echo esc_html( $name ); ?></option><?php endforeach; ?></optgroup><?php endforeach; ?><option value="0" <?php selected( '0' === (string) $deal->product_id && $deal->product_name ); ?>>Fora do catálogo</option></select></label></div>
		<div class="clva-field" data-deal-name <?php if ( $deal->product_id || ! $deal->product_name ) : ?>hidden<?php endif; ?>><label>Nome da peça <input type="text" maxlength="190" value="<?php echo esc_attr( $deal->product_id ? '' : $deal->product_name ); ?>"></label></div>
		<div class="clva-field-grid">
			<div class="clva-field"><label>Tipo <select data-deal-kind><?php foreach ( CLV_Deals::kinds() as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $deal->kind, $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label></div>
			<div class="clva-field"><label>Valor (R$) <input type="text" inputmode="decimal" maxlength="15" placeholder="1.500,00" data-deal-amount value="<?php echo esc_attr( null === $deal->amount ? '' : number_format( (float) $deal->amount, 2, ',', '.' ) ); ?>"></label></div>
		</div>
		<button class="clva-text-button clva-text-danger" type="button" data-remove-deal>Remover peça</button>
	</div>
<?php };
$blank = (object) array( 'product_id' => 1 === count( $known ) ? key( $known ) : '', 'product_name' => '', 'kind' => key( CLV_Deals::kinds() ), 'amount' => null );
$empty = (object) array( 'product_id' => '', 'product_name' => '', 'kind' => key( CLV_Deals::kinds() ), 'amount' => null );
?>
<dialog class="clva-confirm clva-dialog clva-result" id="clva-result" aria-labelledby="clva-result-title" <?php if ( isset( $_GET['resultado'] ) ) : ?>data-auto-open<?php endif; ?>><form class="clva-form" data-save="result">
	<input type="hidden" name="id" value="<?php echo esc_attr( $visit->id ); ?>">
	<h2 id="clva-result-title">Como terminou a visita?</h2><p class="clva-dialog-lead"><?php echo esc_html( $visit->customer_name . ' · ' . CLV_Appointments::when( $visit->starts_at ) ); ?></p>
	<div class="clva-form-error" role="alert" hidden></div>
	<fieldset class="clva-choice"><legend class="screen-reader-text">Resultado</legend><?php foreach ( CLV_Deals::outcomes() as $value => $label ) : ?><label><input required type="radio" name="outcome" value="<?php echo esc_attr( $value ); ?>" <?php checked( $visit->outcome, $value ); ?>><span><?php echo esc_html( $label ); ?></span></label><?php endforeach; ?></fieldset>
	<fieldset data-result-for="won" class="clva-result-part">
		<legend>O que ela levou</legend>
		<div data-deals><?php foreach ( $deals ?: array( $blank ) as $deal ) { $row( $deal ); } ?></div>
		<button class="clva-text-button" type="button" data-add-deal><?php echo self::icon( 'plus' ); ?> Adicionar outra peça</button>
		<template><?php $row( $empty ); ?></template>
		<p class="clva-deal-total" data-deal-total aria-live="polite"></p>
	</fieldset>
	<fieldset data-result-for="lost" class="clva-result-part"><legend class="screen-reader-text">Motivo</legend><div class="clva-field"><label for="clva-result-reason">Motivo principal</label><select required id="clva-result-reason" name="reason"><option value="">Escolha</option><?php foreach ( CLV_Deals::reasons() as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $visit->outcome_reason, $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></div></fieldset>
	<fieldset data-result-for="won deciding" class="clva-result-part"><legend class="screen-reader-text">Evento</legend><div class="clva-field"><label for="clva-result-event">Data do evento</label><input type="date" id="clva-result-event" name="event_date" value="<?php echo esc_attr( $visit->event_date ); ?>"><p class="clva-help">Com a data preenchida, as peças alugadas ficam reservadas.</p></div></fieldset>
	<fieldset data-result-for="won deciding lost" class="clva-result-part"><legend class="screen-reader-text">Observação</legend><div class="clva-field"><label for="clva-result-notes">Observação da equipe</label><textarea rows="3" id="clva-result-notes" name="notes" maxlength="500"><?php echo esc_textarea( $visit->outcome_notes ); ?></textarea></div></fieldset>
	<div class="clva-dialog-actions"><button class="clva-button clva-button-outline" type="button" data-close-dialog>Voltar</button><button class="clva-button" type="submit">Salvar resultado</button></div>
</form></dialog>
