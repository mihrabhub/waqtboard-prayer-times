<?php
/**
 * Mosque screen: shortcode [mihrab_mosque_screen] and a standalone full-screen page (?mihrab-screen=1).
 *
 * Every setting can come from (lowest to highest priority):
 *   1. built-in defaults, 2. Settings -> Mihrab Prayer Times, 3. shortcode attributes
 *      or URL parameters of the standalone page, 4. the `mihrab_prayer_screen_config` filter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defaults of the mosque screen options.
 */
function mihrab_screen_default_options() {
	return array(
		'mode'             => 'mosque', // mosque | display (homes, airports, shops: no iqama, no black screen)
		'mosque'           => '', // empty = "Prayer Times" title, "none" = no title
		'mosque_note'      => '', // optional plain-text note below mosque name (max 60 chars)
		'date_note'        => '', // optional plain-text note below Hijri date (max 60 chars)
		'iqama_fajr'       => 20,
		'iqama_dhuhr'      => 15,
		'iqama_asr'        => 15,
		'iqama_maghrib'    => 10,
		'iqama_isha'       => 15,
		'blackout'         => 'on',
		'blackout_minutes' => '15', // one number for all prayers, or 5 numbers: fajr,dhuhr,asr,maghrib,isha (0 = no black screen for that prayer)
		'iqama_message'    => 60, // seconds "Iqama time" + elapsed counter stay
		'friday_minutes'   => 45,
		'adhkar'           => 'off', // opt-in post-prayer adhkar after blackout (or after iqama-now when blackout is off)
		'adhkar_minutes'   => 10,
		'adhkar_script'    => 'ar', // ar | local
		'adhkar_translit'  => 'on', // show transliteration (only used when adhkar_script = ar)
		'adhkar_meaning'   => 'on', // show meaning in selected language
		'adhkar_display'   => '', // legacy shortcode alias: ar | meaning | both
		'adhkar_lang'      => '', // empty = same as screen language
		'slides'           => 'off', // opt-in announcement slides between prayers
		'slides_every'     => 5, // minutes between slide cycles
		'slides_duration'  => 12, // seconds per slide
		'slides_counter'   => 'off', // optional 1 / N slide badge
		'slides_items'     => '[]', // JSON array of {image, title, text, group, anim_in, anim_text, anim_loop, anim_out}
		'slides_presets'   => '[]', // JSON array of saved animation presets
		'news'             => '',
		'news_speed'       => 60,
		'background'       => '',
		'overlay'          => 0.65,
		'scale'               => 'normal',
		'standalone'          => 'on',
		'background_rotate'   => 'prayer', // prayer | daily | interval | fixed
		'background_interval' => 30, // minutes when background_rotate = interval
		'color_bg'            => '',
		'color_accent'     => '',
		'color_text'       => '',
		'color_tiles'      => '',
		'color_news'       => '',
	);
}

/**
 * Attribute keys accepted by the shortcode and the standalone page URL.
 */
function mihrab_screen_attribute_keys() {
	return array_merge(
		array_keys( mihrab_prayer_default_options() ),
		array_keys( mihrab_screen_default_options() ),
		array( 'iqama', 'demo' )
	);
}

function mihrab_screen_flag( $value ) {
	return ! in_array( strtolower( (string) $value ), array( 'off', '0', 'no', 'false', '' ), true );
}

/**
 * Sanitize a short plain-text sub-note (trimmed, tags stripped, max 60 characters).
 */
function mihrab_screen_sanitize_note( $value ) {
	$s = trim( sanitize_text_field( (string) $value ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, 60, 'UTF-8' ) : substr( $s, 0, 60 );
}

/**
 * Parse a group schedule string into normalized fixed (HH:MM[:SS]) and relative (Asr-50:00) tokens.
 * Supports anchors: Fajr, Sunrise, Dhuhr, Asr, Maghrib, Isha.
 */
function mihrab_screen_parse_schedule( $raw ) {
	$labels = array(
		'fajr'    => 'Fajr',
		'sunrise' => 'Sunrise',
		'dhuhr'   => 'Dhuhr',
		'asr'     => 'Asr',
		'maghrib' => 'Maghrib',
		'isha'    => 'Isha',
	);
	$tokens = preg_split( '/[,;\r\n]+/', (string) $raw );
	$out    = array();
	$seen   = array();
	foreach ( $tokens as $tok ) {
		$t = trim( $tok );
		if ( '' === $t ) {
			continue;
		}
		if ( preg_match( '/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $t, $m ) ) {
			$h = (int) $m[1];
			$n = (int) $m[2];
			$s = isset( $m[3] ) && '' !== $m[3] ? (int) $m[3] : 0;
			if ( $h < 0 || $h > 23 || $n < 0 || $n > 59 || $s < 0 || $s > 59 ) {
				continue;
			}
			$sec   = $h * 3600 + $n * 60 + $s;
			$label = ( isset( $m[3] ) && '' !== $m[3] ) ? sprintf( '%02d:%02d:%02d', $h, $n, $s ) : sprintf( '%02d:%02d', $h, $n );
			$key   = 'fixed|' . $sec;
			if ( ! isset( $seen[ $key ] ) ) {
				$seen[ $key ] = true;
				$out[]        = array(
					'type'   => 'fixed',
					'anchor' => 'fixed',
					'sec'    => $sec,
					'label'  => $label,
				);
			}
			continue;
		}
		if ( preg_match( '/^(fajr|sunrise|dhuhr|asr|maghrib|isha)-(\d{1,3})(?::(\d{2}))?$/i', $t, $m ) ) {
			$anc = strtolower( $m[1] );
			$min = (int) $m[2];
			$s   = isset( $m[3] ) && '' !== $m[3] ? (int) $m[3] : 0;
			if ( $min < 0 || $min > 360 || $s < 0 || $s > 59 ) {
				continue;
			}
			$sec   = $min * 60 + $s;
			$label = sprintf( '%s-%02d:%02d', $labels[ $anc ], $min, $s );
			$key   = $anc . '|' . $sec;
			if ( ! isset( $seen[ $key ] ) ) {
				$seen[ $key ] = true;
				$out[]        = array(
					'type'   => 'rel',
					'anchor' => $anc,
					'sec'    => $sec,
					'label'  => $label,
				);
			}
		}
	}
	return $out;
}

/**
 * Sanitize announcement slides JSON/array (max 15 items; http/https image URLs; plain-text title 80 & text 240 chars).
 * Enforces non-overlapping group schedules on the same anchor (fixed clock or same prayer/sunrise).
 */
function mihrab_screen_sanitize_slides( $raw, $slide_dur = 12 ) {
	if ( is_string( $raw ) ) {
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			$decoded = json_decode( wp_unslash( $raw ), true );
		}
		$items = is_array( $decoded ) ? $decoded : array();
	} else {
		$items = is_array( $raw ) ? $raw : array();
	}
	$cap = function ( $s, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $max, 'UTF-8' ) : substr( $s, 0, $max );
	};
	$dur_each = max( 4, min( 120, (int) $slide_dur ) );
	$out      = array();
	foreach ( $items as $it ) {
		if ( ! is_array( $it ) ) {
			continue;
		}
		$img   = esc_url_raw( trim( (string) ( $it['image'] ?? '' ) ), array( 'http', 'https' ) );
		$title = $cap( trim( sanitize_text_field( (string) ( $it['title'] ?? '' ) ) ), 80 );
		$text  = $cap( trim( sanitize_textarea_field( (string) ( $it['text'] ?? '' ) ) ), 240 );
		if ( '' === $img && '' === $title && '' === $text ) {
			continue;
		}
		$a_in  = $it['anim_in'] ?? 'soft';
		$a_txt = $it['anim_text'] ?? 'words';
		$a_lp  = $it['anim_loop'] ?? 'float_sheen';
		$a_out = $it['anim_out'] ?? 'fade';
		$sched = $cap( trim( sanitize_text_field( (string) ( $it['schedule'] ?? '' ) ) ), 160 );
		$out[] = array(
			'image'     => $img,
			'title'     => $title,
			'text'      => $text,
			'group'     => $cap( trim( sanitize_text_field( (string) ( $it['group'] ?? '' ) ) ), 30 ) ?: 'General',
			'schedule'  => $sched,
			'anim_in'   => in_array( $a_in, array( 'soft', 'up', 'zoom', 'fade' ), true ) ? $a_in : 'soft',
			'anim_text' => in_array( $a_txt, array( 'words', 'fade', 'none' ), true ) ? $a_txt : 'words',
			'anim_loop' => in_array( $a_lp, array( 'float_sheen', 'sheen', 'none' ), true ) ? $a_lp : 'float_sheen',
			'anim_out'  => in_array( $a_out, array( 'fade', 'slide' ), true ) ? $a_out : 'fade',
		);
		if ( count( $out ) >= 15 ) {
			break;
		}
	}
	// Group slides and enforce non-overlapping schedules on each anchor.
	$groups = array();
	foreach ( $out as $idx => $item ) {
		$g = $item['group'];
		if ( ! isset( $groups[ $g ] ) ) {
			$groups[ $g ] = array( 'idxs' => array(), 'raw' => '' );
		}
		$groups[ $g ]['idxs'][] = $idx;
		if ( '' === $groups[ $g ]['raw'] && '' !== $item['schedule'] ) {
			$groups[ $g ]['raw'] = $item['schedule'];
		}
	}
	$accepted = array();
	foreach ( $groups as $g => $info ) {
		$dur    = count( $info['idxs'] ) * $dur_each;
		$parsed = mihrab_screen_parse_schedule( $info['raw'] );
		$kept   = array();
		foreach ( $parsed as $tok ) {
			$anc   = $tok['anchor'];
			$start = $tok['sec'];
			$end   = $start + $dur;
			$clash = false;
			if ( isset( $accepted[ $anc ] ) ) {
				foreach ( $accepted[ $anc ] as $iv ) {
					if ( $start < $iv[1] && $end > $iv[0] ) {
						$clash = true;
						break;
					}
				}
			}
			if ( ! $clash ) {
				$accepted[ $anc ][] = array( $start, $end );
				$kept[]             = $tok['label'];
			}
		}
		$clean_sched = implode( ', ', $kept );
		foreach ( $info['idxs'] as $idx ) {
			$out[ $idx ]['schedule'] = $clean_sched;
		}
	}
	return $out;
}

