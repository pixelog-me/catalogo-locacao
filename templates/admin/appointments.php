<?php
defined( 'ABSPATH' ) || exit;
$link = function ( $changes ) use ( $status, $period, $search ) {
	return self::url( 'clv-appointments', array_filter( array_merge( array( 'status' => $status, 'period' => $period, 'q' => rawurlencode( $search ) ), $changes ) ) );
};
$tabs = array( 'all' => 'Todas', 'pending' => 'Para responder', 'confirmed' => 'Confirmadas', 'completed' => 'Concluídas', 'missed' => 'Não vieram', 'cancelled' => 'Canceladas', 'deciding' => 'Decidindo', 'overdue' => 'Sem resultado' );
$cards = array(
	'pending' => array( 'Pedidos para responder', $link( array( 'status' => 'pending', 'period' => 'upcoming', 'q' => '' ) ) ),
	'today' => array( 'Visitas de hoje', $link( array( 'status' => 'all', 'period' => 'today', 'q' => '' ) ) ),
	'overdue' => array( 'Falta dizer como foi', $link( array( 'status' => 'overdue', 'q' => '' ) ) ),
);
$active = array_filter( wp_list_pluck( $desk, 'total' ) );
if ( $figure ) {
	$back = self::url( 'clv-stats', array( 'periodo' => $figure_args['periodo'], 'ver' => in_array( $figure_args['numeros'], array( 'fechamentos', 'sem-valor', 'realizadas' ), true ) && ! $figure_args['origem'] && ! $figure_args['campanha'] ? 'resumo' : 'clientes' ) );
	$link = function () use ( $figure_args ) { return self::url( 'clv-appointments', array_map( 'rawurlencode', array_filter( $figure_args ) ) ); };
}
?>
<?php if ( $figure ) : ?>
<div class="clva-action-bar"><p class="clva-figure-name"><b><?php echo esc_html( $figure['title'] ); ?></b> <span><?php echo esc_html( $figure['name'] . ' · ' . CLV_Stats::plural( $result['counts']['all'], 'visita', 'visitas' ) ); ?></span></p><a class="clva-button clva-button-outline" href="<?php echo esc_url( $back ); ?>"><?php echo self::icon( 'chevron-left' ); ?> Voltar para Estatísticas</a></div>
<?php else : ?>
<div class="clva-action-bar"><?php self::visit_views( 'list' ); ?><a class="clva-button" href="<?php echo esc_url( self::url( 'clv-appointments', array( 'new' => 1 ) ) ); ?>"><?php echo self::icon( 'plus' ); ?> Nova visita</a></div>
<?php if ( $active ) : ?>
<div class="clva-today">
	<?php foreach ( $cards as $key => $card ) : if ( ! $desk[ $key ]['total'] ) { continue; } ?>
	<section class="clva-panel">
		<div class="clva-panel-heading"><h2><?php echo esc_html( $card[0] ); ?></h2><b><?php echo esc_html( $desk[ $key ]['total'] ); ?></b></div>
		<ul><?php foreach ( array_slice( $desk[ $key ]['visits'], 0, 3 ) as $visit ) : ?><li>
			<?php self::visit_photos( $desk[ $key ]['pieces'][ $visit->id ] ?? array() ); ?>
			<div><a href="<?php echo esc_url( self::url( 'clv-appointments', array( 'view' => $visit->id ) ) ); ?>"><?php echo esc_html( $visit->customer_name ); ?></a><small><?php echo esc_html( CLV_Appointments::soon( $visit->starts_at ) ); ?></small></div>
			<div class="clva-row-actions"><?php self::visit_actions( $visit, $key ); ?></div>
		</li><?php endforeach; ?></ul>
		<?php if ( $desk[ $key ]['total'] > 3 ) : ?><a class="clva-today-all" href="<?php echo esc_url( $card[1] ); ?>">Ver todas (<?php echo esc_html( $desk[ $key ]['total'] ); ?>)</a><?php endif; ?>
	</section>
	<?php endforeach; ?>
