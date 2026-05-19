<?php
$hero_title = get_field('hero_title');
$hero_subtitle = get_field('hero_subtitle');
$hero_rotating_words = get_field('hero_rotating_words');
$hero_link = get_field('hero_link');
$hero_image = get_field('hero_image');
?>

<section class="hero hero--dark_mod section" data-hero="">
  <div class="hero__in">
    <?php if (!empty($hero_title)): ?>
      <div class="hero__title" data-hero-title="">
        <?php echo wp_kses_post($hero_title); ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($hero_subtitle)): ?>
      <div class="hero__subtitle" data-hero-subtitle="">
        <?php echo wp_kses_post($hero_subtitle); ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($hero_rotating_words)): ?>
      <div class="hero__paragraph_name_w" data-hero-change-words-wrap="">
        <div class="hero__paragraph_icon">
          <span class="icon icon--size_mod" data-sprite-icon="paragraph">
            <?php echo Utils::the_icon('paragraph'); ?>
          </span>
        </div>
        <ul class="hero__paragraph_names js-text-rotate-anim" data-hero-change-words="">
          <?php foreach ($hero_rotating_words as $word): ?>
            <?php if (!empty($word['word'])): ?>
              <li class="hero__paragraph_name js-text-rotate-anim-el">
                <h6><?php echo esc_html($word['word']); ?></h6>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if (!empty($hero_link)): ?>
      <div class="hero__btn_w">
        <a class="hero__btn btn_base" href="<?php echo esc_url($hero_link['url']); ?>" <?php echo !empty($hero_link['target']) ? 'target="' . esc_attr($hero_link['target']) . '"' : ''; ?>
          aria-label="<?php echo esc_attr($hero_link['title']); ?>">
          <?php echo esc_html($hero_link['title']); ?>
          <div class="btn_icon">
            <span class="icon icon--size_mod" data-sprite-icon="arrow-diag">
              <?php echo Utils::the_icon('arrow-diag'); ?>
            </span>
          </div>
        </a>
      </div>
    <?php endif; ?>

    <?php if (!empty($hero_image)): ?>
      <div class="hero__image_w" data-hero-image="">
        <?php Utils::the_picture($hero_image, ['class' => 'hero__image_container', 'img_class' => 'hero__image']); ?>
      </div>
    <?php endif; ?>
  </div>
</section>