<?php
$business_fit_header = get_field('business_fit_header');
$business_fit_items = get_field('business_fit_items');
$business_fit_bottom_text = get_field('business_fit_bottom_text');
?>

<section class="business_fit section">
	<div class="business_fit__in section_in">
		<?php if (!empty($business_fit_header)): ?>
			<div class="business_fit__header" data-fade-title-tag-wrap="">
				<?php echo wp_kses_post($business_fit_header); ?>
			</div>
		<?php endif; ?>
		<div class="business_fit__content hww-content">
			<ul class="business_fit__list">
				<?php if (!empty($business_fit_items)): ?>
					<?php foreach ($business_fit_items as $item): ?>
						<li class="business_fit__item_w">
							<div class="business_fit__item js-hww-item">
								<div class="business_fit__item_dash js-hww-dash"></div>
								<?php if (!empty($item['image'])): ?>
									<img class="business_fit__item_image hww-icon" src="<?php echo esc_attr($item['image']['url']); ?>"
										alt="<?php echo esc_attr($item['image']['alt']); ?>">
								<?php endif; ?>
								<div class="business_fit__item_text_w hww-item-descr-item">
									<p class="business_fit__item_number"></p>
									<?php if (!empty($item['text'])): ?>
										<p class="business_fit__item_text hww-item-title"><?php echo esc_html($item['text']); ?></p>
									<?php endif; ?>
								</div>
							</div>
						</li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
			<?php if (!empty($business_fit_bottom_text)): ?>
				<div class="business_fit__text js-hww-descr">
					<?php echo wp_kses_post($business_fit_bottom_text); ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>