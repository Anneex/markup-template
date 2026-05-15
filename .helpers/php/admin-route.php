// Callback URL: /wp-admin/admin.php?action=duplicate_post_content&source_id=842&post_type=service
add_action('admin_action_
', function(): void {
    if (!current_user_can('manage_options')) {
        wp_die('Access denied');
    }

    $source_id = isset($_GET['source_id']) ? intval($_GET['source_id']) : 0;
    $post_type = isset($_GET['post_type']) ? sanitize_text_field($_GET['post_type']) : 'service';

    if (!$source_id) {
        wp_die('Source post ID is required');
    }

    duplicate_post_content_to_all_posts($source_id, $post_type);

    echo '<p>Done! Content duplicated from post #' . $source_id . ' to all ' . $post_type . ' posts.</p>';
    echo '<a href="' . admin_url() . '">← Back to admin</a>';
    exit;
});