/**
 * Sanitize saved animation presets (max 10 items).
 */
function mihrab_screen_sanitize_presets( $raw ) {
	if ( is_string( $raw ) ) {
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			$decoded = json_decode( wp_unslash( $raw ), true );
		}
		$items = is_array( $decoded ) ? $decoded : array();
	} else {
		$items = is_array( $raw ) ? $raw : array();
	}
	$out = array();
	foreach ( $items as $it ) {
		if ( ! is_array( $it ) ) {
			continue;
		}
		$name = trim( sanitize_text_field( (string) ( $it['name'] ?? '' ) ) );
		if ( '' === $name ) {
			continue;
		}
		$p_in  = $it['anim_in'] ?? 'soft';
		$p_txt = $it['anim_text'] ?? 'words';
		$p_lp  = $it['anim_loop'] ?? 'float_sheen';
		$p_out = $it['anim_out'] ?? 'fade';
		$out[] = array(
			'name'      => function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 30, 'UTF-8' ) : substr( $name, 0, 30 ),
			'anim_in'   => in_array( $p_in, array( 'soft', 'up', 'zoom', 'fade' ), true ) ? $p_in : 'soft',
			'anim_text' => in_array( $p_txt, array( 'words', 'fade', 'none' ), true ) ? $p_txt : 'words',
			'anim_loop' => in_array( $p_lp, array( 'float_sheen', 'sheen', 'none' ), true ) ? $p_lp : 'float_sheen',
			'anim_out'  => in_array( $p_out, array( 'fade', 'slide' ), true ) ? $p_out : 'fade',
		);
		if ( count( $out ) >= 10 ) {
			break;
		}
	}
	return $out;
}

/**
 * Sanitize a single hex color (accepts optional leading "#" so URL query params work cleanly).
 */
function mihrab_screen_sanitize_hex( $value ) {
	$v = trim( (string) $value );
	if ( '' === $v ) {
		return '';
	}
	if ( '#' !== $v[0] ) {
		$v = '#' . $v;
	}
	$clean = sanitize_hex_color( $v );
	return $clean ? strtolower( $clean ) : '';
}

/**
 * Parse one or multiple background image URLs separated by newlines or "|".
 */
