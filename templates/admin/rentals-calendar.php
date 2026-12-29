<?php
defined( 'ABSPATH' ) || exit;
$days = (int) substr( $last, 8 );
$today = current_time( 'Y-m-d' );
$months = array( 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro' );
$kept = array_filter( array( 'ver' => 'calendario', 'q' => rawurlencode( $search ), 'categoria' => $category ) );
$go = function ( $target ) use ( $kept ) { return self::url( 'clv-rentals', $kept + array( 'mes' => $target ) ); };
$move = function ( $step ) use ( $first ) { return ( new DateTimeImmutable( $first ) )->modify( $step . ' month' )->format( 'Y-m' ); };
$at = function ( $date ) use ( $first ) { return (int) round( ( strtotime( $date . ' UTC' ) - strtotime( $first . ' UTC' ) ) / DAY_IN_SECONDS ); };
$bar = function ( $from, $until ) use ( $at, $days ) {
	$start = max( 0, $at( $from ) );
	$end = min( $days, $at( $until ) + 1 );
	return $end > $start ? '--a:' . $start . ';--b:' . ( $end - $start ) : '';
};
?>
<div class="clva-action-bar"><?php self::rental_views( 'calendar' ); ?><a class="clva-button" href="<?php echo esc_url( self::url( 'clv-rentals', array( 'new' => 1 ) ) ); ?>"><?php echo self::icon( 'plus' ); ?> Nova reserva</a></div>
<section class="clva-panel clva-table-panel">
	<div class="clva-occupancy-top">
		<div class="clva-cal-h"><a href="<?php echo esc_url( $go( $move( '-1' ) ) ); ?>" aria-label="Mês anterior"><?php echo self::icon( 'chevron-left' ); ?></a><h2><?php echo esc_html( ucfirst( $months[ (int) substr( $month, 5 ) - 1 ] ) . ' de ' . substr( $month, 0, 4 ) ); ?></h2><a href="<?php echo esc_url( $go( $move( '+1' ) ) ); ?>" aria-label="Próximo mês"><?php echo self::icon( 'chevron-right' ); ?></a><?php if ( substr( $today, 0, 7 ) !== $month ) : ?><a class="clva-cal-now" href="<?php echo esc_url( $go( substr( $today, 0, 7 ) ) ); ?>">Hoje</a><?php endif; ?></div>
		<form method="get" class="clva-search"><input type="hidden" name="page" value="clv-rentals"><input type="hidden" name="ver" value="calendario"><input type="hidden" name="mes" value="<?php echo esc_attr( $month ); ?>"><label class="screen-reader-text" for="clva-search">Pesquisar peças</label><input type="search" id="clva-search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="Peça ou código"><?php if ( $tree ) : ?><select name="categoria" aria-label="Categoria" data-submit-on-change><option value="">Categoria: todas</option><?php foreach ( $tree as $item ) : ?><option value="<?php echo esc_attr( $item['id'] ); ?>" <?php selected( $category, $item['id'] ); ?>><?php echo esc_html( ( $item['parent'] ? $tree[ $item['parent'] ]['name'] . ' › ' : '' ) . $item['name'] ); ?></option><?php endforeach; ?></select><?php endif; ?><button class="clva-button clva-button-outline" type="submit">Buscar</button></form>
	</div>
	<?php if ( ! $query->posts ) : ?>
	<div class="clva-empty"><?php echo self::icon( 'box' ); ?><h3>Nenhuma peça encontrada</h3><p>Tente outra busca ou categoria.</p></div>
	<?php else : ?>
	<div class="clva-occupancy" style="--days:<?php echo esc_attr( $days ); ?>" data-occupancy data-new="<?php echo esc_url( self::url( 'clv-rentals', array( 'new' => 1 ) ) ); ?>" data-month="<?php echo esc_attr( $month ); ?>" data-today="<?php echo esc_attr( $today ); ?>">
		<div class="clva-occ-row clva-occ-head"><span></span><ol><?php for ( $day = 1; $day <= $days; $day++ ) : $date = $month . '-' . sprintf( '%02d', $day ); $week = (int) gmdate( 'w', strtotime( $date . ' UTC' ) ); ?><li class="<?php echo esc_attr( trim( ( $date === $today ? 'is-today ' : '' ) . ( 0 === $week || 6 === $week ? 'is-weekend' : '' ) ) ); ?>"><small><?php echo esc_html( array( 'D', 'S', 'T', 'Q', 'Q', 'S', 'S' )[ $week ] ); ?></small><?php echo esc_html( $day ); ?></li><?php endfor; ?></ol></div>
		<?php foreach ( $query->posts as $item ) : $image = wp_get_attachment_image( (int) get_post_meta( $item->ID, '_thumbnail_id', true ), 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
		<div class="clva-occ-row">
			<a href="<?php echo esc_url( self::url( 'clv-products', array( 'edit' => $item->ID ) ) ); ?>"><span class="clva-product-photo"><?php echo $image ?: self::icon( 'image' ); ?></span><span><b><?php echo esc_html( $item->post_title ); ?></b><small><?php echo esc_html( get_post_meta( $item->ID, '_clv_code', true ) ?: 'Sem código' ); ?></small></span></a>
			<div class="clva-occ-track" data-track="<?php echo esc_attr( $item->ID ); ?>">
				<?php if ( substr( $today, 0, 7 ) === $month ) : ?><i class="clva-occ-now" style="--a:<?php echo esc_attr( $at( $today ) ); ?>"></i><?php endif; ?>
				<?php
				foreach ( $bars[ $item->ID ] as $rental ) :
					$late = CLV_Rentals::is_late( $rental );
					$start = $rental->picked_on ? min( $rental->picked_on, $rental->starts_on ) : $rental->starts_on;
					$end = 'returned' === $rental->status ? ( $rental->returned_on ?: $rental->return_on ) : ( $late ? $today : $rental->return_on );
					$style = $bar( $start, max( $start, $end ) );
					$prep = $rental->ends_on > $end ? $bar( CLV_Rentals::shift( $end, 1 ), $rental->ends_on ) : '';
					$label = CLV_Rentals::badge( $rental )[0] . ': ' . $rental->customer_name . ', ' . CLV_Rentals::span( $start, max( $start, $end ) );
					if ( $prep ) : ?><i class="clva-occ-prep" style="<?php echo esc_attr( $prep ); ?>" title="Em preparo até <?php echo esc_attr( CLV_Rentals::day( $rental->ends_on ) ); ?>"></i><?php endif;
					if ( $style ) : ?><a class="clva-occ-bar is-<?php echo esc_attr( $late ? 'late' : $rental->status ); ?>" style="<?php echo esc_attr( $style ); ?>" href="<?php echo esc_url( self::url( 'clv-rentals', array( 'view' => $rental->id ) ) ); ?>" title="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"><span><?php echo esc_html( $rental->customer_name ); ?></span></a><?php endif;
				endforeach;
				?>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
	<div class="clva-occ-legend"><span class="is-reserved">Reservada</span><span class="is-out">Com a cliente</span><span class="is-late">Atrasada</span><span class="is-returned">Devolvida</span><span class="is-prep">Em preparo</span><p>Clique em um dia livre para reservar.</p></div>
	<?php endif; ?>
	<?php if ( $query->max_num_pages > 1 ) : ?><nav class="clva-pagination" aria-label="Paginação das peças"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', $go( $month ) ), 'format' => '', 'current' => $page, 'total' => $query->max_num_pages, 'prev_text' => 'Anterior', 'next_text' => 'Próxima' ) ) ); ?></nav><?php endif; ?>
</section>
