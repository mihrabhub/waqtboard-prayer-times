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
		'iqama_fajr'       => 20,
		'iqama_dhuhr'      => 15,
		'iqama_asr'        => 15,
		'iqama_maghrib'    => 10,
		'iqama_isha'       => 15,
		'blackout'         => 'on',
		'blackout_minutes' => '15', // one number for all prayers, or 5 numbers: fajr,dhuhr,asr,maghrib,isha (0 = no black screen for that prayer)
		'iqama_message'    => 60, // seconds "Iqama time" + elapsed counter stay
		'friday_minutes'   => 45,
		'news'             => '',
		'news_speed'       => 60,
		'background'       => '',
		'overlay'          => 0.65,
		'scale'            => 'normal',
		'standalone'       => 'on',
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

	$demo = in_array( $a['demo'], array( 'normal', 'adhan', 'iqama', 'blackout' ), true ) ? $a['demo'] : '';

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
		'iqama'               => $iqama,
		'blackout'            => 'mosque' === $mode && mihrab_screen_flag( $a['blackout'] ),
		'blackoutMinutes'     => $blackout,
		'fridayMinutes'       => 'mosque' === $mode ? max( 0, min( 180, (float) $a['friday_minutes'] ) ) : 0,
		'news'                => $news,
		'newsSpeed'           => max( 10, min( 300, (float) $a['news_speed'] ) ),
		'background'          => esc_url_raw( $a['background'] ),
		'overlay'             => max( 0, min( 0.95, (float) $a['overlay'] ) ),
		'scale'               => ( 'large' === $a['scale'] ) ? 'large' : 'normal',
		'iqamaMessageSeconds' => max( 5, min( 600, (float) $a['iqama_message'] ) ),
		'wakeLock'            => true,
		'hijriOffset'         => mihrab_prayer_hijri_offset( $a['hijri_offset'] ),
		'demo'                => $demo,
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

	$classes = 'mihrab-screen' . ( $standalone ? ' is-standalone' : '' ) . ( $cfg['background'] ? ' has-image' : '' );
	$style   = '--ms-overlay:' . $cfg['overlay'] . ';' . ( $cfg['background'] ? '--ms-bg:url(' . esc_url( $cfg['background'] ) . ');' : '' );
	// Empty = default title; "none" = no title at all.
	$mosque  = '' === $cfg['mosque'] ? $t['title'] : ( 'none' === strtolower( $cfg['mosque'] ) ? '' : $cfg['mosque'] );

	ob_start();
	?>