function mihrab_screen_sanitize_backgrounds( $raw ) {
	$items = is_array( $raw ) ? $raw : preg_split( '/\r\n|\r|\n|\|/', (string) $raw );
	$out   = array();
	foreach ( $items as $item ) {
		$url = esc_url_raw( trim( (string) $item ), array( 'http', 'https' ) );
		if ( '' !== $url ) {
			$out[] = $url;
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * Build the JS configuration from defaults, saved settings and overrides.
 */
function mihrab_screen_config( $atts = array() ) {
	$prayer = wp_parse_args( get_option( 'mihrab_prayer_options', array() ), mihrab_prayer_default_options() );
	$screen = wp_parse_args( get_option( 'mihrab_screen_options', array() ), mihrab_screen_default_options() );
	$a      = wp_parse_args( array_intersect_key( (array) $atts, array_flip( mihrab_screen_attribute_keys() ) ), array_merge( $prayer, $screen, array( 'iqama' => '', 'demo' => '' ) ) );

	$iqama = array(
		'fajr'    => (float) $a['iqama_fajr'],
		'dhuhr'   => (float) $a['iqama_dhuhr'],
		'asr'     => (float) $a['iqama_asr'],
		'maghrib' => (float) $a['iqama_maghrib'],
		'isha'    => (float) $a['iqama_isha'],
	);
	// iqama="20,15,15,10,15" (fajr, dhuhr, asr, maghrib, isha) overrides the per-prayer values.
	if ( '' !== trim( (string) $a['iqama'] ) ) {
		$parts = array_map( 'trim', explode( ',', (string) $a['iqama'] ) );
		foreach ( array( 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha' ) as $i => $p ) {
			if ( isset( $parts[ $i ] ) && is_numeric( $parts[ $i ] ) ) {
				$iqama[ $p ] = (float) $parts[ $i ];
			}
		}
	}
	foreach ( $iqama as $p => $v ) {
		$iqama[ $p ] = max( 0, min( 120, $v ) );
	}

	$news = is_array( $a['news'] ) ? $a['news'] : preg_split( '/\r\n|\r|\n|\|/', (string) $a['news'] );
	$news = array_values( array_filter( array_map( 'sanitize_text_field', $news ), 'strlen' ) );

	$lang = mihrab_prayer_lang( $a['lang'] );
	$mode = ( 'display' === $a['mode'] ) ? 'display' : 'mosque';

	$bo_parts = array_map( 'trim', explode( ',', (string) $a['blackout_minutes'] ) );
	$blackout = array();
	foreach ( array( 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha' ) as $i => $p ) {
		$v                = isset( $bo_parts[ $i ] ) && is_numeric( $bo_parts[ $i ] ) ? $bo_parts[ $i ] : ( is_numeric( $bo_parts[0] ) ? $bo_parts[0] : 15 );
		$blackout[ $p ]   = max( 0, min( 120, (float) $v ) );
	}

	$demo = in_array( $a['demo'], array( 'normal', 'adhan', 'iqama', 'blackout', 'adhkar', 'slides', 'friday' ), true ) ? $a['demo'] : '';

	$bgs    = mihrab_screen_sanitize_backgrounds( $a['background'] ?? '' );
	$bg_rot = ( isset( $a['background_rotate'] ) && in_array( $a['background_rotate'], array( 'prayer', 'daily', 'interval', 'fixed' ), true ) ) ? $a['background_rotate'] : 'prayer';
	$bg_int = max( 1, min( 1440, (int) ( $a['background_interval'] ?? 30 ) ) );

	$adhkar_script   = ( 'local' === ( $a['adhkar_script'] ?? 'ar' ) ) ? 'local' : 'ar';
	$adhkar_translit = mihrab_screen_flag( $a['adhkar_translit'] ?? 'on' );
	$adhkar_meaning  = mihrab_screen_flag( $a['adhkar_meaning'] ?? 'on' );
	if ( isset( $atts['adhkar_display'] ) && in_array( $atts['adhkar_display'], array( 'ar', 'meaning', 'both' ), true ) ) {
		$adhkar_script   = 'ar';
		$adhkar_translit = ( 'both' === $atts['adhkar_display'] );
		$adhkar_meaning  = ( 'ar' !== $atts['adhkar_display'] );
	}

	$cfg = array(
		'mode'                => $mode,
		'lang'                => $lang,
		'city'                => sanitize_text_field( $a['city'] ),
		'country'             => strtoupper( substr( sanitize_text_field( $a['country'] ), 0, 2 ) ),
		'lat'                 => (float) $a['lat'],
		'lng'                 => (float) $a['lng'],
		'elev'                => (float) $a['elev'],
		'tz'                  => sanitize_text_field( $a['tz'] ),
		'mosque'              => sanitize_text_field( $a['mosque'] ),
		'mosqueNote'          => mihrab_screen_sanitize_note( $a['mosque_note'] ?? '' ),
		'dateNote'            => mihrab_screen_sanitize_note( $a['date_note'] ?? '' ),
		'iqama'               => $iqama,
		'blackout'            => 'mosque' === $mode && mihrab_screen_flag( $a['blackout'] ),
		'blackoutMinutes'     => $blackout,
		'fridayMinutes'       => 'mosque' === $mode ? max( 0, min( 180, (float) $a['friday_minutes'] ) ) : 0,
		'adhkar'              => mihrab_screen_flag( $a['adhkar'] ?? 'off' ) || 'adhkar' === $demo,
		'adhkarMinutes'       => max( 1, min( 30, (int) ( $a['adhkar_minutes'] ?? 10 ) ) ),
		'adhkarScript'        => $adhkar_script,
		'adhkarTranslit'      => $adhkar_translit,
		'adhkarMeaning'       => $adhkar_meaning,
		'adhkarLang'          => ( '' !== trim( (string) ( $a['adhkar_lang'] ?? '' ) ) ) ? mihrab_prayer_lang( $a['adhkar_lang'] ) : $lang,
		'adhkarBase'          => MIHRAB_PRAYER_WP_URL,
		'slides'              => mihrab_screen_flag( $a['slides'] ?? 'off' ) || 'slides' === $demo,
		'slidesEvery'         => max( 1, min( 120, (int) ( $a['slides_every'] ?? 5 ) ) ),
		'slidesDuration'      => max( 4, min( 120, (int) ( $a['slides_duration'] ?? 12 ) ) ),
		'slidesCounter'       => mihrab_screen_flag( $a['slides_counter'] ?? 'off' ),
		'slidesItems'         => mihrab_screen_sanitize_slides( $a['slides_items'] ?? '[]', max( 4, min( 120, (int) ( $a['slides_duration'] ?? 12 ) ) ) ),
		'timetable'           => function_exists( 'mihrab_prayer_parse_csv' ) ? mihrab_prayer_parse_csv( $prayer['custom_csv'] ?? '' )['rows'] : array(),
		'news'                => $news,
		'newsSpeed'           => max( 10, min( 300, (float) $a['news_speed'] ) ),
		'background'          => $bgs ? $bgs[0] : '',
		'backgrounds'         => $bgs,
		'backgroundRotate'    => $bg_rot,
		'backgroundInterval'  => $bg_int,
		'overlay'             => max( 0, min( 0.95, (float) $a['overlay'] ) ),
		'scale'               => ( 'large' === $a['scale'] ) ? 'large' : 'normal',
		'iqamaMessageSeconds' => max( 5, min( 600, (float) $a['iqama_message'] ) ),
		'wakeLock'            => true,
		'hijriOffset'         => mihrab_prayer_hijri_offset( $a['hijri_offset'] ),
		'demo'                => $demo,
		'colors'              => array(
			'bg'     => mihrab_screen_sanitize_hex( $a['color_bg'] ?? '' ),
			'accent' => mihrab_screen_sanitize_hex( $a['color_accent'] ?? '' ),
			'text'   => mihrab_screen_sanitize_hex( $a['color_text'] ?? '' ),
			'tiles'  => mihrab_screen_sanitize_hex( $a['color_tiles'] ?? '' ),
			'news'   => mihrab_screen_sanitize_hex( $a['color_news'] ?? '' ),
		),
		'i18n'                => mihrab_prayer_i18n( $lang ),
	);

	/**
	 * Filter the mosque screen configuration before it is rendered.
	 *
	 * @param array $cfg  Configuration passed to mihrab-screen.js.
	 * @param array $atts Raw shortcode attributes / URL parameters.
	 */
	return apply_filters( 'mihrab_prayer_screen_config', $cfg, $atts );
}

/**
 * Screen markup (shared by the shortcode and the standalone page).
 */
function mihrab_screen_markup( $cfg, $standalone = false ) {
	$t     = mihrab_prayer_i18n( $cfg['lang'] );
	$rtl   = ( 'rtl' === ( $t['dir'] ?? '' ) );
	$names = array();
	foreach ( array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha' ) as $k ) {
		$names[ $k ] = $t[ $k ];
	}
	$iq_label = $t['iqama'];

	$tiles = '';
	foreach ( $names as $key => $label ) {
		$iq     = ( 'sunrise' === $key ) ? '<span class="mihrab-screen__iq" hidden>&nbsp;</span>' : '<span class="mihrab-screen__iq">' . esc_html( $iq_label ) . ' <span class="mihrab-screen__iqama">--:--</span></span>';
		$tiles .= '<div class="mihrab-screen__tile' . ( 'sunrise' === $key ? ' is-sunrise' : '' ) . '" data-key="' . esc_attr( $key ) . '"><span class="mihrab-screen__tile-name">' . esc_html( $label ) . '</span><span class="mihrab-screen__adhan">--:--</span>' . $iq . '</div>';
	}

	$color_vars = array(
		'bg'     => '--ms-c-bg',
		'accent' => '--ms-c-acc',
		'text'   => '--ms-c-ink',
		'tiles'  => '--ms-c-tile',
		'news'   => '--ms-c-news',
	);
	$style_parts = array( '--ms-overlay:' . number_format( (float) $cfg['overlay'], 2, '.', '' ) );
	$has_custom  = false;
	foreach ( $color_vars as $ck => $var ) {
		$hex = mihrab_screen_sanitize_hex( $cfg['colors'][ $ck ] ?? '' );
		if ( '' !== $hex ) {
			$style_parts[] = $var . ':' . $hex;
			$has_custom    = true;
		}
	}
	$classes = 'mihrab-screen' . ( $standalone ? ' is-standalone' : '' ) . ( '' !== $cfg['background'] ? ' has-image' : '' ) . ( $has_custom ? ' has-custom-colors' : '' );
	$style   = implode( ';', $style_parts ) . ';';
	// Empty = default title; "none" = no title at all.
	$mosque  = '' === $cfg['mosque'] ? $t['title'] : ( 'none' === strtolower( $cfg['mosque'] ) ? '' : $cfg['mosque'] );

	ob_start();
	?>
<div class="<?php echo esc_attr( $classes ); ?>" data-state="loading" dir="<?php echo $rtl ? 'rtl' : 'ltr'; ?>" lang="<?php echo esc_attr( $cfg['lang'] ); ?>" data-scale="<?php echo esc_attr( $cfg['scale'] ); ?>" data-mode="<?php echo esc_attr( $cfg['mode'] ); ?>" style="<?php echo esc_attr( $style ); ?>" data-config="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
	<div class="mihrab-screen__bg"><?php if ( '' !== $cfg['background'] ) : ?><img class="mihrab-screen__bg-img is-active" src="<?php echo esc_url( $cfg['background'], array( 'http', 'https' ) ); ?>" alt="" aria-hidden="true"><img class="mihrab-screen__bg-img" alt="" aria-hidden="true"><?php endif; ?></div><div class="mihrab-screen__shade"></div>
	<div class="mihrab-screen__main">
		<div class="mihrab-screen__top">
			<div class="mihrab-screen__brand">
				<div class="mihrab-screen__mosque"<?php echo '' === $mosque ? ' hidden' : ''; ?>><?php echo esc_html( $mosque ); ?></div>
				<?php if ( '' !== $cfg['mosqueNote'] ) : ?><div class="mihrab-screen__note mihrab-screen__note--mosque"><?php echo esc_html( $cfg['mosqueNote'] ); ?></div><?php endif; ?>
			</div>
			<div class="mihrab-screen__dates">
				<div class="mihrab-screen__date"></div>
				<div class="mihrab-screen__hijri"></div>
				<?php if ( '' !== $cfg['dateNote'] ) : ?><div class="mihrab-screen__note mihrab-screen__note--date"><?php echo esc_html( $cfg['dateNote'] ); ?></div><?php endif; ?>
			</div>
		</div>
		<div class="mihrab-screen__center">
			<div class="mihrab-screen__clock">--:--</div>
			<div class="mihrab-screen__next" aria-live="polite"><span class="mihrab-screen__next-label"></span><span class="mihrab-screen__next-count" role="timer"></span></div>
			<div class="mihrab-screen__iqama-view" aria-live="polite">
				<div class="mihrab-screen__big-name"></div>
				<div class="mihrab-screen__big-label"></div>
				<div class="mihrab-screen__big-count" role="timer">--:--</div>
				<div class="mihrab-screen__bar"><span></span></div>
			</div>
		</div>
		<div class="mihrab-screen__tiles"><?php echo $tiles; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?></div>
		<div class="mihrab-screen__credit"><a href="https://mihrabhub.com" target="_blank" rel="noopener">Powered by MihrabHub &#45; mihrabhub.com</a></div>
	</div>
	<div class="mihrab-screen__news" aria-hidden="true"><div class="mihrab-screen__news-track"></div></div>
	<div class="mihrab-screen__adhkar" aria-live="polite">
		<div class="mihrab-screen__adhkar-top">
			<span class="mihrab-screen__adhkar-meta">
				<span class="mihrab-screen__adhkar-clock">--:--</span>
				<span class="mihrab-screen__adhkar-idx"></span>
			</span>
		</div>
		<div class="mihrab-screen__adhkar-body">
			<div class="mihrab-screen__adhkar-card">
				<span class="mihrab-screen__adhkar-rep"></span>
				<p class="mihrab-screen__adhkar-ar" dir="rtl" lang="ar"></p>
				<div class="mihrab-screen__adhkar-sep" hidden></div>
				<p class="mihrab-screen__adhkar-tr" hidden></p>
				<p class="mihrab-screen__adhkar-mean" hidden></p>
			</div>
		</div>
		<div class="mihrab-screen__adhkar-foot">
			<span class="mihrab-screen__adhkar-src"></span>
			<div class="mihrab-screen__adhkar-bar"><span></span></div>
		</div>
	</div>
	<div class="mihrab-screen__slides" aria-live="polite">
		<img class="mihrab-screen__slides-bg" alt="" aria-hidden="true" hidden>
		<div class="mihrab-screen__slides-top">
			<span class="mihrab-screen__slides-meta">
				<span class="mihrab-screen__slides-clock">--:--</span>
				<span class="mihrab-screen__slides-idx" hidden></span>
			</span>
		</div>
		<div class="mihrab-screen__slide-stage">
			<div class="mihrab-screen__slide-media" hidden><img class="mihrab-screen__slide-img" alt=""></div>
			<div class="mihrab-screen__slide-copy" hidden>
				<div class="mihrab-screen__slide-orn" aria-hidden="true"><span></span><i></i><span></span></div>
				<div class="mihrab-screen__slide-title" hidden></div>
				<div class="mihrab-screen__slide-rule" aria-hidden="true" hidden></div>
				<div class="mihrab-screen__slide-text" hidden></div>
			</div>
		</div>
		<div class="mihrab-screen__slides-foot">
			<div class="mihrab-screen__slides-bar"><span></span></div>
		</div>
	</div>
	<div class="mihrab-screen__black"></div>
	<div class="mihrab-screen__error" role="alert"></div>
	<button type="button" class="mihrab-screen__fs"></button>
</div>
	<?php
	return ob_get_clean();
}

function mihrab_screen_register_assets() {
	wp_register_style( 'mihrab-screen', MIHRAB_PRAYER_WP_URL . 'assets/mihrab-screen.css', array(), MIHRAB_PRAYER_WP_VERSION );
	wp_register_script( 'mihrab-screen', MIHRAB_PRAYER_WP_URL . 'assets/mihrab-screen.js', array( 'mihrab-prayer-engine' ), MIHRAB_PRAYER_WP_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'mihrab_screen_register_assets', 11 );

/**
 * [mihrab_mosque_screen mosque="..." iqama="20,15,15,10,15" blackout="on" blackout_minutes="15"
 *   friday_minutes="45" news="first line|second line" background="https://..." overlay="0.55" scale="normal|large"]
 */
function mihrab_screen_shortcode( $atts ) {
	$cfg = mihrab_screen_config( (array) $atts );
	wp_enqueue_style( 'mihrab-screen' );
	mihrab_prayer_enqueue_engine( $cfg['country'] );
	wp_enqueue_script( 'mihrab-screen' );
	return mihrab_screen_markup( $cfg );
}
add_shortcode( 'mihrab_mosque_screen', 'mihrab_screen_shortcode' );

/**
 * Standalone page: https://example.com/?mihrab-screen=1 (any shortcode attribute may be added as a URL parameter).
 */
function mihrab_screen_standalone() {
	if ( ! isset( $_GET['mihrab-screen'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$screen = wp_parse_args( get_option( 'mihrab_screen_options', array() ), mihrab_screen_default_options() );
	if ( ! mihrab_screen_flag( $screen['standalone'] ) ) {
		return;
	}
	$atts = array();
	foreach ( mihrab_screen_attribute_keys() as $key ) {
		if ( 'credit' === $key ) {
			continue;
		}
		if ( isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$atts[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}
	$cfg = mihrab_screen_config( $atts );
	$v   = rawurlencode( MIHRAB_PRAYER_WP_VERSION );
	$region = mihrab_prayer_region_file( $cfg['country'] );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $cfg['lang'] ); ?>" dir="<?php echo 'rtl' === ( mihrab_prayer_i18n( $cfg['lang'] )['dir'] ?? '' ) ? 'rtl' : 'ltr'; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( '' !== $cfg['mosque'] ? $cfg['mosque'] : get_bloginfo( 'name' ) ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( MIHRAB_PRAYER_WP_URL . 'assets/mihrab-screen.css?ver=' . $v ); ?>">
<style>html,body{margin:0;background:#000;overflow:hidden}</style>
</head>
<body>
	<?php echo mihrab_screen_markup( $cfg, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php if ( '' !== $region ) : ?><script src="<?php echo esc_url( MIHRAB_PRAYER_WP_URL . $region . '?ver=' . $v ); ?>"></script>
<?php endif; ?>
<script src="<?php echo esc_url( MIHRAB_PRAYER_WP_URL . 'assets/prayer-engine.js?ver=' . $v ); ?>"></script>
<script src="<?php echo esc_url( MIHRAB_PRAYER_WP_URL . 'assets/mihrab-screen.js?ver=' . $v ); ?>"></script>
</body>
</html>
	<?php
	exit;
}
add_action( 'template_redirect', 'mihrab_screen_standalone', 0 );

/**
 * Settings: stored separately from the card options.
 */
function mihrab_screen_register_settings() {
	register_setting( 'mihrab_prayer_group', 'mihrab_screen_options', 'mihrab_screen_sanitize_options' );
}
add_action( 'admin_init', 'mihrab_screen_register_settings' );

function mihrab_screen_sanitize_options( $input ) {
	$d   = mihrab_screen_default_options();
	$in  = (array) $input;
	$out = array(
		'mosque'      => sanitize_text_field( $in['mosque'] ?? '' ),
		'mosque_note' => mihrab_screen_sanitize_note( $in['mosque_note'] ?? '' ),
		'date_note'   => mihrab_screen_sanitize_note( $in['date_note'] ?? '' ),
		'news'        => sanitize_textarea_field( $in['news'] ?? '' ),
		'background'          => implode( "\n", mihrab_screen_sanitize_backgrounds( $in['background'] ?? '' ) ),
		'background_rotate'   => ( isset( $in['background_rotate'] ) && in_array( $in['background_rotate'], array( 'prayer', 'daily', 'interval', 'fixed' ), true ) ) ? $in['background_rotate'] : 'prayer',
		'background_interval' => max( 1, min( 1440, (int) ( $in['background_interval'] ?? $d['background_interval'] ) ) ),
		'scale'      => ( 'large' === ( $in['scale'] ?? '' ) ) ? 'large' : 'normal',
		'blackout'   => empty( $in['blackout'] ) ? 'off' : 'on',
		'adhkar'     => empty( $in['adhkar'] ) ? 'off' : 'on',
		'adhkar_minutes' => max( 1, min( 30, (int) ( $in['adhkar_minutes'] ?? $d['adhkar_minutes'] ) ) ),
		'adhkar_script'   => ( 'local' === ( $in['adhkar_script'] ?? '' ) ) ? 'local' : 'ar',
		'adhkar_translit' => empty( $in['adhkar_translit'] ) ? 'off' : 'on',
		'adhkar_meaning'  => empty( $in['adhkar_meaning'] ) ? 'off' : 'on',
		'adhkar_display'  => '',
		'adhkar_lang'     => ( '' !== trim( (string) ( $in['adhkar_lang'] ?? '' ) ) ) ? mihrab_prayer_lang( $in['adhkar_lang'] ) : '',
		'slides'          => empty( $in['slides'] ) ? 'off' : 'on',
		'slides_every'    => max( 1, min( 120, (int) ( $in['slides_every'] ?? $d['slides_every'] ) ) ),
		'slides_duration' => max( 4, min( 120, (int) ( $in['slides_duration'] ?? $d['slides_duration'] ) ) ),
		'slides_counter'  => empty( $in['slides_counter'] ) ? 'off' : 'on',
		'slides_items'    => wp_json_encode( mihrab_screen_sanitize_slides( $in['slides_items'] ?? '[]', max( 4, min( 120, (int) ( $in['slides_duration'] ?? $d['slides_duration'] ) ) ) ), JSON_UNESCAPED_UNICODE ),
		'slides_presets'  => wp_json_encode( mihrab_screen_sanitize_presets( $in['slides_presets'] ?? '[]' ), JSON_UNESCAPED_UNICODE ),
		'mode'       => ( 'display' === ( $in['mode'] ?? '' ) ) ? 'display' : 'mosque',
		'blackout_minutes' => preg_match( '/^\s*\d+(\s*,\s*\d+){0,4}\s*$/', (string) ( $in['blackout_minutes'] ?? '' ) ) ? preg_replace( '/\s+/', '', $in['blackout_minutes'] ) : $d['blackout_minutes'],
		'standalone' => empty( $in['standalone'] ) ? 'off' : 'on',
		'overlay'    => max( 0, min( 0.95, (float) ( $in['overlay'] ?? $d['overlay'] ) ) ),
		'color_bg'     => mihrab_screen_sanitize_hex( $in['color_bg'] ?? '' ),
		'color_accent' => mihrab_screen_sanitize_hex( $in['color_accent'] ?? '' ),
		'color_text'   => mihrab_screen_sanitize_hex( $in['color_text'] ?? '' ),
		'color_tiles'  => mihrab_screen_sanitize_hex( $in['color_tiles'] ?? '' ),
		'color_news'   => mihrab_screen_sanitize_hex( $in['color_news'] ?? '' ),
	);
	foreach ( array( 'iqama_fajr', 'iqama_dhuhr', 'iqama_asr', 'iqama_maghrib', 'iqama_isha', 'friday_minutes', 'news_speed', 'iqama_message' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) && is_numeric( $in[ $k ] ) ? max( 0, (int) $in[ $k ] ) : $d[ $k ];
	}
	return $out;
}

/**
 * "Mosque screen" section of the settings page.
 */
function mihrab_screen_settings_section() {
	$s   = wp_parse_args( get_option( 'mihrab_screen_options', array() ), mihrab_screen_default_options() );
	$url = add_query_arg( 'mihrab-screen', '1', home_url( '/' ) );
	$n   = 'mihrab_screen_options';
	$labels = array(
		'fajr'    => __( 'Fajr', 'mihrab-prayer-times' ),
		'dhuhr'   => __( 'Dhuhr', 'mihrab-prayer-times' ),
		'asr'     => __( 'Asr', 'mihrab-prayer-times' ),
		'maghrib' => __( 'Maghrib', 'mihrab-prayer-times' ),
		'isha'    => __( 'Isha', 'mihrab-prayer-times' ),
	);
	$bo_on      = ( 'on' === $s['blackout'] );
	$adhkar_on  = ( 'on' === $s['adhkar'] );
	$slides_on  = ( 'on' === $s['slides'] );
	$slides_arr    = mihrab_screen_sanitize_slides( $s['slides_items'] ?? '[]', max( 4, min( 120, (int) ( $s['slides_duration'] ?? 12 ) ) ) );
	$slides_presets = mihrab_screen_sanitize_presets( $s['slides_presets'] ?? '[]' );
	$slides_cnt    = count( $slides_arr );
	$slides_tag = $slides_on
		? ( $slides_cnt > 0
			/* translators: %d: number of announcement slides. */
			? sprintf( _n( '%d slide', '%d slides', $slides_cnt, 'mihrab-prayer-times' ), $slides_cnt )
			: __( 'On', 'mihrab-prayer-times' ) )
		: __( 'Off', 'mihrab-prayer-times' );
	$has_text   = ( '' !== trim( (string) $s['news'] ) || '' !== trim( (string) $s['mosque_note'] ) || '' !== trim( (string) $s['date_note'] ) );
	$bg_cnt     = count( mihrab_screen_sanitize_backgrounds( $s['background'] ?? '' ) );
	$has_scol   = ( '' !== $s['color_bg'] || '' !== $s['color_accent'] || '' !== $s['color_text'] || '' !== $s['color_tiles'] || '' !== $s['color_news'] );
	$look_tag   = $bg_cnt > 0
		/* translators: %d: number of background images. */
		? sprintf( _n( '%d image', '%d images', $bg_cnt, 'mihrab-prayer-times' ), $bg_cnt )
		: ( $has_scol ? __( 'Custom', 'mihrab-prayer-times' ) : __( 'Default', 'mihrab-prayer-times' ) );
	?>
	<section class="mihrab-admin__card" id="mosque-screen">
		<h2><?php esc_html_e( 'Mosque screen', 'mihrab-prayer-times' ); ?></h2>
		<p class="description" style="margin-top:0"><?php esc_html_e( 'Start with the essentials below, then open any optional section only if you need it.', 'mihrab-prayer-times' ); ?></p>
		<div class="mihrab-admin__fields">
			<p class="mihrab-admin__field">
				<label for="ms-mode"><?php esc_html_e( 'Screen type', 'mihrab-prayer-times' ); ?></label>
				<select id="ms-mode" name="<?php echo esc_attr( $n ); ?>[mode]">
					<option value="mosque" <?php selected( $s['mode'], 'mosque' ); ?>><?php esc_html_e( 'Mosque (iqama times, iqama countdown, optional black screen)', 'mihrab-prayer-times' ); ?></option>
					<option value="display" <?php selected( $s['mode'], 'display' ); ?>><?php esc_html_e( 'General display — home, airport, shop (adhan times only)', 'mihrab-prayer-times' ); ?></option>
				</select>
			</p>
			<p class="mihrab-admin__field">
				<label for="ms-mosque"><?php esc_html_e( 'Mosque name', 'mihrab-prayer-times' ); ?></label>
				<input id="ms-mosque" name="<?php echo esc_attr( $n ); ?>[mosque]" type="text" value="<?php echo esc_attr( $s['mosque'] ); ?>" placeholder="<?php esc_attr_e( 'Empty = “Prayer Times”, none = no title', 'mihrab-prayer-times' ); ?>">
			</p>
		</div>
		<p class="mihrab-admin__label"><?php esc_html_e( 'Minutes between adhan and iqama', 'mihrab-prayer-times' ); ?></p>
		<div class="mihrab-admin__fields mihrab-admin__fields--5">
			<?php foreach ( $labels as $p => $label ) : ?>
				<p class="mihrab-admin__field">
					<label for="ms-iq-<?php echo esc_attr( $p ); ?>"><?php echo esc_html( $label ); ?></label>
					<input id="ms-iq-<?php echo esc_attr( $p ); ?>" name="<?php echo esc_attr( $n . '[iqama_' . $p . ']' ); ?>" type="number" min="0" max="120" value="<?php echo esc_attr( $s[ 'iqama_' . $p ] ); ?>">
				</p>
			<?php endforeach; ?>
		</div>

		<details class="mpa-acc">
			<summary>
				<span><?php esc_html_e( 'Black screen & Friday', 'mihrab-prayer-times' ); ?></span>
				<span class="mpa-acc__tag<?php echo $bo_on ? ' is-on' : ''; ?>"><?php echo esc_html( $bo_on ? __( 'On', 'mihrab-prayer-times' ) : __( 'Off', 'mihrab-prayer-times' ) ); ?></span>
			</summary>
			<div class="mpa-acc__body">
				<div class="mihrab-admin__fields">
					<p class="mihrab-admin__field mihrab-admin__field--full">
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[blackout]" value="1" <?php checked( 'on', $s['blackout'] ); ?>> <?php esc_html_e( 'Black screen during the prayer', 'mihrab-prayer-times' ); ?></label>
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-bo"><?php esc_html_e( 'Screen wakes up after (minutes from iqama): one number, or Fajr,Dhuhr,Asr,Maghrib,Isha — 0 = stays on for that prayer', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-bo" name="<?php echo esc_attr( $n ); ?>[blackout_minutes]" type="text" dir="ltr" placeholder="15 / 20,15,15,10,15" value="<?php echo esc_attr( $s['blackout_minutes'] ); ?>">
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-msg"><?php esc_html_e( '"Iqama time" message with elapsed counter (seconds)', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-msg" name="<?php echo esc_attr( $n ); ?>[iqama_message]" type="number" min="5" max="600" value="<?php echo esc_attr( $s['iqama_message'] ); ?>">
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-fri"><?php esc_html_e( 'Friday: black screen from Dhuhr adhan (minutes, 0 = off)', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-fri" name="<?php echo esc_attr( $n ); ?>[friday_minutes]" type="number" min="0" max="180" value="<?php echo esc_attr( $s['friday_minutes'] ); ?>">
					</p>
				</div>
			</div>
		</details>

		<details class="mpa-acc">
			<summary>
				<span><?php esc_html_e( 'Post-prayer adhkar', 'mihrab-prayer-times' ); ?></span>
				<span class="mpa-acc__tag<?php echo $adhkar_on ? ' is-on' : ''; ?>"><?php echo esc_html( $adhkar_on ? __( 'On', 'mihrab-prayer-times' ) : __( 'Off', 'mihrab-prayer-times' ) ); ?></span>
			</summary>
			<div class="mpa-acc__body">
				<div class="mihrab-admin__fields">
					<p class="mihrab-admin__field mihrab-admin__field--full">
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[adhkar]" value="1" <?php checked( 'on', $s['adhkar'] ); ?>> <?php esc_html_e( 'Show post-prayer adhkar after prayer (optional calm screen)', 'mihrab-prayer-times' ); ?></label>
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-adhkar-min"><?php esc_html_e( 'Adhkar duration (minutes, 1 – 30)', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-adhkar-min" name="<?php echo esc_attr( $n ); ?>[adhkar_minutes]" type="number" min="1" max="30" value="<?php echo esc_attr( $s['adhkar_minutes'] ); ?>">
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-adhkar-lang"><?php esc_html_e( 'Adhkar translation / transliteration language', 'mihrab-prayer-times' ); ?></label>
						<select id="ms-adhkar-lang" name="<?php echo esc_attr( $n ); ?>[adhkar_lang]">
							<option value="" <?php selected( $s['adhkar_lang'], '' ); ?>><?php esc_html_e( 'Same as screen language', 'mihrab-prayer-times' ); ?></option>
							<?php foreach ( mihrab_prayer_languages() as $code => $name ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $s['adhkar_lang'], $code ); ?>><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p class="mihrab-admin__field">
						<span class="mihrab-admin__label" style="display:block;margin:0 0 6px"><?php esc_html_e( 'Adhkar primary text', 'mihrab-prayer-times' ); ?></span>
						<span style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;min-height:36px">
							<label style="display:inline-flex;align-items:center;gap:6px;margin:0;font-weight:500"><input type="radio" name="<?php echo esc_attr( $n ); ?>[adhkar_script]" value="ar" style="width:auto;min-height:0" <?php checked( 'ar', $s['adhkar_script'] ); ?>> <?php esc_html_e( 'Arabic text', 'mihrab-prayer-times' ); ?></label>
							<label style="display:inline-flex;align-items:center;gap:6px;margin:0;font-weight:500"><input type="radio" name="<?php echo esc_attr( $n ); ?>[adhkar_script]" value="local" style="width:auto;min-height:0" <?php checked( 'local', $s['adhkar_script'] ); ?>> <?php esc_html_e( 'Selected language', 'mihrab-prayer-times' ); ?></label>
						</span>
					</p>
					<p class="mihrab-admin__field" id="ms-adhkar-opts">
						<span class="mihrab-admin__label" style="display:block;margin:0 0 6px"><?php esc_html_e( 'Extra lines', 'mihrab-prayer-times' ); ?></span>
						<span style="display:flex;flex-direction:column;gap:6px">
							<label id="ms-adhkar-tr-wrap"<?php echo 'local' === $s['adhkar_script'] ? ' hidden' : ''; ?> style="margin:0"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[adhkar_translit]" value="1" <?php checked( 'on', $s['adhkar_translit'] ); ?>> <?php esc_html_e( 'Show transliteration', 'mihrab-prayer-times' ); ?></label>
							<label id="ms-adhkar-mn-wrap" style="margin:0"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[adhkar_meaning]" value="1" <?php checked( 'on', $s['adhkar_meaning'] ); ?>> <?php esc_html_e( 'Show meaning in the selected language', 'mihrab-prayer-times' ); ?></label>
						</span>
					</p>
				</div>
				<p class="description" style="margin:10px 0 0"><?php esc_html_e( 'Transliteration: English. Meaning: EN, ES, ID, BN, FA (other languages fall back to English).', 'mihrab-prayer-times' ); ?></p>
			</div>
		</details>

		<details class="mpa-acc">
			<summary>
				<span><?php esc_html_e( 'Announcement slides', 'mihrab-prayer-times' ); ?></span>
				<span class="mpa-acc__tag<?php echo $slides_on ? ' is-on' : ''; ?>"><?php echo esc_html( $slides_tag ); ?></span>
			</summary>
			<div class="mpa-acc__body">
				<div class="mihrab-admin__fields">
					<p class="mihrab-admin__field mihrab-admin__field--full">
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[slides]" value="1" <?php checked( 'on', $s['slides'] ); ?>> <?php esc_html_e( 'Show scheduled announcement slides (stops 3 minutes before adhan)', 'mihrab-prayer-times' ); ?></label>
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-slides-dur"><?php esc_html_e( 'Seconds per slide (4 – 120)', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-slides-dur" name="<?php echo esc_attr( $n ); ?>[slides_duration]" type="number" min="4" max="120" value="<?php echo esc_attr( $s['slides_duration'] ); ?>">
					</p>
					<p class="mihrab-admin__field">
						<label style="margin-top:26px"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[slides_counter]" value="1" <?php checked( 'on', $s['slides_counter'] ); ?>> <?php esc_html_e( 'Show slide counter (e.g. 1 / 3)', 'mihrab-prayer-times' ); ?></label>
					</p>
				</div>
				<input type="hidden" id="ms-slides-json" name="<?php echo esc_attr( $n ); ?>[slides_items]" value="<?php echo esc_attr( wp_json_encode( $slides_arr ) ); ?>">
				<input type="hidden" id="ms-slides-presets-json" name="<?php echo esc_attr( $n ); ?>[slides_presets]" value="<?php echo esc_attr( wp_json_encode( $slides_presets ) ); ?>">
				<div id="ms-slides-list" class="mpa-slidelist"></div>
				<div class="mihrab-admin__code-row" style="margin-top:10px">
					<button type="button" class="button" id="ms-group-add"><?php esc_html_e( '+ Add group', 'mihrab-prayer-times' ); ?></button>
				</div>
				<details class="mpa-acc mpa-acc--inner" id="ms-anim-presets-acc">
					<summary>
						<span><?php esc_html_e( 'Animation presets', 'mihrab-prayer-times' ); ?></span>
						<span class="mpa-acc__tag<?php echo count( $slides_presets ) > 0 ? ' is-on' : ''; ?>" id="ms-anim-presets-tag"><?php echo esc_html( count( $slides_presets ) ); ?></span>
					</summary>
					<div class="mpa-acc__body">
						<div id="ms-anim-presets-list" class="mpa-slidelist" style="margin-top:0"></div>
						<div class="mihrab-admin__code-row" style="margin-top:8px">
							<button type="button" class="button" id="ms-anim-preset-add"><?php esc_html_e( '+ Add preset', 'mihrab-prayer-times' ); ?></button>
						</div>
						<p class="description" style="margin:8px 0 0"><?php esc_html_e( 'Save reusable animation presets and apply any preset to a slide, a group, or all slides.', 'mihrab-prayer-times' ); ?></p>
					</div>
				</details>
				<p class="description" style="margin:8px 0 0"><?php esc_html_e( 'Enter fixed 24h times (e.g. 13:30) or relative times after a prayer/sunrise (e.g. Asr-50:00, Sunrise-15:00). Supports Fajr, Sunrise, Dhuhr, Asr, Maghrib, Isha. Separate multiple times with commas. Overlapping groups are rejected; if a scheduled time hits prayer, iqama, blackout, or adhkar, it is silently deferred until those finish. Image-only slides use an automatic blurred matching backdrop.', 'mihrab-prayer-times' ); ?></p>
			</div>
		</details>

		<details class="mpa-acc">
			<summary>
				<span><?php esc_html_e( 'News ticker & screen notes', 'mihrab-prayer-times' ); ?></span>
				<span class="mpa-acc__tag<?php echo $has_text ? ' is-on' : ''; ?>"><?php echo esc_html( $has_text ? __( 'Active', 'mihrab-prayer-times' ) : __( 'Empty', 'mihrab-prayer-times' ) ); ?></span>
			</summary>
			<div class="mpa-acc__body">
				<div class="mihrab-admin__fields">
					<p class="mihrab-admin__field">
						<label for="ms-mosque-note"><?php esc_html_e( 'Note under mosque name (max 60 chars, plain text)', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-mosque-note" name="<?php echo esc_attr( $n ); ?>[mosque_note]" type="text" maxlength="60" value="<?php echo esc_attr( $s['mosque_note'] ); ?>" placeholder="<?php esc_attr_e( 'Optional short line', 'mihrab-prayer-times' ); ?>">
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-date-note"><?php esc_html_e( 'Note under Hijri date (max 60 chars, plain text)', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-date-note" name="<?php echo esc_attr( $n ); ?>[date_note]" type="text" maxlength="60" value="<?php echo esc_attr( $s['date_note'] ); ?>" placeholder="<?php esc_attr_e( 'Optional short line', 'mihrab-prayer-times' ); ?>">
					</p>
					<p class="mihrab-admin__field mihrab-admin__field--full">
						<label for="ms-news"><?php esc_html_e( 'News ticker (one announcement per line, empty = hidden)', 'mihrab-prayer-times' ); ?></label>
						<textarea id="ms-news" name="<?php echo esc_attr( $n ); ?>[news]" rows="3"><?php echo esc_textarea( $s['news'] ); ?></textarea>
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-speed"><?php esc_html_e( 'Ticker speed (characters per minute ×10)', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-speed" name="<?php echo esc_attr( $n ); ?>[news_speed]" type="number" min="10" max="300" value="<?php echo esc_attr( $s['news_speed'] ); ?>">
					</p>
				</div>
			</div>
		</details>

		<details class="mpa-acc">
			<summary>
				<span><?php esc_html_e( 'Appearance, backgrounds & colors', 'mihrab-prayer-times' ); ?></span>
				<span class="mpa-acc__tag<?php echo ( $bg_cnt > 0 || $has_scol ) ? ' is-on' : ''; ?>"><?php echo esc_html( $look_tag ); ?></span>
			</summary>
			<div class="mpa-acc__body">
				<div class="mihrab-admin__fields">
					<p class="mihrab-admin__field">
						<label for="ms-scale"><?php esc_html_e( 'Text size', 'mihrab-prayer-times' ); ?></label>
						<select id="ms-scale" name="<?php echo esc_attr( $n ); ?>[scale]">
							<option value="normal" <?php selected( $s['scale'], 'normal' ); ?>><?php esc_html_e( 'Normal', 'mihrab-prayer-times' ); ?></option>
							<option value="large" <?php selected( $s['scale'], 'large' ); ?>><?php esc_html_e( 'Large (big halls)', 'mihrab-prayer-times' ); ?></option>
						</select>
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-ov"><?php esc_html_e( 'Background darkening (0 – 0.95)', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-ov" name="<?php echo esc_attr( $n ); ?>[overlay]" type="number" min="0" max="0.95" step="0.05" value="<?php echo esc_attr( $s['overlay'] ); ?>">
					</p>
					<p class="mihrab-admin__field mihrab-admin__field--full">
						<label for="ms-bg"><?php esc_html_e( 'Background images (empty = default green texture)', 'mihrab-prayer-times' ); ?></label>
						<span id="ms-bg-list" class="mpa-bglist"></span>
						<span class="mihrab-admin__code-row">
							<button type="button" class="button" id="ms-bg-pick"><?php esc_html_e( 'Add image', 'mihrab-prayer-times' ); ?></button>
						</span>
						<textarea id="ms-bg" name="<?php echo esc_attr( $n ); ?>[background]" rows="3" dir="ltr" placeholder="https://…/fajr.jpg&#10;https://…/dhuhr.jpg" style="margin-top:8px"><?php echo esc_textarea( $s['background'] ); ?></textarea>
					</p>
					<p class="mihrab-admin__field">
						<label for="ms-bg-rot"><?php esc_html_e( 'Change background', 'mihrab-prayer-times' ); ?></label>
						<select id="ms-bg-rot" name="<?php echo esc_attr( $n ); ?>[background_rotate]">
							<option value="prayer" <?php selected( $s['background_rotate'], 'prayer' ); ?>><?php esc_html_e( 'After each prayer', 'mihrab-prayer-times' ); ?></option>
							<option value="daily" <?php selected( $s['background_rotate'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'mihrab-prayer-times' ); ?></option>
							<option value="interval" <?php selected( $s['background_rotate'], 'interval' ); ?>><?php esc_html_e( 'Every N minutes', 'mihrab-prayer-times' ); ?></option>
							<option value="fixed" <?php selected( $s['background_rotate'], 'fixed' ); ?>><?php esc_html_e( 'Fixed (first image only)', 'mihrab-prayer-times' ); ?></option>
						</select>
					</p>
					<p class="mihrab-admin__field" id="ms-bg-int-wrap">
						<label for="ms-bg-int"><?php esc_html_e( 'Interval (minutes)', 'mihrab-prayer-times' ); ?></label>
						<input id="ms-bg-int" name="<?php echo esc_attr( $n ); ?>[background_interval]" type="number" min="1" max="1440" value="<?php echo esc_attr( $s['background_interval'] ); ?>">
					</p>
					<p class="mihrab-admin__field mihrab-admin__field--full">
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[standalone]" value="1" <?php checked( 'on', $s['standalone'] ); ?>> <?php esc_html_e( 'Enable the standalone full-screen page', 'mihrab-prayer-times' ); ?></label>
					</p>
				</div>
				<div class="mpa-scolors">
					<p class="mihrab-admin__label"><?php esc_html_e( 'Screen colors (optional)', 'mihrab-prayer-times' ); ?></p>
					<div class="mpa-presets" role="group" aria-label="<?php esc_attr_e( 'Screen color presets', 'mihrab-prayer-times' ); ?>">
						<button type="button" class="mpa-preset" data-ms-preset="emerald"><i style="background:#0f6e56"></i><?php esc_html_e( 'Default', 'mihrab-prayer-times' ); ?></button>
						<button type="button" class="mpa-preset" data-ms-preset="navy"><i style="background:#1e3a5f"></i><?php esc_html_e( 'Royal Navy', 'mihrab-prayer-times' ); ?></button>
						<button type="button" class="mpa-preset" data-ms-preset="gold"><i style="background:#9a6b24"></i><?php esc_html_e( 'Warm Gold', 'mihrab-prayer-times' ); ?></button>
						<button type="button" class="mpa-preset" data-ms-preset="obsidian"><i style="background:#18181b"></i><?php esc_html_e( 'Obsidian', 'mihrab-prayer-times' ); ?></button>
					</div>
					<div class="mpa-cgrid">
						<?php
						$scolors = array(
							'color_bg'     => __( 'Background', 'mihrab-prayer-times' ),
							'color_accent' => __( 'Accent (countdown & active tile)', 'mihrab-prayer-times' ),
							'color_text'   => __( 'Clock & text', 'mihrab-prayer-times' ),
							'color_tiles'  => __( 'Tiles background', 'mihrab-prayer-times' ),
							'color_news'   => __( 'News ticker background', 'mihrab-prayer-times' ),
						);
						foreach ( $scolors as $ck => $clabel ) :
							$cv = mihrab_screen_sanitize_hex( $s[ $ck ] ?? '' );
							?>
							<div class="mihrab-admin__field">
								<label><?php echo esc_html( $clabel ); ?></label>
								<div class="mpa-crow" data-ms-c-key="<?php echo esc_attr( $ck ); ?>">
									<input type="color" value="<?php echo esc_attr( '' !== $cv ? $cv : '#072620' ); ?>" aria-label="<?php echo esc_attr( $clabel ); ?>">
									<input type="text" name="<?php echo esc_attr( $n . '[' . $ck . ']' ); ?>" dir="ltr" placeholder="#rrggbb" value="<?php echo esc_attr( $cv ); ?>">
									<button type="button" class="mpa-clr" aria-label="<?php esc_attr_e( 'Reset color', 'mihrab-prayer-times' ); ?>">×</button>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</details>

		<p class="mihrab-admin__label"><?php esc_html_e( 'Open on the mosque TV:', 'mihrab-prayer-times' ); ?></p>
		<div class="mihrab-admin__code-row">
			<code id="ms-url"><?php echo esc_html( $url ); ?></code>
			<button type="button" class="button" data-mp-copy="ms-url" data-done="<?php esc_attr_e( 'Copied', 'mihrab-prayer-times' ); ?>"><?php esc_html_e( 'Copy', 'mihrab-prayer-times' ); ?></button>
			<a class="button" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open', 'mihrab-prayer-times' ); ?></a>
		</div>
		<p class="description"><?php esc_html_e( 'Or place [mihrab_mosque_screen] in a page. Shortcode attributes and URL parameters override these settings, e.g. iqama="20,15,15,10,15" blackout="off" news="First|Second".', 'mihrab-prayer-times' ); ?></p>
	</section>
	<?php
}
