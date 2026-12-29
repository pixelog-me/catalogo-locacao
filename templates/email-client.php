<?php
defined( 'ABSPATH' ) || exit;
$title = 'Recebemos seu pedido de visita';
$preheader = 'Vamos confirmar seu horário em breve.';
$badge = array( 'AGUARDANDO CONFIRMAÇÃO', '#fdf1dc', '#8a520a' );
$footnote = 'Você recebeu este e-mail porque pediu uma visita pelo nosso site.';
echo self::text( 'Olá, ' . esc_html( strtok( $visit->customer_name, ' ' ) ) . '! Seu pedido chegou até a gente. Nossa equipe vai confirmar o horário com você em breve.' );
echo self::box( 'Horário solicitado', $visit );
echo self::pieces( $visit, 'Peças que você escolheu' );
echo '<div style="margin-top:28px">' . self::text( 'Precisa mudar algo? É só responder a este e-mail' . ( $store['whatsapp'] ? ' ou falar com a gente pelo WhatsApp.' : '.' ), true ) . ( $store['whatsapp'] ? self::button( 'Falar no WhatsApp', $store['whatsapp'], true ) : '' ) . '</div>';
