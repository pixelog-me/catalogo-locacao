<?php
defined( 'ABSPATH' ) || exit;
$trash = 'trash' === $status;
$pick = $query->posts && ! $trash;
$options = function ( $items, $current ) { foreach ( $items as $value => $label ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( (string) $current, (string) $value, false ) . '>' . esc_html( $label ) . '</option>'; } };
$names = array();
foreach ( $tree as $item ) { $names[ $item['id'] ] = ( $item['parent'] ? $tree[ $item['parent'] ]['name'] . ' › ' : '' ) . $item['name']; }
$filtered = array_diff_key( $kept, array( 'q' => 1 ) );
?>
<div class="clva-action-bar"><nav class="clva-tabs" aria-label="Situação das peças"><?php foreach ( array( 'all' => 'Todas', 'site' => 'No site', 'off' => 'Fora do site', 'draft' => 'Rascunhos', 'trash' => 'Lixeira' ) as $value => $label ) : ?><a <?php if ( $status === $value ) : ?>aria-current="page"<?php endif; ?> href="<?php echo esc_url( self::url( 'clv-products', array( 'status' => $value ) + $kept ) ); ?>"><?php echo esc_html( $label ); ?></a><?php endforeach; ?></nav><a class="clva-button" href="<?php echo esc_url( self::url( 'clv-products', array( 'new' => 1 ) ) ); ?>"><?php echo self::icon( 'plus' ); ?> Nova peça</a></div>
<section class="clva-panel clva-table-panel">
	<form method="get" class="clva-piece-tools">
		<input type="hidden" name="page" value="clv-products"><input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
		<div class="clva-search"><label class="screen-reader-text" for="clva-search">Pesquisar peças</label><input type="search" id="clva-search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="Nome ou código"><button class="clva-button clva-button-outline" type="submit">Buscar</button></div>
		<div class="clva-piece-filters">
			<?php if ( $tree ) : ?><select name="categoria" aria-label="Categoria" data-submit-on-change><?php $options( array( '' => 'Categoria: todas', 'sem' => 'Sem categoria' ) + $names, $loose ? 'sem' : ( $category ?: '' ) ); ?></select><?php endif; ?>
			<?php if ( $colors ) : ?><select name="cor" aria-label="Cor" data-submit-on-change><?php $options( array( '' => 'Cor: todas' ) + array_combine( $colors, $colors ), $color ); ?></select><?php endif; ?>
			<?php if ( $sizes ) : ?><select name="tamanho" aria-label="Tamanho" data-submit-on-change><?php $options( array( '' => 'Tamanho: todos' ) + array_combine( $sizes, $sizes ), $size ); ?></select><?php endif; ?>
			<select name="falta" aria-label="Fotos" data-submit-on-change><?php $options( array( '' => 'Fotos: todas', 'foto' => 'Sem foto' ), $issue ); ?></select>
			<?php if ( $filtered ) : ?><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-products', array_filter( array( 'status' => $status, 'q' => $search ) ) ) ); ?>">Limpar filtros</a><?php endif; ?>
		</div>
		<span><?php echo esc_html( $query->found_posts . ( 1 === (int) $query->found_posts ? ' peça' : ' peças' ) ); ?></span>
	</form>
	<div class="clva-table-scroll"><table class="clva-table clva-pieces">
		<thead><tr><?php if ( $pick ) : ?><th class="clva-pick"><input type="checkbox" data-pick-all aria-label="Marcar todas desta página"></th><?php endif; ?><th>Peça</th><th>Cor e tamanho</th><th>Preço</th><th>Disponibilidade</th><th><span class="screen-reader-text">Ações</span></th></tr></thead>
		<tbody>
		<?php if ( ! $query->posts ) : ?><tr><td colspan="6"><div class="clva-empty"><?php echo self::icon( 'box' ); ?><h3><?php echo $trash ? 'Nenhuma peça na lixeira' : 'Nenhuma peça encontrada'; ?></h3><p><?php echo $trash ? 'As peças excluídas ficam aqui antes de sair de vez.' : ( $kept || 'all' !== $status ? 'Tente outra busca ou limpe os filtros.' : 'Comece cadastrando as peças da sua coleção.' ); ?></p></div></td></tr><?php endif; ?>
		<?php
		foreach ( $query->posts as $item ) :
			$title = $item->post_title ?: 'Sem título';
			$situation = CLV_Products::situation( $item );
			$price = get_post_meta( $item->ID, '_clv_price', true );
			$free = $availability[ $item->ID ];
			$tag = 'site' === $situation ? ( CLV_Categories::concealed( $item ) ? 'Categoria escondida' : '' ) : array( 'off' => 'Fora do site', 'draft' => 'Rascunho', 'trash' => '' )[ $situation ];
			$image = wp_get_attachment_image( (int) get_post_meta( $item->ID, '_thumbnail_id', true ), 'thumbnail', false, array( 'alt' => '' ) );
			$detail = implode( ' · ', array_filter( array( get_post_meta( $item->ID, '_clv_code', true ) ?: 'Sem código', implode( ', ', array_column( CLV_Categories::of( $item ), 'name' ) ) ) ) );
			?>
			<tr>
				<?php if ( $pick ) : ?><td class="clva-pick"><input type="checkbox" data-pick value="<?php echo esc_attr( $item->ID ); ?>" aria-label="Marcar <?php echo esc_attr( $title ); ?>"></td><?php endif; ?>
				<td><div class="clva-product-cell"><span class="clva-product-photo"><?php echo $image ?: self::icon( 'image' ); ?></span><div><?php if ( $trash ) : ?><strong><?php echo esc_html( $title ); ?></strong><?php else : ?><a href="<?php echo esc_url( self::url( 'clv-products', array( 'edit' => $item->ID ) ) ); ?>"><?php echo esc_html( $title ); ?></a><?php endif; ?><small><?php echo esc_html( $detail ); ?></small><?php if ( $tag ) : ?><span class="clva-status clva-piece-tag"><?php echo esc_html( $tag ); ?></span><?php endif; ?></div></div></td>
				<td class="clva-tones"><?php $tones = CLV_Products::listed( $item->ID, 'color' ); foreach ( $tones as $name ) : if ( CLV_Products::tone( $name ) ) : ?><i style="--c:<?php echo esc_attr( CLV_Products::tone( $name ) ); ?>"></i><?php endif; endforeach; ?><?php echo esc_html( implode( ' · ', array_filter( array( implode( ', ', $tones ), implode( ', ', CLV_Products::sort_sizes( CLV_Products::listed( $item->ID, 'size' ) ) ) ), 'strlen' ) ) ?: '—' ); ?></td>
				<td class="clva-nowrap"><?php echo '' === $price ? 'Sob consulta' : esc_html( self::money( (float) $price ) ); ?></td>
				<td class="clva-free"><?php if ( $trash ) : ?>—<?php else : ?><span class="clva-status <?php echo esc_attr( $free[1] ); ?>"><?php echo esc_html( $free[0] ); ?></span><?php if ( $free[2] ) : ?><small><?php echo esc_html( $free[2] ); ?></small><?php endif; ?><?php endif; ?></td>
				<td><div class="clva-row-actions"><?php if ( $trash ) : ?><button class="clva-text-button" type="button" data-product-op="restore" data-id="<?php echo esc_attr( $item->ID ); ?>">Restaurar</button><?php else : ?><a class="clva-text-link" href="<?php echo esc_url( self::url( 'clv-products', array( 'edit' => $item->ID ) ) ); ?>">Editar</a><button class="clva-more-button" type="button" popovertarget="clva-menu-<?php echo esc_attr( $item->ID ); ?>" aria-label="Mais ações para <?php echo esc_attr( $title ); ?>" title="Mais ações"><?php echo self::icon( 'ellipsis' ); ?></button><div class="clva-menu" id="clva-menu-<?php echo esc_attr( $item->ID ); ?>" popover><button type="button" data-product-op="<?php echo 'site' === $situation ? 'deactivate' : 'activate'; ?>" data-id="<?php echo esc_attr( $item->ID ); ?>"><?php echo 'site' === $situation ? 'Tirar do site' : 'Colocar no site'; ?></button><a href="<?php echo esc_url( self::url( 'clv-products', array( 'new' => 1, 'copiar' => $item->ID ) ) ); ?>">Duplicar</a><a href="<?php echo esc_url( self::url( 'clv-rentals', array( 'new' => 1, 'peca' => $item->ID ) ) ); ?>">Reservar</a><button class="is-danger" type="button" data-product-op="trash" data-id="<?php echo esc_attr( $item->ID ); ?>">Mover para a lixeira</button></div><?php endif; ?></div></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
	<?php if ( $query->max_num_pages > 1 ) : ?><nav class="clva-pagination" aria-label="Paginação das peças"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', self::url( 'clv-products', array_map( 'rawurlencode', array( 'status' => $status ) + $kept ) ) ), 'format' => '', 'current' => $page, 'total' => $query->max_num_pages, 'prev_text' => 'Anterior', 'next_text' => 'Próxima' ) ) ); ?></nav><?php endif; ?>
