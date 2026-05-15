# QSM Export/Import (JSON + PHP)

Export and import Quiz and Survey Master quizzes with all related data: questions, logic rules, pages, theme settings, and WP posts.

## Prerequisites

- WordPress site with QSM plugin and QSM Logic addon installed.
- `wp` CLI available on the server.
- Scripts uploaded to `scripts/qsm/` inside the WP root.

## 1. Upload Scripts

```bash
ssh ldev@ldev.ftp.tools 'mkdir -p league-dev.com/atlantic/scripts/qsm/exports'
scp scripts/qsm/export-qsm.php scripts/qsm/import-qsm.php ldev@ldev.ftp.tools:league-dev.com/atlantic/scripts/qsm/
```

## 2. Export

### By WP Post IDs

```bash
ssh ldev@ldev.ftp.tools 'cd league-dev.com/atlantic && wp eval '\''$argv=["export-qsm.php","--quiz-post-ids=11,4047"]; include ABSPATH."scripts/qsm/export-qsm.php";'\'' > scripts/qsm/exports/qsm-11-4047.json'
```

### By Internal Quiz IDs

```bash
ssh ldev@ldev.ftp.tools 'cd league-dev.com/atlantic && wp eval '\''$argv=["export-qsm.php","--quiz-ids=1,5"]; include ABSPATH."scripts/qsm/export-qsm.php";'\'' > scripts/qsm/exports/qsm-1-5.json'
```

When using `--quiz-ids`, the exporter automatically resolves corresponding WP posts via `quiz_id` postmeta.

### Export Flags

| Flag | Default | Description |
|------|---------|-------------|
| `--quiz-post-ids=` | — | Comma-separated WP post IDs (type `qsm_quiz`) |
| `--quiz-ids=` | — | Comma-separated internal `quiz_id` from `mlw_quizzes` |
| `--include-results=1` | `0` | Include `mlw_results` table rows |
| `--include-audit=1` | `0` | Include `mlw_qm_audit_trail` rows |

At least one of `--quiz-post-ids` or `--quiz-ids` is required.

## 3. Import — Clone Mode (Recommended for Testing)

Creates new quiz copies with new IDs and full remapping:
- `quiz_id` → new auto-increment ID
- `question_id` → new auto-increment ID
- `quiz_settings.pages` → remapped to new question IDs
- `quiz_settings.qpages` → remapped quiz ID
- `mlw_logic.logic` → all `question` keys remapped
- `linked_question` → remapped (two-pass for full map)
- `qsm_quiz` WP posts created with title suffix
- Shortcode postmeta excluded from clone

```bash
ssh ldev@ldev.ftp.tools 'cd league-dev.com/atlantic && wp eval '\''$argv=["import-qsm.php","--file=".ABSPATH."scripts/qsm/exports/qsm-1-5.json","--clone=1","--title-suffix= (Clone Test)"]; include ABSPATH."scripts/qsm/import-qsm.php";'\'''
```

## 4. Import — Original IDs (Production Migration)

Inserts rows with original IDs from JSON. Fails if IDs already exist unless `--replace` is used.

```bash
wp eval '$argv=["import-qsm.php","--file=/absolute/path/qsm-1-5.json"]; include ABSPATH."scripts/qsm/import-qsm.php";'
```

With replace (deletes existing rows for those quiz IDs first):

```bash
wp eval '$argv=["import-qsm.php","--file=/absolute/path/qsm-1-5.json","--replace=1"]; include ABSPATH."scripts/qsm/import-qsm.php";'
```

### Import Flags

| Flag | Default | Description |
|------|---------|-------------|
| `--file=` | — | **Required.** Absolute path to export JSON |
| `--clone=1` | `0` | Clone mode — new IDs, full remapping |
| `--replace=1` | `0` | Delete existing data for quiz IDs before import |
| `--create-posts=1` | `1` | Create/update `qsm_quiz` WP posts |
| `--title-suffix=` | ` (Copy YYYY-MM-DD HH:MM UTC)` | Suffix for cloned quiz names |
| `--import-results=1` | `0` | Import `mlw_results` rows |
| `--import-audit=1` | `0` | Import `mlw_qm_audit_trail` rows |

## 5. WP Admin UI

A GUI is available at **Tools → QSM JSON** in WP admin. It provides:
- **Export form** — enter Quiz Post IDs or internal Quiz IDs, downloads JSON file
- **Import form** — specify server JSON path, choose clone/replace mode, set title suffix

## 6. Verification

```bash
# List all quizzes
wp db query "SELECT quiz_id, quiz_name FROM wp_mlw_quizzes ORDER BY quiz_id;"

# Check logic rules per quiz
wp db query "SELECT quiz_id, COUNT(*) rules FROM wp_mlw_logic GROUP BY quiz_id;"

# Check logic options exist
wp eval 'foreach ([1,5,12,13] as $id) echo "logic_rules_quiz_$id = " . get_option("logic_rules_quiz_$id", "MISSING") . "\n";'

# List qsm_quiz posts
wp post list --post_type=qsm_quiz --fields=ID,post_title,post_status --format=table
```

## ID Mapping Reference

| WP Post ID | Internal quiz_id | Quiz Name |
|------------|-----------------|-----------|
| 11 | 1 | Survey #1: Feedback |
| 4047 | 5 | Quick Feedback (with customer info) |

## Notes

- Clone mode automatically sets `logic_rules_quiz_{new_id}` WP option so Logic Addon UI loads rules correctly.
- The `pages` field inside `quiz_settings` is a serialized array of question IDs that determines what REST API returns for the quiz editor. Clone mode remaps these IDs — this is critical for Logic UI to work.
- Always test with `--clone=1` before running production import.
