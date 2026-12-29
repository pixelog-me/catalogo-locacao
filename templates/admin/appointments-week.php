<?php
defined( 'ABSPATH' ) || exit;
$go = function ( $step ) use ( $monday ) { return self::url( 'clv-appointments', array( 'ver' => 'semana', 'dia' => $monday->modify( $step )->format( 'Y-m-d' ) ) ); };
$sunday = $monday->modify( '+6 days' );
$today = current_time( 'Y-m-d' );
$current = $today >= $monday->format( 'Y-m-d' ) && $today <= $sunday->format( 'Y-m-d' );
?>
<div class="clva-action-bar"><?php self::visit_views( 'week' ); ?><a class="clva-button" href="<?php echo esc_url( self::url( 'clv-appointments', array( 'new' => 1 ) ) ); ?>"><?php echo self::icon( 'plus' ); ?> Nova visita</a></div>
<section class="clva-panel clva-table-panel">
	<div class="clva-occupancy-top"><div class="clva-cal-h"><a href="<?php echo esc_url( $go( '-7 days' ) ); ?>" aria-label="Semana anterior"><?php echo self::icon( 'chevron-left' ); ?></a><h2><?php echo esc_html( CLV_Rentals::span( $monday->format( 'Y-m-d' ), $sunday->format( 'Y-m-d' ) ) ); ?></h2><a href="<?php echo esc_url( $go( '+7 days' ) ); ?>" aria-label="Próxima semana"><?php echo self::icon( 'chevron-right' ); ?></a><?php if ( ! $current ) : ?><a class="clva-cal-now" href="<?php echo esc_url( self::url( 'clv-appointments', array( 'ver' => 'semana' ) ) ); ?>">Hoje</a><?php endif; ?></div><p class="clva-help">Clique em um horário livre para marcar uma visita.</p></div>
	<ol class="clva-agenda">
		<?php foreach ( $week as $date => $day ) : $local = new DateTimeImmutable( $date, wp_timezone() ); ?>
		<li class="<?php echo esc_attr( trim( ( $date === $today ? 'is-today ' : '' ) . ( $date < $today ? 'is-past' : '' ) ) ); ?>">
			<h3><small><?php echo esc_html( CLV_Appointments::weekday( $local ) ); ?></small><?php echo esc_html( $local->format( 'd/m' ) ); ?></h3>
			<?php if ( ! $day['items'] ) : ?><p><?php echo esc_html( $date < $today ? 'Sem visitas' : ( $day['open'] ? 'Sem horário livre' : 'Fechado' ) ); ?></p><?php endif; ?>
			<?php foreach ( $day['items'] as $item ) : if ( $item['visit'] ) : $visit = $item['visit']; $badge = CLV_Appointments::badge( $visit ); ?>
			<a class="clva-slot clva-visit-<?php echo esc_attr( $badge[1] ); ?>" href="<?php echo esc_url( self::url( 'clv-appointments', array( 'view' => $visit->id ) ) ); ?>" title="<?php echo esc_attr( $badge[0] . ': ' . $visit->customer_name ); ?>"><b><?php echo esc_html( $item['time'] ); ?></b><span><?php echo esc_html( $visit->customer_name ); ?></span><small><?php echo esc_html( $badge[0] ); ?></small></a>
			<?php else : ?>
			<a class="clva-free-slot" href="<?php echo esc_url( self::url( 'clv-appointments', array( 'new' => 1, 'data' => $date, 'hora' => $item['time'] ) ) ); ?>" aria-label="<?php echo esc_attr( 'Marcar visita ' . $local->format( 'd/m' ) . ' às ' . $item['time'] ); ?>"><?php echo esc_html( $item['time'] ); ?></a>
			<?php endif; endforeach; ?>
		</li>
		<?php endforeach; ?>
	</ol>
</section>
