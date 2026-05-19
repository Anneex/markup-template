<?php
$contact_header = get_field('contact_header');
$contact_form = get_field('contact_form');
$contact_logo = get_field('contact_logo');
?>

<section class="contact section">
  <div class="section_in contact__in section_in--dark_mod">
    <div class="contact__content">
      <div class="contact__content_col contact__content_col--left">
        <div class="contact__header">
          <?php if (!empty($contact_header)): ?>
            <?php echo wp_kses_post($contact_header); ?>
          <?php endif; ?>
        </div>
        <div class="contact__image_desktop">
          <?php if (!empty($contact_logo)): ?>
            <div class="contact__image_container">
              <img class="contact__image" src="<?php echo esc_url($contact_logo['url']); ?>"
                alt="<?php echo esc_attr($contact_logo['alt']); ?>" />
            </div>
          <?php endif; ?>
        </div>
      </div>
      <div class="contact__content_col contact__content_col--right">
        <?php if (!empty($contact_form)): ?>
          <?php echo do_shortcode($contact_form); ?>
        <?php endif; ?>
      </div>
      <div class="contact__image_mobile">
        <?php if (!empty($contact_logo)): ?>
          <div class="contact__image_container">
            <img class="contact__image" src="<?php echo esc_url($contact_logo['url']); ?>"
              alt="<?php echo esc_attr($contact_logo['alt']); ?>" />
          </div>
        <?php endif; ?>
      </div>
    </div>
    <img class="contact__figure_dt--top"
      src="<?php echo get_template_directory_uri(); ?>/assets/images/contact/figure-top.svg" alt="Figure top" />
    <img class="contact__figure_dt--middle"
      src="<?php echo get_template_directory_uri(); ?>/assets/images/contact/figure-middle.svg" alt="Figure middle" />
    <img class="contact__figure_dt--bottom"
      src="<?php echo get_template_directory_uri(); ?>/assets/images/contact/figure-bottom.svg" alt="Figure bottom" />
    <img class="contact__figure_mb--left"
      src="<?php echo get_template_directory_uri(); ?>/assets/images/contact/figure-left.svg" alt="Figure left" />
    <img class="contact__figure_mb--right"
      src="<?php echo get_template_directory_uri(); ?>/assets/images/contact/figure-right.svg" alt="Figure right" />
  </div>
</section>