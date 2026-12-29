<?php
defined( 'ABSPATH' ) || exit;
$title = 'Sua visita foi cancelada';
$preheader = 'O horário foi liberado. Você pode escolher outro quando quiser.';
$badge = array( 'VISITA CANCELADA', '#fde8e8', '#991b1b' );
$footnote = 'Você recebeu este e-mail porque pediu uma visita pelo nosso site.';
echo self::text( 'Olá, ' . esc_html( strtok( $visit->customer_name, ' ' ) ) . '. A visita abaixo foi cancelada e o horário ficou livre.' );
echo self::box( 'Visita cancelada', $visit, true );
echo '<div style="margin-top:8px">' . self::button( 'Escolher outro horário', $store['catalog'] ) . '</div>';
echo self::text( 'Foi um engano? É só responder a este e-mail que a gente resolve.', true );
