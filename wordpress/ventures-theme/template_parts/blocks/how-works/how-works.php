<?php
$how_works_header = get_field('how_works_header');
$how_works_items = get_field('how_works_items');
$how_works_image = get_field('how_works_image');
?>

<section class="how_works section">
  <div class="how_works__in section_in">
    <div class="how_works__content_w">
      <div class="how_works__header" data-fade-title-tag-wrap="">
        <?php if (!empty($how_works_header)): ?>
          <?php echo wp_kses_post($how_works_header); ?>
        <?php endif; ?>
      </div>
      <?php if (!empty($how_works_items)): ?>
        <ul class="how_works__content">
          <?php foreach ($how_works_items as $item): ?>
            <li class="how_works__item">
              <?php if (!empty($item['image'])): ?>
                <img class="how_works__item_image" src="<?php echo esc_url($item['image']); ?>"
                  alt="<?php echo esc_attr($item['title']); ?>" />
              <?php endif; ?>
              <?php if (!empty($item['title'])): ?>
                <h6 class="how_works__item_title"><?php echo wp_kses_post($item['title']); ?></h6>
              <?php endif; ?>
              <?php if (!empty($item['text'])): ?>
                <div class="how_works__item_text">
                  <?php echo wp_kses_post($item['text']); ?>
                </div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <?php if (!empty($how_works_image)): ?>
      <div class="how_works__image_w">
        <?php Utils::the_picture($how_works_image, ['class' => 'how_works__image_container', 'img_class' => 'how_works__image', 'lazy' => 'lazy']); ?>
      </div>
    <?php endif; ?>
  </div>
</section>