<?php
/**
 * Enqueue Styles and Scripts conditionally per template
 *
 * @package SONIX
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sonix_enqueue_assets() {
	$ver = SONIX_THEME_VERSION;
	$uri = SONIX_THEME_URI;

	// Local Font bundles & Font Awesome 6
	wp_enqueue_style( 'sonix-fonts', $uri . '/assets/css/css2.css', array(), $ver );
	wp_enqueue_style( 'sonix-fontawesome', $uri . '/assets/css/all.min.css', array(), $ver );

	// Core Theme Styles
	wp_enqueue_style( 'sonix-base', $uri . '/assets/css/store-base.css', array( 'sonix-fonts', 'sonix-fontawesome' ), $ver );
	wp_enqueue_style( 'sonix-cards-3d', $uri . '/assets/css/store-cards-3d.css', array( 'sonix-base' ), $ver );
	wp_enqueue_style( 'sonix-style', get_stylesheet_uri(), array( 'sonix-cards-3d' ), $ver );

	// Conditional Page & WooCommerce Stylesheets
	$is_wc_page = function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );

	if ( is_front_page() ) {
		wp_enqueue_style( 'sonix-page-home', $uri . '/assets/css/pages/home.css', array( 'sonix-base' ), $ver );
	}

	if ( is_page_template( 'page-templates/template-categories.php' ) ) {
		wp_enqueue_style( 'sonix-page-categories', $uri . '/assets/css/pages/categories.css', array( 'sonix-base' ), $ver );
	}

	if ( is_page_template( 'page-templates/template-offers.php' ) ) {
		wp_enqueue_style( 'sonix-page-offers', $uri . '/assets/css/pages/offers.css', array( 'sonix-base' ), $ver );
		wp_enqueue_style( 'sonix-page-home', $uri . '/assets/css/pages/home.css', array( 'sonix-base' ), $ver );
	}

	if ( is_page_template( 'page-templates/template-about.php' ) ) {
		wp_enqueue_style( 'sonix-page-about', $uri . '/assets/css/pages/about.css', array( 'sonix-base' ), $ver );
	}

	if ( is_page_template( 'page-templates/template-contact.php' ) ) {
		wp_enqueue_style( 'sonix-page-contact', $uri . '/assets/css/pages/contact.css', array( 'sonix-base' ), $ver );
	}

	if ( is_page_template( 'page-templates/template-activation-guide.php' ) ) {
		wp_enqueue_style( 'sonix-page-activation', $uri . '/assets/css/pages/activation-guide.css', array( 'sonix-base' ), $ver );
	}

	if (
		is_page_template( 'page-templates/template-faq.php' ) ||
		is_page_template( 'page-templates/template-important-links.php' ) ||
		$is_wc_page ||
		is_search() ||
		is_archive() ||
		is_home() ||
		is_404() ||
		( is_singular() && ! is_front_page() )
	) {
		wp_enqueue_style( 'sonix-pages-shared', $uri . '/assets/css/store-pages.css', array( 'sonix-base' ), $ver );
		wp_enqueue_style( 'sonix-page-home', $uri . '/assets/css/pages/home.css', array( 'sonix-base' ), $ver );
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		wp_enqueue_style( 'sonix-page-product', $uri . '/assets/css/pages/product.css', array( 'sonix-base' ), $ver );
	}

	// WordPress & WooCommerce Bridge CSS (loaded last so WP/WC components inherit SONIX tokens cleanly)
	wp_enqueue_style( 'sonix-wp-bridge', $uri . '/assets/css/sonix-wp.css', array( 'sonix-base' ), $ver );

	// Scripts
	wp_enqueue_script( 'sonix-theme-init', $uri . '/assets/js/theme-init.js', array(), $ver, false );
	wp_enqueue_script( 'sonix-aos', $uri . '/assets/js/aos.js', array(), $ver, true );
	wp_enqueue_script( 'sonix-ui', $uri . '/assets/js/store-ui.js', array( 'sonix-aos' ), $ver, true );

	$sonix_wp_deps = array( 'jquery', 'sonix-ui' );
	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_script( 'wc-add-to-cart' );
		wp_enqueue_script( 'wc-cart-fragments' );
		$sonix_wp_deps[] = 'wc-add-to-cart';
	}
	wp_enqueue_script( 'sonix-wp', $uri . '/assets/js/sonix-wp.js', $sonix_wp_deps, $ver, true );

	if ( is_front_page() ) {
		wp_enqueue_script( 'sonix-home', $uri . '/assets/js/home.js', array( 'sonix-ui' ), $ver, true );
	}

	if ( is_page_template( 'page-templates/template-offers.php' ) ) {
		wp_enqueue_script( 'sonix-offers', $uri . '/assets/js/offers.js', array( 'sonix-ui' ), $ver, true );
	}

	// Localize WordPress & WooCommerce runtime config (no hardcoded paths in JS)
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );

	wp_localize_script(
		'sonix-wp',
		'sonixWpData',
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'wcAjaxUrl'    => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
			'homeUrl'      => home_url( '/' ),
			'shopUrl'      => $shop_url,
			'cartUrl'      => $cart_url,
			'themeUri'     => $uri,
			'defaultTheme' => get_theme_mod( 'sonix_default_theme', 'official-white' ),
			'nonce'        => wp_create_nonce( 'sonix_wp_nonce' ),
			'i18n'         => array(
				'addedToCart' => __( 'تمت الإضافة إلى السلة بنجاح', 'sonix' ),
				'adding'      => __( 'جاري الإضافة...', 'sonix' ),
				'added'       => __( 'تمت الإضافة!', 'sonix' ),
				'addError'    => __( 'تعذر إضافة المنتج للسلة، يرجى المحاولة مرة أخرى.', 'sonix' ),
				'showLess'    => __( 'عرض أقل', 'sonix' ),
				'showMore'    => __( 'عرض المزيد', 'sonix' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sonix_enqueue_assets' );
