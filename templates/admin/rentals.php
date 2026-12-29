<?php
defined( 'ABSPATH' ) || exit;
$link = function ( $changes ) use ( $tab, $search ) {
	return self::url( 'clv-rentals', array_filter( array_merge( array( 'status' => $tab, 'q' => $search ), $changes ) ) );
};
$photos = function ( $rows ) {
	echo '<span class="clva-stack">';
	foreach ( array_slice( $rows, 0, 3 ) as $row ) { echo '<span class="clva-product-photo">' . ( wp_get_attachment_image( (int) get_post_meta( $row->product_id, '_thumbnail_id', true ), 'thumbnail', false, array( 'alt' => '' ) ) ?: self::icon( 'box' ) ) . '</span>'; }
	echo '</span>';
};
$cards = array( 'late' => array( 'Atrasadas', 'return_on' ), 'pickups' => array( 'Para retirar hoje', 'starts_on' ), 'returns' => array( 'Para devolver hoje', 'return_on' ) );
$active = array_filter( $today );
?>
<div class="clva-action-bar"><?php self::rental_views( 'list' ); ?><a class="clva-button" href="<?php echo esc_url( self::url( 'clv-rentals', array( 'new' => 1 ) ) ); ?>"><?php echo self::icon( 'plus' ); ?> Nova reserva</a></div>
<?php if ( $active ) : ?>
<div class="clva-today">
	<?php foreach ( $cards as $key => $card ) : if ( ! $today[ $key ] ) { continue; } ?>
	<section class="clva-panel <?php echo 'late' === $key ? 'is-late' : ''; ?>">
		<div class="clva-panel-heading"><h2><?php echo esc_html( $card[0] ); ?></h2><b><?php echo esc_html( count( $today[ $key ] ) ); ?></b></div>
		<ul><?php foreach ( $today[ $key ] as $rows ) : $rental = $rows[0]; $date = $rental->{$card[1]}; ?><li>
			<?php $photos( $rows ); ?>
			<div><a href="<?php echo esc_url( self::url( 'clv-rentals', array( 'view' => $rental->id ) ) ); ?>"><?php echo esc_html( $rental->customer_name ); ?></a><small><?php echo esc_html( CLV_Rentals::names( $rows ) ); ?></small><?php if ( $date < current_time( 'Y-m-d' ) ) : ?><small class="clva-taken">Era <?php echo esc_html( CLV_Rentals::when( $date ) ); ?></small><?php endif; ?></div>
			<div class="clva-row-actions"><?php self::rental_actions( $rows, 'hoje' ); ?></div>
		</li><?php endforeach; ?></ul>
	</section>
	<?php endforeach; ?>
</div>
<?php else : ?>
<p class="clva-quiet"><?php echo self::icon( 'circle-check' ); ?><span>Nada para retirar ou devolver hoje.<?php if ( $next ) : ?> A próxima é a <?php echo 'out' === $next[0]->status ? 'devolução' : 'retirada'; ?> de <a href="<?php echo esc_url( self::url( 'clv-rentals', array( 'view' => $next[0]->id ) ) ); ?>"><?php echo esc_html( $next[0]->customer_name ); ?></a>, <?php echo esc_html( CLV_Rentals::when( 'out' === $next[0]->status ? $next[0]->return_on : $next[0]->starts_on ) ); ?>.<?php endif; ?></span></p>
<?php endif; ?>
<nav class="clva-tabs clva-tabs-gap" aria-label="Situação das reservas">
	<?php foreach ( CLV_Rentals::tabs() as $value => $label ) : if ( in_array( $value, array( 'late', 'cancelled' ), true ) && ! $result['counts'][ $value ] && $tab !== $value ) { continue; } ?>
		<a <?php if ( $tab === $value ) : ?>aria-current="page"<?php endif; ?> href="<?php echo esc_url( $link( array( 'status' => $value ) ) ); ?>"><?php echo esc_html( $label ); ?> <span><?php echo esc_html( $result['counts'][ $value ] ); ?></span></a>
	<?php endforeach; ?>
</nav>
<section class="clva-panel clva-table-panel">
	<form method="get" class="clva-table-tools">
		<input type="hidden" name="page" value="clv-rentals"><input type="hidden" name="status" value="<?php echo esc_attr( $tab ); ?>">
		<div class="clva-search"><label class="screen-reader-text" for="clva-search">Pesquisar reservas</label><input type="search" id="clva-search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="Cliente, peça ou código"><button class="clva-button clva-button-outline" type="submit">Buscar</button></div>
	</form>
	<?php if ( ! $result['entries'] ) : ?>
		<div class="clva-empty"><?php echo self::icon( 'calendar-check' ); ?><h3>Nenhuma reserva aqui</h3><?php if ( '' !== $search ) : ?><p>Tente outra busca.</p><?php elseif ( 'active' === $tab ) : ?><p>Ao registrar um aluguel no resultado da visita, com a data do evento, a reserva aparece sozinha.</p><?php endif; ?></div>
	<?php else : ?>
	<div class="clva-table-scroll"><table class="clva-table clva-rentals"><thead><tr><th>Cliente</th><th>Evento</th><th>Retirada</th><th>Devolução</th><th>Situação</th><th><span class="screen-reader-text">Ações</span></th></tr></thead><tbody>
		<?php foreach ( $result['entries'] as $rows ) : $rental = $rows[0]; $badge = CLV_Rentals::badge( $rental ); $states = array_unique( array_filter( wp_list_pluck( $rows, 'return_state' ), function ( $state ) { return $state && 'ok' !== $state; } ) ); ?>
		<tr>
			<td><div class="clva-product-cell"><?php $photos( $rows ); ?><div><a href="<?php echo esc_url( self::url( 'clv-rentals', array( 'view' => $rental->id ) ) ); ?>"><?php echo esc_html( $rental->customer_name ); ?></a><small><?php echo esc_html( CLV_Rentals::names( $rows ) ); ?></small></div></div></td>
			<td class="clva-nowrap" data-label="Evento"><?php echo esc_html( CLV_Rentals::day( $rental->event_date ) ); ?></td>
			<td class="clva-nowrap" data-label="Retirada"><?php echo esc_html( CLV_Rentals::short( $rental->picked_on ?: $rental->starts_on ) ); ?></td>
			<td class="clva-nowrap" data-label="Devolução"><?php echo esc_html( CLV_Rentals::short( $rental->returned_on ?: $rental->return_on ) ); ?></td>
			<td><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span><?php foreach ( $states as $state ) : ?><small class="clva-taken clva-state"><?php echo esc_html( CLV_Rentals::states()[ $state ] ?? '' ); ?></small><?php endforeach; ?></td>
			<td><div class="clva-row-actions"><?php self::rental_actions( $rows, 'lista' ); ?></div></td>
		</tr>
		<?php endforeach; ?>
	</tbody></table></div>
	<?php endif; ?>
	<?php if ( $result['pages'] > 1 ) : ?><nav class="clva-pagination" aria-label="Paginação das reservas"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', $link( array_filter( array( 'q' => rawurlencode( $search ) ) ) ) ), 'format' => '', 'current' => $result['page'], 'total' => $result['pages'], 'prev_text' => 'Anterior', 'next_text' => 'Próxima' ) ) ); ?></nav><?php endif; ?>
</section>
<?php include CLV_PATH . 'templates/admin/rental-return.php'; ?>