<div class="<?php echo esc_attr( $classes ); ?>" data-state="loading" dir="<?php echo $rtl ? 'rtl' : 'ltr'; ?>" lang="<?php echo esc_attr( $cfg['lang'] ); ?>" data-scale="<?php echo esc_attr( $cfg['scale'] ); ?>" data-mode="<?php echo esc_attr( $cfg['mode'] ); ?>" style="<?php echo esc_attr( $style ); ?>" data-config="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
	<div class="mihrab-screen__bg"></div><div class="mihrab-screen__shade"></div>
	<div class="mihrab-screen__main">
		<div class="mihrab-screen__top">
			<div class="mihrab-screen__mosque"<?php echo '' === $mosque ? ' hidden' : ''; ?>><?php echo esc_html( $mosque ); ?></div>
			<div class="mihrab-screen__dates"><div class="mihrab-screen__date"></div><div class="mihrab-screen__hijri"></div></div>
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
		<div class="mihrab-screen__credit"><a href="https://mihrabhub.com" target="_blank" rel="noopener">Powered by Mihrab Prayer &#45; mihrabhub.com</a></div>
	</div>
	<div class="mihrab-screen__news" aria-hidden="true"><div class="mihrab-screen__news-track"></div></div>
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
		'mosque'     => sanitize_text_field( $in['mosque'] ?? '' ),
		'news'       => sanitize_textarea_field( $in['news'] ?? '' ),
		'background' => esc_url_raw( $in['background'] ?? '' ),
		'scale'      => ( 'large' === ( $in['scale'] ?? '' ) ) ? 'large' : 'normal',
		'blackout'   => empty( $in['blackout'] ) ? 'off' : 'on',
		'mode'       => ( 'display' === ( $in['mode'] ?? '' ) ) ? 'display' : 'mosque',
		'blackout_minutes' => preg_match( '/^\s*\d+(\s*,\s*\d+){0,4}\s*$/', (string) ( $in['blackout_minutes'] ?? '' ) ) ? preg_replace( '/\s+/', '', $in['blackout_minutes'] ) : $d['blackout_minutes'],
		'standalone' => empty( $in['standalone'] ) ? 'off' : 'on',
		'overlay'    => max( 0, min( 0.95, (float) ( $in['overlay'] ?? $d['overlay'] ) ) ),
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
	?>
	<section class="mihrab-admin__card" id="mosque-screen">
		<h2><?php esc_html_e( 'Mosque screen', 'mihrab-prayer-times' ); ?></h2>
		<p class="description" style="margin-top:0"><?php esc_html_e( 'A full-screen display for mosque TVs: big clock, adhan and iqama times, iqama countdown after the adhan and an optional black screen during the prayer.', 'mihrab-prayer-times' ); ?></p>
		<div class="mihrab-admin__fields">
			<p class="mihrab-admin__field mihrab-admin__field--full">
				<label for="ms-mode"><?php esc_html_e( 'Screen type', 'mihrab-prayer-times' ); ?></label>
				<select id="ms-mode" name="<?php echo esc_attr( $n ); ?>[mode]">
					<option value="mosque" <?php selected( $s['mode'], 'mosque' ); ?>><?php esc_html_e( 'Mosque (iqama times, iqama countdown, optional black screen)', 'mihrab-prayer-times' ); ?></option>
					<option value="display" <?php selected( $s['mode'], 'display' ); ?>><?php esc_html_e( 'General display — home, airport, shop (adhan times only)', 'mihrab-prayer-times' ); ?></option>
				</select>
			</p>
			<p class="mihrab-admin__field mihrab-admin__field--full">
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
			<p class="mihrab-admin__field mihrab-admin__field--full">
				<label for="ms-news"><?php esc_html_e( 'News ticker (one announcement per line, empty = hidden)', 'mihrab-prayer-times' ); ?></label>
				<textarea id="ms-news" name="<?php echo esc_attr( $n ); ?>[news]" rows="3"><?php echo esc_textarea( $s['news'] ); ?></textarea>
			</p>
			<p class="mihrab-admin__field">
				<label for="ms-speed"><?php esc_html_e( 'Ticker speed (characters per minute ×10)', 'mihrab-prayer-times' ); ?></label>
				<input id="ms-speed" name="<?php echo esc_attr( $n ); ?>[news_speed]" type="number" min="10" max="300" value="<?php echo esc_attr( $s['news_speed'] ); ?>">
			</p>
			<p class="mihrab-admin__field">
				<label for="ms-scale"><?php esc_html_e( 'Text size', 'mihrab-prayer-times' ); ?></label>
				<select id="ms-scale" name="<?php echo esc_attr( $n ); ?>[scale]">
					<option value="normal" <?php selected( $s['scale'], 'normal' ); ?>><?php esc_html_e( 'Normal', 'mihrab-prayer-times' ); ?></option>
					<option value="large" <?php selected( $s['scale'], 'large' ); ?>><?php esc_html_e( 'Large (big halls)', 'mihrab-prayer-times' ); ?></option>
				</select>
			</p>
			<p class="mihrab-admin__field mihrab-admin__field--full">
				<label for="ms-bg"><?php esc_html_e( 'Background image (empty = Mihrab green)', 'mihrab-prayer-times' ); ?></label>
				<span class="mihrab-admin__code-row">
					<input id="ms-bg" name="<?php echo esc_attr( $n ); ?>[background]" type="url" value="<?php echo esc_attr( $s['background'] ); ?>" dir="ltr">
					<button type="button" class="button" id="ms-bg-pick"><?php esc_html_e( 'Choose image', 'mihrab-prayer-times' ); ?></button>
				</span>
			</p>
			<p class="mihrab-admin__field">
				<label for="ms-ov"><?php esc_html_e( 'Background darkening (0 – 0.95)', 'mihrab-prayer-times' ); ?></label>
				<input id="ms-ov" name="<?php echo esc_attr( $n ); ?>[overlay]" type="number" min="0" max="0.95" step="0.05" value="<?php echo esc_attr( $s['overlay'] ); ?>">
			</p>
			<p class="mihrab-admin__field mihrab-admin__field--full">
				<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[standalone]" value="1" <?php checked( 'on', $s['standalone'] ); ?>> <?php esc_html_e( 'Enable the standalone full-screen page', 'mihrab-prayer-times' ); ?></label>
			</p>
		</div>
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
