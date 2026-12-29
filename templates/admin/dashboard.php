<?php
defined( 'ABSPATH' ) || exit;
$person = wp_get_current_user();
$plural = function ( $n, $one, $many ) { return number_format_i18n( $n ) . ' ' . ( 1 === (int) $n ? $one : $many ); };
$today_visits = count( $data['visits'][ $data['today'] ] ?? array() );
$now = new DateTimeImmutable( 'now', wp_timezone() );
$month = date_i18n( 'F', $now->getTimestamp() + $now->getOffset() );
$when = '';
if ( $data['next'] ) {
	$start = $data['next']['start'];
	$when = ( $start->format( 'Y-m-d' ) === $data['today'] ? 'às ' : $start->format( 'd/m' ) . ' às ' ) . $start->format( 'H:i' ) . ', ' . strtok( $data['next']['name'], ' ' );
}
$week = array_sum( $data['week_values'] );
$peak = $week ? max( $data['week_values'] ) : 0;
$single = $peak && 1 === count( array_keys( $data['week_values'], $peak, true ) );
$best = $single ? $data['week'][ array_search( $peak, $data['week_values'], true ) ]['long'] : '';
$link = function ( $args ) { return self::url( 'clv-appointments', $args ); };
$json = array( 'today' => $data['today'], 'visits' => (object) $data['visits'], 'link' => self::url( 'clv-appointments' ), 'icons' => array( 'won' => self::icon( 'circle-check' ), 'confirmed' => self::icon( 'circle-check' ), 'completed' => self::icon( 'circle-check' ), 'pending' => self::icon( 'clock' ), 'deciding' => self::icon( 'message-circle' ), 'lost' => self::icon( 'circle-x' ), 'missed' => self::icon( 'user-x' ) ) );
?>
<div class="clva-head"><div><h1>Olá, <?php echo esc_html( $person->first_name ?: $person->display_name ); ?></h1><p><?php echo esc_html( ucfirst( wp_date( 'l, j \d\e F' ) ) ); ?>. Você tem <b><?php echo esc_html( $today_visits ? $plural( $today_visits, 'visita hoje', 'visitas hoje' ) : 'a agenda livre hoje' ); ?></b> e <b><?php echo esc_html( $data['pending'] ? $plural( $data['pending'], 'pedido para responder', 'pedidos para responder' ) : 'nenhum pedido para responder' ); ?></b>.</p></div><div class="clva-head-end"><a class="clva-button clva-button-outline" href="<?php echo esc_url( self::url( 'clv-products', array( 'new' => 1 ) ) ); ?>"><?php echo self::icon( 'box' ); ?> Nova peça</a><a class="clva-button" href="<?php echo esc_url( $link( array( 'new' => 1 ) ) ); ?>"><?php echo self::icon( 'plus' ); ?> Nova visita</a></div></div>
<section class="clva-kpis" aria-label="Resumo">
	<?php foreach ( array(
		array( 'inbox', 'Pedidos para responder', $data['pending'], $data['oldest'] ? 'O mais antigo espera há ' . CLV_Stats::waiting( $data['oldest'] ) : 'Tudo respondido', $data['pending'] ? 'Responder' : 'Ver pedidos', $link( array( 'status' => 'pending' ) ), '' ),
		array( 'calendar', 'Visitas hoje', $today_visits, $when ? 'Próxima ' . $when : 'Nenhuma visita marcada', 'Ver agenda', $link( array( 'period' => 'today' ) ), '' ),
		array( 'message-circle', 'Clientes decidindo', $data['deciding'], $data['deciding'] ? 'Vieram e ainda não fecharam' : 'Ninguém em aberto', $data['deciding'] ? 'Retomar' : 'Ver lista', $link( array( 'status' => 'deciding' ) ), '' ),
		array( 'handshake', 'Fechamentos em ' . $month, $data['won'], self::money( $data['value'] ) . ' no mês', 'Ver números', self::url( 'clv-stats' ), $data['won_trend'] ),
	) as $i => $card ) : ?>
	<article class="clva-card clva-kpi<?php echo $i ? '' : ' is-main'; ?>"><span class="clva-ico"><?php echo self::icon( $card[0] ); ?></span><div><h2><?php echo esc_html( $card[1] ); ?></h2><strong><?php echo esc_html( number_format_i18n( $card[2] ) ); ?><?php if ( $card[6] && $card[6][0] ) : ?> <span class="clva-trend is-<?php echo esc_attr( $card[6][0] ); ?>" title="Comparado com os mesmos dias do mês passado"><?php echo self::icon( 'trending-' . $card[6][0] ); ?><?php echo esc_html( $card[6][1] ); ?></span><?php endif; ?></strong></div><footer><?php echo esc_html( $card[3] ); ?><a href="<?php echo esc_url( $card[5] ); ?>"><?php echo esc_html( $card[4] ); ?><?php echo self::icon( 'chevron-right' ); ?></a></footer></article>
	<?php endforeach; ?>
