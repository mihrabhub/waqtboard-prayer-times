<?php
/**
 * Plugin Name: Mihrab Prayer Times
 * Plugin URI:  https://mihrabhub.com/en/dev/mihrab-prayer/wordpress/
 * Description: Fast, 100% offline Islamic prayer times widget and shortcode calibrated against official national calendars in 23 countries, with a full global astronomical solver.
 * Version:           2.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            MihrabHub
 * Author URI:  https://mihrabhub.com
 * Text Domain: mihrab-prayer-times
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MIHRAB_PRAYER_WP_VERSION', '2.0.0' );
define( 'MIHRAB_PRAYER_WP_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/mosque-screen.php';

/**
 * Default plugin options.
 */
/**
 * Hijri date correction in days, clamped to -2 … 2 (local moon sighting may differ from Umm al-Qura).
 */
function mihrab_prayer_hijri_offset( $value ) {
	return max( -2, min( 2, (int) $value ) );
}

/**
 * Supported custom color layer keys (each accepts "#light", "#light:#dark", or ":#dark").
 */
function mihrab_prayer_color_keys() {
	return array( 'color_header', 'color_bg', 'color_accent', 'color_text', 'color_header_text' );
}

/**
 * Parse a color pair string into array( $light_hex, $dark_hex ); invalid values become ''.
 */
function mihrab_prayer_color_pair( $value ) {
	$parts = explode( ':', (string) $value, 2 );
	$light = sanitize_hex_color( trim( $parts[0] ) );
	$dark  = isset( $parts[1] ) ? sanitize_hex_color( trim( $parts[1] ) ) : '';
	return array( $light ? $light : '', $dark ? $dark : '' );
}

/**
 * Normalize a color pair string to "#light", "#light:#dark", ":#dark", or ''.
 */
function mihrab_prayer_sanitize_color_pair( $value ) {
	list( $light, $dark ) = mihrab_prayer_color_pair( $value );
	if ( '' === $light && '' === $dark ) {
		return '';
	}
	return '' === $dark ? $light : ( $light . ':' . $dark );
}

/**
 * Parse a fixed prayer timetable CSV with strict mosque-grade sanity checks.
 * Fixed columns: date,fajr,sunrise,dhuhr,asr,maghrib,isha,hijri.
 * Empty/unreadable individual cells are filled by the astronomical engine.
 * Invalid calendar dates, conflicting duplicate dates, rows violating chronological order
 * or minimum realistic gaps, and contradictory Hijri dates are rejected completely.
 */
function mihrab_prayer_parse_csv( $raw ) {
	$text  = trim( (string) $raw );
	$empty = array( 'rows' => array(), 'count' => 0, 'rejected' => 0, 'missing_cells' => 0, 'has_hijri' => false, 'missing_sunrise' => 0, 'warnings' => array() );
	if ( '' === $text ) {
		return $empty;
	}
	$lines   = preg_split( '/\r\n|\r|\n/', $text );
	$idx_map = array( 'date' => 0, 'fajr' => 1, 'sunrise' => 2, 'dhuhr' => 3, 'asr' => 4, 'maghrib' => 5, 'isha' => 6, 'hijri' => 7 );
	$start   = 0;
	if ( ! empty( $lines ) ) {
		$first = array_map( function ( $c ) { return strtolower( trim( $c, " \t\xEF\xBB\xBF\"'" ) ); }, str_getcsv( $lines[0] ) );
		if ( in_array( 'date', $first, true ) && in_array( 'fajr', $first, true ) ) {
			$start = 1;
		}
	}
	$to_min = function ( $s ) {
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', $s, $m ) ) {
			return null;
		}
		$h = (int) $m[1];
		$n = (int) $m[2];
		return ( $h >= 0 && $h <= 23 && $n >= 0 && $n <= 59 ) ? ( $h * 60 + $n ) : null;
	};
	$fmt_hm = function ( $mins ) {
		return sprintf( '%02d:%02d', intdiv( $mins, 60 ), $mins % 60 );
	};
	$norm_digits = function ( $s ) {
		$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		return str_replace( $ar, $en, $s );
	};
	$hijri_month_map = array(
		// 1 - Muharram
		'muharram' => 1, 'moharram' => 1, 'muharam' => 1, 'محرم' => 1,
		// 2 - Safar
		'safar' => 2, 'صفر' => 2,
		// 3 - Rabi' al-Awwal
		'rabi al-awwal' => 3, 'rabi al awwal' => 3, 'rabiul awwal' => 3, 'rabi-ul-awwal' => 3, 'rabi 1' => 3, 'rabi i' => 3, 'rabii' => 3,
		'ربيع الأول' => 3, 'ربيع الاول' => 3, 'ربيع أول' => 3, 'ربيع اول' => 3,
		// 4 - Rabi' al-Thani
		'rabi al-thani' => 4, 'rabi al thani' => 4, 'rabi al-akhir' => 4, 'rabi al akhir' => 4, 'rabiul thani' => 4, 'rabiul akhir' => 4, 'rabi 2' => 4, 'rabi ii' => 4,
		'ربيع الثاني' => 4, 'ربيع الآخر' => 4, 'ربيع الاخر' => 4, 'ربيع ثاني' => 4,
		// 5 - Jumada al-Ula
		'jumada al-ula' => 5, 'jumada al ula' => 5, 'jumada al-awwal' => 5, 'jumada al awwal' => 5, 'jumada i' => 5, 'jumada 1' => 5, 'jumadal ula' => 5, 'jumad al-ula' => 5,
		'جمادى الأولى' => 5, 'جمادى الاولى' => 5, 'جمادي الأولى' => 5, 'جمادي الاولى' => 5, 'جمادى أولى' => 5, 'جمادى اولى' => 5, 'جمادى الأول' => 5, 'جمادى الاول' => 5,
		// 6 - Jumada al-Akhirah
		'jumada al-akhirah' => 6, 'jumada al akhirah' => 6, 'jumada al-akhira' => 6, 'jumada al-thani' => 6, 'jumada al thani' => 6, 'jumada ii' => 6, 'jumada 2' => 6, 'jumadal akhirah' => 6,
		'جمادى الآخرة' => 6, 'جمادى الاخيرة' => 6, 'جمادى الأخيرة' => 6, 'جمادى الثانية' => 6, 'جمادي الآخرة' => 6, 'جمادي الأخيرة' => 6, 'جمادي الثانية' => 6, 'جمادى الاخرة' => 6,
		// 7 - Rajab
		'rajab' => 7, 'رجب' => 7,
		// 8 - Sha'ban
		'shaban' => 8, 'shaaban' => 8, 'sha ban' => 8, 'شعبان' => 8,
		// 9 - Ramadan
		'ramadan' => 9, 'ramadhan' => 9, 'رمضان' => 9,
		// 10 - Shawwal
		'shawwal' => 10, 'shawal' => 10, 'شوال' => 10,
		// 11 - Dhu al-Qi'dah
		'dhu al-qidah' => 11, 'dhu al qidah' => 11, 'dhul qidah' => 11, 'dhul-qidah' => 11, 'dhul qadah' => 11, 'zulqadah' => 11, 'zul qadah' => 11, 'dhu al-qadah' => 11,
		'ذو القعدة' => 11, 'ذي القعدة' => 11, 'ذوالقعدة' => 11, 'ذيلقعدة' => 11,
		// 12 - Dhu al-Hijjah
		'dhu al-hijjah' => 12, 'dhu al hijjah' => 12, 'dhul hijjah' => 12, 'dhul-hijjah' => 12, 'zulhijjah' => 12, 'zul hijjah' => 12, 'dhu al-hijja' => 12,
		'ذو الحجة' => 12, 'ذي الحجة' => 12, 'ذوالحجة' => 12, 'ذيلحجة' => 12,
	);
	$parse_hijri = function ( $raw_h ) use ( $norm_digits, $hijri_month_map ) {
		$s = trim( $norm_digits( (string) $raw_h ) );
		if ( '' === $s ) {
			return null;
		}
		// Numeric formats: YYYY-MM-DD / YYYY/MM/DD or DD-MM-YYYY / DD/MM/YYYY
		if ( preg_match( '/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $s, $m ) ) {
			$y = (int) $m[1];
			$mo = (int) $m[2];
			$d = (int) $m[3];
			if ( $y < 1300 || $y > 1600 || $mo < 1 || $mo > 12 || $d < 1 || $d > 30 ) {
				return array( 'invalid' => true );
			}
			return array( 'y' => $y, 'm' => $mo, 'd' => $d );
		}
		if ( preg_match( '/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $s, $m ) ) {
			$d = (int) $m[1];
			$mo = (int) $m[2];
			$y = (int) $m[3];
			if ( $y < 1300 || $y > 1600 || $mo < 1 || $mo > 12 || $d < 1 || $d > 30 ) {
				return array( 'invalid' => true );
			}
			return array( 'y' => $y, 'm' => $mo, 'd' => $d );
		}
		// Named month format: DD <MonthName> YYYY (Arabic or English)
		if ( preg_match( '/^(\d{1,2})\s+(.+?)\s+(\d{4})(?:\s*(?:ah|h|هـ|ه))?$/iu', $s, $m ) ) {
			$d  = (int) $m[1];
			$y  = (int) $m[3];
			$nm = strtolower( trim( preg_replace( '/\s+/u', ' ', str_replace( array( "'", '’', '`', 'ʿ', 'ـ' ), '', $m[2] ) ) ) );
			if ( isset( $hijri_month_map[ $nm ] ) ) {
				$mo = $hijri_month_map[ $nm ];
				if ( $y < 1300 || $y > 1600 || $d < 1 || $d > 30 ) {
					return array( 'invalid' => true );
				}
				return array( 'y' => $y, 'm' => $mo, 'd' => $d );
			}
			// Known-looking D <word> YYYY where month name wasn't matched: flag out-of-range day/year if obvious.
			if ( $d < 1 || $d > 30 || $y < 1300 || $y > 1600 ) {
				return array( 'invalid' => true );
			}
		}
		return null;
	};
	$min_gaps = array(
		array( 'fajr', 'sunrise', 20 ),
		array( 'sunrise', 'dhuhr', 60 ),
		array( 'fajr', 'dhuhr', 90 ),
		array( 'dhuhr', 'asr', 60 ),
		array( 'asr', 'maghrib', 45 ),
		array( 'maghrib', 'isha', 30 ),
	);
	$order        = array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha' );
	$rows         = array();
	$mins_map     = array();
	$hijri_parsed = array();
	$conflicted   = array();
	$warnings     = array();
	$miss_sr      = 0;
	$miss_any     = 0;
	$rejected     = 0;
	$last_seen    = null;
	$max_rows     = 400;
	$add_warn     = function ( $msg ) use ( &$warnings ) {
		if ( count( $warnings ) < 15 ) {
			$warnings[] = $msg;
		}
	};
	for ( $li = $start; $li < count( $lines ); $li++ ) {
		$ln = trim( $lines[ $li ] );
		if ( '' === $ln ) {
			continue;
		}
		$cols = str_getcsv( $ln );
		$date = isset( $cols[ $idx_map['date'] ] ) ? trim( $cols[ $idx_map['date'] ] ) : '';
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $dm ) ) {
			$rejected++;
			$add_warn( sprintf( 'Line %d rejected: invalid date format "%s" (expected YYYY-MM-DD) — if not corrected, this row is ignored and the engine will calculate the day.', $li + 1, substr( sanitize_text_field( $date ), 0, 20 ) ) );
			continue;
		}
		$dy = (int) $dm[1];
		$dmo = (int) $dm[2];
		$dd = (int) $dm[3];
		if ( $dy < 1900 || $dy > 2100 || ! checkdate( $dmo, $dd, $dy ) ) {
			$rejected++;
			$add_warn( sprintf( 'Line %d rejected: invalid calendar date "%s" (e.g. month 1–12, valid day for that month) — if not corrected, this row is ignored and the engine will calculate the day.', $li + 1, substr( sanitize_text_field( $date ), 0, 20 ) ) );
			continue;
		}
		if ( isset( $conflicted[ $date ] ) ) {
			$rejected++;
			continue;
		}
		$entry     = array();
		$mins      = array();
		$valid_cnt = 0;
		foreach ( $order as $pk ) {
			$val = isset( $cols[ $idx_map[ $pk ] ] ) ? trim( $cols[ $idx_map[ $pk ] ] ) : '';
			$mv  = '' !== $val ? $to_min( $val ) : null;
			if ( null !== $mv ) {
				$entry[ $pk ] = $fmt_hm( $mv );
				$mins[ $pk ]  = $mv;
				$valid_cnt++;
			} else {
				if ( 'sunrise' === $pk ) {
					$miss_sr++;
				}
				$miss_any++;
			}
		}
		if ( 0 === $valid_cnt ) {
			$rejected++;
			$add_warn( sprintf( '%s rejected: no valid prayer times found — if not corrected, the engine will ignore this day and calculate it automatically.', $date ) );
			continue;
		}
		$bad_row = false;
		foreach ( $min_gaps as $rule ) {
			list( $a, $b, $gap ) = $rule;
			if ( isset( $mins[ $a ], $mins[ $b ] ) && ( $mins[ $b ] - $mins[ $a ] ) < $gap ) {
				$rejected++;
				$bad_row = true;
				$add_warn( sprintf( '%s rejected: impossible gap %s (%s) → %s (%s) [%d min, min %d] — if not corrected, the engine will ignore this day and calculate it automatically.', $date, $a, $fmt_hm( $mins[ $a ] ), $b, $fmt_hm( $mins[ $b ] ), $mins[ $b ] - $mins[ $a ], $gap ) );
				break;
			}
		}
		if ( $bad_row ) {
			continue;
		}
		$hj_raw = isset( $cols[ $idx_map['hijri'] ] ) ? trim( sanitize_text_field( $cols[ $idx_map['hijri'] ] ) ) : '';
		$hj_obj = null;
		if ( '' !== $hj_raw ) {
			$hj_clean = function_exists( 'mb_substr' ) ? mb_substr( $hj_raw, 0, 40, 'UTF-8' ) : substr( $hj_raw, 0, 40 );
			$hj_obj   = $parse_hijri( $hj_clean );
			if ( is_array( $hj_obj ) && ! empty( $hj_obj['invalid'] ) ) {
				$rejected++;
				$add_warn( sprintf( '%s rejected: invalid Hijri date "%s" (day must be 1–30, month 1–12) — if not corrected, the engine will ignore this day and calculate it automatically.', $date, $hj_clean ) );
				continue;
			}
			$entry['hijri'] = $hj_clean;
		}
		if ( isset( $rows[ $date ] ) ) {
			if ( $rows[ $date ] === $entry ) {
				continue;
			}
			unset( $rows[ $date ], $mins_map[ $date ], $hijri_parsed[ $date ] );
			$conflicted[ $date ] = true;
			$rejected++;
			$add_warn( sprintf( '%s ignored completely: duplicate date found with conflicting values — if not corrected, the engine will ignore this day\'s CSV data and calculate it automatically.', $date ) );
			continue;
		}
		if ( null !== $last_seen && $date < $last_seen ) {
			$add_warn( sprintf( '%s is earlier than previous row %s (rows were sorted chronologically for validation).', $date, $last_seen ) );
		}
		if ( count( $rows ) >= $max_rows ) {
			break;
		}
		$rows[ $date ]         = $entry;
		$mins_map[ $date ]     = $mins;
		$hijri_parsed[ $date ] = $hj_obj;
		$last_seen             = $date;
	}

	// Sort accepted rows chronologically and validate day-to-day jumps & Hijri progression.
	ksort( $rows );
	$prev_day  = null;
	$prev_mins = null;
	$prev_hj   = null;
	foreach ( array_keys( $rows ) as $date ) {
		$mins   = $mins_map[ $date ];
		$hj_obj = $hijri_parsed[ $date ];
		if ( null !== $prev_day ) {
			$diff_days = (int) round( ( strtotime( $date . ' UTC' ) - strtotime( $prev_day . ' UTC' ) ) / 86400 );
			if ( $diff_days > 0 && is_array( $prev_hj ) && is_array( $hj_obj ) ) {
				$y1 = $prev_hj['y']; $m1 = $prev_hj['m']; $d1 = $prev_hj['d'];
				$y2 = $hj_obj['y'];  $m2 = $hj_obj['m'];  $d2 = $hj_obj['d'];
				$hj_ok = false;
				if ( 1 === $diff_days ) {
					$same_month_next = ( $y2 === $y1 && $m2 === $m1 && $d2 === $d1 + 1 && $d2 <= 30 );
					$month_rollover  = ( 1 === $d2 && ( 29 === $d1 || 30 === $d1 ) && ( ( $y2 === $y1 && $m2 === $m1 + 1 ) || ( 12 === $m1 && 1 === $m2 && $y2 === $y1 + 1 ) ) );
					$hj_ok           = $same_month_next || $month_rollover;
				} else {
					$approx = (int) round( ( $y2 - $y1 ) * 354.367 + ( $m2 - $m1 ) * 29.53 + ( $d2 - $d1 ) );
					$hj_ok  = ( $approx > 0 && $approx >= ( $diff_days - 2 ) && $approx <= ( $diff_days + 2 ) );
				}
				if ( ! $hj_ok ) {
					$bad_hj  = $rows[ $date ]['hijri'] ?? '';
					$prev_hs = $rows[ $prev_day ]['hijri'] ?? '';
					unset( $rows[ $date ] );
					$rejected++;
					$add_warn( sprintf( '%s ignored completely: Hijri date "%s" does not match the previous day (%s = "%s") — if not corrected, the engine will ignore this day\'s CSV data and calculate it automatically.', $date, $bad_hj, $prev_day, $prev_hs ) );
					continue;
				}
			}
			if ( $diff_days > 0 && $diff_days <= 2 && null !== $prev_mins ) {
				foreach ( $mins as $pk => $mv ) {
					if ( isset( $prev_mins[ $pk ] ) && abs( $mv - $prev_mins[ $pk ] ) > 15 ) {
						$add_warn( sprintf( 'Jump detected on %s (%s): %s → %s (%+d min).', $date, $pk, $fmt_hm( $prev_mins[ $pk ] ), $fmt_hm( $mv ), $mv - $prev_mins[ $pk ] ) );
					}
				}
			}
		}
		$prev_day  = $date;
		$prev_mins = $mins;
		if ( is_array( $hj_obj ) ) {
			$prev_hj = $hj_obj;
		}
	}

	$has_hijri = false;
	foreach ( $rows as $entry ) {
		if ( ! empty( $entry['hijri'] ) ) {
			$has_hijri = true;
			break;
		}
	}
	return array(
		'rows'            => $rows,
		'count'           => count( $rows ),
		'rejected'        => $rejected,
		'missing_cells'   => $miss_any,
		'has_hijri'       => $has_hijri,
		'missing_sunrise' => $miss_sr,
		'warnings'        => $warnings,
	);
}

