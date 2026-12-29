<?php
defined( 'ABSPATH' ) || exit;
$me = wp_get_current_user();
$my_name = $me->first_name ?: $me->display_name;
$waiting = CLV_Appointments::pending_count();
$catalog = self::catalog_url();
$accent = CLV_Settings::get()['accent'];
$menu = array(
	'' => array( 'clv' => array( 'home', 'Início' ) ),
	'Agenda' => array( 'clv-appointments' => array( 'calendar', 'Agendamentos' ), 'clv-rentals' => array( 'calendar-check', 'Reservas' ) ),
	'Catálogo' => array( 'clv-products' => array( 'box', 'Peças' ), 'clv-categories' => array( 'category', 'Categorias' ) ),
	'Gestão' => array( 'clv-stats' => array( 'chart-no-axes-combined', 'Estatísticas' ), 'clv-settings' => array( 'settings', 'Configurações' ) ),
);
?>
<div class="clva-app" style="--p:<?php echo esc_attr( $accent ); ?>;--on:<?php echo esc_attr( CLV_Settings::on_accent( $accent ) ); ?>" data-api="<?php echo esc_url( rest_url( CLV_Catalog::API . '/admin/' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>">
	<script>try{if(localStorage.getItem('clva-side')==='mini')document.currentScript.parentElement.classList.add('is-mini')}catch(e){}</script>
	<a class="clva-skip" href="#clva-main">Pular para o conteúdo</a>
	<div class="clva-scrim" data-scrim></div>
	<aside class="clva-side" id="clva-side">
		<div class="clva-side-top"><a class="clva-brand" href="<?php echo esc_url( self::url( 'clv' ) ); ?>" aria-label="Início do painel"><img src="<?php echo esc_url( CLV_URL . 'assets/images/lubarbe-logo-branco.svg' ); ?>" width="167" height="38" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></a><button class="clva-side-toggle" type="button" data-side-toggle aria-controls="clva-side" aria-expanded="true" aria-label="Recolher menu" title="Recolher menu"><?php echo self::icon( 'panel-left-close' ) . self::icon( 'panel-left-open' ); ?></button></div>
		<nav aria-label="Painel"><?php foreach ( $menu as $group => $items ) : if ( $group ) : ?><p class="clva-side-group"><span><?php echo esc_html( $group ); ?></span></p><?php endif; foreach ( $items as $page => $item ) : ?><a href="<?php echo esc_url( self::url( $page ) ); ?>" title="<?php echo esc_attr( $item[1] ); ?>" <?php if ( $active === $page ) : ?>aria-current="page"<?php endif; ?>><?php echo self::icon( $item[0] ); ?><span><?php echo esc_html( $item[1] ); ?></span><?php if ( 'clv-appointments' === $page && $waiting ) : ?><b aria-label="<?php echo esc_attr( $waiting ); ?> aguardando resposta"><?php echo esc_html( $waiting ); ?></b><?php endif; ?></a><?php endforeach; endforeach; ?></nav>
		<div class="clva-me"><i><?php echo esc_html( mb_strtoupper( mb_substr( $my_name, 0, 1 ) ) ); ?></i><div><?php echo esc_html( $my_name ); ?><?php if ( current_user_can( 'manage_options' ) ) : ?><a href="<?php echo esc_url( admin_url() ); ?>">Ir para o WordPress</a><?php endif; ?></div><a class="clva-out" href="<?php echo esc_url( wp_logout_url( wp_login_url() ) ); ?>" aria-label="Sair" title="Sair"><?php echo self::icon( 'log-out' ); ?></a></div>
	</aside>
	<div class="clva-main-wrap">
	<header class="clva-top"><button class="clva-round" type="button" data-side-open aria-controls="clva-side" aria-expanded="false" aria-label="Abrir menu"><?php echo self::icon( 'menu' ); ?></button>
		<form class="clva-find" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" role="search" data-find><input type="hidden" name="page" value="clv-appointments"><input type="hidden" name="period" value="all"><?php echo self::icon( 'search' ); ?><input type="search" name="q" autocomplete="off" placeholder="Buscar cliente ou peça" aria-label="Buscar cliente ou peça" aria-controls="clva-found" aria-expanded="false"><kbd>Ctrl K</kbd><div class="clva-found" id="clva-found" hidden></div></form>
		<a class="clva-button clva-button-outline clva-top-site" href="<?php echo esc_url( $catalog ?: home_url( '/' ) ); ?>" target="_blank" rel="noopener" aria-label="Ver catálogo"><?php echo self::icon( 'external' ); ?><span><?php echo $catalog ? 'Ver catálogo' : 'Ver o site'; ?></span></a></header>
	<section id="clva-main" aria-label="Conteúdo"><?php if ( ! in_array( $active, array( 'clv', 'clv-stats' ), true ) ) : ?><div class="clva-page-heading"><h1><?php echo esc_html( $title ); ?></h1><?php if ( $subtitle ) : ?><p><?php echo esc_html( $subtitle ); ?></p><?php endif; ?></div><?php endif; ?>

