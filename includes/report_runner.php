<?php
/**
 * Report Execution Engine
 *
 * Responsibilities:
 *   - Load report from SQLite by ID
 *   - Substitute {FROM} / {TO} placeholders safely
 *   - Validate SQL (SELECT-only via query_guard)
 *   - Execute with pagination (LIMIT/OFFSET wrapper)
 *   - Return columns + rows + total + elapsed
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/reports_db.php';
require_once __DIR__ . '/query_guard.php';
require_once __DIR__ . '/date_range.php';

if (!function_exists('ck_report_get')) {

    function ck_report_get(int $id): ?array {
        $stmt = ck_reports_db()->prepare("SELECT * FROM reports WHERE id = :id AND is_active = 1");
        $stmt->execute([':id' => $id]);
        $r = $stmt->fetch();
        return $r ?: null;
    }

    function ck_reports_all(?string $category = null, ?string $search = null, bool $activeOnly = true): array {
        $db = ck_reports_db();
        $where = [];
        $params = [];
        if ($activeOnly) $where[] = "is_active = 1";
        if ($category !== null && $category !== '' && $category !== 'all') {
            $where[] = "category = :cat";
            $params[':cat'] = $category;
        }
        if ($search !== null && trim($search) !== '') {
            $where[] = "(title LIKE :q OR description LIKE :q)";
            $params[':q'] = '%' . trim($search) . '%';
        }
        $sql = "SELECT * FROM reports"
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY sort_order, id";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Substitute {FROM} and {TO} placeholders after validating date format.
     * Uses simple string replace with single-quoted values — safe because
     * dates are validated to be YYYY-MM-DD format.
     */
    function ck_report_substitute_dates(string $sql, ?string $from, ?string $to): string {
        if ($from !== null && !ck_date_valid($from)) {
            throw new InvalidArgumentException("Invalid 'from' date: $from");
        }
        if ($to !== null && !ck_date_valid($to)) {
            throw new InvalidArgumentException("Invalid 'to' date: $to");
        }
        $sql = str_replace('{FROM}', $from ?? '', $sql);
        $sql = str_replace('{TO}',   $to   ?? '', $sql);
        return $sql;
    }

    /**
     * Execute report with pagination.
     *   $report: row from reports table
     *   $from, $to: YYYY-MM-DD or null
     *   $page: 1-based
     *   $perPage: rows per page (0 = all rows, used for export)
     *
     * Returns:
     *   ['ok', 'columns', 'rows', 'total', 'page', 'pages', 'elapsed_ms', 'sql']
     */
    function ck_report_execute(array $report, ?string $from = null, ?string $to = null,
                                int $page = 1, int $perPage = 25): array {
        $baseSql = ck_report_substitute_dates($report['sql'], $from, $to);

        $check = ck_query_validate($baseSql);
        if (!$check['ok']) {
            throw new RuntimeException('SQL validate: ' . $check['message']);
        }
        $baseSql = rtrim($check['sql'], "; \t\n\r\0");

        $pdo = ck_pdo();
        $t0  = microtime(true);

        $limitRow = (int)($report['row_limit'] ?? 10000);

        // Wrap in subquery so inner LIMIT / ORDER BY / CTE composes safely.
        $countSql = "SELECT COUNT(*) FROM ($baseSql) AS __r";
        $total = (int)$pdo->query($countSql)->fetchColumn();

        if ($perPage <= 0) {
            $execSql = $limitRow > 0
                ? "SELECT * FROM ($baseSql) AS __r LIMIT $limitRow"
                : $baseSql;
        } else {
            $page = max(1, $page);
            $offset = ($page - 1) * $perPage;
            $execSql = "SELECT * FROM ($baseSql) AS __r LIMIT $perPage OFFSET $offset";
        }

        $stmt = $pdo->query($execSql);
        $rows = $stmt->fetchAll();
        $elapsed = microtime(true) - $t0;

        $columns = [];
        if ($rows) {
            $columns = array_keys($rows[0]);
        } elseif ($stmt->columnCount() > 0) {
            for ($i = 0; $i < $stmt->columnCount(); $i++) {
                $meta = $stmt->getColumnMeta($i);
                $columns[] = $meta['name'] ?? "col_$i";
            }
        }

        return [
            'ok'         => true,
            'columns'    => $columns,
            'rows'       => $rows,
            'total'      => $total,
            'row_limit'  => $limitRow,
            'hit_limit'  => ($limitRow > 0 && $perPage <= 0 && count($rows) >= $limitRow),
            'page'       => $page,
            'per_page'   => $perPage,
            'pages'      => $perPage > 0 ? (int)ceil($total / $perPage) : 1,
            'elapsed_ms' => (int)round($elapsed * 1000),
            'sql'        => $execSql,
        ];
    }

    function ck_report_create(array $data): int {
        $db = ck_reports_db();
        $needs = (str_contains($data['sql'], '{FROM}') || str_contains($data['sql'], '{TO}')) ? 1 : 0;
        $maxSort = (int)$db->query("SELECT COALESCE(MAX(sort_order), 0) FROM reports")->fetchColumn();

        $stmt = $db->prepare("
            INSERT INTO reports (title, description, category, icon, sql, needs_date_range, row_limit, sort_order)
            VALUES (:title, :description, :category, :icon, :sql, :needs, :row_limit, :sort)
        ");
        $stmt->execute([
            ':title'       => trim($data['title']),
            ':description' => trim($data['description'] ?? ''),
            ':category'    => $data['category'] ?? 'อื่นๆ',
            ':icon'        => $data['icon'] ?? 'description',
            ':sql'         => $data['sql'],
            ':needs'       => $needs,
            ':row_limit'   => (int)($data['row_limit'] ?? 10000),
            ':sort'        => $maxSort + 10,
        ]);
        return (int)$db->lastInsertId();
    }

    function ck_report_update(int $id, array $data): void {
        $db = ck_reports_db();
        $needs = (str_contains($data['sql'], '{FROM}') || str_contains($data['sql'], '{TO}')) ? 1 : 0;
        $stmt = $db->prepare("
            UPDATE reports SET
              title = :title,
              description = :description,
              category = :category,
              icon = :icon,
              sql = :sql,
              needs_date_range = :needs,
              row_limit = :row_limit,
              updated_at = datetime('now','+7 hours')
            WHERE id = :id
        ");
        $stmt->execute([
            ':id'          => $id,
            ':title'       => trim($data['title']),
            ':description' => trim($data['description'] ?? ''),
            ':category'    => $data['category'] ?? 'อื่นๆ',
            ':icon'        => $data['icon'] ?? 'description',
            ':sql'         => $data['sql'],
            ':needs'       => $needs,
            ':row_limit'   => (int)($data['row_limit'] ?? 10000),
        ]);
    }

    function ck_report_delete(int $id): void {
        $stmt = ck_reports_db()->prepare("DELETE FROM reports WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    function ck_report_reorder(array $orderedIds): void {
        $db = ck_reports_db();
        $stmt = $db->prepare("UPDATE reports SET sort_order = :sort WHERE id = :id");
        $db->beginTransaction();
        foreach ($orderedIds as $i => $id) {
            $stmt->execute([':id' => (int)$id, ':sort' => ($i + 1) * 10]);
        }
        $db->commit();
    }
}