</section>
<div class="clva-board">
	<section class="clva-card clva-wide"><div class="clva-card-h"><div><h2 data-day-title>Agenda de hoje</h2><p data-day-sub></p></div><a class="clva-button clva-button-outline clva-button-s" href="<?php echo esc_url( $link( array() ) ); ?>">Abrir agenda</a></div><ul class="clva-rows" data-day-list></ul></section>
	<section class="clva-card clva-wide"><div class="clva-card-h"><div><h2>Pedidos para responder</h2><p>Chegaram pelo site e esperam sua confirmação</p></div><?php if ( $data['pending'] > count( $data['asks'] ) ) : ?><a class="clva-button clva-button-outline clva-button-s" href="<?php echo esc_url( $link( array( 'status' => 'pending' ) ) ); ?>">Ver todos</a><?php endif; ?></div><ul class="clva-rows">
		<?php if ( ! $data['asks'] ) : ?><li class="clva-none"><?php echo self::icon( 'circle-check' ); ?>Tudo respondido por aqui.</li><?php endif; ?>
		<?php foreach ( $data['asks'] as $ask ) : $start = CLV_Booking::local( $ask->starts_at ); $n = count( $data['ask_products'][ $ask->id ] ?? array() ); $url = $link( array( 'view' => $ask->id ) ); ?>
		<li><span class="clva-when"><?php echo esc_html( $start->format( 'j' ) ); ?><small><?php echo esc_html( CLV_Stats::MONTHS[ (int) $start->format( 'n' ) - 1 ] ); ?></small></span><span class="clva-t"><b><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $ask->customer_name ); ?></a></b><small><?php echo esc_html( implode( ' · ', array_filter( array( ( $start->format( 'Y-m-d' ) === $data['today'] ? 'Hoje' : CLV_Stats::DAYS[ (int) $start->format( 'w' ) ] ) . ', ' . $start->format( 'H:i' ), $ask->event_type, $n ? $plural( $n, 'peça', 'peças' ) : '' ) ) ) ); ?></small></span><span class="clva-act"><a class="clva-button clva-button-outline clva-button-s" href="<?php echo esc_url( add_query_arg( 'remarcar', 1, $url ) ); ?>">Remarcar</a><button class="clva-button clva-button-s" type="button" data-visit-status="confirmed" data-id="<?php echo esc_attr( $ask->id ); ?>"><?php echo self::icon( 'check' ); ?> Confirmar</button></span></li>
		<?php endforeach; ?>
	</ul></section>
	<div class="clva-rail">
		<section class="clva-card"><div class="clva-card-h"><div><h2>Calendário</h2><p>Escolha um dia para ver as visitas</p></div></div><div class="clva-cal" data-calendar><div class="clva-cal-h"><span data-month></span><div><button type="button" aria-label="Mês anterior" data-go="-1"><?php echo self::icon( 'chevron-left' ); ?></button><button type="button" aria-label="Próximo mês" data-go="1"><?php echo self::icon( 'chevron-right' ); ?></button></div></div><div class="clva-days-grid" data-days></div></div><p class="clva-key">Dia com visita marcada</p></section>
		<section class="clva-card"><div class="clva-card-h"><div><h2>Falta resolver</h2><p>Pequenas pendências da loja</p></div></div><div class="clva-links">
			<?php $issues = array_filter( array(
				$data['overdue'] ? array( 'clipboard-list', $plural( $data['overdue'], 'visita sem resultado', 'visitas sem resultado' ), 'Diga se a cliente fechou', $link( array( 'status' => 'overdue' ) ) ) : null,
				$data['due'] ? array( 'calendar-check', $plural( $data['due'], 'peça sai ou volta hoje', 'peças saem ou voltam hoje' ), 'Retiradas e devoluções do dia', self::url( 'clv-rentals' ) ) : null,
				$data['late'] ? array( 'calendar-check', $plural( $data['late'], 'devolução atrasada', 'devoluções atrasadas' ), 'A peça ainda está com a cliente', self::url( 'clv-rentals', array( 'status' => 'late' ) ) ) : null,
				$data['no_photo'] ? array( 'image', $plural( $data['no_photo'], 'peça sem foto', 'peças sem foto' ), 'Aparece vazia no catálogo', self::url( 'clv-products', array( 'falta' => 'foto' ) ) ) : null,
				$data['no_category'] ? array( 'category', $plural( $data['no_category'], 'peça sem categoria', 'peças sem categoria' ), 'Fica fora dos filtros do site', self::url( 'clv-products', array( 'categoria' => 'sem' ) ) ) : null,
			) ); if ( ! $issues ) : ?><p class="clva-none"><?php echo self::icon( 'circle-check' ); ?>Nada pendente.</p><?php endif; foreach ( $issues as $issue ) : ?><a href="<?php echo esc_url( $issue[3] ); ?>"><span class="clva-ico"><?php echo self::icon( $issue[0] ); ?></span><span class="clva-t"><b><?php echo esc_html( $issue[1] ); ?></b><small><?php echo esc_html( $issue[2] ); ?></small></span><?php echo self::icon( 'chevron-right' ); ?></a><?php endforeach; ?>
		</div></section>
	</div>
	<section class="clva-card clva-stretch"><div class="clva-card-h"><div><h2>Pedidos de visita na semana</h2><p><?php echo esc_html( $week ? $plural( $week, 'pedido', 'pedidos' ) . ' pelo site' . ( $best ? '. Dia mais movimentado: ' . $best : ' nos últimos 7 dias' ) : 'Nenhum pedido nos últimos 7 dias' ); ?></p></div></div><?php if ( ! $week ) : ?><p class="clva-none"><?php echo self::icon( 'calendar' ); ?>Os pedidos do site aparecem aqui, dia a dia.</p><?php else : ?><div class="clva-week"><?php foreach ( $data['week'] as $i => $bucket ) : $n = $data['week_values'][ $i ]; ?><div class="<?php echo $single && $n === $peak ? 'is-top' : ''; ?>"><b><?php echo esc_html( $n ); ?></b><i style="height:<?php echo esc_attr( $peak ? max( 2, round( $n / $peak * 72 ) ) : 2 ); ?>%"></i><span><?php echo esc_html( $bucket['short'] ); ?></span></div><?php endforeach; ?></div><?php endif; ?></section>
	<section class="clva-card"><div class="clva-card-h"><div><h2>Peças mais procuradas</h2><p>Nos últimos 30 dias</p></div><a class="clva-button clva-button-outline clva-button-s" href="<?php echo esc_url( self::url( 'clv-stats' ) ); ?>">Ver todas</a></div><div class="clva-links clva-rank">
		<?php if ( ! $data['pieces'] ) : ?><p class="clva-none"><?php echo self::icon( 'box' ); ?>As peças aparecem aqui conforme forem vistas no catálogo.</p><?php endif; ?>
		<?php foreach ( $data['pieces'] as $i => $piece ) : ?><a href="<?php echo esc_url( self::url( 'clv-products', array( 'edit' => $piece['id'] ) ) ); ?>"><em><?php echo esc_html( $i + 1 ); ?></em><span class="clva-photo"><?php if ( $piece['image'] ) : ?><img src="<?php echo esc_url( $piece['image'] ); ?>" alt=""><?php else : echo self::icon( 'box' ); endif; ?></span><span class="clva-t"><b><?php echo esc_html( $piece['name'] ); ?></b><small><?php echo esc_html( $piece['views'] ? $plural( $piece['views'], 'pessoa viu', 'pessoas viram' ) : 'Ainda sem visualizações no site' ); ?></small></span><span class="clva-n"><?php echo esc_html( $piece['won'] ?: ( $piece['picks'] ?: $piece['tried'] ) ); ?><small><?php echo esc_html( $piece['won'] ? ( 1 === $piece['won'] ? 'fechou' : 'fecharam' ) : ( $piece['picks'] || ! $piece['tried'] ? ( 1 === $piece['picks'] ? 'escolha' : 'escolhas' ) : ( 1 === $piece['tried'] ? 'prova' : 'provas' ) ) ); ?></small></span></a><?php endforeach; ?>
	</div></section>
</div>
<script type="application/json" id="clva-home"><?php echo wp_json_encode( $json, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
