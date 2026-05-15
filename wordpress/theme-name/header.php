<!DOCTYPE html>
<html <?php language_attributes();  ?>
	class="<?php echo is_admin_bar_showing() ? 'html--admin_mod' : '' ?>"
>

<head>
	<meta charset="<?php bloginfo('charset'); ?>" />
	<meta name="description" content="<?php bloginfo('description') ?>" />
	<meta name="viewport" content="width=device-width" initial-scale="1" maximum-scale="5" />
	<meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">

	<?php wp_head(); ?>
</head>

<body id="body" <?php body_class(); ?> >
<div class="preloader"></div>
	<?php get_template_part( 'template_parts/components/global-header' ); ?>
	<div class="wrapper">
		<div class="base">