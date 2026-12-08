<?php

/**
 * Front-end scripts that only load where they're needed.
 *
 * Registered (not enqueued) here, before the blocks below, so block.json
 * "viewScript" can reference them by handle. WordPress enqueues a block's
 * viewScript only on pages that render that block. Footer + no deps, same
 * loading behaviour as the main theme bundle.
 */
add_action( 'init', 'fa_register_view_scripts', 5 );
function fa_register_view_scripts() {
    $scripts = array(
        'fa-accordion-view'      => '/blocks/accordion/view.js',
        'fa-coach-carousel-view' => '/blocks/coach-carousel/view.js',
        'fa-post-grid'           => '/assets/js/post-grid.js', // enqueued by [post-grid] shortcode
    );

    foreach ( $scripts as $handle => $path ) {
        $file = get_stylesheet_directory() . $path;

        wp_register_script(
            $handle,
            get_stylesheet_directory_uri() . $path,
            array(),
            file_exists( $file ) ? (string) filemtime( $file ) : CHILD_THEME_FORTUNA_ADMISSIONS_VERSION,
            true
        );
    }
}

add_action( 'init', 'register_acf_blocks' );
function register_acf_blocks() {
    register_block_type( __DIR__ . '/accordion' );
    register_block_type( __DIR__ . '/coach-carousel' );
    register_block_type( __DIR__ . '/coach-grid' );
    register_block_type( __DIR__ . '/mobile-menu' );
    register_block_type( __DIR__ . '/nav-menu' );
}