function mihrab_prayer_default_options() {
	return array(
		'city'              => 'مكة المكرمة',
		'country'           => 'SA',
		'lat'               => '21.4225',
		'lng'               => '39.8262',
		'elev'              => '277',
		'tz'                => 'Asia/Riyadh',
		'lang'              => 'ar',
		'theme'             => 'auto',
		'layout'            => 'auto',
		'logo'              => '', // empty = default logo, "none" = hidden, or an image URL
		'hijri_offset'      => '0', // days added to the Umm al-Qura Hijri date: -2 … 2
		'custom_csv'        => '', // optional fixed prayer timetable CSV
		'color_header'      => '',
		'color_bg'          => '',
		'color_accent'      => '',
		'color_text'        => '',
		'color_header_text' => '',
	);
}

/**
 * Register frontend scripts and styles (loaded only when shortcode/widget is rendered).
 */
function mihrab_prayer_register_assets() {
	wp_register_style(
		'mihrab-prayer-times',
		MIHRAB_PRAYER_WP_URL . 'assets/mihrab-prayer.css',
		array(),
		MIHRAB_PRAYER_WP_VERSION
	);
	wp_register_script(
		'mihrab-prayer-engine',
		MIHRAB_PRAYER_WP_URL . 'assets/prayer-engine.js',
		array(),
		MIHRAB_PRAYER_WP_VERSION,
		true
	);
	wp_register_script(
		'mihrab-prayer-widget',
		MIHRAB_PRAYER_WP_URL . 'assets/mihrab-prayer.js',
		array( 'mihrab-prayer-engine' ),
		MIHRAB_PRAYER_WP_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'mihrab_prayer_register_assets' );

/**
 * Data file the engine needs for a country, or '' (almost all of them need none): Morocco's terrain grid and
 * Malaysia's zones. Only cards and screens for those two countries load it.
 */
function mihrab_prayer_region_file( $country ) {
	$cc = strtolower( trim( (string) $country ) );
	return in_array( $cc, array( 'ma', 'my' ), true ) ? 'assets/region-' . $cc . '.js' : '';
}

/**
 * Enqueue the engine, and before it the data file of the country when it has one.
 */
function mihrab_prayer_enqueue_engine( $country ) {
	$file   = mihrab_prayer_region_file( $country );
	$engine = wp_scripts()->query( 'mihrab-prayer-engine', 'registered' );
	if ( '' !== $file && $engine ) {
		$handle = 'mihrab-prayer-' . basename( $file, '.js' );
		wp_register_script( $handle, MIHRAB_PRAYER_WP_URL . $file, array(), MIHRAB_PRAYER_WP_VERSION, true );
		if ( ! in_array( $handle, $engine->deps, true ) ) {
			$engine->deps[] = $handle; // printed before the engine, whatever the order of the cards
		}
		wp_enqueue_script( $handle );
	}
	wp_enqueue_script( 'mihrab-prayer-engine' );
}

/**
 * Display languages. Each one is a small JSON file in languages/ (under 1 KB);
 * only the language a card or screen uses is sent to the visitor.
 */
function mihrab_prayer_languages() {
	return apply_filters(
		'mihrab_prayer_languages',
		array(
			'ar' => 'العربية',
			'en' => 'English',
			'tr' => 'Türkçe',
			'fr' => 'Français',
			'ur' => 'اردو',
			'id' => 'Bahasa Indonesia',
			'ms' => 'Bahasa Melayu',
			'fa' => 'دری / فارسی',
			'bn' => 'বাংলা',
			'ru' => 'Русский',
			'de' => 'Deutsch',
			'es' => 'Español',
		)
	);
}

function mihrab_prayer_lang( $lang ) {
	return array_key_exists( (string) $lang, mihrab_prayer_languages() ) ? (string) $lang : 'ar';
}

/**
 * Strings of one language (languages/<code>.json), with English as fallback for missing keys.
 */
function mihrab_prayer_i18n( $lang ) {
	static $cache = array();
	$lang = mihrab_prayer_lang( $lang );
	if ( ! isset( $cache[ $lang ] ) ) {
		$load = function ( $code ) {
			$file = __DIR__ . '/languages/' . $code . '.json';
			$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			return is_array( $data ) ? $data : array();
		};
		$cache[ $lang ] = apply_filters( 'mihrab_prayer_i18n', array_merge( $load( 'en' ), $load( $lang ) ), $lang );
	}
	return $cache[ $lang ];
}

function mihrab_prayer_labels( $lang ) {
	$t           = mihrab_prayer_i18n( $lang );
	$t['region'] = $t['title'];
	return $t;
}

/**
 * Normalize layout setting/attribute; accept "compact" and "list" as aliases for "card".
 */
function mihrab_prayer_layout( $value ) {
	$raw = strtolower( trim( (string) $value ) );
	if ( 'compact' === $raw || 'list' === $raw ) {
		$raw = 'card';
	}
	return in_array( $raw, array( 'auto', 'card', 'wide' ), true ) ? $raw : 'auto';
}

/**
 * Render prayer times card via shortcode:
 * [mihrab_prayer_times city="Makkah" country="SA" lat="21.4225" lng="39.8262" tz="Asia/Riyadh" lang="ar" theme="auto" layout="auto"]
 */
function mihrab_prayer_shortcode( $atts ) {
	$defaults           = wp_parse_args( get_option( 'mihrab_prayer_options', array() ), mihrab_prayer_default_options() );
	$a                  = shortcode_atts( $defaults, $atts, 'mihrab_prayer_times' );

	wp_enqueue_style( 'mihrab-prayer-times' );
	mihrab_prayer_enqueue_engine( $a['country'] );
	wp_enqueue_script( 'mihrab-prayer-widget' );

	$lang   = mihrab_prayer_lang( $a['lang'] );
	$theme  = in_array( $a['theme'], array( 'light', 'dark', 'auto' ), true ) ? $a['theme'] : 'auto';
	$layout = mihrab_prayer_layout( $a['layout'] );
	$l      = mihrab_prayer_labels( $lang );
	$dir    = ( 'rtl' === ( $l['dir'] ?? '' ) ) ? 'rtl' : 'ltr';
	$names  = array( 'makkah' => array( 'مكة المكرمة', 'Makkah' ), 'مكة المكرمة' => array( 'مكة المكرمة', 'Makkah' ) );
	$ckey   = strtolower( trim( $a['city'] ) );
	if ( isset( $names[ $ckey ] ) ) {
		$a['city'] = ( 'ar' === $lang ) ? $names[ $ckey ][0] : $names[ $ckey ][1];
	}

	$rows = '';
	foreach ( array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha' ) as $key ) {
		$rows .= sprintf(
			'<li data-key="%1$s" class="%2$s"><span class="mihrab-pt__name"><span class="mihrab-pt__dot" aria-hidden="true"></span>%3$s</span><span class="mihrab-pt__time"><span class="mihrab-pt__skel" aria-hidden="true"></span></span></li>',
			esc_attr( $key ),
			'sunrise' === $key ? 'is-sunrise' : '',
			esc_html( $l[ $key ] )
		);
	}

	// Custom colors: each accepts "#light", "#light:#dark", or ":#dark" (strictly validated hex only).
	$cmap = array(
		'color_header'      => array( '--mp-c-hero', '--mp-d-hero' ),
		'color_bg'          => array( '--mp-c-bg', '--mp-d-bg' ),
		'color_accent'      => array( '--mp-c-acc', '--mp-d-acc' ),
		'color_text'        => array( '--mp-c-ink', '--mp-d-ink' ),
		'color_header_text' => array( '--mp-c-hink', '--mp-d-hink' ),
	);
	$style_parts = array();
	foreach ( $cmap as $ck => $vars ) {
		list( $lc, $dc ) = mihrab_prayer_color_pair( $a[ $ck ] ?? '' );
		if ( '' !== $lc ) {
			$style_parts[] = $vars[0] . ':' . $lc;
		}
		if ( '' !== $dc ) {
			$style_parts[] = $vars[1] . ':' . $dc;
		}
	}
	$has_custom_colors = ! empty( $style_parts );
	$wrap_classes      = 'mihrab-pt' . ( $has_custom_colors ? ' has-custom-colors' : '' );
	$style_attr        = $has_custom_colors ? ' style="' . esc_attr( implode( ';', $style_parts ) . ';' ) . '"' : '';
	$csv_parsed        = mihrab_prayer_parse_csv( $a['custom_csv'] ?? '' );
	$tt_attr           = $csv_parsed['count'] > 0 ? ' data-timetable="' . esc_attr( wp_json_encode( $csv_parsed['rows'] ) ) . '"' : '';

	// Logo: empty = default logo (monochrome adaptive SVG when custom colors are set), "none" = hidden, or image URL.
	$logo = trim( (string) $a['logo'] );
	if ( 'none' === strtolower( $logo ) ) {
		$mark = '';
	} elseif ( '' === $logo && $has_custom_colors ) {
		$mark = '<span class="mihrab-pt__mark" aria-hidden="true"><svg class="mihrab-pt__logo-mono" viewBox="0 15 420 370" fill="currentColor" aria-hidden="true">'
			. '<path opacity="0.95" d="M 207,29 C 184,70 61,99 61,185 v 93.90354 c 9.782457,-3.94386 21.035088,-8.68498 33,-10.30604 V 185 c 0,-52 80,-69 113,-116 z"/>'
			. '<path opacity="0.82" d="m 207,29 c 23,41 136,71 136,156 v 131.13189 c -10.66667,4.66667 -23.56141,10.63695 -32.74737,10.20187 L 310,185 C 309.90884,134.00008 240,112 207,69 Z"/>'
			. '<path opacity="0.72" d="m 206,106 c -10,39 -44,33 -69,57 -20,18 -27.83996,40.00051 -28,65 l -0.25263,39.46316 c 5.18148,0 8.31709,0.25252 11.31804,0.59055 3.17684,0.35784 6.20276,0.83817 11.34512,2.20945 l 1.01052,-41.53684 C 133.53982,182.73993 190,183 206,149 c 16,33 63.92023,36.00008 64,82 l 0.16333,94.18103 c 8.24679,2.99888 15.52427,3.77678 27.10465,3.48169 L 297,227 c -0.12389,-46.99983 -25,-69 -53,-80 -20,-9 -31,-21 -38,-41 z"/>'
			. '<path opacity="0.62" d="m 28,366 c 8,-28 29,-43 58,-44 38,-5 73,15 107,28 23,8 41,13 58,12 -35,10 -69,-2 -108,-14 -39,-13 -65,-19 -89,-5 -15,8 -22,16 -26,23 z"/>'
			. '<path opacity="1" d="m 27,366 c -18,-29 3,-64 29,-81 24,-15 55,-20 84,-11 51,12 87,44 129,53 48,12 98,-12 119,-53 -9,37 -36,63 -68,74 -51,16 -90,-3 -135,-22 -40,-16 -74,-26 -101,-19 -35,5 -62,28 -57,59 z"/>'
			. '</svg></span>';
	} else {
		$src  = '' === $logo ? MIHRAB_PRAYER_WP_URL . 'assets/logo.svg' : $logo;
		$mark = '<span class="mihrab-pt__mark" aria-hidden="true"><img src="' . esc_url( $src ) . '" alt="" width="40" height="40" loading="lazy" decoding="async"></span>';
	}

	return sprintf(
		'<div class="%19$s" role="region" aria-label="%1$s" aria-busy="true" data-state="loading" dir="%2$s" lang="%3$s" data-lang="%3$s" data-theme="%4$s" data-width="%5$s" data-city="%6$s" data-country="%7$s" data-lat="%8$s" data-lng="%9$s" data-elev="%10$s" data-tz="%11$s" data-hijri-offset="%18$s" data-i18n="%17$s"%20$s>
	<div class="mihrab-pt__card">
		<div class="mihrab-pt__hero">
			<div class="mihrab-pt__head">
				%12$s
				<div class="mihrab-pt__place">
					<strong class="mihrab-pt__city">%13$s</strong>
					<span class="mihrab-pt__date"></span>
				</div>
			</div>
			<div class="mihrab-pt__next" aria-live="polite">
				<div>
					<span class="mihrab-pt__next-label">%14$s</span>
					<strong class="mihrab-pt__next-name"><span class="mihrab-pt__skel mihrab-pt__skel--wide" aria-hidden="true"></span></strong>
					<span class="mihrab-pt__next-at"></span>
				</div>
				<div class="mihrab-pt__count-wrap"><span class="mihrab-pt__countdown" role="timer"></span></div>
			</div>
		</div>
		<ul class="mihrab-pt__list">%15$s</ul>
		<p class="mihrab-pt__error" role="alert">%16$s</p>
		<noscript><p class="mihrab-pt__error" style="display:block">%16$s</p></noscript>
		<div class="mihrab-pt__foot"><a href="https://mihrabhub.com" target="_blank" rel="noopener">Powered by MihrabHub &#45; mihrabhub.com</a></div>
	</div>
</div>',
		esc_attr( $l['region'] ),
		esc_attr( $dir ),
		esc_attr( $lang ),
		esc_attr( $theme ),
		esc_attr( $layout ),
		esc_attr( $a['city'] ),
		esc_attr( strtoupper( $a['country'] ) ),
		esc_attr( $a['lat'] ),
		esc_attr( $a['lng'] ),
		esc_attr( $a['elev'] ),
		esc_attr( $a['tz'] ),
		$mark,
		esc_html( $a['city'] ),
		esc_html( $l['next'] ),
		$rows,
		esc_html( $l['nojs'] ),
		esc_attr( wp_json_encode( $l ) ),
		esc_attr( mihrab_prayer_hijri_offset( $a['hijri_offset'] ) ),
		esc_attr( $wrap_classes ),
		$style_attr . $tt_attr
	);
}
add_shortcode( 'mihrab_prayer_times', 'mihrab_prayer_shortcode' );

/**
 * Classic Widget support.
 */
class Mihrab_Prayer_Times_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'mihrab_prayer_times_widget',
			__( 'Mihrab Prayer Times', 'mihrab-prayer-times' ),
			array( 'description' => __( 'Display 100% offline calibrated Islamic prayer times.', 'mihrab-prayer-times' ) )
		);
	}

	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( $instance['title'] ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo mihrab_prayer_shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : '';
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'title' ) ) . '">' . esc_html__( 'Title:', 'mihrab-prayer-times' ) . '</label>';
		echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'title' ) ) . '" name="' . esc_attr( $this->get_field_name( 'title' ) ) . '" type="text" value="' . esc_attr( $title ) . '"></p>';
		echo '<p><small>' . esc_html__( 'Configure default city & coordinates under Settings -> Mihrab Prayer Times.', 'mihrab-prayer-times' ) . '</small></p>';
	}

	public function update( $new_instance, $old_instance ) {
		return array( 'title' => sanitize_text_field( $new_instance['title'] ?? '' ) );
	}
}
add_action( 'widgets_init', function () {
	register_widget( 'Mihrab_Prayer_Times_Widget' );
} );

