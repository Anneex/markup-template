<?php
get_header();
?>

<section class="section error_page">
  <div class="section_in error_page__in">
    <h1 class="error_page__title">404</h1>
    <p class="error_page__description"><?php pll_e('The page you are looking for doesn\'t exist or has been moved'); ?>
    </p>
    <a class="error_page__btn btn_base" href="<?php echo esc_url(home_url('/')); ?>">
      <?php pll_e('Back to Home Page'); ?>
      <div class="btn_icon">
        <span class="icon icon--size_mod" data-sprite-icon="arrow-diag">
          <?php echo Utils::the_icon('arrow-diag'); ?>
        </span>
      </div>
    </a>
  </div>
</section>

<?php
get_footer();
?>