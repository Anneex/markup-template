<?php
$header_logo = get_field('header_logo', 'option');
$header_nav_links = get_field('header_nav_links', 'option');
$current_lang = function_exists('pll_current_language') ? pll_current_language() : 'en';
$langs = function_exists('pll_the_languages') ? pll_the_languages(array('raw' => 1)) : array();
$has_multiple_langs = count($langs) > 1;
?>

<header class="header">
  <div class="header__static_wrap">
    <div class="header__container">
      <div class="header__logo_container">
        <div class="header__logo">
          <?php if (!empty($header_logo)): ?>
            <a class="header__logo_link" href="<?php echo esc_url(home_url('/#home')); ?>">
              <img class="header__logo_img" src="<?php echo esc_attr($header_logo['url']); ?>"
                alt="<?php echo esc_attr($header_logo['alt']); ?>">
            </a>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($has_multiple_langs): ?>
        <div class="header__actions">
          <ul class="header__lang">
            <?php
            foreach ($langs as $lang_code => $lang) {
              $is_active = $current_lang == $lang['slug'];
              ?>
              <li class="header__lang_item">
                <a class="header__lang_link <?php echo $is_active ? 'header__lang_link--active_mod' : ''; ?>"
                  href="<?php echo esc_url($lang['url']); ?>">
                  <?php echo esc_html($lang['name']); ?>
                </a>
              </li>
              <?php
            }
            ?>
          </ul>
        </div>
      <?php endif; ?>
      <nav class="header__nav js-header-nav">
        <ul class="header__nav_list">
          <?php if (!empty($header_nav_links)): ?>
            <?php foreach ($header_nav_links as $nav_item): ?>
              <?php if (!empty($nav_item['link']) && !empty($nav_item['link']['url'])): ?>
                <li class="header__nav_item">
                  <?php
                  $has_arrow = !empty($nav_item['show_arrow']);
                  $link_class = $has_arrow ? 'header__nav_btn' : 'header__nav_link';
                  $icon_class = $has_arrow ? 'header__nav_btn_icon' : 'header__nav_link_icon';
                  ?>
                  <a class="<?php echo $link_class; ?>" href="<?php echo esc_attr($nav_item['link']['url']); ?>" <?php echo !empty($nav_item['link']['target']) ? 'target="' . esc_attr($nav_item['link']['target']) . '"' : ''; ?>>
                    <?php echo wp_kses_post($nav_item['link']['title']); ?>
                    <?php if ($has_arrow): ?>
                      <span class="<?php echo $icon_class; ?>">
                        <span class="icon icon--size_mod" data-sprite-icon="arrow-curved">
                          <?php echo Utils::the_icon('arrow-curved'); ?>
                        </span>
                      </span>
                    <?php endif; ?>
                  </a>
                </li>
              <?php endif; ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </nav>
      <button class="header__burger_w js-burger" type="button" aria-label="Toggle menu">
        <span class="header__burger"><span class="header__burger_line"></span></span>
      </button>
    </div>
    <nav class="header_menu">
      <div class="header_menu_in">
        <div class="header_menu___main_tab">
          <div class="header_menu___nav">
            <ul class="header_menu___nav_list">
              <?php if (!empty($header_nav_links)): ?>
                <?php foreach ($header_nav_links as $nav_item): ?>
                  <?php if (!empty($nav_item['link']) && !empty($nav_item['link']['url'])): ?>
                    <li class="header_menu___nav_item">
                      <?php
                      $has_arrow = !empty($nav_item['show_arrow']);
                      $link_class = $has_arrow ? 'header_menu___nav_btn' : 'header_menu___nav_link';
                      $icon_class = $has_arrow ? 'header_menu___nav_btn_icon' : 'header_menu___nav_link_icon';
                      ?>
                      <a class="<?php echo $link_class; ?>" href="<?php echo esc_attr($nav_item['link']['url']); ?>" <?php echo !empty($nav_item['link']['target']) ? 'target="' . esc_attr($nav_item['link']['target']) . '"' : ''; ?>>
                        <?php echo wp_kses_post($nav_item['link']['title']); ?>
                        <?php if ($has_arrow): ?>
                          <span class="<?php echo $icon_class; ?>">
                            <span class="icon icon--size_mod" data-sprite-icon="arrow-curved">
                              <?php echo Utils::the_icon('arrow-curved'); ?>
                            </span>
                          </span>
                        <?php endif; ?>
                      </a>
                    </li>
                  <?php endif; ?>
                <?php endforeach; ?>
              <?php endif; ?>
            </ul>
          </div>
          <?php if ($has_multiple_langs): ?>
            <div class="header_menu___bottom">
              <ul class="header__lang">
                <?php
                foreach ($langs as $lang_code => $lang) {
                  $is_active = $current_lang == $lang['slug'];
                  ?>
                  <li class="header__lang_item">
                    <a class="header__lang_link <?php echo $is_active ? 'header__lang_link--active_mod' : ''; ?>"
                      href="<?php echo esc_url($lang['url']); ?>">
                      <?php echo esc_html($lang['name']); ?>
                    </a>
                  </li>
                  <?php
                }
                ?>
              </ul>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </nav>
  </div>
</header>