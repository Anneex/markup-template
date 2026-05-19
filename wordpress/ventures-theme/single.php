<?php
get_header();

$current_post_id = get_the_ID();

?>
	<section class="section article">
		<div class="section__decor"><span></span></div>
		<div class="section_in">
			<div class="article__content">
				<?php the_content() ?>
			</div>
		</div>
	</section>
<?php
get_footer();