/**
 * Settings page under Settings -> Mihrab Prayer Times.
 */
function mihrab_prayer_admin_menu() {
	add_options_page(
		__( 'Mihrab Prayer Times', 'mihrab-prayer-times' ),
		__( 'Mihrab Prayer Times', 'mihrab-prayer-times' ),
		'manage_options',
		'mihrab-prayer-times',
		'mihrab_prayer_settings_page'
	);
}
add_action( 'admin_menu', 'mihrab_prayer_admin_menu' );

function mihrab_prayer_register_settings() {
	register_setting( 'mihrab_prayer_group', 'mihrab_prayer_options', 'mihrab_prayer_sanitize_options' );
}
add_action( 'admin_init', 'mihrab_prayer_register_settings' );

function mihrab_prayer_sanitize_options( $input ) {
	$defaults = mihrab_prayer_default_options();
	return array(
		'city'    => sanitize_text_field( $input['city'] ?? $defaults['city'] ),
		'country' => strtoupper( substr( sanitize_text_field( $input['country'] ?? $defaults['country'] ), 0, 2 ) ),
		'lat'     => (string) floatval( $input['lat'] ?? $defaults['lat'] ),
		'lng'     => (string) floatval( $input['lng'] ?? $defaults['lng'] ),
		'elev'    => (string) floatval( $input['elev'] ?? $defaults['elev'] ),
		'tz'      => sanitize_text_field( $input['tz'] ?? $defaults['tz'] ),
		'lang'    => mihrab_prayer_lang( $input['lang'] ?? 'ar' ),
		'theme'   => ( isset( $input['theme'] ) && in_array( $input['theme'], array( 'light', 'dark', 'auto' ), true ) ) ? $input['theme'] : 'auto',
		'layout'  => mihrab_prayer_layout( $input['layout'] ?? 'auto' ),
		'logo'    => ( 'none' === strtolower( trim( (string) ( $input['logo'] ?? '' ) ) ) ) ? 'none' : esc_url_raw( $input['logo'] ?? '' ),
		'hijri_offset'      => (string) mihrab_prayer_hijri_offset( $input['hijri_offset'] ?? 0 ),
		'custom_csv'        => sanitize_textarea_field( (string) ( $input['custom_csv'] ?? '' ) ),
		'color_header'      => mihrab_prayer_sanitize_color_pair( $input['color_header'] ?? '' ),
		'color_bg'          => mihrab_prayer_sanitize_color_pair( $input['color_bg'] ?? '' ),
		'color_accent'      => mihrab_prayer_sanitize_color_pair( $input['color_accent'] ?? '' ),
		'color_text'        => mihrab_prayer_sanitize_color_pair( $input['color_text'] ?? '' ),
		'color_header_text' => mihrab_prayer_sanitize_color_pair( $input['color_header_text'] ?? '' ),
	);
}

/**
 * Settings page assets: admin styling plus the front-end card for the live preview.
 */
