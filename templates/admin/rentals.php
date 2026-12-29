<?php
defined( 'ABSPATH' ) || exit;
$link = function ( $changes ) use ( $tab, $search ) {
	return self::url( 'clv-rentals', array_filter( array_merge( array( 'status' => $tab, 'q' => $search ), $changes ) ) );
};
$actions = array( 'out' => 'Retirou', 'returned' => 'Devolveu' );
?>
<div class="clva-action-bar"><nav class="clva-tabs" aria-label="Situação das reservas">
	<?php foreach ( CLV_Rentals::tabs() as $value => $label ) : if ( in_array( $value, array( 'late', 'cancelled' ), true ) && ! $result['counts'][ $value ] && $tab !== $value ) { continue; } ?>
		<a <?php if ( $tab === $value ) : ?>aria-current="page"<?php endif; ?> href="<?php echo esc_url( $link( array( 'status' => $value ) ) ); ?>"><?php echo esc_html( $label ); ?> <span><?php echo esc_html( $result['counts'][ $value ] ); ?></span></a>
	<?php endforeach; ?>
</nav><a class="clva-button" href="<?php echo esc_url( self::url( 'clv-rentals', array( 'new' => 1 ) ) ); ?>"><?php echo self::icon( 'plus' ); ?> Nova reserva</a></div>
<section class="clva-panel clva-table-panel">
	<form method="get" class="clva-table-tools">
		<input type="hidden" name="page" value="clv-rentals"><input type="hidden" name="status" value="<?php echo esc_attr( $tab ); ?>">
		<div class="clva-search"><?php echo self::icon( 'search' ); ?><label class="screen-reader-text" for="clva-search">Pesquisar reservas</label><input type="search" id="clva-search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="Cliente, peça ou código"><button class="clva-button clva-button-outline" type="submit">Buscar</button></div>
	</form>
	<?php if ( ! $result['rentals'] ) : ?>
		<div class="clva-empty"><?php echo self::icon( 'calendar-check' ); ?><h3>Nenhuma reserva aqui.</h3><?php if ( 'active' === $tab && '' === $search ) : ?><p>Ao registrar um aluguel no resultado da visita, com a data do evento, a reserva aparece sozinha.</p><?php endif; ?></div>
	<?php else : ?>
	<div class="clva-table-scroll"><table class="clva-table"><thead><tr><th scope="col">Peça</th><th scope="col">Cliente</th><th scope="col">Evento</th><th scope="col">Bloqueada</th><th scope="col">Situação</th><th scope="col"><span class="screen-reader-text">Ações</span></th></tr></thead><tbody>
		<?php foreach ( $result['rentals'] as $rental ) : $badge = CLV_Rentals::badge( $rental ); $url = self::url( 'clv-rentals', array( 'view' => $rental->id ) ); $image = wp_get_attachment_image( (int) get_post_meta( $rental->product_id, '_thumbnail_id', true ), 'thumbnail' ); ?>
		<tr>
			<td><div class="clva-product-cell"><span class="clva-product-photo"><?php echo $image ?: self::icon( 'box' ); ?></span><div><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $rental->product_name ); ?></a><small><?php echo esc_html( $rental->product_code ?: 'Sem código' ); ?></small></div></div></td>
			<td><?php echo esc_html( $rental->customer_name ); ?></td>
			<td class="clva-nowrap" data-label="Evento"><strong><?php echo esc_html( CLV_Rentals::day( $rental->event_date ) ); ?></strong></td>
			<td class="clva-nowrap" data-label="Bloqueada"><?php echo esc_html( CLV_Rentals::period( $rental ) ); ?></td>
			<td><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span></td>
			<td><div class="clva-row-actions"><?php foreach ( array( 'reserved' => 'out', 'out' => 'returned' ) as $from => $to ) : if ( $from === $rental->status ) : ?><button class="clva-text-button" type="button" data-rental-status="<?php echo esc_attr( $to ); ?>" data-id="<?php echo esc_attr( $rental->id ); ?>"><?php echo esc_html( $actions[ $to ] ); ?></button><?php endif; endforeach; ?><a class="clva-text-link" href="<?php echo esc_url( $url ); ?>">Abrir</a></div></td>
		</tr>
		<?php endforeach; ?>
	</tbody></table></div>
	<?php endif; ?>
	<?php if ( $result['pages'] > 1 ) : ?><nav class="clva-pagination" aria-label="Paginação das reservas"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', $link( array() ) ), 'format' => '', 'current' => $result['page'], 'total' => $result['pages'], 'prev_text' => 'Anterior', 'next_text' => 'Próxima' ) ) ); ?></nav><?php endif; ?>
</section>
