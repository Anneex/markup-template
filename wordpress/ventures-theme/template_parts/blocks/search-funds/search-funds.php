<?php
$search_funds_section_name = get_field('search_funds_section_name');
$search_funds_title = get_field('search_funds_title');
$search_funds_description = get_field('search_funds_description');
$search_funds_large_image = get_field('search_funds_large_image');
$search_funds_small_image = get_field('search_funds_small_image');
$search_funds_link = get_field('search_funds_link');
?>

<section class="search_funds section js-dash-animation-wrap" data-id="search-funds">
  <div class="search_funds__in section_in">
    <div class="search_funds__header">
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
        <?php if (!empty($search_funds_section_name)): ?>
          <h6 class="paragraph__title"><?php echo esc_html($search_funds_section_name); ?></h6>
        <?php endif; ?>
      </div>
      <?php if (!empty($search_funds_title)): ?>
        <h2 class="search_funds__title"><?php echo wp_kses_post($search_funds_title); ?></h2>
      <?php endif; ?>
    </div>
    <div class="search_funds__content">
      <div class="search_funds__col">
        <?php if (!empty($search_funds_large_image)): ?>
          <div class="search_funds__image_w search_funds__image_w--large_mod">
            <?php Utils::the_picture($search_funds_large_image, ['class' => 'search_funds__image_container', 'img_class' => 'search_funds__image', 'lazy' => 'lazy']); ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="search_funds__col">
        <div class="search_funds__description js-dash-animation">
          <?php if (!empty($search_funds_description)): ?>
            <?php echo wp_kses_post($search_funds_description); ?>
          <?php endif; ?>
        </div>
        <div class="search_funds__col_contact">
          <?php if (!empty($search_funds_link)): ?>
            <a class="search_funds__btn btn_base" href="<?php echo esc_url($search_funds_link['url']); ?>"
              aria-label="<?php echo esc_attr($search_funds_link['title']); ?>" <?php if ($search_funds_link['target']): ?>target="<?php echo esc_attr($search_funds_link['target']); ?>" <?php endif; ?>>
              <?php echo esc_html($search_funds_link['title']); ?>
              <div class="btn_icon">
                <span class="icon icon--size_mod" data-sprite-icon="arrow-diag">
                  <?php echo Utils::the_icon('arrow-diag'); ?>
                </span>
              </div>
            </a>
          <?php endif; ?>
          <?php if (!empty($search_funds_small_image)): ?>
            <div class="search_funds__image_w search_funds__image_w--small_mod">
              <?php Utils::the_picture($search_funds_small_image, ['class' => 'search_funds__image_container', 'img_class' => 'search_funds__image', 'lazy' => 'lazy']); ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>