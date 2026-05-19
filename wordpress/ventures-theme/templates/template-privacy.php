<?php
/*
 * Template Name: Legal Page
 * Template Post Type: page
 */

get_header();
?>

<section class="section legal">
	<div class="section_in legal__in">
		<div class="legal__heading">
			<h1 class="legal__title"><?php echo esc_html(get_the_title()); ?></h1>
			<div class="legal__date">
				<p>Last modified: <?php echo get_the_modified_date('F j, Y'); ?></p>
			</div>
		</div>
		<div class="legal__content article_content">
			<?php
			while (have_posts()):
				the_post();
				the_content();
			endwhile;
			?>
		</div>
	</div>
</section>

<?php
get_footer();
