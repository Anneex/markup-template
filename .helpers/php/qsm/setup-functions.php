<?php
add_action('admin_post_qsm_export_json', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Forbidden');
    }

    check_admin_referer('qsm_export_json');

    $quiz_post_ids = isset($_GET['quiz_post_ids']) ? sanitize_text_field(wp_unslash($_GET['quiz_post_ids'])) : '';
    $quiz_post_ids = preg_replace('/[^0-9,]/', '', $quiz_post_ids);

    $quiz_ids = isset($_GET['quiz_ids']) ? sanitize_text_field(wp_unslash($_GET['quiz_ids'])) : '';
    $quiz_ids = preg_replace('/[^0-9,]/', '', $quiz_ids);

    if (empty($quiz_post_ids) && empty($quiz_ids)) {
        wp_die('Provide quiz_post_ids or quiz_ids');
    }

    $export_file = ABSPATH . 'scripts/qsm/export-qsm.php';
    if (!file_exists($export_file)) {
        wp_die('Export script not found: ' . esc_html($export_file));
    }

    $argv = [
        'export-qsm.php',
        '--include-results=0',
        '--include-audit=0',
    ];

    if (!empty($quiz_post_ids)) {
        $argv[] = '--quiz-post-ids=' . $quiz_post_ids;
    }

    if (!empty($quiz_ids)) {
        $argv[] = '--quiz-ids=' . $quiz_ids;
    }

    ob_start();
    include $export_file;
    $json = ob_get_clean();

    $filename_part = !empty($quiz_ids) ? $quiz_ids : $quiz_post_ids;
    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="qsm-' . $filename_part . '-' . gmdate('Ymd-His') . '.json"');

    echo $json;
    exit;
});

add_action('admin_post_qsm_import_json', function () {
	if (!current_user_can('manage_options')) {
		wp_die('Forbidden');
	}

	check_admin_referer('qsm_import_json');

	$json_path = isset($_REQUEST['json_path']) ? sanitize_text_field(wp_unslash($_REQUEST['json_path'])) : '';
	if (empty($json_path)) {
		wp_die('Missing json_path');
	}

	$import_file = ABSPATH . 'scripts/qsm/import-qsm.php';
	if (!file_exists($import_file)) {
		wp_die('Import script not found: ' . esc_html($import_file));
	}

	if (!file_exists($json_path)) {
		wp_die('JSON file not found: ' . esc_html($json_path));
	}

	$clone = isset($_REQUEST['clone']) && sanitize_text_field(wp_unslash($_REQUEST['clone'])) === '1';
	$replace = isset($_REQUEST['replace']) && sanitize_text_field(wp_unslash($_REQUEST['replace'])) === '1';
	$create_posts = !isset($_REQUEST['create_posts']) || sanitize_text_field(wp_unslash($_REQUEST['create_posts'])) !== '0';
	$title_suffix = isset($_REQUEST['title_suffix']) ? sanitize_text_field(wp_unslash($_REQUEST['title_suffix'])) : '';

	$argv = [
		'import-qsm.php',
		'--file=' . $json_path,
		'--create-posts=' . ($create_posts ? '1' : '0'),
	];

	if ($clone) {
		$argv[] = '--clone=1';
	}

	if ($replace) {
		$argv[] = '--replace=1';
	}

	if (!empty($title_suffix)) {
		$argv[] = '--title-suffix=' . $title_suffix;
	}

	ob_start();
	include $import_file;
	$result = trim((string) ob_get_clean());

	wp_die(!empty($result) ? esc_html($result) : 'Import done');
});

add_action('admin_menu', function () {
	if (!current_user_can('manage_options')) {
		return;
	}

	add_management_page(
		'QSM JSON Tools',
		'QSM JSON',
		'manage_options',
		'qsm-json-tools',
		function () {
			$default_json_path = ABSPATH . 'scripts/qsm/exports/qsm-11-4047.json';
			?>
			<div class="wrap">
				<h1><?php echo esc_html('QSM JSON Tools'); ?></h1>

				<h2><?php echo esc_html('Export JSON'); ?></h2>
				<form method="get" action="<?php echo esc_attr(admin_url('admin-post.php')); ?>">
					<input type="hidden" name="action" value="qsm_export_json">
					<?php wp_nonce_field('qsm_export_json'); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="quiz_post_ids"><?php echo esc_html('Quiz Post IDs'); ?></label></th>
							<td>
								<input type="text" name="quiz_post_ids" id="quiz_post_ids" class="regular-text" value="11,4047">
								<p class="description"><?php echo esc_html('WP post IDs. Example: 11,4047'); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="quiz_ids"><?php echo esc_html('Quiz IDs (internal)'); ?></label></th>
							<td>
								<input type="text" name="quiz_ids" id="quiz_ids" class="regular-text" value="">
								<p class="description"><?php echo esc_html('Internal quiz_id from mlw_quizzes. Example: 1,5'); ?></p>
							</td>
						</tr>
					</table>

					<p>
						<button type="submit" class="button button-primary"><?php echo esc_html('Download Export JSON'); ?></button>
					</p>
				</form>

				<hr>

				<h2><?php echo esc_html('Import JSON'); ?></h2>
				<form method="post" action="<?php echo esc_attr(admin_url('admin-post.php')); ?>">
					<input type="hidden" name="action" value="qsm_import_json">
					<?php wp_nonce_field('qsm_import_json'); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="json_path"><?php echo esc_html('JSON Path on Server'); ?></label></th>
							<td>
								<input type="text" name="json_path" id="json_path" class="regular-text" value="<?php echo esc_attr($default_json_path); ?>">
								<p class="description"><?php echo esc_html('Absolute server path. File must already exist on this WordPress host.'); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html('Mode'); ?></th>
							<td>
								<label>
									<input type="checkbox" name="clone" value="1" checked>
									<?php echo esc_html('Clone mode (safe test, does not overwrite existing quiz IDs)'); ?>
								</label>
								<br>
								<label>
									<input type="checkbox" name="replace" value="1">
									<?php echo esc_html('Replace mode (delete existing quiz IDs from JSON first)'); ?>
								</label>
								<br>
								<label>
									<input type="checkbox" name="create_posts" value="1" checked>
									<?php echo esc_html('Create/Update qsm_quiz posts'); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="title_suffix"><?php echo esc_html('Title Suffix'); ?></label></th>
							<td>
								<input type="text" name="title_suffix" id="title_suffix" class="regular-text" value=" (Clone Test)">
								<p class="description"><?php echo esc_html('Used in clone mode for new quiz names.'); ?></p>
							</td>
						</tr>
					</table>

					<p>
						<button type="submit" class="button button-primary"><?php echo esc_html('Run Import'); ?></button>
					</p>
				</form>
			</div>
			<?php
		}
	);
});