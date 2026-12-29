<?php
defined( 'ABSPATH' ) || exit;
$title = 'Sua visita está confirmada';
$preheader = 'Esperamos você ' . strtolower( implode( ' ', self::date( $visit ) ) ) . '.';
$badge = array( 'VISITA CONFIRMADA', '#e3f3e8', '#166534' );
$footnote = 'Você recebeu este e-mail porque tem uma visita marcada com a gente.';
echo self::text( 'Olá, ' . esc_html( strtok( $visit->customer_name, ' ' ) ) . '! Está tudo certo: separamos esse horário para você provar as peças com calma.' );
echo self::box( 'Sua visita', $visit );
if ( $store['address'] ) { echo self::rows( array( 'Endereço' => esc_html( $store['address'] ) ) ); }
echo self::pieces( $visit, 'Peças separadas para você' );
echo '<div style="margin-top:28px">' . ( $store['maps'] ? self::button( 'Como chegar', $store['maps'] ) : '' ) . ( $store['whatsapp'] ? self::button( 'Falar no WhatsApp', $store['whatsapp'], true ) : '' ) . self::text( 'Se precisar remarcar, responda este e-mail com antecedência.', true ) . '</div>';
