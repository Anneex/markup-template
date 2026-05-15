<?php

class Utils {
	public static function init() {
		add_action( 'after_setup_theme', array( __CLASS__, 'setup' ), 30 );
	}

	public static function setup() {
		self::disable_emoji();
	}

	/**
	 * Disable emoji
	 *
	 * @since 2022-01-24
	 */
	public static function disable_emoji() {
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );

		// filter to remove TinyMCE emojis
		if ( !has_filter( 'use_block_editor_for_post' ) && !has_filter( 'use_block_editor_for_page' ) ) {
			add_filter( 'tiny_mce_plugins', array( __CLASS__, 'disable_emojicons_tinymce' ) );
		}
	}

	/**
	 * Disable emoji for TinyMCE editor
	 *
	 * @param $plugins
	 *
	 * @return array
	 * @since 2022-01-24
	 */
	static function disable_emojicons_tinymce( $plugins ) {
		if ( is_array( $plugins ) ) {
			return array_diff( $plugins, array( 'wpemoji' ) );
		} else {
			return array();
		}
	}

	/**
	 * Disable Gutenberg editor for posts and pages
	 * usage: Utils::disable_gutenberg();
	 *
	 * @since 2022-01-24
	 */
	public static function disable_gutenberg() {
		add_filter('use_block_editor_for_post', '__return_false', 10);
		add_filter('use_block_editor_for_page', '__return_false', 10);
	}

	/**
	 * Get svg icon from sprite
	 * usage: Utils::icon( 'check' ); or Utils::icon( 'check', 'test_mod' );
	 *
	 * @param $icon_name
	 * @param null $icon_mod
	 *
	 * @return false
	 * @since 2022-01-24
	 */
	static function the_icon( $icon_name, $icon_mod = 'icon--size_mod' ) {
		if ( $icon_name ) {
			$out     = '';
			$classes = ( ! $icon_mod ) ? 'icon icon-' . $icon_name : 'icon icon-' . $icon_name . ' ' . $icon_mod;
			$out    .= '<svg class="' . $classes . '"><use xlink:href="' . get_template_directory_uri() . '/assets/images/sprite/sprite.svg#' . $icon_name . '"></use></svg>';

			echo $out;
		} else {
			return false;
		}
	}

	/**
	 * Estimate reading time
	 *
	 * @param $post
	 *
	 * @return false|float
	 * @since 2022-01-24
	 */
	public static function get_reading_time( $post ) {
		$content     = get_the_content( $post );
		$text        = wp_strip_all_tags( $content, true );
		$word_count  = count( preg_split( '~[^\p{L}\p{N}\']+~u', $text ) );
		$readingtime = ceil( $word_count * 300 / 1000 / 60 );

		return $readingtime;
	}


	/**
	 * Get specific menu items
	 *
	 * @return array
	 * @since 2022-01-24
	 */
	public static function get_menu( $menu_name ) {
		$menus_locs = get_nav_menu_locations();
		$array_menus = wp_get_nav_menu_items( $menus_locs[$menu_name] );
		$menu = array();

		global $wp;
		// Get the current page URL
		$current_url = home_url(add_query_arg(array(), $wp->request)) . '/';

		if ( $menus_locs && $array_menus ) {
			foreach ( $array_menus as $key => $array_menu ) {
				if ( empty( $array_menu->menu_item_parent ) ) {
					$current_id = $array_menu->ID;
					// image for submenu (optional)
					$menu[$current_id] = array(
						'id'         => $current_id,
						'obj_id'     => get_post_meta( $array_menu->ID, '_menu_item_object_id', true ),
						'menu_order' => $array_menu->menu_order,
						'item_title' => $array_menu->title,
						'item_url'   => $array_menu->url,
						'icon_name'  => get_field('menu_icon', $current_id),
						'divider'    => get_field('menu_divider', $current_id),
						'sub_menu'   => array(),
						'classes'    => (untrailingslashit($array_menu->url) == untrailingslashit($current_url)) ? 'header_nav__item--active_state' : ''
					);
				}

				if ( isset( $current_id ) && $current_id == $array_menu->menu_item_parent ) {
					$submenu_id = $array_menu->ID;
					$picture = get_field( 'menu_icon', $submenu_id );
					$description = get_field( 'menu_subtitle', $submenu_id );
					$menu[$current_id]['sub_menu'][$array_menu->ID] = array(
						'id'         => $submenu_id,
						'obj_id'     => get_post_meta( $array_menu->ID, '_menu_item_object_id', true ),
						'menu_order' => $array_menu->menu_order,
						'item_title' => $array_menu->title,
						'item_url'   => $array_menu->url,
						'icon'    => $picture,
						'description' => $description,
						'sub_menu'   => array()
					);
				}

				if ( isset( $submenu_id ) && $submenu_id == $array_menu->menu_item_parent ) {
					$menu[ $current_id ]['sub_menu'][ $submenu_id ]['sub_menu'][ $array_menu->ID ] = array(
						'id'         => $array_menu->ID,
						'menu_order' => $array_menu->menu_order,
						'item_title' => $array_menu->title,
						'item_url'   => $array_menu->url,
					);
				}
			}
		}


		return $menu;
	}


	/**
	 * Display <picture> element with <source> and <img> tag.
	 *
	 * @param $source Required. Array of images.
	 * @param null $attr Optional. Array of attributes. Default empty.
	 *
	 * @return string|false
	 * @since 2022-02-03
	 */
	public static function the_picture( $source, $attr = null ) {
		// Support both prefixed (_desktop) and non-prefixed (desktop) keys
		$desktop_key = isset($source['_desktop']) ? '_desktop' : 'desktop';
		$mobile_key = isset($source['_mobile']) ? '_mobile' : 'mobile';
		$toggle_key = isset($source['_toggle']) ? '_toggle' : 'toggle';
		$screens_key = isset($source['_screens']) ? '_screens' : 'screens';

		$desktop_image = $source[$desktop_key]['image'] ?? $source[$desktop_key] ?? null;

		if ( empty( $desktop_image ) ) {
			return false;
		}

		$class = ! empty( $attr['class'] ) ? $attr['class'] : 'picture';
		$img_class = ! empty( $attr['img_class'] ) ? 'class="' . esc_attr( $attr['img_class'] ) . '"' : '';
		$img_attributes = ! empty( $attr['img_attributes'] ) ? $attr['img_attributes'] : '';
		$lazy = ! empty( $attr['lazy'] ) ? 'loading="' . esc_attr( $attr['lazy'] ) . '"' : '';

		$mobile_image = $source[$mobile_key]['image'] ?? $source[$mobile_key] ?? null;
		$has_mobile = ! empty( $source[$toggle_key] ) && ! empty( $mobile_image );
		$min_width = ! empty( $source[$screens_key]['min_width'] ) ? $source[$screens_key]['min_width'] : 768;
		$max_width = ! empty( $source[$screens_key]['max_width'] ) ? $source[$screens_key]['max_width'] : 767;
		$has_mobile = !empty($source[$toggle_key]);
		$add_mobile_hidden = ($has_mobile && empty($mobile_image)) ? ' mobile_hidden' : '';
		$out = '<picture class="' . esc_attr($class . $add_mobile_hidden) . '">';


		if ( $has_mobile && !empty($mobile_image) ) {
			$out .= '<source media="(min-width:' . intval( $min_width ) . 'px)" srcset="' . esc_url( $desktop_image['url'] ) . '" type="' . esc_attr( $desktop_image['mime_type'] ) . '">';
			$out .= '<source media="(max-width:' . intval( $max_width ) . 'px)" srcset="' . esc_url( $mobile_image['url'] ) . '" type="' . esc_attr( $mobile_image['mime_type'] ) . '">';
		}

		$img_url = $desktop_image['url'];
		$alt_text = ! empty( $desktop_image['alt'] ) ? $desktop_image['alt'] : '';

		$out .= '<img ' . $img_class . ' src="' . esc_url( $img_url ) . '" alt="' . esc_attr( $alt_text ) . '" ' . $img_attributes . ' ' . $lazy . ' />';
		$out .= '</picture>';

		echo $out;
	}



}

// Initialization
Utils::init();
