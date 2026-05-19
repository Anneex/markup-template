<?php
$values_header = get_field('values_header');
$values_items = get_field('values_items');
?>

<section class="values section" data-values-section="">
  <div class="values__in section_in">
    <?php if (!empty($values_header)): ?>
      <div class="values__header" data-fade-title-tag-wrap="">
        <?php echo wp_kses_post($values_header); ?>
      </div>
    <?php endif; ?>
    <div class="values__content_w swiper" data-values-slider="">
      <ul class="values__content swiper-wrapper">
        <?php if (!empty($values_items)): ?>
          <?php foreach ($values_items as $index => $item): ?>
            <?php
            $is_link = $item['item_type'] ?? false;
            $is_image = !$is_link;
            $item_classes = 'values__item swiper-slide';
            if ($index === 1)
              $item_classes .= ' values__item--active_mod';
            if ($is_link)
              $item_classes .= ' values__item--contact';
            ?>
            <li class="<?php echo $item_classes; ?>" data-values-item="">
              <div class="values__item_in">
                <div class="values__item_header">
                  <?php if (!$is_link): ?>
                    <p class="values__item_number"></p>
                  <?php endif; ?>
                  <?php if (!empty($item['title'])): ?>
                    <h6 class="values__item_title"><?php echo esc_html($item['title']); ?></h6>
                  <?php endif; ?>
                </div>
                <div class="values__item_text">
                  <?php if (!empty($item['description'])): ?>
                    <p><?php echo esc_html($item['description']); ?></p>
                  <?php endif; ?>
                </div>
                <?php if ($is_image && !empty($item['image'])): ?>
                  <div class="values__image_w">
                    <img class="values__image" src="<?php echo esc_attr($item['image']['url']); ?>"
                      alt="<?php echo esc_attr($item['image']['alt']); ?>" />
                  </div>
                <?php endif; ?>
                <?php if ($is_link && !empty($item['link'])): ?>
                  <div class="values__button">
                    <a class="values__btn btn_base" href="<?php echo esc_url($item['link']['url']); ?>"
                      aria-label="<?php echo esc_attr($item['link']['title']); ?>" <?php echo $item['link']['target'] ? 'target="' . esc_attr($item['link']['target']) . '"' : ''; ?>>
                      <?php echo esc_html($item['link']['title']); ?>
                      <div class="btn_icon">
                        <span class="icon icon--size_mod" data-sprite-icon="arrow-diag">
                          <?php echo Utils::the_icon('arrow-diag'); ?>
                        </span>
                      </div>
                    </a>
                  </div>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
      <div class="values__progress_bar" data-values-progress-wrap="">
        <div class="values__progress_current" data-values-progress=""></div>
      </div>
    </div>
  </div>
</section>