<?php
/** Standalone catalog page: no theme header, footer or styles. Keeps WordPress lifecycle hooks. */
defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'clv-canvas' ); ?>>
	<?php wp_body_open(); ?>
	<a class="clv-skip" href="#clv-main">Pular para as peças</a>
	<?php echo do_shortcode( '[catalogo_locacao]' ); ?>
	<?php wp_footer(); ?>
</body>
</html>
