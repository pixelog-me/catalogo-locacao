<?php
defined( 'ABSPATH' ) || exit;
$link = function ( $changes ) use ( $status, $period, $search ) {
	return self::url( 'clv-appointments', array_filter( array_merge( array( 'status' => $status, 'period' => $period, 'q' => $search ), $changes ) ) );
};
?>
<div class="clva-action-bar"><nav class="clva-tabs" aria-label="Status dos agendamentos">
	<?php foreach ( array( 'all' => 'Todos', 'pending' => 'Pendentes', 'confirmed' => 'Confirmados', 'completed' => 'Concluídos', 'missed' => 'Não compareceram', 'cancelled' => 'Cancelados', 'deciding' => 'Decidindo', 'overdue' => 'A resolver' ) as $value => $label ) : if ( in_array( $value, array( 'overdue', 'missed', 'deciding' ), true ) && ! $result['counts'][ $value ] && $status !== $value ) { continue; } ?>
		<a <?php if ( $status === $value ) : ?>aria-current="page"<?php endif; ?> href="<?php echo esc_url( $link( array( 'status' => $value ) ) ); ?>"><?php echo esc_html( $label ); ?> <span><?php echo esc_html( $result['counts'][ $value ] ); ?></span></a>
	<?php endforeach; ?>
</nav><a class="clva-button" href="<?php echo esc_url( self::url( 'clv-appointments', array( 'new' => 1 ) ) ); ?>"><?php echo self::icon( 'plus' ); ?> Nova visita</a></div>
<?php if ( 'overdue' === $status ) : ?><p class="clva-help clva-list-note">Visitas de todas as datas que já aconteceram e estão sem resultado. Registre o que aconteceu em cada uma.</p><?php elseif ( 'deciding' === $status ) : ?><p class="clva-help clva-list-note">Clientes que vieram e ainda não decidiram. Bom momento para retomar o contato.</p><?php endif; ?>
<section class="clva-panel clva-table-panel">
	<form method="get" class="clva-table-tools">
		<input type="hidden" name="page" value="clv-appointments"><input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
		<div class="clva-search"><?php echo self::icon( 'search' ); ?><label class="screen-reader-text" for="clva-search">Pesquisar agendamentos</label><input type="search" id="clva-search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="Nome, telefone ou e-mail"><button class="clva-button clva-button-outline" type="submit">Buscar</button></div>
		<div class="clva-period" <?php if ( in_array( $status, array( 'overdue', 'deciding' ), true ) ) : ?>hidden<?php endif; ?>><label class="screen-reader-text" for="clva-period">Período</label><select id="clva-period" name="period" data-submit-on-change><?php foreach ( CLV_Appointments::periods() as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $period, $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></div>
	</form>
	<?php if ( ! $result['visits'] ) : ?>
		<div class="clva-empty"><?php echo self::icon( 'calendar' ); ?><h3>Nenhum agendamento encontrado.</h3></div>
	<?php else : ?>
	<div class="clva-table-scroll"><table class="clva-table"><thead><tr><th scope="col">Data e horário</th><th scope="col">Cliente</th><th scope="col">Peças</th><th scope="col">Evento</th><th scope="col">Status</th><th scope="col"><span class="screen-reader-text">Ações</span></th></tr></thead><tbody>
		<?php foreach ( $result['visits'] as $visit ) : $names = $result['products'][ $visit->id ] ?? array(); $url = self::url( 'clv-appointments', array( 'view' => $visit->id ) ); ?>
		<tr>
			<td class="clva-nowrap"><?php $start = CLV_Booking::local( $visit->starts_at ); ?><strong><?php echo esc_html( $start->format( 'd/m/Y' ) ); ?></strong><small><?php echo esc_html( CLV_Appointments::weekday( $start ) . ', ' . $start->format( 'H:i' ) ); ?></small></td>
			<td><div class="clva-product-cell"><div><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $visit->customer_name ); ?></a><small><?php echo esc_html( $visit->customer_phone ); ?></small></div></div></td>
			<td><?php if ( $names ) : ?><span class="clva-nowrap" title="<?php echo esc_attr( implode( ', ', $names ) ); ?>"><?php echo esc_html( count( $names ) . ( 1 === count( $names ) ? ' peça' : ' peças' ) ); ?></span><?php else : ?>—<?php endif; ?></td>
			<td><?php echo esc_html( $visit->event_type ?: '—' ); ?></td>
			<td><?php $badge = CLV_Appointments::badge( $visit ); ?><span class="clva-status clva-visit-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span></td>
			<td><div class="clva-row-actions"><?php $next = CLV_Booking::next_statuses( $visit ); if ( in_array( 'missed', $next, true ) ) : ?><a class="clva-text-link" href="<?php echo esc_url( add_query_arg( 'resultado', 1, $url ) ); ?>">Compareceu</a><button class="clva-text-button" type="button" data-visit-status="missed" data-id="<?php echo esc_attr( $visit->id ); ?>">Não veio</button><?php elseif ( 'completed' === $visit->status && in_array( $visit->outcome, array( '', 'deciding' ), true ) ) : ?><a class="clva-text-link" href="<?php echo esc_url( add_query_arg( 'resultado', 1, $url ) ); ?>"><?php echo $visit->outcome ? 'Atualizar' : 'Registrar resultado'; ?></a><?php if ( $visit->outcome ) : ?><a class="clva-text-link" href="<?php echo esc_url( CLV_Appointments::whatsapp( $visit->customer_phone ) ); ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a><?php endif; ?><?php elseif ( 'pending' === $visit->status ) : ?><button class="clva-text-button" type="button" data-visit-status="confirmed" data-id="<?php echo esc_attr( $visit->id ); ?>">Confirmar</button><?php endif; ?><a class="clva-text-link" href="<?php echo esc_url( $url ); ?>">Abrir</a></div></td>
		</tr>
		<?php endforeach; ?>
	</tbody></table></div>
	<?php endif; ?>
	<?php if ( $result['pages'] > 1 ) : ?><nav class="clva-pagination" aria-label="Paginação dos agendamentos"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', $link( array() ) ), 'format' => '', 'current' => $result['page'], 'total' => $result['pages'], 'prev_text' => 'Anterior', 'next_text' => 'Próxima' ) ) ); ?></nav><?php endif; ?>
</section>
