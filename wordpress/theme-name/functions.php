<?php

/**
 * Preventing caching scripts and styles.
 */
define('ASSETS_VERSION', time());

require_once(TEMPLATEPATH . '/inc/wp-custom-menu-walker.php');
require_once(TEMPLATEPATH . '/inc/utils.php');
require_once(TEMPLATEPATH . '/inc/blocks.php');
require_once(TEMPLATEPATH . '/inc/cpt.php');


// #  Disable comments everywhere + hide Comments menu
add_action('init', function () {
  $post_types = get_post_types();

  foreach ($post_types as $post_type) {
    if (post_type_supports($post_type, 'comments')) {
      remove_post_type_support($post_type, 'comments');
      remove_post_type_support($post_type, 'trackbacks');
    }
  }
}, 100);

add_action('admin_init', function () {
  global $pagenow;
  if ($pagenow === 'edit-comments.php') {
    wp_safe_redirect(admin_url());
    exit;
  }
  remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
  add_filter('comments_open', '__return_false', 20, 2);
  add_filter('pings_open', '__return_false', 20, 2);
  add_filter('comments_array', '__return_empty_array', 10, 2);
});

add_action('admin_menu', function () {
  remove_menu_page('edit-comments.php');
}, 999);

add_action('wp_before_admin_bar_render', function () {
  global $wp_admin_bar;
  $wp_admin_bar->remove_menu('comments');
});

// # hide articles menu
// add_action('admin_menu', function () {
// remove_menu_page('edit.php');
// });

// # change wpmudev menu position
add_action('admin_menu', function () {
  remove_menu_page('wpmudev');

	add_menu_page(
    'WPMU DEV',
    'WPMU DEV',
    'manage_options',
    'wpmudev',
    function () {
      wp_safe_redirect(admin_url('admin.php?page=wpmudev'));
      exit;
    },
    'dashicons-admin-generic',
    75
  );
}, 999);

/**
 * Register custom ACF Blocks.
 */
add_action('init', function () {
	Blocks::register_blocks();
});


global $allowed_html;
$allowed_html = array(
	'a' => array(
		'href' => true,
		'title' => true,
	),
	'h1' => array(),
	'h2' => array(),
	'h3' => array(),
	'h4' => array(),
	'h5' => array(),
	'h6' => array(),
	'p' => array(),
	'i' => array(),
	'b' => array(),
	'br' => array(),
	'ul' => array(),
	'ol' => array(),
	'li' => array(),
	'em' => array(),
	'hr' => array(),
	'del' => array(),
	'ins' => array(
		'datetime' => true
	),
	'img' => array(
		'src' => true,
		'alt' => true
	),
	'strong' => array(),
	'blockquote' => array(),
);

/**
 * Add styles
 */
function register_styles()
{
	$global_styles = get_template_directory_uri() . '/assets/css/app.css';
	$styles = get_template_directory_uri() . '/style.css';

	wp_register_style('theme_styles', $global_styles, false, ASSETS_VERSION);
	wp_register_style('custom_styles', $styles, false, ASSETS_VERSION);

	wp_enqueue_style('theme_styles');
	wp_enqueue_style('custom_styles');
}


/**
 * Add scripts
 */
function register_scripts()
{
	$main_js = get_template_directory_uri() . '/assets/js/app.js';
	$custom_js = get_template_directory_uri() . '/custom.js';

	wp_register_script('main', $main_js, array('jquery'), ASSETS_VERSION, true);
	wp_register_script('main-no-module', $main_js, array('jquery'), ASSETS_VERSION, true);
	wp_register_script('custom', $custom_js, array('jquery'), ASSETS_VERSION, true);

	wp_enqueue_script('main');
	wp_enqueue_script('main-no-module');
	wp_enqueue_script('custom');
	wp_localize_script('custom', 'phpvars', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'current_page' => max(1, get_query_var('paged'))
	));

}

