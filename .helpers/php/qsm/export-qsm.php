<?php

if (!defined('ABSPATH')) {
    exit("Run via: wp eval-file scripts/qsm/export-qsm.php -- --quiz-post-ids=11,4047\n");
}

$opts = [
    'quiz-post-ids' => '',
    'quiz-ids' => '',
    'include-results' => '0',
    'include-audit' => '0',
];

foreach ($argv as $arg) {
    if (strpos($arg, '--') !== 0) {
        continue;
    }

    $pair = explode('=', substr($arg, 2), 2);
    $key = $pair[0] ?? '';
    $val = $pair[1] ?? '1';

    if (array_key_exists($key, $opts)) {
        $opts[$key] = $val;
    }
}

$quiz_post_ids = array_values(array_filter(array_map('intval', explode(',', (string) $opts['quiz-post-ids']))));
$quiz_ids = array_values(array_filter(array_map('intval', explode(',', (string) $opts['quiz-ids']))));
$include_results = $opts['include-results'] === '1';
$include_audit = $opts['include-audit'] === '1';

if (empty($quiz_post_ids) && empty($quiz_ids)) {
    exit("Provide --quiz-post-ids or --quiz-ids\n");
}

global $wpdb;

if (!empty($quiz_post_ids)) {
    $in = implode(',', array_fill(0, count($quiz_post_ids), '%d'));
    $sql = $wpdb->prepare(
        "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'quiz_id' AND post_id IN ($in)",
        ...$quiz_post_ids
    );
    $mapped = $wpdb->get_results($sql, ARRAY_A);

    foreach ($mapped as $row) {
        $qid = (int) ($row['meta_value'] ?? 0);
        if ($qid > 0) {
            $quiz_ids[] = $qid;
        }
    }
}

$quiz_ids = array_values(array_unique(array_filter($quiz_ids)));

if (empty($quiz_ids)) {
    exit("No quiz_ids resolved from input\n");
}

$quiz_id_in = implode(',', array_fill(0, count($quiz_ids), '%d'));

$fetch_by_quiz_ids = static function (string $table, string $column) use ($wpdb, $quiz_ids, $quiz_id_in) {
    $sql = $wpdb->prepare("SELECT * FROM {$table} WHERE {$column} IN ($quiz_id_in)", ...$quiz_ids);
    return $wpdb->get_results($sql, ARRAY_A);
};

$quiz_rows = $fetch_by_quiz_ids("{$wpdb->prefix}mlw_quizzes", 'quiz_id');
$question_rows = $fetch_by_quiz_ids("{$wpdb->prefix}mlw_questions", 'quiz_id');
$logic_rows = $fetch_by_quiz_ids("{$wpdb->prefix}mlw_logic", 'quiz_id');
$term_rows = $fetch_by_quiz_ids("{$wpdb->prefix}mlw_question_terms", 'quiz_id');
$theme_rows = $fetch_by_quiz_ids("{$wpdb->prefix}mlw_quiz_theme_settings", 'quiz_id');

$result_rows = [];
if ($include_results) {
    $result_rows = $fetch_by_quiz_ids("{$wpdb->prefix}mlw_results", 'quiz_id');
}

$audit_rows = [];
if ($include_audit) {
    $audit_rows = $fetch_by_quiz_ids("{$wpdb->prefix}mlw_qm_audit_trail", 'quiz_id');
}

$post_rows = [];
$post_meta_rows = [];

if (empty($quiz_post_ids) && !empty($quiz_ids)) {
    $meta_in = implode(',', array_fill(0, count($quiz_ids), '%d'));
    $found = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'quiz_id' AND meta_value IN ($meta_in)",
            ...$quiz_ids
        )
    );
    $quiz_post_ids = array_values(array_filter(array_map('intval', $found)));
}

if (!empty($quiz_post_ids)) {
    $post_in = implode(',', array_fill(0, count($quiz_post_ids), '%d'));

    $post_sql = $wpdb->prepare(
        "SELECT * FROM {$wpdb->posts} WHERE ID IN ($post_in)",
        ...$quiz_post_ids
    );
    $post_rows = $wpdb->get_results($post_sql, ARRAY_A);

    $meta_sql = $wpdb->prepare(
        "SELECT * FROM {$wpdb->postmeta} WHERE post_id IN ($post_in)",
        ...$quiz_post_ids
    );
    $post_meta_rows = $wpdb->get_results($meta_sql, ARRAY_A);
}

$payload = [
    'exported_at' => gmdate('c'),
    'site_url' => home_url('/'),
    'table_prefix' => $wpdb->prefix,
    'source' => [
        'quiz_post_ids' => $quiz_post_ids,
        'quiz_ids' => $quiz_ids,
        'include_results' => $include_results,
        'include_audit' => $include_audit,
    ],
    'rows' => [
        'mlw_quizzes' => $quiz_rows,
        'mlw_questions' => $question_rows,
        'mlw_logic' => $logic_rows,
        'mlw_question_terms' => $term_rows,
        'mlw_quiz_theme_settings' => $theme_rows,
        'mlw_results' => $result_rows,
        'mlw_qm_audit_trail' => $audit_rows,
        'posts' => $post_rows,
        'postmeta' => $post_meta_rows,
    ],
    'counts' => [
        'mlw_quizzes' => count($quiz_rows),
        'mlw_questions' => count($question_rows),
        'mlw_logic' => count($logic_rows),
        'mlw_question_terms' => count($term_rows),
        'mlw_quiz_theme_settings' => count($theme_rows),
        'mlw_results' => count($result_rows),
        'mlw_qm_audit_trail' => count($audit_rows),
        'posts' => count($post_rows),
        'postmeta' => count($post_meta_rows),
    ],
];

$json = wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

if ($json === false) {
    exit("Failed to encode export payload\n");
}

echo $json, "\n";
