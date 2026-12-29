<?php
defined( 'ABSPATH' ) || exit;
$pieces = function ( $count ) { return 1 === $count ? '1 peça' : $count . ' peças'; };
$row = function ( $item ) use ( &$row, $tree, $summary, $pieces ) {
	$info = $summary[ $item['id'] ];
	$link = CLV_Categories::link( $item );
	$url = self::url( 'clv-products', array( 'categoria' => $item['id'] ) );
	$badge = $item['concealed'] ? array( 'Escondida do site', '' ) : ( $info['live'] ? array( 'No site', 'clva-status-active' ) : array( 'Sem peças no site', '' ) );
	$image = $info['image'] ? wp_get_attachment_image( $info['image'], 'thumbnail', false, array( 'alt' => '' ) ) : '';
	?>
	<li data-category="<?php echo esc_attr( $item['id'] ); ?>" data-name="<?php echo esc_attr( $item['name'] ); ?>" data-parent="<?php echo esc_attr( $item['parent'] ); ?>" data-visible="<?php echo $item['hidden'] ? '0' : '1'; ?>" data-pieces="<?php echo esc_attr( $info['all'] ); ?>" data-children="<?php echo esc_attr( count( $item['children'] ) ); ?>">
		<div class="clva-category">
			<span class="clva-grip" data-grip title="Arraste para mudar a ordem" aria-hidden="true"><?php echo self::icon( 'grip' ); ?></span>
			<span class="clva-product-photo"><?php echo $image ?: self::icon( 'category' ); ?></span>
			<div class="clva-category-name"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $item['name'] ); ?></a><small><?php echo esc_html( $pieces( $info['all'] ) . ( $info['live'] !== $info['all'] && ! $item['concealed'] ? ', ' . $info['live'] . ' no site' : '' ) ); ?></small></div>
			<span class="clva-status <?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span>
			<div class="clva-category-actions">
				<span class="clva-arrows"><button type="button" data-move="-1" aria-label="Subir <?php echo esc_attr( $item['name'] ); ?>" title="Subir"><?php echo self::icon( 'chevron-up' ); ?></button><button type="button" data-move="1" aria-label="Descer <?php echo esc_attr( $item['name'] ); ?>" title="Descer"><?php echo self::icon( 'chevron-down' ); ?></button></span>
				<?php if ( $link && ! $item['concealed'] && $info['live'] ) : ?><button class="clva-button clva-button-outline clva-button-s" type="button" data-copy="<?php echo esc_url( $link ); ?>"><?php echo self::icon( 'link' ); ?> Copiar link</button><?php endif; ?>
				<a class="clva-button clva-button-outline clva-button-s" href="<?php echo esc_url( $url ); ?>">Ver peças</a>
				<button class="clva-button clva-button-outline clva-button-s" type="button" data-edit-category>Editar</button>
			</div>
		</div>
		<?php if ( $item['children'] ) : ?><ul data-order="<?php echo esc_attr( $item['id'] ); ?>"><?php foreach ( $item['children'] as $child ) { $row( $tree[ $child ] ); } ?></ul><?php endif; ?>
	</li>
	<?php
};
$main = array_filter( $tree, function ( $item ) { return ! $item['parent']; } );
?>
<div class="clva-action-bar"><p class="clva-help"><?php echo count( $tree ) > 1 ? 'A ordem daqui é a mesma do site. Use as setas para mudar<span class="clva-drag-hint"> ou arraste pelos pontinhos</span>.' : ''; ?></p><button class="clva-button" type="button" data-new-category><?php echo self::icon( 'plus' ); ?> Nova categoria</button></div>
<section class="clva-panel clva-table-panel">
	<?php if ( ! $tree ) : ?>
	<div class="clva-empty"><?php echo self::icon( 'category' ); ?><h3>Nenhuma categoria ainda</h3><p>Crie a primeira para as clientes filtrarem o catálogo.</p></div>
	<?php else : ?>
	<ul class="clva-categories" data-order="0"><?php foreach ( $main as $item ) { $row( $item ); } ?></ul>
	<?php endif; ?>
	<?php if ( $loose ) : ?><a class="clva-loose" href="<?php echo esc_url( self::url( 'clv-products', array( 'categoria' => 'sem' ) ) ); ?>"><?php echo self::icon( 'info' ); ?><span><?php echo esc_html( 1 === $loose ? '1 peça está sem categoria' : $loose . ' peças estão sem categoria' ); ?></span><b>Organizar</b></a><?php endif; ?>
</section>
<dialog class="clva-confirm clva-dialog" id="clva-category-dialog" aria-labelledby="clva-category-title">
	<h2 id="clva-category-title">Nova categoria</h2>
	<form class="clva-form clva-dialog-form" data-save="category">
		<input type="hidden" name="id" value="0">
		<div class="clva-field"><label for="clva-category-name">Nome</label><input type="text" required maxlength="100" id="clva-category-name" name="name" placeholder="Ex.: Vestidos de festa" autocomplete="off"></div>
		<div class="clva-field"><label for="clva-category-parent">Fica dentro de outra?</label><select id="clva-category-parent" name="parent"><option value="0">Não, é uma categoria principal</option><?php foreach ( $main as $item ) : ?><option value="<?php echo esc_attr( $item['id'] ); ?>"><?php echo esc_html( 'Dentro de ' . $item['name'] ); ?></option><?php endforeach; ?></select><p class="clva-help" data-has-children hidden>Ela tem subcategorias, por isso continua como principal.</p></div>
		<div class="clva-switch-row"><div><strong id="clva-category-visible">Mostrar no site</strong><small>Desligada, a categoria some do site, junto com as peças que estão só nela.</small></div><input class="clva-switch" type="checkbox" name="visible" value="1" checked aria-labelledby="clva-category-visible"></div>
		<div class="clva-form-error" role="alert" hidden></div>
		<div class="clva-dialog-actions"><button class="clva-text-button clva-text-danger clva-push" type="button" data-delete-category hidden>Excluir ou juntar</button><button class="clva-button clva-button-outline" type="button" data-close-dialog>Cancelar</button><button class="clva-button" type="submit"><?php echo self::icon( 'check' ); ?> Salvar</button></div>
	</form>
</dialog>
<dialog class="clva-confirm clva-dialog" id="clva-category-delete" aria-labelledby="clva-category-delete-title">
	<h2 id="clva-category-delete-title">Excluir categoria?</h2>
	<form class="clva-form clva-dialog-form" data-save="category-delete">
		<input type="hidden" name="id" value="0">
		<p class="clva-dialog-lead" data-delete-text></p>
		<div class="clva-field"><label for="clva-category-to">Para onde vão as peças?</label><select id="clva-category-to" name="to" required><option value="">Escolha</option><option value="0">Nenhuma categoria</option><?php foreach ( $tree as $item ) : ?><option value="<?php echo esc_attr( $item['id'] ); ?>"><?php echo esc_html( ( $item['parent'] ? $tree[ $item['parent'] ]['name'] . ' › ' : '' ) . $item['name'] ); ?></option><?php endforeach; ?></select></div>
		<div class="clva-form-error" role="alert" hidden></div>
		<div class="clva-dialog-actions"><button class="clva-button clva-button-outline" type="button" data-close-dialog>Cancelar</button><button class="clva-button clva-button-danger" type="submit">Excluir categoria</button></div>
	</form>
</dialog>
