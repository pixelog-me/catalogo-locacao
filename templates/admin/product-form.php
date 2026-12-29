<?php
defined( 'ABSPATH' ) || exit;
$meta = function ( $key ) use ( $source ) { return $source ? (string) get_post_meta( $source->ID, '_clv_' . $key, true ) : ''; };
$my_colors = $source ? CLV_Products::listed( $source->ID, 'color' ) : array();
$my_sizes = $source ? CLV_Products::listed( $source->ID, 'size' ) : array();
$known = array();
foreach ( array_merge( $colors, array_keys( CLV_Products::palette() ) ) as $index => $name ) {
	$key = CLV_Products::plain( $name );
	if ( ! isset( $known[ $key ] ) ) { $known[ $key ] = array( 'name' => $name, 'tone' => CLV_Products::tone( $name ), 'used' => $index < count( $colors ) ); }
}
$chips = array_map( function ( $name ) { return array( 'name' => $name, 'tone' => CLV_Products::tone( $name ) ); }, $my_colors );
$size_options = CLV_Products::split( array_merge( $sizes, $my_sizes, array( '34', '36', '38', '40', '42', '44', '46', '48', '50', 'PP', 'P', 'M', 'G', 'GG' ) ), 'size' );
$photos = $id ? array_values( array_filter( array_unique( array_map( 'absint', array_merge( array( get_post_meta( $id, '_thumbnail_id', true ) ), (array) get_post_meta( $id, '_clv_gallery', true ) ) ) ), 'wp_attachment_is_image' ) ) : array();
$tile = function ( $photo = 0 ) { ?>
	<li data-photo="<?php echo esc_attr( $photo ); ?>"><?php echo $photo ? wp_get_attachment_image( $photo, 'medium', false, array( 'alt' => '', 'draggable' => 'false', 'loading' => 'lazy' ) ) : '<img alt="" draggable="false">'; ?><b>Capa</b><button class="clva-photo-cover" type="button" data-photo-cover>Virar capa</button><button class="clva-photo-remove" type="button" data-photo-remove aria-label="Remover foto" title="Remover foto"><?php echo self::icon( 'x' ); ?></button><span><button type="button" data-photo-move="-1" aria-label="Mover foto para antes" title="Mover para antes"><?php echo self::icon( 'chevron-left' ); ?></button><button type="button" data-photo-move="1" aria-label="Mover foto para depois" title="Mover para depois"><?php echo self::icon( 'chevron-right' ); ?></button></span></li>
<?php };
?>
<form class="clva-form" data-save="product" data-new-url="<?php echo esc_url( self::url( 'clv-products', array( 'new' => 1 ) ) ); ?>">
	<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
	<div class="clva-action-bar">
		<a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-products' ) ); ?>">← Voltar às peças</a>
		<div class="clva-head-end"><?php if ( $id ) : ?><a class="clva-button clva-button-outline" href="<?php echo esc_url( self::url( 'clv-products', array( 'new' => 1, 'copiar' => $id ) ) ); ?>"><?php echo self::icon( 'copy' ); ?> Duplicar</a><?php endif; ?><button class="clva-button clva-button-outline" type="submit" data-then="new">Salvar e cadastrar outra</button><button class="clva-button" type="submit" data-main><?php echo self::icon( 'check' ); ?> Salvar peça</button></div>
	</div>
	<?php if ( ! $id && $source ) : ?><div class="clva-alert"><?php echo self::icon( 'info' ); ?><p>Esta é uma cópia de <strong><?php echo esc_html( $source->post_title ); ?></strong>. Falta colocar o código e as fotos. Ela só é criada quando você salvar.</p></div><?php endif; ?>
	<div class="clva-form-error" role="alert" hidden></div>
	<div class="clva-editor-grid">
		<div>
			<section class="clva-panel" data-photos data-upload="<?php echo esc_url( rest_url( 'wp/v2/media' ) ); ?>" data-limit="<?php echo esc_attr( wp_max_upload_size() ); ?>">
				<div class="clva-panel-heading"><div><h2>Fotos</h2><p>A primeira é a capa. Arraste ou use as setas para mudar a ordem.</p></div></div>
				<input type="hidden" name="photos" value="<?php echo esc_attr( implode( ',', $photos ) ); ?>">
				<ul class="clva-photos" data-photo-list><?php foreach ( $photos as $photo ) { $tile( $photo ); } ?></ul>
				<label class="clva-drop" data-drop><input type="file" accept="image/jpeg,image/png,image/webp" multiple><?php echo self::icon( 'image' ); ?><span><b>Adicionar fotos</b><small>Escolha várias de uma vez ou arraste para cá</small></span></label>
				<button class="clva-text-button clva-library" type="button" data-library>Escolher entre as fotos já enviadas</button>
				<template data-photo-row><?php $tile(); ?></template>
			</section>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Informações da peça</h2></div>
				<div class="clva-field"><label for="clva-title">Nome da peça <span>*</span></label><input type="text" required maxlength="190" id="clva-title" name="title" value="<?php echo esc_attr( $source->post_title ?? '' ); ?>" placeholder="Ex.: Vestido longo de cetim"></div>
				<div class="clva-field-grid">
					<div class="clva-field"><label for="clva-code">Código</label><input type="text" maxlength="100" id="clva-code" name="code" value="<?php echo esc_attr( $id ? $meta( 'code' ) : '' ); ?>" placeholder="O mesmo da etiqueta" autocomplete="off" data-code aria-describedby="clva-code-note"><p class="clva-help clva-taken" id="clva-code-note" role="status" hidden></p></div>
					<div class="clva-field"><label for="clva-price">Preço do aluguel (R$)</label><input type="number" min="0" max="99999999.99" step="0.01" id="clva-price" name="price" value="<?php echo esc_attr( $meta( 'price' ) ); ?>" placeholder="Vazio mostra “Sob consulta”"></div>
				</div>
				<div class="clva-field" data-colors data-known="<?php echo esc_attr( wp_json_encode( array_values( $known ) ) ); ?>">
					<label for="clva-color">Cor</label>
					<input type="hidden" name="colors" value="<?php echo esc_attr( wp_json_encode( $chips ) ); ?>">
					<div class="clva-combo"><ul data-chips></ul><input type="text" id="clva-color" maxlength="100" autocomplete="off" placeholder="Escolha ou escreva" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="clva-color-list" aria-describedby="clva-color-note"><div class="clva-color-list" id="clva-color-list" role="listbox" aria-label="Cores" hidden></div></div>
					<p class="clva-help" id="clva-color-note" role="status" data-color-note>As cores viram filtro no site. Dá para colocar mais de uma.</p>
				</div>
				<fieldset class="clva-field" data-sizes><legend>Tamanho</legend>
					<div class="clva-size-grid" data-size-list><?php foreach ( $size_options as $size ) : ?><label><input type="checkbox" name="sizes[]" value="<?php echo esc_attr( $size ); ?>" <?php checked( in_array( $size, $my_sizes, true ) ); ?>><span><?php echo esc_html( $size ); ?></span></label><?php endforeach; ?></div>
					<div class="clva-size-new"><input type="text" maxlength="100" aria-label="Outro tamanho" placeholder="Outro tamanho" autocomplete="off"><button class="clva-button clva-button-outline" type="button">Adicionar</button></div>
				</fieldset>
				<div class="clva-field"><label for="clva-description">Descrição</label><textarea rows="5" maxlength="20000" id="clva-description" name="description" placeholder="Tecido, detalhes e acabamento"><?php echo esc_textarea( html_entity_decode( $source->post_content ?? '', ENT_QUOTES, 'UTF-8' ) ); ?></textarea></div>
			</section>
		</div>
		<aside>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Situação</h2></div>
				<div class="clva-situations" role="radiogroup" aria-label="Situação da peça"><?php foreach ( array( 'site' => array( 'No site', 'As clientes veem no catálogo.' ), 'off' => array( 'Fora do site', 'Só a equipe vê e pode reservar.' ), 'draft' => array( 'Rascunho', 'Cadastro ainda incompleto.' ) ) as $value => $label ) : ?><label><input type="radio" name="situation" value="<?php echo esc_attr( $value ); ?>" <?php checked( $situation, $value ); ?>><span><strong><?php echo esc_html( $label[0] ); ?></strong><small><?php echo esc_html( $label[1] ); ?></small></span></label><?php endforeach; ?></div>
				<?php if ( $id && 'site' === $situation && CLV_Categories::concealed( $source ) ) : ?><p class="clva-help clva-taken">Ela não aparece agora, porque está só em categoria escondida.</p><?php endif; ?>
			</section>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Categorias</h2></div>
				<div class="clva-check-list"><?php foreach ( $tree as $category ) : ?><label <?php if ( $category['parent'] ) : ?>class="clva-sub"<?php endif; ?>><input type="checkbox" name="categories[]" value="<?php echo esc_attr( $category['id'] ); ?>" <?php checked( in_array( $category['id'], $selected, true ) ); ?>> <span><?php echo esc_html( $category['name'] ); ?><?php if ( $category['concealed'] ) : ?> <small>(escondida do site)</small><?php endif; ?></span></label><?php endforeach; ?></div>
				<a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-categories' ) ); ?>">Gerenciar categorias <?php echo self::icon( 'arrow' ); ?></a>
			</section>
			<section class="clva-panel clva-preview" data-preview>
				<div class="clva-panel-heading"><h2>Como fica no site</h2></div>
				<div class="clva-preview-card"><i data-preview-photo><?php echo self::icon( 'image' ); ?></i><strong data-preview-name></strong><small data-preview-meta></small><b data-preview-price></b></div>
				<p class="clva-missing" role="status" data-missing></p>
			</section>
			<?php if ( $id ) : $rentals = CLV_Rentals::of_product( $id ); ?>
			<section class="clva-panel">
				<div class="clva-panel-heading"><h2>Reservas</h2><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-rentals', array( 'new' => 1, 'peca' => $id ) ) ); ?>">Reservar</a></div>
				<?php if ( ! $rentals ) : ?><p class="clva-help">Nenhuma reserva daqui para frente.</p><?php else : ?><ul class="clva-deals"><?php foreach ( $rentals as $rental ) : $badge = CLV_Rentals::badge( $rental ); ?><li><div><strong><a href="<?php echo esc_url( self::url( 'clv-rentals', array( 'view' => $rental->id ) ) ); ?>"><?php echo esc_html( CLV_Rentals::period( $rental ) ); ?></a></strong><small><?php echo esc_html( $rental->customer_name ); ?></small></div><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span></li><?php endforeach; ?></ul><?php endif; ?>
			</section>
			<?php endif; ?>
		</aside>
	</div>
</form>
