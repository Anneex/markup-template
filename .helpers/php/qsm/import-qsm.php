<?php

if (!defined('ABSPATH')) {
    exit("Run via: wp eval-file scripts/qsm/import-qsm.php -- --file=/path/qsm-export.json --clone=1\n");
}

$opts = [
    'file' => '',
    'replace' => '0',
    'clone' => '0',
    'import-results' => '0',
    'import-audit' => '0',
    'create-posts' => '1',
    'title-suffix' => '',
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

$file = (string) $opts['file'];
$replace = $opts['replace'] === '1';
$clone = $opts['clone'] === '1';
$import_results = $opts['import-results'] === '1';
$import_audit = $opts['import-audit'] === '1';
$create_posts = $opts['create-posts'] === '1';
$title_suffix = (string) $opts['title-suffix'];

if ($title_suffix === '') {
    $title_suffix = ' (Copy ' . gmdate('Y-m-d H:i') . ' UTC)';
}

if ($file === '' || !file_exists($file)) {
    exit("Provide a valid --file=/absolute/path/export.json\n");
}

$raw = file_get_contents($file);
$data = json_decode((string) $raw, true);

if (!is_array($data) || !isset($data['rows'])) {
    exit("Invalid JSON structure\n");
}

$rows = $data['rows'];

global $wpdb;

$quiz_ids = [];
if (!empty($rows['mlw_quizzes']) && is_array($rows['mlw_quizzes'])) {
    foreach ($rows['mlw_quizzes'] as $quiz_row) {
        $qid = (int) ($quiz_row['quiz_id'] ?? 0);
        if ($qid > 0) {
            $quiz_ids[] = $qid;
        }
    }
}
$quiz_ids = array_values(array_unique($quiz_ids));

if (empty($quiz_ids)) {
    exit("No quiz rows in JSON\n");
}

$in = implode(',', array_fill(0, count($quiz_ids), '%d'));

if (!$clone) {
    $existing = $wpdb->get_col(
        $wpdb->prepare("SELECT quiz_id FROM {$wpdb->prefix}mlw_quizzes WHERE quiz_id IN ($in)", ...$quiz_ids)
    );

    if (!$replace && !empty($existing)) {
        exit('Quiz ID conflict on target. Re-run with --replace=1 or --clone=1. Conflicts: ' . implode(',', $existing) . "\n");
    }
}

$map_question_ids_recursive = static function (&$node, array $question_map) use (&$map_question_ids_recursive) {
    if (is_array($node)) {
        foreach ($node as $key => &$value) {
            if (
                $key === 'question'
                && is_scalar($value)
                && isset($question_map[(int) $value])
            ) {
                $value = (string) $question_map[(int) $value];
                continue;
            }

            $map_question_ids_recursive($value, $question_map);
        }
        unset($value);
    }
};

$remap_linked_question = static function ($linked_value, array $question_map) {
    if (!is_string($linked_value) || $linked_value === '') {
        return $linked_value;
    }

    if (ctype_digit($linked_value)) {
        $old_id = (int) $linked_value;
        return isset($question_map[$old_id]) ? (string) $question_map[$old_id] : $linked_value;
    }

    if (strpos($linked_value, ',') !== false) {
        $parts = array_map('trim', explode(',', $linked_value));
        foreach ($parts as &$part) {
            if ($part !== '' && ctype_digit($part)) {
                $old_id = (int) $part;
                if (isset($question_map[$old_id])) {
                    $part = (string) $question_map[$old_id];
                }
            }
        }
        unset($part);
        return implode(',', $parts);
    }

    return $linked_value;
};

$wpdb->query('START TRANSACTION');

try {
    $quiz_id_map = [];
    $question_id_map = [];
    $question_id_map_by_quiz = [];
    $pending_linked_question_updates = [];
    $logic_quiz_ids_written = [];

    if (!$clone && $replace) {
        $dependent_tables = [
            "{$wpdb->prefix}mlw_logic",
            "{$wpdb->prefix}mlw_question_terms",
            "{$wpdb->prefix}mlw_questions",
            "{$wpdb->prefix}mlw_quiz_theme_settings",
            "{$wpdb->prefix}mlw_results",
            "{$wpdb->prefix}mlw_qm_audit_trail",
            "{$wpdb->prefix}mlw_quizzes",
        ];

        foreach ($dependent_tables as $table) {
            $sql = $wpdb->prepare("DELETE FROM {$table} WHERE quiz_id IN ($in)", ...$quiz_ids);
            $wpdb->query($sql);
        }
    }

    if ($clone) {
        if (!empty($rows['mlw_quizzes']) && is_array($rows['mlw_quizzes'])) {
            foreach ($rows['mlw_quizzes'] as $row) {
                if (!is_array($row) || empty($row)) {
                    continue;
                }

                $old_quiz_id = (int) ($row['quiz_id'] ?? 0);
                if ($old_quiz_id <= 0) {
                    continue;
                }

                unset($row['quiz_id']);
                if (!empty($row['quiz_name'])) {
                    $row['quiz_name'] = $row['quiz_name'] . $title_suffix;
                }

                $ok = $wpdb->insert("{$wpdb->prefix}mlw_quizzes", $row);
                if ($ok === false) {
                    throw new RuntimeException("Insert failed in {$wpdb->prefix}mlw_quizzes: {$wpdb->last_error}");
                }

                $quiz_id_map[$old_quiz_id] = (int) $wpdb->insert_id;
            }
        }

        if (empty($quiz_id_map)) {
            throw new RuntimeException('Clone mode failed: empty quiz map.');
        }

        if (!empty($rows['mlw_questions']) && is_array($rows['mlw_questions'])) {
            foreach ($rows['mlw_questions'] as $row) {
                if (!is_array($row) || empty($row)) {
                    continue;
                }

                $old_question_id = (int) ($row['question_id'] ?? 0);
                $old_quiz_id = (int) ($row['quiz_id'] ?? 0);
                if ($old_question_id <= 0 || !isset($quiz_id_map[$old_quiz_id])) {
                    continue;
                }

                $original_linked_question = isset($row['linked_question']) ? (string) $row['linked_question'] : '';

                unset($row['question_id']);
                $row['quiz_id'] = $quiz_id_map[$old_quiz_id];

                $ok = $wpdb->insert("{$wpdb->prefix}mlw_questions", $row);
                if ($ok === false) {
                    throw new RuntimeException("Insert failed in {$wpdb->prefix}mlw_questions: {$wpdb->last_error}");
                }

                $new_question_id = (int) $wpdb->insert_id;
                $question_id_map[$old_question_id] = $new_question_id;
                if (!isset($question_id_map_by_quiz[$old_quiz_id])) {
                    $question_id_map_by_quiz[$old_quiz_id] = [];
                }
                $question_id_map_by_quiz[$old_quiz_id][$old_question_id] = $new_question_id;

                if ($original_linked_question !== '') {
                    $pending_linked_question_updates[] = [
                        'new_question_id' => $new_question_id,
                        'old_quiz_id' => $old_quiz_id,
                        'linked_question' => $original_linked_question,
                    ];
                }
            }
        }

        if (!empty($pending_linked_question_updates)) {
            foreach ($pending_linked_question_updates as $pending_update) {
                $old_quiz_id = (int) $pending_update['old_quiz_id'];
                $new_question_id = (int) $pending_update['new_question_id'];
                $linked_question = (string) $pending_update['linked_question'];

                $mapped_linked_question = $remap_linked_question(
                    $linked_question,
                    $question_id_map_by_quiz[$old_quiz_id] ?? []
                );

                $wpdb->update(
                    "{$wpdb->prefix}mlw_questions",
                    ['linked_question' => $mapped_linked_question],
                    ['question_id' => $new_question_id],
                    ['%s'],
                    ['%d']
                );
            }
        }

        foreach ($quiz_id_map as $old_qid => $new_qid) {
            $qmap = $question_id_map_by_quiz[$old_qid] ?? [];
            if (empty($qmap)) {
                continue;
            }

            $raw_settings = $wpdb->get_var(
                $wpdb->prepare("SELECT quiz_settings FROM {$wpdb->prefix}mlw_quizzes WHERE quiz_id = %d", $new_qid)
            );
            $settings = maybe_unserialize($raw_settings);
            if (!is_array($settings)) {
                continue;
            }

            $changed = false;

            if (!empty($settings['pages']) && is_string($settings['pages'])) {
                $pages = maybe_unserialize($settings['pages']);
                if (is_array($pages)) {
                    foreach ($pages as $pi => $page) {
                        if (is_array($page)) {
                            foreach ($page as $qi => $qid_str) {
                                $old_id = (int) $qid_str;
                                if (isset($qmap[$old_id])) {
                                    $pages[$pi][$qi] = (string) $qmap[$old_id];
                                }
                            }
                        }
                    }
                    $settings['pages'] = maybe_serialize($pages);
                    $changed = true;
                }
            }

            if (!empty($settings['qpages']) && is_string($settings['qpages'])) {
                $qpages = maybe_unserialize($settings['qpages']);
                if (is_array($qpages)) {
                    foreach ($qpages as $pi => $page) {
                        if (is_array($page) && isset($page['quizID'])) {
                            $qpages[$pi]['quizID'] = (string) $new_qid;
                        }
                    }
                    $settings['qpages'] = maybe_serialize($qpages);
                    $changed = true;
                }
            }

            if (!empty($settings['quiz_options']) && is_string($settings['quiz_options'])) {
                $opts_arr = maybe_unserialize($settings['quiz_options']);
                if (is_array($opts_arr) && isset($opts_arr['pages'])) {
                    $changed = true;
                }
            }

            if ($changed) {
                $wpdb->update(
                    "{$wpdb->prefix}mlw_quizzes",
                    ['quiz_settings' => maybe_serialize($settings)],
                    ['quiz_id' => $new_qid],
                    ['%s'],
                    ['%d']
                );
            }
        }

        if (!empty($rows['mlw_logic']) && is_array($rows['mlw_logic'])) {
            foreach ($rows['mlw_logic'] as $row) {
                if (!is_array($row) || empty($row)) {
                    continue;
                }

                $old_quiz_id = (int) ($row['quiz_id'] ?? 0);
                if (!isset($quiz_id_map[$old_quiz_id])) {
                    continue;
                }

                unset($row['id']);
                $row['quiz_id'] = $quiz_id_map[$old_quiz_id];

                if (!empty($row['logic']) && is_string($row['logic'])) {
                    $parsed_logic = @maybe_unserialize($row['logic']);
                    if (is_array($parsed_logic)) {
                        $map_question_ids_recursive($parsed_logic, $question_id_map_by_quiz[$old_quiz_id] ?? []);
                        $row['logic'] = maybe_serialize($parsed_logic);
                    }
                }

                $ok = $wpdb->insert("{$wpdb->prefix}mlw_logic", $row);
                if ($ok === false) {
                    throw new RuntimeException("Insert failed in {$wpdb->prefix}mlw_logic: {$wpdb->last_error}");
                }

                $logic_quiz_ids_written[] = (int) $row['quiz_id'];
            }
        }

        if (!empty($rows['mlw_question_terms']) && is_array($rows['mlw_question_terms'])) {
            foreach ($rows['mlw_question_terms'] as $row) {
                if (!is_array($row) || empty($row)) {
                    continue;
                }

                $old_quiz_id = (int) ($row['quiz_id'] ?? 0);
                $old_question_id = (int) ($row['question_id'] ?? 0);
                if (!isset($quiz_id_map[$old_quiz_id])) {
                    continue;
                }

                unset($row['id']);
                $row['quiz_id'] = $quiz_id_map[$old_quiz_id];
                if ($old_question_id > 0 && isset($question_id_map_by_quiz[$old_quiz_id][$old_question_id])) {
                    $row['question_id'] = $question_id_map_by_quiz[$old_quiz_id][$old_question_id];
                }

                $ok = $wpdb->insert("{$wpdb->prefix}mlw_question_terms", $row);
                if ($ok === false) {
                    throw new RuntimeException("Insert failed in {$wpdb->prefix}mlw_question_terms: {$wpdb->last_error}");
                }
            }
        }

        if (!empty($rows['mlw_quiz_theme_settings']) && is_array($rows['mlw_quiz_theme_settings'])) {
            foreach ($rows['mlw_quiz_theme_settings'] as $row) {
                if (!is_array($row) || empty($row)) {
                    continue;
                }

                $old_quiz_id = (int) ($row['quiz_id'] ?? 0);
                if (!isset($quiz_id_map[$old_quiz_id])) {
                    continue;
                }

                unset($row['id']);
                $row['quiz_id'] = $quiz_id_map[$old_quiz_id];

                $ok = $wpdb->insert("{$wpdb->prefix}mlw_quiz_theme_settings", $row);
                if ($ok === false) {
                    throw new RuntimeException("Insert failed in {$wpdb->prefix}mlw_quiz_theme_settings: {$wpdb->last_error}");
                }
            }
        }
    } else {
        $tables = [
            'mlw_quizzes' => $rows['mlw_quizzes'] ?? [],
            'mlw_questions' => $rows['mlw_questions'] ?? [],
            'mlw_logic' => $rows['mlw_logic'] ?? [],
            'mlw_question_terms' => $rows['mlw_question_terms'] ?? [],
            'mlw_quiz_theme_settings' => $rows['mlw_quiz_theme_settings'] ?? [],
            'mlw_results' => $import_results ? ($rows['mlw_results'] ?? []) : [],
            'mlw_qm_audit_trail' => $import_audit ? ($rows['mlw_qm_audit_trail'] ?? []) : [],
        ];

        foreach ($tables as $key => $table_rows) {
            if (empty($table_rows) || !is_array($table_rows)) {
                continue;
            }

            $table = "{$wpdb->prefix}{$key}";

            foreach ($table_rows as $row) {
                if (!is_array($row) || empty($row)) {
                    continue;
                }

                $ok = $wpdb->insert($table, $row);
                if ($ok === false) {
                    throw new RuntimeException("Insert failed in {$table}: {$wpdb->last_error}");
                }

                if ($key === 'mlw_logic' && isset($row['quiz_id'])) {
                    $logic_quiz_ids_written[] = (int) $row['quiz_id'];
                }
            }
        }
    }

    $logic_quiz_ids_written = array_values(array_unique(array_filter($logic_quiz_ids_written)));
    foreach ($logic_quiz_ids_written as $logic_quiz_id) {
        update_option("logic_rules_quiz_{$logic_quiz_id}", (string) time());
    }

    if ($create_posts && !empty($rows['posts']) && is_array($rows['posts'])) {
        $postmeta_by_old_id = [];
        if (!empty($rows['postmeta']) && is_array($rows['postmeta'])) {
            foreach ($rows['postmeta'] as $meta_row) {
                $old_post_id = (int) ($meta_row['post_id'] ?? 0);
                if ($old_post_id <= 0) {
                    continue;
                }
                if (!isset($postmeta_by_old_id[$old_post_id])) {
                    $postmeta_by_old_id[$old_post_id] = [];
                }
                $postmeta_by_old_id[$old_post_id][] = $meta_row;
            }
        }

        foreach ($rows['posts'] as $post_row) {
            if (!is_array($post_row)) {
                continue;
            }

            $old_post_id = (int) ($post_row['ID'] ?? 0);
            $post_title = (string) ($post_row['post_title'] ?? '');
            if ($post_title === '') {
                continue;
            }

            $existing_post = get_page_by_title($post_title, OBJECT, 'qsm_quiz');

            $postarr = [
                'post_type' => 'qsm_quiz',
                'post_status' => (string) ($post_row['post_status'] ?? 'publish'),
                'post_title' => $clone ? $post_title . $title_suffix : $post_title,
                'post_content' => (string) ($post_row['post_content'] ?? ''),
                'post_excerpt' => (string) ($post_row['post_excerpt'] ?? ''),
                'menu_order' => (int) ($post_row['menu_order'] ?? 0),
            ];

            if ($clone) {
                $upsert_result = wp_insert_post($postarr, true);
            } else {
                $existing_post = get_page_by_title($post_title, OBJECT, 'qsm_quiz');
                if ($existing_post && !empty($existing_post->ID)) {
                    $postarr['ID'] = (int) $existing_post->ID;
                    $upsert_result = wp_update_post($postarr, true);
                } else {
                    $upsert_result = wp_insert_post($postarr, true);
                }
            }

            if (is_wp_error($upsert_result) || (int) $upsert_result <= 0) {
                throw new RuntimeException("Failed to upsert qsm_quiz post: {$post_title}");
            }

            $target_post_id = (int) $upsert_result;

            delete_post_meta($target_post_id, 'quiz_id');
            if ($clone) {
                $shortcode_meta_keys = [
                    'shortcode',
                    'quiz_shortcode',
                    'qsm_shortcode',
                    'mlw_shortcode',
                ];
                foreach ($shortcode_meta_keys as $shortcode_meta_key) {
                    delete_post_meta($target_post_id, $shortcode_meta_key);
                }
            }

            $source_quiz_id = null;
            if (!empty($postmeta_by_old_id[$old_post_id])) {
                foreach ($postmeta_by_old_id[$old_post_id] as $meta_row) {
                    if (($meta_row['meta_key'] ?? '') === 'quiz_id') {
                        $source_quiz_id = (int) ($meta_row['meta_value'] ?? 0);
                        break;
                    }
                }

                foreach ($postmeta_by_old_id[$old_post_id] as $meta_row) {
                    $meta_key = (string) ($meta_row['meta_key'] ?? '');
                    if ($meta_key === '' || $meta_key === 'quiz_id') {
                        continue;
                    }

                    // Never copy static shortcode/meta aliases from source post in clone mode.
                    if ($clone && strpos($meta_key, 'shortcode') !== false) {
                        continue;
                    }

                    add_post_meta($target_post_id, $meta_key, $meta_row['meta_value']);
                }
            }

            if ($source_quiz_id !== null && $source_quiz_id > 0) {
                $target_quiz_id = $source_quiz_id;
                if ($clone && isset($quiz_id_map[$source_quiz_id])) {
                    $target_quiz_id = $quiz_id_map[$source_quiz_id];
                }
                update_post_meta($target_post_id, 'quiz_id', $target_quiz_id);
            }
        }
    }

    $wpdb->query('COMMIT');
} catch (Throwable $e) {
    $wpdb->query('ROLLBACK');
    exit('Import failed: ' . $e->getMessage() . "\n");
}

echo "Import complete\n";