</div>
<?php else : ?>
<p class="clva-quiet"><?php echo self::icon( 'circle-check' ); ?><span>Nenhuma visita hoje e nada para responder.</span></p>
<?php endif; ?>
<nav class="clva-tabs clva-tabs-gap" aria-label="Situação das visitas">
	<?php foreach ( $tabs as $value => $label ) : if ( in_array( $value, array( 'overdue', 'missed', 'deciding', 'cancelled' ), true ) && ! $result['counts'][ $value ] && $status !== $value ) { continue; } ?>
		<a <?php if ( $status === $value ) : ?>aria-current="page"<?php endif; ?> href="<?php echo esc_url( $link( array( 'status' => $value ) ) ); ?>"><?php echo esc_html( $label ); ?> <span><?php echo esc_html( $result['counts'][ $value ] ); ?></span></a>
	<?php endforeach; ?>
</nav>
<?php if ( 'overdue' === $status ) : ?><p class="clva-help clva-list-note">Visitas que já passaram e estão sem resultado. Diga o que aconteceu em cada uma.</p><?php elseif ( 'deciding' === $status ) : ?><p class="clva-help clva-list-note">Clientes que vieram e ainda não decidiram. Bom momento para retomar o contato.</p><?php endif; ?>
<?php endif; ?>
<section class="clva-panel clva-table-panel">
	<?php if ( ! $figure ) : ?><form method="get" class="clva-table-tools">
		<input type="hidden" name="page" value="clv-appointments"><input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
		<div class="clva-search"><label class="screen-reader-text" for="clva-search">Pesquisar visitas</label><input type="search" id="clva-search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="Nome, telefone ou e-mail"><button class="clva-button clva-button-outline" type="submit">Buscar</button></div>
		<div class="clva-period" <?php if ( in_array( $status, array( 'overdue', 'deciding' ), true ) ) : ?>hidden<?php endif; ?>><label class="screen-reader-text" for="clva-period">Período</label><select id="clva-period" name="period" data-submit-on-change><?php foreach ( CLV_Appointments::periods() as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $period, $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></div>
	</form><?php endif; ?>
	<?php if ( ! $result['visits'] ) : ?>
		<div class="clva-empty"><?php echo self::icon( 'calendar' ); ?><h3>Nenhuma visita aqui</h3><?php if ( ! $figure && ( '' !== $search || 'upcoming' === $period ) ) : ?><p><?php echo '' !== $search ? 'Tente outra busca.' : 'Mostrando só as próximas. Mude o período para ver as anteriores.'; ?></p><?php endif; ?></div>
	<?php else : ?>
	<div class="clva-table-scroll"><table class="clva-table clva-rentals"><thead><tr><th>Cliente</th><th>Visita</th><th>Evento</th><th>Situação</th><th><span class="screen-reader-text">Ações</span></th></tr></thead><tbody>
		<?php foreach ( $result['visits'] as $visit ) : $names = $result['products'][ $visit->id ] ?? array(); $start = CLV_Booking::local( $visit->starts_at ); $badge = CLV_Appointments::badge( $visit ); ?>
		<tr>
			<td><div class="clva-product-cell" title="<?php echo esc_attr( implode( ', ', $names ) ); ?>"><?php self::visit_photos( $result['pieces'][ $visit->id ] ?? array() ); ?><div><a href="<?php echo esc_url( self::url( 'clv-appointments', array( 'view' => $visit->id ) ) ); ?>"><?php echo esc_html( $visit->customer_name ); ?></a><small><?php echo esc_html( $visit->customer_phone . ( $names ? ' · ' . count( $names ) . ( 1 === count( $names ) ? ' peça' : ' peças' ) : '' ) ); ?></small></div></div></td>
			<td class="clva-nowrap"><strong><?php echo esc_html( $start->format( 'd/m/Y' ) ); ?></strong><small><?php echo esc_html( CLV_Appointments::weekday( $start ) . ', ' . $start->format( 'H:i' ) ); ?></small></td>
			<td class="clva-nowrap"><?php echo esc_html( $visit->event_type ?: '—' ); ?><?php if ( $visit->event_date ) : ?><small><?php echo esc_html( CLV_Rentals::day( $visit->event_date ) ); ?></small><?php endif; ?></td>
			<td><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span></td>
			<td><div class="clva-row-actions"><?php self::visit_actions( $visit, 'lista' ); ?></div></td>
		</tr>
		<?php endforeach; ?>
	</tbody></table></div>
	<?php endif; ?>
	<?php if ( $result['pages'] > 1 ) : ?><nav class="clva-pagination" aria-label="Paginação das visitas"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', $link( array() ) ), 'format' => '', 'current' => $result['page'], 'total' => $result['pages'], 'prev_text' => 'Anterior', 'next_text' => 'Próxima' ) ) ); ?></nav><?php endif; ?>
</section>