function mihrab_prayer_admin_assets( $hook ) {
	if ( 'settings_page_mihrab-prayer-times' !== $hook ) {
		return;
	}
	mihrab_prayer_register_assets();
	mihrab_screen_register_assets();
	wp_enqueue_media();
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"document.addEventListener('click',function(e){if(e.target.closest('#mp-logo-hide')){var li=document.getElementById('mp-logo');if(li)li.value='none';return;}if(!e.target.closest('#mp-logo-pick')||!window.wp||!wp.media)return;var f=wp.media({library:{type:'image'},multiple:false});f.on('select',function(){var u=f.state().get('selection').first().toJSON().url;var li=document.getElementById('mp-logo');if(li)li.value=u;});f.open();});"
	);
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"(function(){function parseUrls(t){return String(t||'').split(/\\r\\n|\\r|\\n|\\|/).map(function(s){return s.trim();}).filter(function(s){return /^https?:\\/\\//i.test(s);});}function initBg(){var ta=document.getElementById('ms-bg'),list=document.getElementById('ms-bg-list'),add=document.getElementById('ms-bg-pick');var rot=document.getElementById('ms-bg-rot'),iw=document.getElementById('ms-bg-int-wrap');if(rot&&iw){var syncInt=function(){iw.hidden=rot.value!=='interval';};rot.addEventListener('change',syncInt);syncInt();}if(!ta||!list)return;function render(){var urls=parseUrls(ta.value);while(list.firstChild)list.removeChild(list.firstChild);urls.forEach(function(u,i){var row=document.createElement('div');row.className='mpa-bgitem';var im=document.createElement('img');im.src=u;im.alt='';row.appendChild(im);var nm=document.createElement('span');nm.textContent=(i+1)+'. '+u.split('/').pop().split('?')[0];nm.title=u;row.appendChild(nm);var acts=document.createElement('div');acts.className='mpa-bgacts';function mkBtn(lbl,aria,fn,dis){var b=document.createElement('button');b.type='button';b.className='button button-small';b.textContent=lbl;b.setAttribute('aria-label',aria);if(dis)b.disabled=true;b.addEventListener('click',fn);return b;}acts.appendChild(mkBtn('\\u2191','Move up',function(){var a=parseUrls(ta.value);if(i>0){var tmp=a[i-1];a[i-1]=a[i];a[i]=tmp;ta.value=a.join('\\n');render();}},i===0));acts.appendChild(mkBtn('\\u2193','Move down',function(){var a=parseUrls(ta.value);if(i<a.length-1){var tmp=a[i+1];a[i+1]=a[i];a[i]=tmp;ta.value=a.join('\\n');render();}},i===urls.length-1));acts.appendChild(mkBtn('\\u00d7','Remove',function(){var a=parseUrls(ta.value);a.splice(i,1);ta.value=a.join('\\n');render();},false));row.appendChild(acts);list.appendChild(row);});}if(add)add.addEventListener('click',function(){if(!window.wp||!wp.media)return;var f=wp.media({library:{type:'image'},multiple:true});f.on('select',function(){var a=parseUrls(ta.value);f.state().get('selection').each(function(m){var u=m.toJSON().url;if(u&&a.indexOf(u)<0)a.push(u);});ta.value=a.join('\\n');render();});f.open();});ta.addEventListener('change',render);render();}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initBg);else initBg();})();"
	);
	wp_enqueue_style( 'mihrab-prayer-admin', MIHRAB_PRAYER_WP_URL . 'assets/mihrab-prayer-admin.css', array(), MIHRAB_PRAYER_WP_VERSION );
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"document.addEventListener('click',function(e){var b=e.target.closest('[data-mp-copy]');if(!b)return;var c=document.getElementById(b.getAttribute('data-mp-copy'));if(!c||!navigator.clipboard)return;navigator.clipboard.writeText(c.textContent).then(function(){var t=b.textContent;b.textContent=b.getAttribute('data-done');setTimeout(function(){b.textContent=t;},1500);});});"
	);
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"(function(){var SVG='http://www.w3.org/2000/svg';function icon(d,cls){var s=document.createElementNS(SVG,'svg');s.setAttribute('viewBox','0 0 24 24');s.setAttribute('fill','none');s.setAttribute('stroke','currentColor');s.setAttribute('stroke-width','2');s.setAttribute('stroke-linecap','round');s.setAttribute('stroke-linejoin','round');s.setAttribute('aria-hidden','true');s.setAttribute('class',cls);var p=document.createElementNS(SVG,'path');p.setAttribute('d',d);s.appendChild(p);return s;}function closeAll(except){document.querySelectorAll('.mpa-sel.is-open').forEach(function(w){if(w!==except){w.classList.remove('is-open');var b=w.querySelector('.mpa-sel__btn');if(b)b.setAttribute('aria-expanded','false');}});}function enhance(scope){var root=scope||document;root.querySelectorAll('select').forEach(function(sel){if(!sel.closest('.mihrab-admin')||sel.closest('.mpa-sel'))return;var w=document.createElement('div');w.className='mpa-sel';sel.parentNode.insertBefore(w,sel);w.appendChild(sel);sel.tabIndex=-1;var btn=document.createElement('button');btn.type='button';btn.className='mpa-sel__btn';btn.setAttribute('aria-haspopup','listbox');btn.setAttribute('aria-expanded','false');var lbl=document.createElement('span');btn.appendChild(lbl);btn.appendChild(icon('m6 9 6 6 6-6','mpa-sel__chev'));var menu=document.createElement('ul');menu.className='mpa-sel__menu';menu.setAttribute('role','listbox');var opts=[];function sync(){var cur=sel.options[sel.selectedIndex];lbl.textContent=cur?cur.textContent:'';opts.forEach(function(o,i){var on=i===sel.selectedIndex;o.setAttribute('aria-selected',on?'true':'false');var ck=o.querySelector('.mpa-sel__chk');if(on&&!ck)o.appendChild(icon('m5 12 5 5L20 7','mpa-sel__chk'));else if(!on&&ck)ck.remove();});}Array.prototype.forEach.call(sel.options,function(opt,i){var li=document.createElement('li');var ob=document.createElement('button');ob.type='button';ob.className='mpa-sel__opt';ob.setAttribute('role','option');var tx=document.createElement('span');tx.textContent=opt.textContent;ob.appendChild(tx);ob.addEventListener('click',function(){sel.selectedIndex=i;sel.dispatchEvent(new Event('change',{bubbles:true}));sync();w.classList.remove('is-open');btn.setAttribute('aria-expanded','false');btn.focus();});li.appendChild(ob);menu.appendChild(li);opts.push(ob);});btn.addEventListener('click',function(e){e.stopPropagation();var open=!w.classList.contains('is-open');closeAll(w);w.classList.toggle('is-open',open);btn.setAttribute('aria-expanded',open?'true':'false');});if(sel.id){var fl=document.querySelector('label[for=\"'+sel.id+'\"]');if(fl)fl.addEventListener('click',function(e){e.preventDefault();btn.focus();});}sel.addEventListener('change',sync);sync();w.appendChild(btn);w.appendChild(menu);});}window.mpaEnhanceSelects=enhance;document.addEventListener('click',function(e){if(!e.target.closest('.mpa-sel'))closeAll();});document.addEventListener('keydown',function(e){if(e.key==='Escape')closeAll();});if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){enhance(document);});else enhance(document);})();"
	);
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"(function(){var PRESETS={emerald:{},navy:{color_header:'#1e3a5f:#0f223b',color_bg:'#ffffff:#101c2c',color_accent:'#2563eb:#60a5fa',color_text:'#111827:#e5edf7',color_header_text:'#ffffff:#f8fafc'},sand:{color_header:'#7c5c2e:#3b2c17',color_bg:'#faf6ee:#1f1912',color_accent:'#9a6b24:#e2c478',color_text:'#2c2214:#f5ede0',color_header_text:'#ffffff:#fdf8ee'},charcoal:{color_header:'#27272a:#111113',color_bg:'#ffffff:#18181b',color_accent:'#3f3f46:#d4d4d8',color_text:'#18181b:#f4f4f5',color_header_text:'#ffffff:#ffffff'}};var KEYS=['color_header','color_bg','color_accent','color_text','color_header_text'];var DEFS={l:{color_header:'#0f6e56',color_bg:'#ffffff',color_accent:'#0f6e56',color_text:'#14231e',color_header_text:'#ffffff'},d:{color_header:'#0f5a47',color_bg:'#0b3329',color_accent:'#59e5b5',color_text:'#eef5f2',color_header_text:'#ffffff'}};function normHex(v){v=String(v||'').trim();if(/^#[0-9a-fA-F]{3}$/.test(v))return '#'+v[1]+v[1]+v[2]+v[2]+v[3]+v[3];return /^#[0-9a-fA-F]{6}$/.test(v)?v.toLowerCase():'';}function pairVal(l,d){l=normHex(l);d=normHex(d);if(!l&&!d)return '';return d?(l+':'+d):l;}function syncKey(k){var h=document.querySelector('[data-mp-color-out=\"'+k+'\"]');if(!h)return;var parts=(h.value||'').split(':');var l=normHex(parts[0]),d=normHex(parts[1]);document.querySelectorAll('[data-mp-c-key=\"'+k+'\"]').forEach(function(row){var m=row.getAttribute('data-mp-mode');var val=m==='d'?d:l;var tx=row.querySelector('input[type=\"text\"]'),pk=row.querySelector('input[type=\"color\"]');if(tx)tx.value=val;if(pk)pk.value=val||DEFS[m][k];});}function writeKey(k){var l='',d='';document.querySelectorAll('[data-mp-c-key=\"'+k+'\"]').forEach(function(row){var m=row.getAttribute('data-mp-mode');var tx=row.querySelector('input[type=\"text\"]');var v=tx?normHex(tx.value):'';if(m==='d')d=v;else l=v;});var h=document.querySelector('[data-mp-color-out=\"'+k+'\"]');if(h)h.value=pairVal(l,d);}function initColors(){var panel=document.querySelector('.mpa-colors');if(!panel)return;KEYS.forEach(syncKey);panel.querySelectorAll('.mpa-tab').forEach(function(tab){tab.addEventListener('click',function(){var m=tab.getAttribute('data-mp-tab');panel.querySelectorAll('.mpa-tab').forEach(function(t){t.setAttribute('aria-selected',t===tab?'true':'false');});panel.querySelectorAll('.mpa-cpane').forEach(function(p){p.hidden=p.getAttribute('data-mp-pane')!==m;});});});panel.querySelectorAll('[data-mp-preset]').forEach(function(btn){btn.addEventListener('click',function(){var p=PRESETS[btn.getAttribute('data-mp-preset')]||{};KEYS.forEach(function(k){var h=document.querySelector('[data-mp-color-out=\"'+k+'\"]');if(h)h.value=p[k]||'';syncKey(k);});});});panel.querySelectorAll('[data-mp-c-key]').forEach(function(row){var k=row.getAttribute('data-mp-c-key');var pk=row.querySelector('input[type=\"color\"]'),tx=row.querySelector('input[type=\"text\"]'),cl=row.querySelector('.mpa-clr');if(pk)pk.addEventListener('input',function(){if(tx)tx.value=pk.value;writeKey(k);});if(tx)tx.addEventListener('change',function(){var v=normHex(tx.value);tx.value=v;if(pk&&v)pk.value=v;writeKey(k);});if(cl)cl.addEventListener('click',function(){if(tx)tx.value='';if(pk)pk.value=DEFS[row.getAttribute('data-mp-mode')][k];writeKey(k);});});}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initColors);else initColors();})();"
	);
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"(function(){var SP={emerald:{},navy:{color_bg:'#0c1b2e',color_accent:'#60a5fa',color_text:'#f8fafc',color_tiles:'#081424',color_news:'#060e1a'},gold:{color_bg:'#261c0f',color_accent:'#e2c478',color_text:'#fdf8ee',color_tiles:'#1a1309',color_news:'#120d06'},obsidian:{color_bg:'#141417',color_accent:'#d4d4d8',color_text:'#ffffff',color_tiles:'#09090b',color_news:'#050506'}};var SDEF={color_bg:'#072620',color_accent:'#59e5b5',color_text:'#ffffff',color_tiles:'#072620',color_news:'#041410'};function nh(v){v=String(v||'').trim();if(v&&v[0]!=='#')v='#'+v;if(/^#[0-9a-fA-F]{3}$/.test(v))return '#'+v[1]+v[1]+v[2]+v[2]+v[3]+v[3];return /^#[0-9a-fA-F]{6}$/.test(v)?v.toLowerCase():'';}function initSC(){var p=document.querySelector('.mpa-scolors');if(!p)return;p.querySelectorAll('[data-ms-c-key]').forEach(function(r){var k=r.getAttribute('data-ms-c-key'),pk=r.querySelector('input[type=\"color\"]'),tx=r.querySelector('input[type=\"text\"]'),cl=r.querySelector('.mpa-clr');if(pk)pk.value=nh(tx?tx.value:'')||SDEF[k];if(pk)pk.addEventListener('input',function(){if(tx)tx.value=pk.value;});if(tx)tx.addEventListener('change',function(){var v=nh(tx.value);tx.value=v;if(pk)pk.value=v||SDEF[k];});if(cl)cl.addEventListener('click',function(){if(tx)tx.value='';if(pk)pk.value=SDEF[k];});});p.querySelectorAll('[data-ms-preset]').forEach(function(b){b.addEventListener('click',function(){var pr=SP[b.getAttribute('data-ms-preset')]||{};p.querySelectorAll('[data-ms-c-key]').forEach(function(r){var k=r.getAttribute('data-ms-c-key'),pk=r.querySelector('input[type=\"color\"]'),tx=r.querySelector('input[type=\"text\"]'),v=pr[k]||'';if(tx)tx.value=v;if(pk)pk.value=v||SDEF[k];});});});}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initSC);else initSC();})();"
	);
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"(function(){var KEY='mihrab_prayer_diag_log';function readRows(){try{var raw=localStorage.getItem(KEY);var parsed=raw?JSON.parse(raw):[];return Array.isArray(parsed)?parsed:[];}catch(e){return [];}}function initDiag(){var box=document.getElementById('mp-diag-log'),clr=document.getElementById('mp-diag-clear'),cpy=document.getElementById('mp-diag-copy');if(!box)return;function draw(){while(box.firstChild)box.removeChild(box.firstChild);var rows=readRows();if(!rows.length){var em=document.createElement('li');em.className='mpa-diag__empty';em.textContent=box.getAttribute('data-empty')||'';box.appendChild(em);if(clr)clr.disabled=true;return;}if(clr)clr.disabled=false;rows.forEach(function(r){var li=document.createElement('li');li.className='mpa-diag__item';var meta=document.createElement('span');meta.className='mpa-diag__meta';var ts=r&&r.t?String(r.t).replace('T',' ').slice(0,19):'';meta.textContent=(r&&r.type?String(r.type):'error')+(ts?' · '+ts:'');var msg=document.createElement('span');msg.className='mpa-diag__msg';msg.textContent=r&&r.msg?String(r.msg):'';li.appendChild(meta);li.appendChild(msg);box.appendChild(li);});}if(clr)clr.addEventListener('click',function(){try{localStorage.removeItem(KEY);}catch(e){}draw();});if(cpy)cpy.addEventListener('click',function(){if(!navigator.clipboard)return;var rows=readRows();var lines=[box.getAttribute('data-summary')||''];if(!rows.length){lines.push('Errors: none');}else{lines.push('Errors ('+rows.length+'):');rows.forEach(function(r){var ts=r&&r.t?String(r.t).replace('T',' ').slice(0,19):'';lines.push('- ['+(r&&r.type?String(r.type):'error')+']'+(ts?' '+ts:'')+' '+(r&&r.msg?String(r.msg):''));});}navigator.clipboard.writeText(lines.join('\\n')).then(function(){var t=cpy.textContent;cpy.textContent=cpy.getAttribute('data-done')||'Copied';setTimeout(function(){cpy.textContent=t;},1500);});});window.addEventListener('storage',function(e){if(e.key===KEY)draw();});draw();}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initDiag);else initDiag();})();"
	);
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"(function(){function syncAdhkarOpts(){var tr=document.getElementById('ms-adhkar-tr-wrap');var sel=document.querySelector('input[name=\"mihrab_screen_options[adhkar_script]\"]:checked');if(tr&&sel)tr.hidden=sel.value!=='ar';}document.addEventListener('change',function(e){if(e.target&&e.target.name==='mihrab_screen_options[adhkar_script]')syncAdhkarOpts();});if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',syncAdhkarOpts);else syncAdhkarOpts();})();"
	);
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"(function(){function initSavebar(){var f=document.querySelector('.mihrab-admin__main'),b=document.getElementById('mp-savebar');if(!f||!b)return;var h=b.querySelector('.mpa-savebar__hint');var mark=function(){if(!b.classList.contains('is-dirty')){b.classList.add('is-dirty');if(h&&h.getAttribute('data-dirty'))h.textContent=h.getAttribute('data-dirty');}};f.addEventListener('input',mark);f.addEventListener('change',mark);f.addEventListener('click',function(e){if(e.target.closest('[data-mp-preset],[data-ms-preset],.mpa-clr,#mp-logo-hide'))mark();});}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initSavebar);else initSavebar();})();"
	);
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"(function(){function initSlides(){var out=document.getElementById('ms-slides-json'),pOut=document.getElementById('ms-slides-presets-json'),list=document.getElementById('ms-slides-list'),pList=document.getElementById('ms-anim-presets-list'),pTag=document.getElementById('ms-anim-presets-tag'),addG=document.getElementById('ms-group-add'),addP=document.getElementById('ms-anim-preset-add'),durIn=document.getElementById('ms-slides-dur');if(!out||!list)return;var items=[],presets=[],gErrors={};try{var r=JSON.parse(out.value||'[]');if(Array.isArray(r))items=r;}catch(e){}try{var rp=pOut?JSON.parse(pOut.value||'[]'):[];if(Array.isArray(rp))presets=rp;}catch(e){}var ANCHORS={fajr:'Fajr',sunrise:'Sunrise',dhuhr:'Dhuhr',asr:'Asr',maghrib:'Maghrib',isha:'Isha'};function slideDur(){var v=durIn?parseInt(durIn.value,10):12;return isFinite(v)?Math.max(4,Math.min(120,v)):12;}function pad2(n){return(n<10?'0':'')+n;}function parseSchedule(raw){var toks=String(raw||'').split(/[,;\\r\\n]+/),out=[],bad=[],seen={};toks.forEach(function(tk){var t=tk.trim();if(!t)return;var m=/^(\\d{1,2}):(\\d{2})(?::(\\d{2}))?$/.exec(t);if(m){var h=+m[1],n=+m[2],s=m[3]?+m[3]:0;if(h<0||h>23||n<0||n>59||s<0||s>59){bad.push(t);return;}var sec=h*3600+n*60+s,lbl=m[3]?(pad2(h)+':'+pad2(n)+':'+pad2(s)):(pad2(h)+':'+pad2(n)),key='fixed|'+sec;if(!seen[key]){seen[key]=1;out.push({type:'fixed',anchor:'fixed',sec:sec,label:lbl});}return;}m=/^(fajr|sunrise|dhuhr|asr|maghrib|isha)-(\\d{1,3})(?::(\\d{2}))?$/i.exec(t);if(m){var a=m[1].toLowerCase(),min=+m[2],ss=m[3]?+m[3]:0;if(min<0||min>360||ss<0||ss>59){bad.push(t);return;}var sec2=min*60+ss,lbl2=ANCHORS[a]+'-'+pad2(min)+':'+pad2(ss),key2=a+'|'+sec2;if(!seen[key2]){seen[key2]=1;out.push({type:'rel',anchor:a,sec:sec2,label:lbl2});}return;}bad.push(t);});return{ok:!bad.length,bad:bad,list:out};}function norm(it){it=it||{};return{image:it.image||'',title:it.title||'',text:it.text||'',group:(it.group||'General').trim()||'General',schedule:it.schedule||'',anim_in:it.anim_in||'soft',anim_text:it.anim_text||'words',anim_loop:it.anim_loop||'float_sheen',anim_out:it.anim_out||'fade'};}function normP(pr,idx){pr=pr||{};return{name:(pr.name||('Preset '+((idx||0)+1))).trim(),anim_in:pr.anim_in||'soft',anim_text:pr.anim_text||'words',anim_loop:pr.anim_loop||'float_sheen',anim_out:pr.anim_out||'fade'};}items=items.map(norm);presets=presets.map(normP);var groups=[];function rebuildGroups(){var seen={},ord=[];items.forEach(function(it){var g=it.group||'General';if(!seen[g]){seen[g]=[];ord.push(g);}seen[g].push(it);});groups.forEach(function(g){if(!seen[g]){seen[g]=[];ord.push(g);}});groups=ord;}rebuildGroups();function groupSlides(g){return items.filter(function(it){return it.group===g;});}function groupSched(g){var arr=groupSlides(g);for(var i=0;i<arr.length;i++){if(arr[i].schedule)return arr[i].schedule;}return '';}function setGroupSched(g,val){items.forEach(function(it){if(it.group===g)it.schedule=val;});}function validateSchedule(gName,rawSched){var p=parseSchedule(rawSched);if(!p.ok)return{ok:false,err:'Invalid time \"'+p.bad[0]+'\". Use 24h HH:MM (e.g. 13:30) or Prayer-MM:SS (e.g. Asr-50:00, Sunrise-15:00).'};var dur=groupSlides(gName).length*slideDur(),mine={};for(var i=0;i<p.list.length;i++){var tk=p.list[i],st=tk.sec,en=st+dur,arr=mine[tk.anchor]||(mine[tk.anchor]=[]);for(var j=0;j<arr.length;j++){if(st<arr[j].en&&en>arr[j].st)return{ok:false,err:'Overlaps inside \"'+gName+'\" between '+arr[j].lbl+' and '+tk.label+' (group duration '+dur+'s). Please choose another time.'};}arr.push({st:st,en:en,lbl:tk.label});}for(var gi=0;gi<groups.length;gi++){var og=groups[gi];if(og===gName)continue;var odur=groupSlides(og).length*slideDur(),op=parseSchedule(groupSched(og)).list;for(var a=0;a<p.list.length;a++){for(var b=0;b<op.length;b++){if(p.list[a].anchor!==op[b].anchor)continue;var s1=p.list[a].sec,e1=s1+dur,s2=op[b].sec,e2=s2+odur;if(s1<e2&&e1>s2)return{ok:false,err:'Overlaps with \"'+og+'\" ('+op[b].label+', '+odur+'s). Please enter a different time.'};}}}return{ok:true,norm:p.list.map(function(x){return x.label;}).join(', ')};}function save(){var flat=[];groups.forEach(function(g){items.forEach(function(it){if((it.group||'General')===g)flat.push(it);});});items=flat;out.value=JSON.stringify(items);out.dispatchEvent(new Event('change',{bubbles:true}));}function saveP(){if(!pOut)return;pOut.value=JSON.stringify(presets);pOut.dispatchEvent(new Event('change',{bubbles:true}));if(pTag){pTag.textContent=String(presets.length);pTag.classList.toggle('is-on',presets.length>0);}}function enh(el){if(window.mpaEnhanceSelects)window.mpaEnhanceSelects(el);}function mkBtn(lbl,aria,fn,dis){var b=document.createElement('button');b.type='button';b.className='button button-small';b.textContent=lbl;b.setAttribute('aria-label',aria);if(dis)b.disabled=true;b.addEventListener('click',fn);return b;}function mkSel(lbl,val,opts,onChg){var w=document.createElement('div');w.className='mpa-slideitem__opt';if(lbl){var lb=document.createElement('label');lb.textContent=lbl;w.appendChild(lb);}var s=document.createElement('select');opts.forEach(function(o){var op=document.createElement('option');op.value=o[0];op.textContent=o[1];if(o[0]===val)op.selected=true;s.appendChild(op);});s.addEventListener('change',function(){onChg(s.value);});w.appendChild(s);return w;}function sameAnim(a,b){return a.anim_in===b.anim_in&&a.anim_text===b.anim_text&&a.anim_loop===b.anim_loop&&a.anim_out===b.anim_out;}function flash(btn,txt){var o=btn.textContent;btn.textContent=txt;setTimeout(function(){btn.textContent=o;},1200);}function applyPreset(pr,target){items.forEach(function(it){if(!target||it.group===target){it.anim_in=pr.anim_in;it.anim_text=pr.anim_text;it.anim_loop=pr.anim_loop;it.anim_out=pr.anim_out;}});save();renderGroups();}function renderPresets(){if(!pList)return;while(pList.firstChild)pList.removeChild(pList.firstChild);presets.forEach(function(pr,pi){var c=document.createElement('div');c.className='mpa-presetcard';var hd=document.createElement('div');hd.className='mpa-presetcard__head';var ni=document.createElement('input');ni.type='text';ni.maxLength=30;ni.value=pr.name;ni.placeholder='Preset name';ni.addEventListener('input',function(){pr.name=ni.value||('Preset '+(pi+1));saveP();});hd.appendChild(ni);hd.appendChild(mkBtn('\\u00d7','Remove preset',function(){presets.splice(pi,1);saveP();renderAll();},false));c.appendChild(hd);var grid=document.createElement('div');grid.className='mpa-slideitem__advgrid';grid.appendChild(mkSel('Entrance',pr.anim_in,[['soft','Soft reveal'],['up','Slide up'],['zoom','Zoom in'],['fade','Slow fade']],function(v){pr.anim_in=v;saveP();}));grid.appendChild(mkSel('Text reveal',pr.anim_text,[['words','Soft word reveal'],['fade','Fade in'],['none','Instant']],function(v){pr.anim_text=v;saveP();}));grid.appendChild(mkSel('Continuous motion',pr.anim_loop,[['float_sheen','Float + sheen'],['sheen','Sheen only'],['none','Still']],function(v){pr.anim_loop=v;saveP();}));grid.appendChild(mkSel('Exit',pr.anim_out,[['fade','Fade out'],['slide','Slide away']],function(v){pr.anim_out=v;saveP();}));c.appendChild(grid);var ap=document.createElement('div');ap.className='mpa-presetcard__apply';var gOpts=groups.length?groups.map(function(g){return[g,g];}):[['General','General']];var chosen=gOpts[0][0];ap.appendChild(mkSel('',chosen,gOpts,function(v){chosen=v;}));var bg=mkBtn('Apply to group','Apply preset to group',function(){applyPreset(pr,chosen);flash(bg,'Applied');},!items.length);var ba=mkBtn('Apply to all','Apply preset to all slides',function(){applyPreset(pr,'');flash(ba,'Applied');},!items.length);ap.appendChild(bg);ap.appendChild(ba);c.appendChild(ap);pList.appendChild(c);});if(addP)addP.disabled=presets.length>=10;enh(pList);}function renderGroups(){while(list.firstChild)list.removeChild(list.firstChild);groups.forEach(function(gName,gi){var gSlides=groupSlides(gName),gDur=gSlides.length*slideDur();var gc=document.createElement('div');gc.className='mpa-groupcard';var gh=document.createElement('div');gh.className='mpa-groupcard__head';var gn=document.createElement('input');gn.type='text';gn.maxLength=30;gn.className='mpa-groupcard__name';gn.value=gName;gn.setAttribute('aria-label','Group name');gn.addEventListener('change',function(){var next=gn.value.trim()||'General';if(next!==gName){items.forEach(function(it){if(it.group===gName)it.group=next;});if(gErrors[gName]){gErrors[next]=gErrors[gName];delete gErrors[gName];}groups[gi]=next;gName=next;save();renderAll();}});gh.appendChild(gn);var ga=document.createElement('span');ga.className='mpa-bgacts';ga.appendChild(mkBtn('\\u2191','Move group up',function(){if(gi>0){var t=groups[gi-1];groups[gi-1]=groups[gi];groups[gi]=t;save();renderAll();}},gi===0));ga.appendChild(mkBtn('\\u2193','Move group down',function(){if(gi<groups.length-1){var t=groups[gi+1];groups[gi+1]=groups[gi];groups[gi]=t;save();renderAll();}},gi===groups.length-1));ga.appendChild(mkBtn('\\u00d7','Remove group',function(){items=items.filter(function(it){return it.group!==gName;});delete gErrors[gName];groups.splice(gi,1);save();renderAll();},false));gh.appendChild(ga);gc.appendChild(gh);var scWrap=document.createElement('div');scWrap.className='mpa-groupcard__sched';var scRow=document.createElement('div');scRow.className='mpa-groupcard__schedrow';var scLbl=document.createElement('label');scLbl.textContent='Display times ';var durBadge=document.createElement('span');durBadge.className='mpa-groupcard__dur';durBadge.textContent=gDur+'s';scLbl.appendChild(durBadge);var scIn=document.createElement('input');scIn.type='text';scIn.maxLength=160;scIn.placeholder='e.g. 13:30, Asr-50:00, Sunrise-15:00';scIn.value=groupSched(gName);scIn.setAttribute('aria-label','Display times for '+gName);var scErr=document.createElement('p');scErr.className='mpa-groupcard__err';scErr.setAttribute('role','alert');if(gErrors[gName]){scIn.classList.add('is-invalid');scErr.textContent=gErrors[gName];scErr.hidden=false;}else{scErr.hidden=true;}scIn.addEventListener('change',function(){var prev=groupSched(gName);var res=validateSchedule(gName,scIn.value);if(!res.ok){scIn.value=prev;scIn.classList.add('is-invalid');scErr.textContent=res.err;scErr.hidden=false;gErrors[gName]=res.err;return;}delete gErrors[gName];scIn.classList.remove('is-invalid');scErr.textContent='';scErr.hidden=true;scIn.value=res.norm;setGroupSched(gName,res.norm);save();});scRow.appendChild(scLbl);scRow.appendChild(scIn);scWrap.appendChild(scRow);scWrap.appendChild(scErr);gc.appendChild(scWrap);var gBody=document.createElement('div');gBody.className='mpa-groupcard__slides';gSlides.forEach(function(it,si){var globalIdx=items.indexOf(it);var card=document.createElement('div');card.className='mpa-slideitem';var top=document.createElement('div');top.className='mpa-slideitem__top';var num=document.createElement('strong');num.textContent='#'+(si+1);top.appendChild(num);var acts=document.createElement('span');acts.className='mpa-bgacts';acts.appendChild(mkBtn('\\u2191','Move up',function(){if(si>0){var prev=gSlides[si-1];var pi=items.indexOf(prev);items[pi]=it;items[globalIdx]=prev;save();renderGroups();}},si===0));acts.appendChild(mkBtn('\\u2193','Move down',function(){if(si<gSlides.length-1){var nxt=gSlides[si+1];var ni=items.indexOf(nxt);items[ni]=it;items[globalIdx]=nxt;save();renderGroups();}},si===gSlides.length-1));acts.appendChild(mkBtn('\\u00d7','Remove slide',function(){items.splice(globalIdx,1);save();renderAll();},false));top.appendChild(acts);card.appendChild(top);var row=document.createElement('div');row.className='mpa-slideitem__row';var imgCol=document.createElement('div');imgCol.className='mpa-slideitem__media';if(it.image){var im=document.createElement('img');im.className='mpa-slideitem__thumb';im.src=it.image;im.alt='';imgCol.appendChild(im);}var ib=document.createElement('div');ib.className='mpa-bgacts';ib.appendChild(mkBtn(it.image?'Change':'Choose image','Choose image',function(){if(!window.wp||!wp.media)return;var f=wp.media({library:{type:'image'},multiple:false});f.on('select',function(){var att=f.state().get('selection').first().toJSON()||{};var sz=att.sizes||{};var u=(sz['1536x1536']&&sz['1536x1536'].url)||(sz['2048x2048']&&sz['2048x2048'].url)||(sz.large&&sz.large.url)||att.url;if(u){it.image=u;save();renderGroups();}});f.open();},false));if(it.image)ib.appendChild(mkBtn('Clear','Clear image',function(){it.image='';save();renderGroups();},false));imgCol.appendChild(ib);row.appendChild(imgCol);var fCol=document.createElement('div');fCol.className='mpa-slideitem__fields';var ti=document.createElement('input');ti.type='text';ti.maxLength=80;ti.placeholder='Short title (optional, max 80 chars)';ti.value=it.title||'';ti.addEventListener('input',function(){it.title=ti.value;save();});var tx=document.createElement('textarea');tx.rows=2;tx.maxLength=240;tx.placeholder='Details (optional, max 240 chars)';tx.value=it.text||'';tx.addEventListener('input',function(){it.text=tx.value;save();});fCol.appendChild(ti);fCol.appendChild(tx);if(presets.length){var ar=document.createElement('div');ar.className='mpa-slideitem__animrow';var pOpts=[['','Default (Soft + Float)']].concat(presets.map(function(pr,pi){return[String(pi),pr.name];}));var cur='';presets.forEach(function(pr,pi){if(sameAnim(it,pr))cur=String(pi);});ar.appendChild(mkSel('Animation',cur,pOpts,function(v){if(v===''){it.anim_in='soft';it.anim_text='words';it.anim_loop='float_sheen';it.anim_out='fade';}else{var p=presets[parseInt(v,10)];if(p){it.anim_in=p.anim_in;it.anim_text=p.anim_text;it.anim_loop=p.anim_loop;it.anim_out=p.anim_out;}}save();}));fCol.appendChild(ar);}row.appendChild(fCol);card.appendChild(row);gBody.appendChild(card);});gc.appendChild(gBody);var addBtn=mkBtn('+ Add slide','Add slide to group',function(){if(items.length>=15)return;items.push(norm({group:gName,schedule:groupSched(gName)}));var vr=validateSchedule(gName,groupSched(gName));if(!vr.ok)gErrors[gName]=vr.err;else delete gErrors[gName];save();renderAll();},items.length>=15);gc.appendChild(addBtn);list.appendChild(gc);});enh(list);}function revalidateAll(){gErrors={};groups.forEach(function(g){var vr=validateSchedule(g,groupSched(g));if(!vr.ok)gErrors[g]=vr.err;});}function renderAll(){renderGroups();renderPresets();}if(durIn)durIn.addEventListener('change',function(){revalidateAll();renderGroups();});if(addG)addG.addEventListener('click',function(){var name='Group '+(groups.length+1);while(groups.indexOf(name)>=0)name+='b';groups.push(name);if(items.length<15)items.push(norm({group:name}));save();renderAll();});if(addP)addP.addEventListener('click',function(){if(presets.length>=10)return;presets.push(normP({},presets.length));saveP();renderAll();});renderAll();}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initSlides);else initSlides();})();"
	);
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"(function(){function stripHdr(txt){var lines=String(txt||'').split(/\\r\\n|\\r|\\n/);if(lines.length&&/^\\s*date\\s*,\\s*fajr/i.test(lines[0]))lines.shift();return lines.join('\\n').trim();}function toMin(s){var m=/^(\\d{1,2}):(\\d{2})$/.exec(String(s||'').trim());if(!m)return null;var h=+m[1],n=+m[2];return(h>=0&&h<=23&&n>=0&&n<=59)?(h*60+n):null;}function fhm(m){var h=Math.floor(m/60),n=m%60;return(h<10?'0':'')+h+':'+(n<10?'0':'')+n;}function isValidDate(y,m,d){if(y<1900||y>2100||m<1||m>12||d<1||d>31)return false;var dt=new Date(Date.UTC(y,m-1,d));return dt.getUTCFullYear()===y&&dt.getUTCMonth()===m-1&&dt.getUTCDate()===d;}function normDigits(s){return String(s||'').replace(/[\\u0660-\\u0669]/g,function(ch){return String(ch.charCodeAt(0)-0x0660);}).replace(/[\\u06f0-\\u06f9]/g,function(ch){return String(ch.charCodeAt(0)-0x06f0);});}var HMAP={'muharram':1,'moharram':1,'muharam':1,'\\u0645\\u062d\\u0631\\u0645':1,'safar':2,'\\u0635\\u0641\\u0631':2,'rabi al-awwal':3,'rabi al awwal':3,'rabiul awwal':3,'rabi-ul-awwal':3,'rabi 1':3,'rabi i':3,'rabii':3,'\\u0631\\u0628\\u064a\\u0639 \\u0627\\u0644\\u0623\\u0648\\u0644':3,'\\u0631\\u0628\\u064a\\u0639 \\u0627\\u0644\\u0627\\u0648\\u0644':3,'\\u0631\\u0628\\u064a\\u0639 \\u0623\\u0648\\u0644':3,'\\u0631\\u0628\\u064a\\u0639 \\u0627\\u0648\\u0644':3,'rabi al-thani':4,'rabi al thani':4,'rabi al-akhir':4,'rabi al akhir':4,'rabiul thani':4,'rabiul akhir':4,'rabi 2':4,'rabi ii':4,'\\u0631\\u0628\\u064a\\u0639 \\u0627\\u0644\\u062b\\u0627\\u0646\\u064a':4,'\\u0631\\u0628\\u064a\\u0639 \\u0627\\u0644\\u0622\\u062e\\u0631':4,'\\u0631\\u0628\\u064a\\u0639 \\u0627\\u0644\\u0627\\u062e\\u0631':4,'\\u0631\\u0628\\u064a\\u0639 \\u062b\\u0627\\u0646\\u064a':4,'jumada al-ula':5,'jumada al ula':5,'jumada al-awwal':5,'jumada al awwal':5,'jumada i':5,'jumada 1':5,'jumadal ula':5,'jumad al-ula':5,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0644\\u0623\\u0648\\u0644\\u0649':5,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0644\\u0627\\u0648\\u0644\\u0649':5,'\\u062c\\u0645\\u0627\\u062f\\u064a \\u0627\\u0644\\u0623\\u0648\\u0644\\u0649':5,'\\u062c\\u0645\\u0627\\u062f\\u064a \\u0627\\u0644\\u0627\\u0648\\u0644\\u0649':5,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0623\\u0648\\u0644\\u0649':5,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0648\\u0644\\u0649':5,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0644\\u0623\\u0648\\u0644':5,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0644\\u0627\\u0648\\u0644':5,'jumada al-akhirah':6,'jumada al akhirah':6,'jumada al-akhira':6,'jumada al-thani':6,'jumada al thani':6,'jumada ii':6,'jumada 2':6,'jumadal akhirah':6,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0644\\u0622\\u062e\\u0631\\u0629':6,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0644\\u0627\\u062e\\u064a\\u0631\\u0629':6,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0644\\u0623\\u062e\\u064a\\u0631\\u0629':6,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0644\\u062b\\u0627\\u0646\\u064a\\u0629':6,'\\u062c\\u0645\\u0627\\u062f\\u064a \\u0627\\u0644\\u0622\\u062e\\u0631\\u0629':6,'\\u062c\\u0645\\u0627\\u062f\\u064a \\u0627\\u0644\\u0623\\u062e\\u064a\\u0631\\u0629':6,'\\u062c\\u0645\\u0627\\u062f\\u064a \\u0627\\u0644\\u062b\\u0627\\u0646\\u064a\\u0629':6,'\\u062c\\u0645\\u0627\\u062f\\u0649 \\u0627\\u0644\\u0627\\u062e\\u0631\\u0629':6,'rajab':7,'\\u0631\\u062c\\u0628':7,'shaban':8,'shaaban':8,'sha ban':8,'\\u0634\\u0639\\u0628\\u0627\\u0646':8,'ramadan':9,'ramadhan':9,'\\u0631\\u0645\\u0636\\u0627\\u0646':9,'shawwal':10,'shawal':10,'\\u0634\\u0648\\u0627\\u0644':10,'dhu al-qidah':11,'dhu al qidah':11,'dhul qidah':11,'dhul-qidah':11,'dhul qadah':11,'zulqadah':11,'zul qadah':11,'dhu al-qadah':11,'\\u0630\\u0648 \\u0627\\u0644\\u0642\\u0639\\u062f\\u0629':11,'\\u0630\\u064a \\u0627\\u0644\\u0642\\u0639\\u062f\\u0629':11,'\\u0630\\u0648\\u0627\\u0644\\u0642\\u0639\\u062f\\u0629':11,'\\u0630\\u064a\\u0644\\u0642\\u0639\\u062f\\u0629':11,'dhu al-hijjah':12,'dhu al hijjah':12,'dhul hijjah':12,'dhul-hijjah':12,'zulhijjah':12,'zul hijjah':12,'dhu al-hijja':12,'\\u0630\\u0648 \\u0627\\u0644\\u062d\\u062c\\u0629':12,'\\u0630\\u064a \\u0627\\u0644\\u062d\\u062c\\u0629':12,'\\u0630\\u0648\\u0627\\u0644\\u062d\\u062c\\u0629':12,'\\u0630\\u064a\\u0644\\u062d\\u062c\\u0629':12};function parseHijri(rawH){var s=normDigits(rawH).trim();if(!s)return null;var m=/^(\\d{4})[\\/\\-](\\d{1,2})[\\/\\-](\\d{1,2})$/.exec(s);if(m){var y=+m[1],mo=+m[2],d=+m[3];if(y<1300||y>1600||mo<1||mo>12||d<1||d>30)return{invalid:true};return{y:y,m:mo,d:d};}m=/^(\\d{1,2})[\\/\\-](\\d{1,2})[\\/\\-](\\d{4})$/.exec(s);if(m){var d2=+m[1],mo2=+m[2],y2=+m[3];if(y2<1300||y2>1600||mo2<1||mo2>12||d2<1||d2>30)return{invalid:true};return{y:y2,m:mo2,d:d2};}m=/^(\\d{1,2})\\s+(.+?)\\s+(\\d{4})(?:\\s*(?:ah|h|\\u0647\\u0640|\\u0647))?$/i.exec(s);if(m){var d3=+m[1],y3=+m[3],nm=m[2].replace(/['\\u2019`\\u02bf\\u0640]/g,'').replace(/\\s+/g,' ').trim().toLowerCase();if(HMAP[nm]!==undefined){if(y3<1300||y3>1600||d3<1||d3>30)return{invalid:true};return{y:y3,m:HMAP[nm],d:d3};}if(d3<1||d3>30||y3<1300||y3>1600)return{invalid:true};}return null;}function sameRow(a,b){if(a.hijri!==b.hijri)return false;var k=['fajr','sunrise','dhuhr','asr','maghrib','isha'];for(var i=0;i<k.length;i++){if(a.mins[k[i]]!==b.mins[k[i]])return false;}return true;}function analyze(raw){var rules=[['fajr','sunrise',20],['sunrise','dhuhr',60],['fajr','dhuhr',90],['dhuhr','asr',60],['asr','maghrib',45],['maghrib','isha',30]];var ord=['fajr','sunrise','dhuhr','asr','maghrib','isha'];var lines=stripHdr(raw).split(/\\r\\n|\\r|\\n/),rows={},conflicted={},rej=0,miss=0,warns=[],lastSeen=null;var addW=function(msg){if(warns.length<15)warns.push(msg);};lines.forEach(function(ln,i){ln=ln.trim();if(!ln)return;var c=ln.split(',');var d=(c[0]||'').trim();var dm=/^(\\d{4})-(\\d{2})-(\\d{2})$/.exec(d);if(!dm){rej++;addW('Line '+(i+1)+' rejected: invalid date format \"'+d.slice(0,20)+'\" (expected YYYY-MM-DD) — if not corrected, this row is ignored and the engine will calculate the day.');return;}if(!isValidDate(+dm[1],+dm[2],+dm[3])){rej++;addW('Line '+(i+1)+' rejected: invalid calendar date \"'+d.slice(0,20)+'\" (e.g. month 1–12, valid day for that month) — if not corrected, this row is ignored and the engine will calculate the day.');return;}if(conflicted[d]){rej++;return;}var mins={},vc=0;ord.forEach(function(pk,ci){var v=(c[ci+1]||'').trim();var mv=v?toMin(v):null;if(mv!==null){mins[pk]=mv;vc++;}else miss++;});if(!vc){rej++;addW(d+' rejected: no valid prayer times found — if not corrected, the engine will ignore this day and calculate it automatically.');return;}var bad=false;for(var r=0;r<rules.length;r++){var a=rules[r][0],b=rules[r][1],g=rules[r][2];if(mins[a]!==undefined&&mins[b]!==undefined&&(mins[b]-mins[a])<g){rej++;bad=true;addW(d+' rejected: impossible gap '+a+' ('+fhm(mins[a])+') → '+b+' ('+fhm(mins[b])+') ['+(mins[b]-mins[a])+' min, min '+g+'] — if not corrected, the engine will ignore this day and calculate it automatically.');break;}}if(bad)return;var hjRaw=(c[7]||'').trim().slice(0,40),hjObj=null;if(hjRaw){hjObj=parseHijri(hjRaw);if(hjObj&&hjObj.invalid){rej++;addW(d+' rejected: invalid Hijri date \"'+hjRaw+'\" (day must be 1–30, month 1–12) — if not corrected, the engine will ignore this day and calculate it automatically.');return;}}var rec={mins:mins,hijri:hjRaw,hjObj:hjObj};if(rows[d]){if(sameRow(rows[d],rec))return;delete rows[d];conflicted[d]=true;rej++;addW(d+' ignored completely: duplicate date found with conflicting values — if not corrected, the engine will ignore this day\\'s CSV data and calculate it automatically.');return;}if(lastSeen&&d<lastSeen)addW(d+' is earlier than previous row '+lastSeen+' (rows were sorted chronologically for validation).');rows[d]=rec;lastSeen=d;});var keys=Object.keys(rows).sort(),prevDay=null,prevM=null,prevHj=null;keys.forEach(function(d){var rec=rows[d];if(prevDay){var dd=Math.round((Date.parse(d+'T00:00:00Z')-Date.parse(prevDay+'T00:00:00Z'))/86400000);if(dd>0&&prevHj&&rec.hjObj){var y1=prevHj.y,m1=prevHj.m,d1=prevHj.d,y2=rec.hjObj.y,m2=rec.hjObj.m,d2=rec.hjObj.d,hjOk=false;if(dd===1){hjOk=(y2===y1&&m2===m1&&d2===d1+1&&d2<=30)||(d2===1&&(d1===29||d1===30)&&((y2===y1&&m2===m1+1)||(m1===12&&m2===1&&y2===y1+1)));}else{var ap=Math.round((y2-y1)*354.367+(m2-m1)*29.53+(d2-d1));hjOk=(ap>0&&ap>=dd-2&&ap<=dd+2);}if(!hjOk){var prevHs=rows[prevDay]?rows[prevDay].hijri:'';delete rows[d];rej++;addW(d+' ignored completely: Hijri date \"'+rec.hijri+'\" does not match the previous day ('+prevDay+' = \"'+prevHs+'\") — if not corrected, the engine will ignore this day\\'s CSV data and calculate it automatically.');return;}}if(dd>0&&dd<=2&&prevM){ord.forEach(function(pk){if(rec.mins[pk]!==undefined&&prevM[pk]!==undefined&&Math.abs(rec.mins[pk]-prevM[pk])>15){var df=rec.mins[pk]-prevM[pk];addW('Jump on '+d+' ('+pk+'): '+fhm(prevM[pk])+' → '+fhm(rec.mins[pk])+' ('+(df>0?'+':'')+df+' min).');}});}}prevDay=d;prevM=rec.mins;if(rec.hjObj)prevHj=rec.hjObj;});var remKeys=Object.keys(rows),ok=remKeys.length,hj=remKeys.some(function(k){return Boolean(rows[k].hijri);});return{ok:ok,rej:rej,miss:miss,hj:hj,warns:warns};}function renderReport(box,res){while(box.firstChild)box.removeChild(box.firstChild);if(!res.ok&&!res.rej){var p0=document.createElement('p');p0.className='mpa-csvinfo';p0.textContent='No rows to analyze.';box.appendChild(p0);return;}var info=document.createElement('p');info.className='mpa-csvinfo';var parts=[res.ok+' valid day(s) accepted.'];if(res.rej)parts.push(res.rej+' rejected (engine will handle them).');if(res.miss)parts.push(res.miss+' empty/unreadable cell(s) will be calculated by the engine.');if(res.hj)parts.push('Hijri column detected — manual offset ignored.');info.textContent=parts.join(' ');box.appendChild(info);if(res.warns.length){var w=document.createElement('div');w.className='mpa-csvwarn';w.setAttribute('role','alert');var st=document.createElement('strong');st.textContent='Issues & warnings:';w.appendChild(st);var ul=document.createElement('ul');res.warns.forEach(function(t){var li=document.createElement('li');li.textContent=t;ul.appendChild(li);});w.appendChild(ul);box.appendChild(w);}}function initCsv(){var fi=document.getElementById('mp-csv-file'),pick=document.getElementById('mp-csv-pick'),ta=document.getElementById('mp-csv'),an=document.getElementById('mp-csv-analyze'),rep=document.getElementById('mp-csv-report'),help=document.getElementById('mp-csv-help'),dlg=document.getElementById('mp-csv-modal'),cls=document.getElementById('mp-csv-close');if(pick&&fi)pick.addEventListener('click',function(){fi.click();});if(fi&&ta)fi.addEventListener('change',function(){var f=fi.files&&fi.files[0];if(!f)return;var rd=new FileReader();rd.onload=function(){ta.value=stripHdr(String(rd.result||''));ta.dispatchEvent(new Event('change',{bubbles:true}));if(rep)renderReport(rep,analyze(ta.value));};rd.readAsText(f);});if(an&&ta&&rep)an.addEventListener('click',function(){ta.value=stripHdr(ta.value);renderReport(rep,analyze(ta.value));});if(help&&dlg)help.addEventListener('click',function(){if(dlg.showModal)dlg.showModal();else dlg.setAttribute('open','');});if(cls&&dlg)cls.addEventListener('click',function(){if(dlg.close)dlg.close();else dlg.removeAttribute('open');});if(dlg)dlg.addEventListener('click',function(e){if(e.target===dlg){if(dlg.close)dlg.close();else dlg.removeAttribute('open');}});}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initCsv);else initCsv();})();"
	);
}
add_action( 'admin_enqueue_scripts', 'mihrab_prayer_admin_assets' );

