<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Settings {
	public static function boot() {
		add_action( 'admin_init', function () {
			register_setting( 'clv_settings_group', 'clv_settings', array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ), 'default' => self::defaults() ) );
		} );
	}

	public static function defaults() {
		return array( 'weekdays' => array( 1, 2, 3, 4, 5 ), 'opens' => '09:00', 'closes' => '18:00', 'hours' => array(), 'duration' => 60, 'interval' => 15, 'capacity' => 1, 'blocked_dates' => array(), 'notify' => false, 'notify_email' => '', 'notify_client' => false, 'accent' => '#23262d', 'rental_before' => 3, 'rental_after' => 3 );
	}

	public static function get() {
		return wp_parse_args( (array) get_option( 'clv_settings', array() ), self::defaults() );
	}

	public static function accents() {
		return array( '#23262d' => 'Grafite', '#66314a' => 'Vinho', '#2557d6' => 'Azul', '#14595c' => 'Petróleo', '#1f7a4d' => 'Verde', '#d9480f' => 'Laranja', '#c2316b' => 'Rosa', '#6a3fb5' => 'Roxo' );
	}

	public static function on_accent( $hex ) {
		$light = 0;
		foreach ( array( 1 => .2126, 3 => .7152, 5 => .0722 ) as $at => $weight ) {
			$value = hexdec( substr( $hex, $at, 2 ) ) / 255;
			$light += $weight * ( $value <= .03928 ? $value / 12.92 : pow( ( $value + .055 ) / 1.055, 2.4 ) );
		}
		return 1.05 / ( $light + .05 ) >= 3 ? '#ffffff' : '#191b20';
	}

	public static function hours( $settings ) {
		if ( ! empty( $settings['hours'] ) ) { return $settings['hours']; }
		$hours = array();
		for ( $day = 0; $day < 7; $day++ ) {
			$hours[] = in_array( $day, $settings['weekdays'], true ) ? array( array( $settings['opens'], $settings['closes'] ) ) : array();
		}
		return $hours;
	}

	private static function clean_hours( $input, $duration ) {
		if ( ! is_array( $input ) || range( 0, 6 ) !== array_keys( $input ) ) { return null; }
		$minutes = function ( $time ) { return 60 * (int) substr( $time, 0, 2 ) + (int) substr( $time, 3 ); };
		$out = array();
		foreach ( $input as $ranges ) {
			if ( ! is_array( $ranges ) || count( $ranges ) > 2 ) { return null; }
			$day = array();
			foreach ( $ranges as $range ) {
				if ( ! is_array( $range ) || array( 0, 1 ) !== array_keys( $range ) ) { return null; }
				foreach ( $range as $time ) {
					if ( ! is_string( $time ) || ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time ) ) { return null; }
				}
				if ( $minutes( $range[1] ) - $minutes( $range[0] ) < $duration || ( $day && $range[0] < $day[0][1] ) ) { return null; }
				$day[] = $range;
			}
			$out[] = $day;
		}
		return $out;
	}

	/** Storage remains ISO; the administrative interface uses day-month-year. */
	public static function display_blocked_dates( $dates ) {
		return implode( "\n", array_map( function ( $date ) {
			$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
			return $parsed && $parsed->format( 'Y-m-d' ) === $date ? $parsed->format( 'd-m-Y' ) : '';
		}, $dates ) );
	}

	/** Validate the entire configuration; preserve previous values on any error. */
	public static function sanitize( $input ) {
		$old = self::get();
		if ( ! is_array( $input ) ) {
			add_settings_error( 'clv_settings', 'invalid', 'Configuração inválida.' );
			return $old;
		}
		$hours = array();
		if ( ! empty( $input['hours'] ) ) {
			$duration = is_scalar( $input['duration'] ?? null ) ? (int) $input['duration'] : (int) $old['duration'];
			$hours = self::clean_hours( $input['hours'], $duration );
			if ( null === $hours ) {
				add_settings_error( 'clv_settings', 'hours', sprintf( 'Nada foi alterado. Confira os horários: cada período precisa comportar uma visita de %d minutos, e o segundo período do dia deve começar depois do primeiro.', $duration ) );
				return $old;
			}
			$open = array_filter( $hours );
			if ( $open ) {
				$ranges = array_merge( ...array_values( $open ) );
				$input['opens'] = min( array_column( $ranges, 0 ) );
				$input['closes'] = max( array_column( $ranges, 1 ) );
			} else {
				$input['opens'] = $old['opens'];
				$input['closes'] = $old['closes'];
			}
			$input['weekdays'] = array_keys( $open );
		}
		$out = array();
		$valid = true;
		$days = $input['weekdays'] ?? array();
		$out['weekdays'] = array();
		if ( ! is_array( $days ) ) {
			$valid = false;
		} else {
			foreach ( $days as $day ) {
				if ( ! is_scalar( $day ) || ! preg_match( '/^[0-6]$/D', (string) $day ) ) {
					$valid = false;
				} else {
					$out['weekdays'][] = (int) $day;
				}
			}
			$out['weekdays'] = array_values( array_unique( $out['weekdays'] ) );
		}
		foreach ( array( 'opens', 'closes' ) as $key ) {
			$out[ $key ] = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
			$valid = (bool) preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $out[ $key ] ) && $valid;
		}
		$valid = $out['opens'] < $out['closes'] && $valid;
		$out['hours'] = $hours;
		foreach ( array( 'duration' => array( 5, 480 ), 'interval' => array( 0, 240 ), 'capacity' => array( 1, 100 ) ) as $key => $range ) {
			$value = is_scalar( $input[ $key ] ?? null ) ? filter_var( $input[ $key ], FILTER_VALIDATE_INT ) : false;
			if ( false === $value || $value < $range[0] || $value > $range[1] ) {
				$valid = false;
			}
			$out[ $key ] = (int) $value;
		}
		if ( $valid ) {
			list( $oh, $om ) = array_map( 'intval', explode( ':', $out['opens'] ) );
			list( $ch, $cm ) = array_map( 'intval', explode( ':', $out['closes'] ) );
			$valid = $out['duration'] <= ( $ch * 60 + $cm - $oh * 60 - $om );
		}
		$out['blocked_dates'] = array();
		$dates = $input['blocked_dates'] ?? '';
		if ( ! is_string( $dates ) && ! is_array( $dates ) ) {
			$valid = false;
		} else {
			$dates = is_array( $dates ) ? $dates : preg_split( '/\r\n|\r|\n/', trim( $dates ) );
			foreach ( $dates as $date ) {
				if ( ! is_string( $date ) ) {
					$valid = false;
					continue;
				}
				$date = trim( $date );
				if ( '' === $date ) {
					continue;
				}
				$format = preg_match( '/^\d{2}-\d{2}-\d{4}$/D', $date ) ? 'd-m-Y' : 'Y-m-d';
				$parsed = DateTimeImmutable::createFromFormat( '!' . $format, $date );
				if ( ! $parsed || $parsed->format( $format ) !== $date ) {
					$valid = false;
				} else {
					$out['blocked_dates'][] = $parsed->format( 'Y-m-d' );
				}
			}
		}
		$out['blocked_dates'] = array_values( array_unique( $out['blocked_dates'] ) );
		sort( $out['blocked_dates'] );
		// Optional in the input: forms without these controls keep the stored values.
		$out['notify'] = array_key_exists( 'notify', $input ) ? (bool) $input['notify'] : $old['notify'];
		$email = array_key_exists( 'notify_email', $input ) ? $input['notify_email'] : $old['notify_email'];
		$emails = is_string( $email ) ? array_values( array_filter( array_map( 'trim', explode( ',', $email ) ) ) ) : array( '' );
		$out['notify_email'] = implode( ', ', $emails );
		if ( count( $emails ) > 5 || array_filter( $emails, function ( $item ) { return ! filter_var( $item, FILTER_VALIDATE_EMAIL ); } ) ) {
			add_settings_error( 'clv_settings', 'notify_email', 'Nada foi alterado. Confira os e-mails que recebem os agendamentos: até 5, separados por vírgula.' );
			return $old;
		}
		$out['notify_client'] = array_key_exists( 'notify_client', $input ) ? (bool) $input['notify_client'] : $old['notify_client'];
		$accent = array_key_exists( 'accent', $input ) ? $input['accent'] : $old['accent'];
		if ( ! is_string( $accent ) || ! preg_match( '/^#[0-9a-f]{6}$/iD', $accent ) ) {
			add_settings_error( 'clv_settings', 'accent', 'Nada foi alterado. Escolha uma cor válida para o painel.' );
			return $old;
		}
		$out['accent'] = strtolower( $accent );
		foreach ( array( 'rental_before', 'rental_after' ) as $key ) {
			$value = array_key_exists( $key, $input ) ? $input[ $key ] : $old[ $key ];
			$value = is_scalar( $value ) ? filter_var( $value, FILTER_VALIDATE_INT ) : false;
			if ( false === $value || $value < 0 || $value > 60 ) {
				add_settings_error( 'clv_settings', $key, 'Nada foi alterado. A folga das reservas vai de 0 a 60 dias.' );
				return $old;
			}
			$out[ $key ] = $value;
		}
		if ( ! $valid ) {
			add_settings_error( 'clv_settings', 'invalid', 'Nada foi alterado. Confira os dias e horários de atendimento e informe datas reais no formato DD-MM-AAAA. O expediente deve comportar a duração padrão do atendimento.' );
			return $old;
		}
		return $out;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = self::get();
		?>
		<div class="wrap clv-admin">
			<h1>Configurações de visitas</h1>
			<?php settings_errors(); ?>
			<p>Os horários usam o fuso configurado em Configurações → Geral: <strong><?php echo esc_html( wp_timezone_string() ); ?></strong>.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'clv_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Dias de funcionamento</th><td><fieldset><legend class="screen-reader-text">Dias de funcionamento</legend>
					<?php foreach ( array( 'Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado' ) as $day => $label ) : ?>
						<label class="clv-day"><input type="checkbox" name="clv_settings[weekdays][]" value="<?php echo esc_attr( $day ); ?>" <?php checked( in_array( $day, $s['weekdays'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
					<p class="description">Deixe todos desmarcados para fechar a agenda.</p></fieldset></td></tr>
					<?php foreach ( array( 'opens' => 'Abertura', 'closes' => 'Encerramento', 'duration' => 'Duração do atendimento (min)', 'interval' => 'Intervalo entre visitas (min)', 'capacity' => 'Máximo de visitas por horário' ) as $key => $label ) : ?>
					<tr><th scope="row"><label for="clv-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input required id="clv-<?php echo esc_attr( $key ); ?>" name="clv_settings[<?php echo esc_attr( $key ); ?>]" type="<?php echo in_array( $key, array( 'opens', 'closes' ), true ) ? 'time' : 'number'; ?>" <?php if ( ! in_array( $key, array( 'opens', 'closes' ), true ) ) : ?>min="<?php echo 'interval' === $key ? '0' : ( 'duration' === $key ? '5' : '1' ); ?>" max="<?php echo 'duration' === $key ? '480' : ( 'interval' === $key ? '240' : '100' ); ?>" step="1"<?php endif; ?> value="<?php echo esc_attr( $s[ $key ] ); ?>"></td></tr>
					<?php endforeach; ?>
					<tr><th scope="row"><label for="clv-blocked">Datas bloqueadas</label></th><td><textarea class="regular-text" rows="7" id="clv-blocked" name="clv_settings[blocked_dates]" aria-describedby="clv-blocked-help"><?php echo esc_textarea( implode( "\n", $s['blocked_dates'] ) ); ?></textarea><p id="clv-blocked-help" class="description">Uma data por linha, em AAAA-MM-DD. Para bloquear um período, inclua cada dia.</p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<p>Um expediente por dia, sem atravessar a meia-noite.</p>
		</div>
		<?php
	}
}
