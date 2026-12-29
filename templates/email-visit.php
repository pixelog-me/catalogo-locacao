<?php
defined( 'ABSPATH' ) || exit;
$title = 'Nova visita agendada';
$preheader = $visit->customer_name . ' pediu uma visita para ' . implode( ' ', self::date( $visit ) ) . '.';
$badge = array( 'NOVO AGENDAMENTO', '#fdf1dc', '#8a520a' );
$footnote = 'Aviso automático do catálogo. Ao responder, a mensagem vai direto para a cliente.';
$event = CLV_Appointments::event( $visit );
$rows = array( 'Cliente' => esc_html( $visit->customer_name ) );
if ( $visit->customer_phone ) { $rows['Telefone'] = '<a href="' . esc_url( CLV_Appointments::whatsapp( $visit->customer_phone ) ) . '" style="color:#66314a">' . esc_html( $visit->customer_phone ) . '</a>'; }
if ( $visit->customer_email ) { $rows['E-mail'] = '<a href="mailto:' . esc_attr( $visit->customer_email ) . '" style="color:#66314a">' . esc_html( $visit->customer_email ) . '</a>'; }
if ( $event ) { $rows['Evento'] = esc_html( $event ); }
if ( $visit->notes ) { $rows['Observações'] = nl2br( esc_html( $visit->notes ) ); }
echo self::text( '<strong>' . esc_html( $visit->customer_name ) . '</strong> pediu uma visita pelo site. Confirme o horário com ela pelo painel.' );
echo self::box( 'Data da visita', $visit );
echo self::rows( $rows );
echo self::pieces( $visit, 'Peças escolhidas' );
echo '<div style="margin-top:28px">' . self::button( 'Abrir no painel', CLV_Workspace::url( 'clv-appointments', array( 'view' => $visit->id ) ) ) . ( $visit->customer_phone ? self::button( 'Chamar no WhatsApp', CLV_Appointments::whatsapp( $visit->customer_phone ), true ) : '' ) . '</div>';