/**
 * "Settings" link on the Plugins screen.
 */
function mihrab_prayer_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=mihrab-prayer-times' ) ) . '">' . esc_html__( 'Settings', 'mihrab-prayer-times' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'mihrab_prayer_action_links' );

function mihrab_prayer_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts = wp_parse_args( get_option( 'mihrab_prayer_options', array() ), mihrab_prayer_default_options() );
	$sc   = '[mihrab_prayer_times]';
	$sc2  = '[mihrab_prayer_times city="Istanbul" country="TR" lat="41.0082" lng="28.9784" tz="Europe/Istanbul" lang="ar" layout="card"]';
	?>
	<div class="wrap mihrab-admin">
		<div class="mihrab-admin__top">
			<span class="mihrab-admin__logo" aria-hidden="true"><img src="<?php echo esc_url( MIHRAB_PRAYER_WP_URL . 'assets/logo.svg' ); ?>" alt="" width="34" height="34"></span>
			<div>
				<h1><?php esc_html_e( 'Mihrab Prayer Times', 'mihrab-prayer-times' ); ?> <span class="mihrab-admin__ver">v<?php echo esc_html( MIHRAB_PRAYER_WP_VERSION ); ?></span></h1>
				<p><?php esc_html_e( '100% offline prayer times, calibrated against official calendars in 23 countries. No API keys, no tracking.', 'mihrab-prayer-times' ); ?></p>
			</div>
		</div>
		<hr class="wp-header-end">

		<div class="mihrab-admin__grid">
			<form method="post" action="options.php" class="mihrab-admin__main">
				<?php settings_fields( 'mihrab_prayer_group' ); ?>

				<section class="mihrab-admin__card">
					<h2><?php esc_html_e( 'Location', 'mihrab-prayer-times' ); ?></h2>
					<div class="mihrab-admin__fields">
						<p class="mihrab-admin__field mihrab-admin__field--full">
							<label for="mp-city"><?php esc_html_e( 'City name (shown on the card)', 'mihrab-prayer-times' ); ?></label>
							<input id="mp-city" name="mihrab_prayer_options[city]" type="text" value="<?php echo esc_attr( $opts['city'] ); ?>">
						</p>
						<p class="mihrab-admin__field">
							<label for="mp-cc"><?php esc_html_e( 'Country code (ISO-2)', 'mihrab-prayer-times' ); ?></label>
							<input id="mp-cc" name="mihrab_prayer_options[country]" type="text" maxlength="2" value="<?php echo esc_attr( $opts['country'] ); ?>" class="mihrab-admin__code">
						</p>
						<p class="mihrab-admin__field">
							<label for="mp-tz"><?php esc_html_e( 'IANA time zone', 'mihrab-prayer-times' ); ?></label>
							<input id="mp-tz" name="mihrab_prayer_options[tz]" type="text" value="<?php echo esc_attr( $opts['tz'] ); ?>" placeholder="Asia/Riyadh" dir="ltr">
						</p>
						<p class="mihrab-admin__field">
							<label for="mp-lat"><?php esc_html_e( 'Latitude', 'mihrab-prayer-times' ); ?></label>
							<input id="mp-lat" name="mihrab_prayer_options[lat]" type="text" inputmode="decimal" value="<?php echo esc_attr( $opts['lat'] ); ?>" dir="ltr">
						</p>
						<p class="mihrab-admin__field">
							<label for="mp-lng"><?php esc_html_e( 'Longitude', 'mihrab-prayer-times' ); ?></label>
							<input id="mp-lng" name="mihrab_prayer_options[lng]" type="text" inputmode="decimal" value="<?php echo esc_attr( $opts['lng'] ); ?>" dir="ltr">
						</p>
						<p class="mihrab-admin__field">
							<label for="mp-elev"><?php esc_html_e( 'Elevation (m)', 'mihrab-prayer-times' ); ?></label>
							<input id="mp-elev" name="mihrab_prayer_options[elev]" type="text" inputmode="decimal" value="<?php echo esc_attr( $opts['elev'] ); ?>" dir="ltr">
						</p>
					</div>
					<p class="description"><?php esc_html_e( 'Officially calibrated:', 'mihrab-prayer-times' ); ?> AE, BH, DZ, EG, ID, IQ, JO, KG, KW, KZ, LB, LY, MA, MY, OM, PS, QA, SA, SG, SY, TN, TR, YE. <?php esc_html_e( 'Other countries use the global astronomical solver.', 'mihrab-prayer-times' ); ?></p>
					<?php
					$csv_info = mihrab_prayer_parse_csv( $opts['custom_csv'] ?? '' );
					$csv_tag  = $csv_info['count'] > 0
						/* translators: %d: number of valid timetable days. */
						? sprintf( _n( '%d day', '%d days', $csv_info['count'], 'mihrab-prayer-times' ), $csv_info['count'] )
						: __( 'Off', 'mihrab-prayer-times' );
					?>
					<details class="mpa-acc">
						<summary>
							<span><?php esc_html_e( 'Fixed timetable (CSV, optional)', 'mihrab-prayer-times' ); ?></span>
							<span class="mpa-acc__tag<?php echo $csv_info['count'] > 0 ? ' is-on' : ''; ?>"><?php echo esc_html( $csv_tag ); ?></span>
						</summary>
						<div class="mpa-acc__body">
							<div class="mpa-csv-actions">
								<input type="file" id="mp-csv-file" accept=".csv,text/csv" hidden>
								<button type="button" class="mpa-btn-upload" id="mp-csv-pick">
									<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
									<span><?php esc_html_e( 'Upload CSV file', 'mihrab-prayer-times' ); ?></span>
								</button>
								<button type="button" class="mpa-btn-soft" id="mp-csv-help">
									<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
									<span><?php esc_html_e( 'CSV format & example', 'mihrab-prayer-times' ); ?></span>
								</button>
								<button type="button" class="button" id="mp-csv-analyze"><?php esc_html_e( 'Analyze timetable', 'mihrab-prayer-times' ); ?></button>
							</div>
							<p class="mihrab-admin__field" style="margin-top:10px">
								<label for="mp-csv"><?php esc_html_e( 'CSV rows (header is locked — paste data rows only)', 'mihrab-prayer-times' ); ?></label>
								<span class="mpa-csv-box">
									<span class="mpa-csv-hdr" aria-label="<?php esc_attr_e( 'Fixed column headers', 'mihrab-prayer-times' ); ?>">date,fajr,sunrise,dhuhr,asr,maghrib,isha,hijri</span>
									<textarea id="mp-csv" name="mihrab_prayer_options[custom_csv]" rows="4" dir="ltr" placeholder="2026-12-27,05:35,06:56,12:22,15:26,17:47,19:17,18 Rajab 1448"><?php echo esc_textarea( $opts['custom_csv'] ?? '' ); ?></textarea>
								</span>
							</p>
							<div id="mp-csv-report" aria-live="polite">
								<?php if ( $csv_info['count'] > 0 || $csv_info['rejected'] > 0 ) : ?>
									<p class="mpa-csvinfo">
										<?php
										/* translators: %d: number of accepted timetable days. */
										$parts = array( sprintf( __( '%d valid days accepted.', 'mihrab-prayer-times' ), $csv_info['count'] ) );
										if ( $csv_info['rejected'] > 0 ) {
											/* translators: %d: number of rejected timetable rows. */
											$parts[] = sprintf( __( '%d rejected (engine fallback).', 'mihrab-prayer-times' ), $csv_info['rejected'] );
										}
										if ( $csv_info['missing_cells'] > 0 ) {
											/* translators: %d: number of missing or unreadable timetable cells. */
											$parts[] = sprintf( __( '%d empty/unreadable cells calculated by engine.', 'mihrab-prayer-times' ), $csv_info['missing_cells'] );
										}
										if ( $csv_info['has_hijri'] ) {
											$parts[] = __( 'Hijri dates from CSV active — manual Hijri offset ignored.', 'mihrab-prayer-times' );
										}
										echo esc_html( implode( ' ', $parts ) );
										?>
									</p>
								<?php endif; ?>
								<?php if ( ! empty( $csv_info['warnings'] ) ) : ?>
									<div class="mpa-csvwarn" role="alert">
										<strong><?php esc_html_e( 'Timetable warnings:', 'mihrab-prayer-times' ); ?></strong>
										<ul>
											<?php foreach ( $csv_info['warnings'] as $w ) : ?>
												<li><?php echo esc_html( $w ); ?></li>
											<?php endforeach; ?>
										</ul>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</details>
					<dialog id="mp-csv-modal" class="mpa-modal" aria-labelledby="mp-csv-modal-title">
						<div class="mpa-modal__head">
							<h3 id="mp-csv-modal-title"><?php esc_html_e( 'Accepted CSV format & example', 'mihrab-prayer-times' ); ?></h3>
							<button type="button" class="mpa-modal__close" id="mp-csv-close" aria-label="<?php esc_attr_e( 'Close', 'mihrab-prayer-times' ); ?>">×</button>
						</div>
						<div class="mpa-modal__body">
							<div class="mpa-modal__pills">
								<span class="mpa-pill">CSV</span>
								<span class="mpa-pill">YYYY-MM-DD</span>
								<span class="mpa-pill">24h HH:MM</span>
							</div>
							<p><?php esc_html_e( 'The file is read inside your browser only. Columns are fixed and locked above the box; sunrise and hijri are optional. Any missing, unreadable, or impossible time is safely rejected and calculated by the astronomical engine so the mosque screen never shows invalid times.', 'mihrab-prayer-times' ); ?></p>
							<div class="mpa-modal__tblwrap">
								<table class="mpa-modal__tbl">
									<thead><tr><th>date</th><th>fajr</th><th>sunrise</th><th>dhuhr</th><th>asr</th><th>maghrib</th><th>isha</th><th>hijri</th></tr></thead>
									<tbody>
										<tr><td>2026-12-20</td><td>05:38</td><td>07:02</td><td>13:04</td><td>16:28</td><td>19:05</td><td>20:20</td><td>11 Rajab 1448</td></tr>
										<tr><td>2026-12-21</td><td>05:39</td><td>07:02</td><td>13:04</td><td>16:29</td><td>19:06</td><td>20:21</td><td>12 Rajab 1448</td></tr>
									</tbody>
								</table>
							</div>
							<div class="mpa-modal__ex">
								<div class="mpa-modal__exhead">
									<span><?php esc_html_e( 'Copyable CSV example', 'mihrab-prayer-times' ); ?></span>
									<button type="button" class="button button-small" data-mp-copy="mp-csv-sample" data-done="<?php esc_attr_e( 'Copied', 'mihrab-prayer-times' ); ?>"><?php esc_html_e( 'Copy', 'mihrab-prayer-times' ); ?></button>
								</div>
								<pre id="mp-csv-sample">2026-12-20,05:38,07:02,13:04,16:28,19:05,20:20,11 Rajab 1448
