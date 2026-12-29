<?php
defined( 'ABSPATH' ) || exit;
$title = 'Sua visita foi remarcada';
$preheader = 'Esperamos você ' . strtolower( implode( ' ', self::date( $visit ) ) ) . '.';
$badge = array( 'NOVO HORÁRIO', '#e3f3e8', '#166534' );
$footnote = 'Você recebeu este e-mail porque tem uma visita marcada com a gente.';
echo self::text( 'Olá, ' . esc_html( strtok( $visit->customer_name, ' ' ) ) . '! Sua visita mudou de horário. Anote a nova data.' );
echo self::box( 'Novo horário', $visit );
if ( $store['address'] ) { echo self::rows( array( 'Endereço' => esc_html( $store['address'] ) ) ); }
echo self::pieces( $visit, 'Peças para provar' );
echo '<div style="margin-top:28px">' . ( $store['maps'] ? self::button( 'Como chegar', $store['maps'] ) : '' ) . ( $store['whatsapp'] ? self::button( 'Falar no WhatsApp', $store['whatsapp'], true ) : '' ) . self::text( 'Se esse horário não servir, responda este e-mail com antecedência.', true ) . '</div>';
