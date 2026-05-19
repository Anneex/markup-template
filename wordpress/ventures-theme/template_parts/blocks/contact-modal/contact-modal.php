<?php
$contact_shortcode = get_field('contact_shortcode');
?>

<?php if (!empty($contact_shortcode)): ?>
  <div class="popup js-popup js-popup-contact">
    <div class="popup_in">
      <button class="popup_close js-popup-close" type="button" aria-label="Close Popup" tabindex="0">
        <span class="popup_close__icon">
          <span class="icon icon--size_mod" data-sprite-icon="close">
            <?php echo Utils::the_icon('close'); ?>
          </span>
        </span>
      </button>
      <section class="contact_popup">
        <?php echo do_shortcode($contact_shortcode); ?>
      </section>
    </div>
  </div>
<?php endif; ?>