2026-12-21,05:39,07:02,13:04,16:29,19:06,20:21,12 Rajab 1448</pre>
							</div>
						</div>
					</dialog>
				</section>

				<section class="mihrab-admin__card">
					<h2><?php esc_html_e( 'Display', 'mihrab-prayer-times' ); ?></h2>
					<div class="mihrab-admin__fields">
						<p class="mihrab-admin__field">
							<label for="mp-lang"><?php esc_html_e( 'Language', 'mihrab-prayer-times' ); ?></label>
							<select id="mp-lang" name="mihrab_prayer_options[lang]">
								<?php foreach ( mihrab_prayer_languages() as $code => $name ) : ?>
									<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $opts['lang'], $code ); ?>><?php echo esc_html( $name ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p class="mihrab-admin__field">
							<label for="mp-theme"><?php esc_html_e( 'Theme', 'mihrab-prayer-times' ); ?></label>
							<select id="mp-theme" name="mihrab_prayer_options[theme]">
								<option value="auto" <?php selected( $opts['theme'], 'auto' ); ?>><?php esc_html_e( 'Auto (follow visitor system)', 'mihrab-prayer-times' ); ?></option>
								<option value="light" <?php selected( $opts['theme'], 'light' ); ?>><?php esc_html_e( 'Light', 'mihrab-prayer-times' ); ?></option>
								<option value="dark" <?php selected( $opts['theme'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'mihrab-prayer-times' ); ?></option>
							</select>
						</p>
						<p class="mihrab-admin__field mihrab-admin__field--full">
							<label for="mp-logo"><?php esc_html_e( 'Card logo (empty = default logo, none = hidden, or an image URL)', 'mihrab-prayer-times' ); ?></label>
							<span class="mihrab-admin__code-row">
								<input id="mp-logo" name="mihrab_prayer_options[logo]" type="text" dir="ltr" value="<?php echo esc_attr( $opts['logo'] ); ?>" placeholder="https://… / none">
								<button type="button" class="button" id="mp-logo-pick"><?php esc_html_e( 'Choose logo', 'mihrab-prayer-times' ); ?></button>
								<button type="button" class="button" id="mp-logo-hide"><?php esc_html_e( 'Hide', 'mihrab-prayer-times' ); ?></button>
							</span>
						</p>
						<p class="mihrab-admin__field">
							<label for="mp-hijri"><?php esc_html_e( 'Hijri date correction (days)', 'mihrab-prayer-times' ); ?></label>
							<select id="mp-hijri" name="mihrab_prayer_options[hijri_offset]">
								<?php foreach ( array( -2, -1, 0, 1, 2 ) as $d ) : ?>
									<option value="<?php echo esc_attr( $d ); ?>" <?php selected( (int) $opts['hijri_offset'], $d ); ?>><?php echo esc_html( $d > 0 ? '+' . $d : (string) $d ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p class="mihrab-admin__field">
							<label for="mp-layout"><?php esc_html_e( 'Layout', 'mihrab-prayer-times' ); ?></label>
							<select id="mp-layout" name="mihrab_prayer_options[layout]">
								<option value="auto" <?php selected( $opts['layout'], 'auto' ); ?>><?php esc_html_e( 'Auto (adapts to the available width)', 'mihrab-prayer-times' ); ?></option>
								<option value="card" <?php selected( $opts['layout'], 'card' ); ?>><?php esc_html_e( 'Compact card (list)', 'mihrab-prayer-times' ); ?></option>
								<option value="wide" <?php selected( $opts['layout'], 'wide' ); ?>><?php esc_html_e( 'Tiles (6 in a row, 3×2 on phones)', 'mihrab-prayer-times' ); ?></option>
							</select>
						</p>
					</div>
				</section>

				<section class="mihrab-admin__card mpa-colors">
					<h2><?php esc_html_e( 'Blog card colors (optional)', 'mihrab-prayer-times' ); ?></h2>
					<p class="description" style="margin-top:0;margin-bottom:12px"><?php esc_html_e( 'These colors apply only to the small prayer card inside posts and sidebars (mosque screen colors are under Mosque screen below). Leave empty for the default palette, or pass #light, #light:#dark, or :#dark in shortcodes.', 'mihrab-prayer-times' ); ?></p>
					<div class="mpa-presets" role="group" aria-label="<?php esc_attr_e( 'Color presets', 'mihrab-prayer-times' ); ?>">
						<button type="button" class="mpa-preset" data-mp-preset="emerald"><i style="background:#0f6e56"></i><?php esc_html_e( 'Default', 'mihrab-prayer-times' ); ?></button>
						<button type="button" class="mpa-preset" data-mp-preset="navy"><i style="background:#1e3a5f"></i><?php esc_html_e( 'Navy', 'mihrab-prayer-times' ); ?></button>
						<button type="button" class="mpa-preset" data-mp-preset="sand"><i style="background:#9a6b24"></i><?php esc_html_e( 'Warm Sand', 'mihrab-prayer-times' ); ?></button>
						<button type="button" class="mpa-preset" data-mp-preset="charcoal"><i style="background:#27272a"></i><?php esc_html_e( 'Charcoal', 'mihrab-prayer-times' ); ?></button>
					</div>
					<div class="mpa-tabs" role="tablist">
						<button type="button" class="mpa-tab" role="tab" data-mp-tab="l" aria-selected="true"><?php esc_html_e( 'Light mode', 'mihrab-prayer-times' ); ?></button>
						<button type="button" class="mpa-tab" role="tab" data-mp-tab="d" aria-selected="false"><?php esc_html_e( 'Dark mode', 'mihrab-prayer-times' ); ?></button>
					</div>
					<?php
					$color_labels = array(
						'color_header'      => __( 'Header background', 'mihrab-prayer-times' ),
						'color_header_text' => __( 'Header text', 'mihrab-prayer-times' ),
						'color_bg'          => __( 'Times background', 'mihrab-prayer-times' ),
						'color_text'        => __( 'Times text', 'mihrab-prayer-times' ),
						'color_accent'      => __( 'Next prayer highlight', 'mihrab-prayer-times' ),
					);
					foreach ( $color_labels as $ck => $clabel ) :
						?>
						<input type="hidden" name="<?php echo esc_attr( 'mihrab_prayer_options[' . $ck . ']' ); ?>" data-mp-color-out="<?php echo esc_attr( $ck ); ?>" value="<?php echo esc_attr( $opts[ $ck ] ); ?>">
					<?php endforeach; ?>
					<?php foreach ( array( 'l', 'd' ) as $mode ) : ?>
						<div class="mpa-cpane" data-mp-pane="<?php echo esc_attr( $mode ); ?>"<?php echo 'd' === $mode ? ' hidden' : ''; ?>>
							<div class="mpa-cgrid">
								<?php foreach ( $color_labels as $ck => $clabel ) : ?>
									<div class="mihrab-admin__field">
										<label><?php echo esc_html( $clabel ); ?></label>
										<div class="mpa-crow" data-mp-c-key="<?php echo esc_attr( $ck ); ?>" data-mp-mode="<?php echo esc_attr( $mode ); ?>">
											<input type="color" value="#0f6e56" aria-label="<?php echo esc_attr( $clabel ); ?>">
											<input type="text" dir="ltr" placeholder="#rrggbb" value="">
											<button type="button" class="mpa-clr" aria-label="<?php esc_attr_e( 'Reset color', 'mihrab-prayer-times' ); ?>">×</button>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</section>

				<?php mihrab_screen_settings_section(); ?>

				<div class="mpa-savebar" id="mp-savebar">
					<span class="mpa-savebar__hint" data-dirty="<?php esc_attr_e( 'Unsaved changes', 'mihrab-prayer-times' ); ?>"><?php esc_html_e( 'Changes apply after saving', 'mihrab-prayer-times' ); ?></span>
					<?php submit_button( __( 'Save settings', 'mihrab-prayer-times' ), 'primary', 'submit', false ); ?>
				</div>
			</form>

			<aside class="mihrab-admin__side">
				<section class="mihrab-admin__card">
					<h2><?php esc_html_e( 'Preview (saved settings)', 'mihrab-prayer-times' ); ?></h2>
					<?php echo mihrab_prayer_shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</section>
				<section class="mihrab-admin__card">
					<h2><?php esc_html_e( 'Mosque screen preview (saved settings)', 'mihrab-prayer-times' ); ?></h2>
					<div class="mpa-mprev"><?php echo mihrab_screen_shortcode( array( 'blackout' => 'off', 'demo' => 'normal' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</section>
				<section class="mihrab-admin__card">
					<h2><?php esc_html_e( 'Shortcode', 'mihrab-prayer-times' ); ?></h2>
					<div class="mihrab-admin__code-row">
						<code id="mp-sc1"><?php echo esc_html( $sc ); ?></code>
						<button type="button" class="button" data-mp-copy="mp-sc1" data-done="<?php esc_attr_e( 'Copied', 'mihrab-prayer-times' ); ?>"><?php esc_html_e( 'Copy', 'mihrab-prayer-times' ); ?></button>
					</div>
					<p class="description"><?php esc_html_e( 'Override any setting per page, for example a compact card in one place:', 'mihrab-prayer-times' ); ?></p>
					<div class="mihrab-admin__code-row">
						<code id="mp-sc2"><?php echo esc_html( $sc2 ); ?></code>
						<button type="button" class="button" data-mp-copy="mp-sc2" data-done="<?php esc_attr_e( 'Copied', 'mihrab-prayer-times' ); ?>"><?php esc_html_e( 'Copy', 'mihrab-prayer-times' ); ?></button>
					</div>
				</section>
				<?php
				$screen_opts = wp_parse_args( get_option( 'mihrab_screen_options', array() ), mihrab_screen_default_options() );
				$tz_ok       = in_array( $opts['tz'], timezone_identifiers_list(), true );
				$lat_ok      = is_numeric( $opts['lat'] ) && (float) $opts['lat'] >= -90 && (float) $opts['lat'] <= 90;
				$lng_ok      = is_numeric( $opts['lng'] ) && (float) $opts['lng'] >= -180 && (float) $opts['lng'] <= 180;
				$coords_ok   = $lat_ok && $lng_ok;
				$calibrated  = array( 'AE', 'BH', 'DZ', 'EG', 'ID', 'IQ', 'JO', 'KG', 'KW', 'KZ', 'LB', 'LY', 'MA', 'MY', 'OM', 'PS', 'QA', 'SA', 'SG', 'SY', 'TN', 'TR', 'YE' );
				$cc_upper    = strtoupper( (string) $opts['country'] );
				$is_cal      = in_array( $cc_upper, $calibrated, true );
				$bg_count    = count( mihrab_screen_sanitize_backgrounds( $screen_opts['background'] ?? '' ) );
				?>
				<section class="mihrab-admin__card mpa-diag">
					<h2><?php esc_html_e( 'Diagnostics', 'mihrab-prayer-times' ); ?></h2>
					<div class="mpa-diag__rows">
						<div class="mpa-diag__row">
							<span><?php esc_html_e( 'Time zone', 'mihrab-prayer-times' ); ?></span>
							<span class="mpa-diag__badge <?php echo $tz_ok ? 'is-ok' : 'is-warn'; ?>"><?php echo esc_html( $tz_ok ? $opts['tz'] : __( 'Invalid', 'mihrab-prayer-times' ) ); ?></span>
						</div>
						<div class="mpa-diag__row">
							<span><?php esc_html_e( 'Coordinates', 'mihrab-prayer-times' ); ?></span>
							<span class="mpa-diag__badge <?php echo $coords_ok ? 'is-ok' : 'is-warn'; ?>"><?php echo esc_html( $coords_ok ? __( 'Valid', 'mihrab-prayer-times' ) : __( 'Out of range', 'mihrab-prayer-times' ) ); ?></span>
						</div>
						<div class="mpa-diag__row">
							<span><?php esc_html_e( 'Calculation engine', 'mihrab-prayer-times' ); ?></span>
							<?php
							$engine_label = $is_cal
								/* translators: %s: two-letter country code. */
								? sprintf( __( 'Calibrated (%s)', 'mihrab-prayer-times' ), $cc_upper )
								: __( 'Global solver', 'mihrab-prayer-times' );
							?>
							<span class="mpa-diag__badge is-ok"><?php echo esc_html( $engine_label ); ?></span>
						</div>
						<div class="mpa-diag__row">
							<span><?php esc_html_e( 'Background images', 'mihrab-prayer-times' ); ?></span>
							<span class="mpa-diag__badge is-ok"><?php echo esc_html( (string) $bg_count ); ?></span>
						</div>
					</div>
					<div class="mpa-diag__head">
						<span class="mihrab-admin__label" style="margin:0"><?php esc_html_e( 'Recent screen errors (this browser)', 'mihrab-prayer-times' ); ?></span>
						<span class="mpa-diag__acts">
							<button type="button" class="button button-small" id="mp-diag-copy" data-done="<?php esc_attr_e( 'Copied', 'mihrab-prayer-times' ); ?>"><?php esc_html_e( 'Copy log', 'mihrab-prayer-times' ); ?></button>
							<button type="button" class="button button-small" id="mp-diag-clear"><?php esc_html_e( 'Clear log', 'mihrab-prayer-times' ); ?></button>
						</span>
					</div>
					<?php
					$diag_summary = sprintf(
						'Version: %s | TZ: %s (%s) | Coords: %s,%s (%s) | Engine: %s | Backgrounds: %d',
						MIHRAB_PRAYER_WP_VERSION,
						$opts['tz'],
						$tz_ok ? 'ok' : 'invalid',
						$opts['lat'],
						$opts['lng'],
						$coords_ok ? 'ok' : 'out-of-range',
						$is_cal ? ( 'calibrated-' . $cc_upper ) : 'global',
						$bg_count
					);
					?>
					<ul id="mp-diag-log" class="mpa-diag__log" data-summary="<?php echo esc_attr( $diag_summary ); ?>" data-empty="<?php esc_attr_e( 'No errors recorded in this browser.', 'mihrab-prayer-times' ); ?>"></ul>
				</section>
			</aside>
		</div>
	</div>
	<?php
}
