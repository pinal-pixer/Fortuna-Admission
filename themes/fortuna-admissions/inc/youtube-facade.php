<?php
/**
 * YouTube facade (lite embed) for coach pages.
 *
 * Problem: every coach page has a core/embed YouTube block inside a Spectra
 * modal (#coach-video-modal-trigger). Even though the modal is hidden, the
 * YouTube iframe loads on page load (~2 MB, ~700 ms main-thread on mobile).
 *
 * Fix: on the server, swap the iframe for a lightweight thumbnail <button>.
 * assets/js/youtube-facade.js injects the real iframe only when
 *   a) the Spectra modal containing it opens (thumbnail on page clicked), or
 *   b) the facade button itself is clicked.
 * When the modal closes the iframe is removed again, which also stops playback.
 *
 * To enable on other templates: add_filter( 'fa_youtube_facade_enabled', '__return_true' );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Should the facade run on the current request?
 */
function fa_youtube_facade_enabled() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_embed() || is_feed() ) {
		return false;
	}
	return (bool) apply_filters( 'fa_youtube_facade_enabled', is_singular( 'coach' ) );
}

/**
 * Pull the 11-char video ID out of any common YouTube URL format.
 */
function fa_youtube_facade_get_id( $url ) {
	if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i', (string) $url, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * Start time in seconds from ?t= / ?start= (supports "90", "90s", "1m30s").
 */
function fa_youtube_facade_get_start( $url ) {
	$query = wp_parse_url( (string) $url, PHP_URL_QUERY );
	if ( ! $query ) {
		return 0;
	}
	parse_str( $query, $args );
	$t = isset( $args['start'] ) ? $args['start'] : ( isset( $args['t'] ) ? $args['t'] : '' );
	if ( '' === $t ) {
		return 0;
	}
	if ( ctype_digit( (string) $t ) ) {
		return (int) $t;
	}
	if ( preg_match( '/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $t, $m ) ) {
		return ( (int) ( $m[1] ?? 0 ) ) * 3600 + ( (int) ( $m[2] ?? 0 ) ) * 60 + (int) ( $m[3] ?? 0 );
	}
	return 0;
}

/**
 * Enqueue the tiny facade script + CSS on pages where it is enabled.
 */
function fa_youtube_facade_assets() {
	if ( ! fa_youtube_facade_enabled() ) {
		return;
	}

	$rel  = '/assets/js/youtube-facade.js';
	$path = get_stylesheet_directory() . $rel;

	wp_enqueue_script(
		'fa-youtube-facade',
		get_stylesheet_directory_uri() . $rel,
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : CHILD_THEME_FORTUNA_ADMISSIONS_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// Inline CSS (a few hundred bytes) — avoids an extra request.
	wp_register_style( 'fa-youtube-facade', false, array(), CHILD_THEME_FORTUNA_ADMISSIONS_VERSION );
	wp_enqueue_style( 'fa-youtube-facade' );
	wp_add_inline_style(
		'fa-youtube-facade',
		'.fa-yt-wrap{position:relative;width:100%;aspect-ratio:16/9;background:#000;overflow:hidden}' .
		'.fa-yt-wrap::before{display:none!important}' .
		'.fa-yt-wrap>.fa-yt-facade,.fa-yt-wrap>iframe{position:absolute;inset:0;width:100%;height:100%;border:0}' .
		'.fa-yt-facade{display:block;margin:0;padding:0;background:#000;cursor:pointer}' .
		'.fa-yt-facade img{display:block;width:100%;height:100%;object-fit:cover}' .
		'.fa-yt-facade__play{position:absolute;top:50%;left:50%;width:68px;height:48px;transform:translate(-50%,-50%);opacity:.9;transition:opacity .2s}' .
		'.fa-yt-facade:hover .fa-yt-facade__play,.fa-yt-facade:focus-visible .fa-yt-facade__play{opacity:1}' .
		'.fa-yt-facade:focus-visible{outline:3px solid #fff;outline-offset:-3px}'
	);
}
add_action( 'wp_enqueue_scripts', 'fa_youtube_facade_assets', 20 );

/**
 * Replace the YouTube iframe inside core/embed blocks with the facade.
 */
function fa_youtube_facade_render( $block_content, $block ) {
	if ( ! fa_youtube_facade_enabled() ) {
		return $block_content;
	}

	$attrs = isset( $block['attrs'] ) ? $block['attrs'] : array();
	if ( ( $attrs['providerNameSlug'] ?? '' ) !== 'youtube' || empty( $attrs['url'] ) ) {
		return $block_content;
	}

	$id = fa_youtube_facade_get_id( $attrs['url'] );
	if ( ! $id ) {
		return $block_content;
	}

	// Reuse the oEmbed title for accessibility, fall back to the coach name.
	$title = '';
	if ( preg_match( '/<iframe[^>]*\stitle="([^"]*)"/i', $block_content, $m ) ) {
		$title = html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' );
	}
	if ( '' === $title ) {
		$title = get_the_title() . ' video';
	}

	$start = fa_youtube_facade_get_start( $attrs['url'] );

	// hqdefault always exists (480x360). Inside the hidden modal, loading="lazy"
	// means it isn't even downloaded until the modal is opened.
	$facade = sprintf(
		'<button type="button" class="fa-yt-facade" data-yt-id="%1$s" data-yt-title="%2$s"%3$s aria-label="%4$s">' .
			'<img src="https://i.ytimg.com/vi/%1$s/hqdefault.jpg" alt="" width="480" height="360" loading="lazy" decoding="async">' .
			'<svg class="fa-yt-facade__play" viewBox="0 0 68 48" aria-hidden="true" focusable="false"><path d="M66.52 7.74c-.78-2.93-2.49-5.41-5.42-6.19C55.79.13 34 0 34 0S12.21.13 6.9 1.55C3.97 2.33 2.27 4.81 1.48 7.74.06 13.05 0 24 0 24s.06 10.95 1.48 16.26c.78 2.93 2.49 5.41 5.42 6.19C12.21 47.87 34 48 34 48s21.79-.13 27.1-1.55c2.93-.78 4.64-3.26 5.42-6.19C67.94 34.95 68 24 68 24s-.06-10.95-1.48-16.26z" fill="#f00"/><path d="M45 24 27 14v20" fill="#fff"/></svg>' .
		'</button>',
		esc_attr( $id ),
		esc_attr( $title ),
		$start ? ' data-yt-start="' . (int) $start . '"' : '',
		esc_attr( sprintf( /* translators: %s video title */ __( 'Play video: %s', 'fortuna-admissions' ), $title ) )
	);

	$replaced = preg_replace(
		'~<div class="wp-block-embed__wrapper">.*?</div>~s',
		'<div class="wp-block-embed__wrapper fa-yt-wrap">' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $facade ) . '</div>',
		$block_content,
		1,
		$count
	);

	return ( $count && $replaced ) ? $replaced : $block_content;
}
add_filter( 'render_block_core/embed', 'fa_youtube_facade_render', 10, 2 );

/**
 * Keep Hummingbird "Delay JS" from holding back the facade script — otherwise
 * the first click (the one that should start the video) would only wake up
 * the delayed scripts instead of playing.
 */
add_filter( 'wphb_delay_js_exclusions', function ( $exclusions ) {
	$exclusions   = is_array( $exclusions ) ? $exclusions : array();
	$exclusions[] = 'youtube-facade';
	return $exclusions;
} );
