<?php
$why_works_text = get_field('why_works_text');
$why_works_items = get_field('why_works_items');
?>

<section class="why_works section">
  <div class="why_works__in section_in">
    <div class="why_works__header" data-fade-title-tag-wrap="">
      <?php if (!empty($why_works_text)): ?>
        <?php echo wp_kses_post($why_works_text); ?>
      <?php endif; ?>
    </div>
    <?php if (!empty($why_works_items)): ?>
      <div class="why_works__content">
        <?php foreach ($why_works_items as $item): ?>
          <div class="why_works__col">
            <?php if (!empty($item['image'])): ?>
              <div class="why_works__image_w">
                <?php Utils::the_picture($item['image'], ['class' => 'why_works__image_container', 'img_class' => 'why_works__image', 'lazy' => 'lazy']); ?>
              </div>
            <?php endif; ?>
            <div class="why_works__col_description_w">
              <div class="why_works__col_description">
                <?php if (!empty($item['title'])): ?>
                  <h6 class="why_works__col_title"><?php echo esc_html($item['title']); ?></h6>
                <?php endif; ?>
                <?php if (!empty($item['text'])): ?>
                  <div class="why_works__text">
                    <div class="why_works__text_icon">
                      <span class="icon icon--size_mod" data-sprite-icon="arrow-curved">
                        <?php echo Utils::the_icon('arrow-curved'); ?>
                      </span>
                    </div>
                    <?php echo wp_kses_post($item['text']); ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>