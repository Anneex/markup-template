<?php
$products_section_title        = get_field('products_section_title');
$products_section_label        = get_field('products_section_label');
$products_section_button_label = get_field('products_section_button_label');
$products_section_button_link  = get_field('products_section_button_link');
$products_section_items        = get_field('products_section_items');
?>



<section class="section drinks">
  <div class="section_in drinks_in">
    <div class="drinks__header">
      <?php if (!empty($products_section_label)): ?>
        <div class="label">
          <p><?php echo esc_html($products_section_label); ?></p>
        </div>
      <?php endif; ?>

      <?php if (!empty($products_section_title)): ?>
        <h2 class="drinks__title"><?php echo esc_html($products_section_title); ?></h2>
      <?php endif; ?>

      <div class="swiper__navigation">
        <button class="swiper__button_prev">
          <span class="icon icon--size_mod" data-sprite-icon="left_arrow">
            <svg width="43" height="49" viewBox="0 0 43 49" fill="none" xmlns="http://www.w3.org/2000/svg">
              <use xlink:href="images/sprite/sprite.svg#left_arrow"></use>
            </svg>
          </span>
        </button>
        <button class="swiper__button_next">
          <span class="icon icon--size_mod" data-sprite-icon="right_arrow">
            <svg width="43" height="49" viewBox="0 0 43 49" fill="none" xmlns="http://www.w3.org/2000/svg">
              <use xlink:href="images/sprite/sprite.svg#right_arrow"></use>
            </svg>
          </span>
        </button>
      </div>
    </div>

    <?php if (!empty($products_section_items)): ?>
      <div class="swiper drinks__slider">
        <div class="swiper-wrapper drinks__slider_wrapper">
          <?php foreach ($products_section_items as $item): ?>
            <?php
            $post_id = $item -> ID;
            $post_title = $item -> post_title;
            $post_link = get_permalink($post_id);
            $title = get_field('product_title', $post_id) ?? '';
            $percentage = get_field('product_percentage', $post_id) ?? '';
            $description = get_field('product_sub_title', $post_id) ?? '';
            $image = get_field('product_image', $post_id) ?? null;
            $manufacturer = get_field('product_manufacturer', $post_id) ?? '';
            ?>
            <div class="swiper-slide">
              <div class="drink__card">
                <div class="drink__card_header">
                  <?php if (!empty($title)): ?>
                    <div class="drink__card_title">
                      <h3><?php echo esc_html($title); ?></h3>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($percentage)): ?>
                    <div class="drink__card_percentage">
                      <p class="drink__percentage"><?php echo esc_html($percentage); ?></p>
                    </div>
                  <?php endif; ?>
                </div>
                <?php if (!empty($description)): ?>
                  <div class="drink__card_description">
                    <p><?php echo esc_html($description); ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($image)): ?>
                  <div class="drink__card_wrap_image">
                    <?php Utils::the_picture($image, ['class' => 'drink__card_wrap_image', 'img_class' => 'drink__card_image', 'lazy' => 'lazy']); ?>
                  </div>
                <?php endif; ?>
                <?php if (!empty($manufacturer)): ?>
                  <div class="drink__card_footer">
                    <p><?php echo esc_html($manufacturer); ?></p>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($products_button_link)): ?>
      <div class="drinks__wrap_button">
        <a class="btn_base btn--purple"
           href="<?php echo esc_url($products_button_link['url']); ?>"
           <?php echo !empty($products_button_link['target']) ? 'target="' . esc_attr($products_button_link['target']) . '"' : ''; ?>>
          <?php echo esc_html($products_button_label ?: $products_button_link['title']); ?>
        </a>
      </div>
    <?php endif; ?>
  </div>
</section>