add_filter('script_loader_tag', 'add_type_attribute', 10, 3);

function dequeue_jquery_migrate($scripts)
{
	if (!is_admin() && !empty($scripts->registered['jquery'])) {
		$scripts->registered['jquery']->deps = array_diff(
			$scripts->registered['jquery']->deps,
			['jquery-migrate']
		);
	}
}

add_action('wp_default_scripts', 'dequeue_jquery_migrate');

function add_type_attribute($tag, $handle, $src)
{
	if ('main' !== $handle) {
		return $tag;
	}
	$tag = '<script type="module" src="' . esc_url($src) . '"></script>';
	return $tag;
}

function add_defer_attribute($tag, $handle)
{
	$scripts_to_defer = array('main-no-module');
	if (in_array($handle, $scripts_to_defer)) {
		$tag = str_replace(' src', ' defer="defer" nomodule src', $tag);
	}
	return $tag;
}

add_filter('script_loader_tag', 'add_defer_attribute', 10, 2);

/**
 * Theme setup
 */
function theme_setup()
{
	add_theme_support('menus');
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('html5', array(
		'search-form'
	));
	add_post_type_support('page', 'excerpt');

	add_action('wp_enqueue_scripts', 'register_styles', 20);
	add_action('wp_enqueue_scripts', 'register_scripts');

	if (!is_admin()) {
		wp_dequeue_style('theme_styles');
		wp_deregister_style('theme_styles');
	}


	register_nav_menus(array(
		'header_menu' => 'Header Menu',
		'footer_menu' => 'Footer Menu',
	));

//	add_image_size( 'category-thumb', 368, 324 );
//	add_image_size( 'single-image', 862, 432 );

}

add_action('after_setup_theme', 'theme_setup');


/**
 * Remove <p> Tag From Contact Form 7
 */
add_filter('wpcf7_autop_or_not', '__return_false');

/**
 * Set page attributes.
 */
function the_page_attrs()
{
	$attr = ' data-template-name="index"';
	echo $attr;
}

add_filter('body_class', 'custom_class');
function custom_class($classes)
{
	if (get_field('enable_top_bar', 'option')) {
		$classes[] = 'body--top_bar_state';
	}
	return $classes;
}

/** Remove Dashicons from Admin Bar for non logged in users **/
add_action('wp_print_styles', 'jltwp_adminify_remove_dashicons', 100);

/** Remove Dashicons from Admin Bar for non logged in users **/
function jltwp_adminify_remove_dashicons()
{
	if (!is_admin_bar_showing() && !is_customize_preview()) {
		wp_dequeue_style('dashicons');
		wp_deregister_style('dashicons');
	}
}

// AJAX Handler
function ajax_load_more_posts() {
	$paged = $_POST['page'];
	$per_page = $_POST['per_page'];
	$post_type = $_POST['post_type'];
	$args = array(
		'post_type' => $post_type,
		'post_status' => 'publish',
		'posts_per_page' => $per_page,
		'paged' => $paged,
	);

	$query = new WP_Query($args);


	if ($query->have_posts()) :
		while ($query->have_posts()) : $query->the_post();
			get_template_part('template_parts/components/blog_post');
		endwhile;
	endif;

	if($paged != $query->max_num_pages) {
		$last_page = false;
	} else {
		$last_page = true;
	}

	wp_die();
}

add_action('wp_ajax_load_more_posts', 'ajax_load_more_posts');
add_action('wp_ajax_nopriv_load_more_posts', 'ajax_load_more_posts');



/**
 * Strings translates
 */
if( ! function_exists( 'pll__' ) ) {
	function pll__( $string ) {
		return $string;
	}
}

if( ! function_exists( 'pll_e' ) ) {
	function pll_e( $string ) {
		echo $string;
	}
}

if ( function_exists( 'pll_register_string' ) ) {
	pll_register_string( 'contact', 'Contact', 'Header' );

}


