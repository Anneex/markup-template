<?php
$about_title = get_field('about_title');
$about_section_name = get_field('about_section_name');
$about_left_image = get_field('about_left_image');
$about_right_image = get_field('about_right_image');
$about_description = get_field('about_description');
?>

<section class="about section" data-id="about">
  <div class="about__in section_in">
    <div class="about__header">
      <div class="paragraph">
        <div class="paragraph__icon">
          <span class="icon icon--size_mod" data-sprite-icon="paragraph">
            <?php echo Utils::the_icon('paragraph'); ?>
          </span>
        </div>
        <p class="paragraph__number"></p>
        <div class="paragraph__line_w">
          <div class="paragraph__line"></div>
        </div>
        <?php if (!empty($about_section_name)): ?>
          <h6 class="paragraph__title"><?php echo esc_html($about_section_name); ?></h6>
        <?php endif; ?>
      </div>
      <?php if (!empty($about_title)): ?>
        <h2 class="about__title js-text-filling" data-text-fill-color="#38515E">
          <?php echo wp_kses_post($about_title); ?>
        </h2>
      <?php endif; ?>
    </div>
    <div class="about__content">
      <?php if (!empty($about_left_image)): ?>
        <div class="about__col">
          <div class="about__image_w">
            <?php Utils::the_picture($about_left_image, ['class' => 'about__image_container', 'img_class' => 'about__image', 'lazy' => 'lazy']); ?>
          </div>
        </div>
      <?php endif; ?>
      <div class="about__col">
        <?php if (!empty($about_right_image)): ?>
          <div class="about__image_w">
            <?php Utils::the_picture($about_right_image, ['class' => 'about__image_desc_container', 'img_class' => 'about__image_desc', 'lazy' => 'lazy']); ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($about_description)): ?>
          <div class="about__description" data-fade-title-tag-wrap="">
            <?php echo wp_kses_post($about_description); ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>