</section>
<?php if ( $pick ) : $here = $category ? $tree[ $category ]['name'] : ''; ?>
<div class="clva-picked" data-picked data-from="<?php echo esc_attr( $category ); ?>" role="region" aria-label="Peças marcadas" hidden><strong data-picked-count aria-live="polite"></strong><button class="clva-text-button" type="button" data-pick-clear>Desmarcar</button><?php if ( $tree ) : ?><button class="clva-button" type="button" data-open-dialog="clva-organize"><?php echo self::icon( 'category' ); ?> Organizar</button><?php endif; ?><button class="clva-more-button" type="button" popovertarget="clva-menu-picked" aria-label="Mais ações para as peças marcadas" title="Mais ações"><?php echo self::icon( 'ellipsis' ); ?></button><div class="clva-menu" id="clva-menu-picked" popover><button type="button" data-bulk-op="activate">Colocar no site</button><button type="button" data-bulk-op="deactivate">Tirar do site</button><button class="is-danger" type="button" data-bulk-op="trash">Mover para a lixeira</button></div></div>
<?php if ( $tree ) : ?>
<dialog class="clva-confirm clva-dialog" id="clva-organize" aria-labelledby="clva-organize-title">
	<h2 id="clva-organize-title">Organizar peças</h2>
	<form class="clva-form clva-dialog-form" data-save="product-categories">
		<fieldset class="clva-field"><legend>O que você quer fazer?</legend><div class="clva-choice"><?php foreach ( array( 'add' => array( 'Adicionar', 'As peças entram na categoria e continuam nas que já têm.' ), 'move' => array( 'Mover', $here ? "As peças saem de $here e vão para a categoria escolhida." : 'As peças saem das categorias atuais e ficam só na escolhida.' ), 'remove' => array( 'Tirar', 'As peças saem da categoria escolhida e continuam no sistema.' ) ) as $value => $choice ) : ?><label><input type="radio" name="operation" value="<?php echo esc_attr( $value ); ?>" data-help="<?php echo esc_attr( $choice[1] ); ?>" <?php checked( 'add', $value ); ?>><span><?php echo esc_html( $choice[0] ); ?></span></label><?php endforeach; ?></div><p class="clva-help" data-operation-help></p></fieldset>
		<div class="clva-field"><label for="clva-organize-category">Categoria</label><select id="clva-organize-category" name="category" required><?php $options( array( '' => 'Escolha' ) + $names, '' ); ?></select></div>
		<div class="clva-form-error" role="alert" hidden></div>
		<div class="clva-dialog-actions"><button class="clva-button clva-button-outline" type="button" data-close-dialog>Cancelar</button><button class="clva-button" type="submit"><?php echo self::icon( 'check' ); ?> Aplicar</button></div>
	</form>
</dialog>
<?php endif; endif; ?>
