<?php
/**
 * Plugin Name: Mihrab Prayer Times
 * Plugin URI:  https://mihrabhub.com/prayer/library
 * Description: Fast, 100% offline Islamic prayer times widget and shortcode calibrated against official national calendars in 23 countries, with a full global astronomical solver.
 * Version:     1.2.0
 * Author:      MihrabHub
 * Author URI:  https://mihrabhub.com
 * Text Domain: mihrab-prayer-times
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MIHRAB_PRAYER_WP_VERSION', '1.2.0' );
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

function mihrab_prayer_default_options() {
	return array(
		'city'    => 'مكة المكرمة',
		'country' => 'SA',
		'lat'     => '21.4225',
		'lng'     => '39.8262',
		'elev'    => '277',
		'tz'      => 'Asia/Riyadh',
		'lang'    => 'ar',
		'theme'   => 'auto',
		'layout'  => 'auto',
		'logo'    => '', // empty = Mihrab logo, "none" = hidden, or an image URL
		'hijri_offset' => '0', // days added to the Umm al-Qura Hijri date: -2 … 2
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
	$layout = in_array( $a['layout'], array( 'auto', 'card', 'wide' ), true ) ? $a['layout'] : 'auto';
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

	// Logo: empty = Mihrab logo, "none" = hidden, any image URL = your own logo.
	$logo = trim( (string) $a['logo'] );
	if ( 'none' === strtolower( $logo ) ) {
		$mark = '';
	} else {
		$src  = '' === $logo ? MIHRAB_PRAYER_WP_URL . 'assets/logo.svg' : $logo;
		$mark = '<span class="mihrab-pt__mark" aria-hidden="true"><img src="' . esc_url( $src ) . '" alt="" width="40" height="40" loading="lazy" decoding="async"></span>';
	}

	return sprintf(
		'<div class="mihrab-pt" role="region" aria-label="%1$s" aria-busy="true" data-state="loading" dir="%2$s" lang="%3$s" data-lang="%3$s" data-theme="%4$s" data-width="%5$s" data-city="%6$s" data-country="%7$s" data-lat="%8$s" data-lng="%9$s" data-elev="%10$s" data-tz="%11$s" data-hijri-offset="%18$s" data-i18n="%17$s">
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
		<div class="mihrab-pt__foot"><a href="https://mihrabhub.com" target="_blank" rel="noopener">Powered by Mihrab Prayer &#45; mihrabhub.com</a></div>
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
		esc_attr( mihrab_prayer_hijri_offset( $a['hijri_offset'] ) )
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
		'theme'   => in_array( $input['theme'] ?? 'auto', array( 'light', 'dark', 'auto' ), true ) ? $input['theme'] : 'auto',
		'layout'  => in_array( $input['layout'] ?? 'auto', array( 'auto', 'card', 'wide' ), true ) ? $input['layout'] : 'auto',
		'logo'    => ( 'none' === strtolower( trim( (string) ( $input['logo'] ?? '' ) ) ) ) ? 'none' : esc_url_raw( $input['logo'] ?? '' ),
		'hijri_offset' => (string) mihrab_prayer_hijri_offset( $input['hijri_offset'] ?? 0 ),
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
	wp_enqueue_media();
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"document.addEventListener('click',function(e){if(!e.target.closest('#ms-bg-pick')||!window.wp||!wp.media)return;var f=wp.media({library:{type:'image'},multiple:false});f.on('select',function(){document.getElementById('ms-bg').value=f.state().get('selection').first().toJSON().url;});f.open();});"
	);
	wp_enqueue_style( 'mihrab-prayer-admin', MIHRAB_PRAYER_WP_URL . 'assets/mihrab-prayer-admin.css', array(), MIHRAB_PRAYER_WP_VERSION );
	wp_add_inline_script(
		'mihrab-prayer-widget',
		"document.addEventListener('click',function(e){var b=e.target.closest('[data-mp-copy]');if(!b)return;var c=document.getElementById(b.getAttribute('data-mp-copy'));if(!c||!navigator.clipboard)return;navigator.clipboard.writeText(c.textContent).then(function(){var t=b.textContent;b.textContent=b.getAttribute('data-done');setTimeout(function(){b.textContent=t;},1500);});});"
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
			<span class="mihrab-admin__logo" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 21V11a7 7 0 0 1 14 0v10"/><path d="M9 21v-6a3 3 0 0 1 6 0v6"/><path d="M3 21h18"/></svg></span>
			<div>
				<h1><?php esc_html_e( 'Mihrab Prayer Times', 'mihrab-prayer-times' ); ?> <span class="mihrab-admin__ver">v<?php echo esc_html( MIHRAB_PRAYER_WP_VERSION ); ?></span></h1>
				<p><?php esc_html_e( '100% offline prayer times, calibrated against official calendars in 23 countries. No API keys, no tracking.', 'mihrab-prayer-times' ); ?></p>
			</div>
		</div>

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
							<label for="mp-logo"><?php esc_html_e( 'Card logo (empty = Mihrab logo, none = hidden, or an image URL)', 'mihrab-prayer-times' ); ?></label>
							<input id="mp-logo" name="mihrab_prayer_options[logo]" type="text" dir="ltr" value="<?php echo esc_attr( $opts['logo'] ); ?>" placeholder="https://… / none">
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

				<?php mihrab_screen_settings_section(); ?>

				<?php submit_button( __( 'Save settings', 'mihrab-prayer-times' ) ); ?>
			</form>

			<aside class="mihrab-admin__side">
				<section class="mihrab-admin__card">
					<h2><?php esc_html_e( 'Preview (saved settings)', 'mihrab-prayer-times' ); ?></h2>
					<?php echo mihrab_prayer_shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
			</aside>
		</div>
	</div>
	<?php
}
