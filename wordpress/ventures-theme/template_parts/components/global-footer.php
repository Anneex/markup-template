<?php
$footer_legal_links = get_field('footer_legal_links', 'option');
$footer_nav_links = get_field('footer_nav_links', 'option');
$footer_contact_links = get_field('footer_contact_links', 'option');
$footer_socials = get_field('footer_socials', 'option');
$footer_copyright = get_field('footer_copyright', 'option');
?>


<footer class="footer">
	<div class="section_in footer__in">
		<nav class="footer__top" aria-label="Footer navigation">
			<ul class="footer__col footer__col--size_lg">
				<?php if (!empty($footer_legal_links)): ?>
					<?php foreach ($footer_legal_links as $link_item): ?>
						<?php if (!empty($link_item['link']) && !empty($link_item['link']['url'])): ?>
							<li class="footer__item">
								<a class="footer__link" href="<?php echo esc_attr($link_item['link']['url']); ?>" <?php echo !empty($link_item['link']['target']) ? 'target="' . esc_attr($link_item['link']['target']) . '"' : ''; ?>>
									<?php echo wp_kses_post($link_item['link']['title']); ?>
								</a>
							</li>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
			<ul class="footer__col footer__col--size_md">
				<?php if (!empty($footer_nav_links)): ?>
					<?php foreach ($footer_nav_links as $link_item): ?>
						<?php if (!empty($link_item['link']) && !empty($link_item['link']['url'])): ?>
							<li class="footer__item">
								<a class="footer__link" href="<?php echo esc_attr($link_item['link']['url']); ?>" <?php echo !empty($link_item['link']['target']) ? 'target="' . esc_attr($link_item['link']['target']) . '"' : ''; ?>>
									<?php echo wp_kses_post($link_item['link']['title']); ?>
								</a>
							</li>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
			<div class="footer__col footer__col--size_sm">
				<ul class="footer__col_list">
					<?php if (!empty($footer_contact_links)): ?>
						<?php foreach ($footer_contact_links as $link_item): ?>
							<?php if (!empty($link_item['link']) && !empty($link_item['link']['url'])): ?>
								<li class="footer__item">
									<a class="footer__link" href="<?php echo esc_attr($link_item['link']['url']); ?>" <?php echo !empty($link_item['link']['target']) ? 'target="' . esc_attr($link_item['link']['target']) . '"' : ''; ?>>
										<?php echo wp_kses_post($link_item['link']['title']); ?>
									</a>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
				<ul class="social_list footer__socials">
					<?php if (!empty($footer_socials)): ?>
						<?php foreach ($footer_socials as $social): ?>
							<?php if (!empty($social['link']) && !empty($social['link']['url']) && !empty($social['icon'])): ?>
								<li class="social_item">
									<a class="social_link" href="<?php echo esc_attr($social['link']['url']); ?>" <?php echo !empty($social['link']['target']) ? 'target="' . esc_attr($social['link']['target']) . '"' : ''; ?>>
										<span class="icon icon--size_mod" data-sprite-icon="<?php echo esc_attr($social['icon']); ?>">
											<?php echo Utils::the_icon($social['icon']); ?>
										</span>
									</a>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
			</div>
		</nav>
		<div class="footer__bottom">
			<?php if (!empty($footer_copyright)): ?>
				<p class="footer__copyright"><?php echo wp_kses_post($footer_copyright); ?></p>
			<?php endif; ?>
			<div class="footer__credits">
				<p class="footer__credits_text">Designed by</p>
				<a class="footer__credits_link" href="https://league.design/" target="_blank">
					<div class="footer__credits_logo">
						<span class="icon icon--size_mod" data-sprite-icon="logo-league">
							<?php echo Utils::the_icon('logo-league'); ?>
						</span>
					</div>
					<span class="footer__credits_link_text">league design agency</span>
				</a>
			</div>
		</div>
	</div>
</footer>