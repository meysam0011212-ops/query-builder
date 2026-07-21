<?php

namespace App\Services;

use App\Enum\ReportStatusEnum;
use App\Events\ReportEvent;
use App\Jobs\GenerateReport;
use App\Models\Query;
use App\Models\Report;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class QueryBuilderService
{
    private array $config;
    private string $query;
    private array $tableAliases = [];

    public function __construct()
    {
        $this->config = config('query_builder');
    }

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Returns the list of allowed sources for the frontend.
     */
    public function getAvailableSources(): array
    {
        $sources = [];

        foreach ($this->config['sources'] as $tableName => $definition) {
            $columns = [];
            foreach ($definition['columns'] as $colName => $colDef) {
                $columns[] = [
                    'name'  => $colName,
                    'label' => $colDef['label'],
                    'type'  => $colDef['type'],
                ];
            }

            $sources[] = [
                'name'    => $tableName,
                'label'   => $definition['label'],
                'type'    => $definition['type'],
                'columns' => $columns,
            ];
        }

        return $sources;
    }

    /**
     * Returns metadata (operators, joinTypes) for the frontend.
     */
    public function getMetadata(): array
    {
        $operators = [];
        foreach ($this->config['operators'] as $type => $ops) {
            foreach ($ops as $op => $label) {
                $operators[$type][] = ['value' => $op, 'label' => $label];
            }
        }

        $joinTypes = array_map(fn($j) => ['value' => $j, 'label' => $j], $this->config['join_types']);

        return [
            'operators'   => $operators,
            'join_types'  => $joinTypes,
            'max_joins'   => $this->config['max_joins'],
        ];
    }

    public function getDefaultPerPage(): int
    {
        return $this->config['max_result_rows'] ?? 100;
    }

    public function columnValues(string $source, string $column, ?string $search = null, int $limit = 50, int $page = 1, array $filters = []): array
    {
        $this->assertAllowedSource($source);
        $this->assertAllowedColumn($source, $column);

        $table = $this->quoteIdentifier($source);
        $col   = $this->quoteIdentifier($column);

        $bindings = [];
        $where = "{$col} IS NOT NULL";

        if ($search !== null && $search !== '') {
            $where .= " AND {$col} LIKE ?";
            $bindings[] = '%' . $search . '%';
        }

        foreach ($filters as $filter) {
            $filterSource = $filter['source'] ?? null;
            $filterColumn = $filter['column'] ?? null;
            $filterOp     = $filter['operator'] ?? null;
            $filterValue  = $filter['value'] ?? null;

            if (!$filterSource || !$filterColumn || !$filterOp || $filterValue === null || $filterValue === '') {
                continue;
            }

            if (!array_key_exists($filterSource, $this->config['sources'])) {
                continue;
            }
            if (!array_key_exists($filterColumn, $this->config['sources'][$filterSource]['columns'])) {
                continue;
            }

            $filterCol = $this->quoteIdentifier($filterSource) . '.' . $this->quoteIdentifier($filterColumn);
            [$condSql, $condBindings] = $this->buildCondition($filterCol, strtoupper($filterOp), $filterValue);
            $where .= " AND {$condSql}";
            $bindings = array_merge($bindings, $condBindings);
        }

        $countSql = "SELECT COUNT(DISTINCT {$col}) AS total FROM {$table} WHERE {$where}";
        $countRow = DB::connection('mysql2')->selectOne($countSql, $bindings);
        $total = (int) ($countRow->total ?? 0);

        $offset = max(0, ($page - 1) * $limit);
        $sql = "SELECT DISTINCT {$col} AS `value` FROM {$table} WHERE {$where} ORDER BY {$col} ASC LIMIT {$limit} OFFSET {$offset}";
        $rows = DB::connection('mysql2')->select($sql, $bindings);

        $values = array_map(fn ($row) => [
            'value' => $row->value,
            'label' => $row->value,
        ], $rows);

        $totalPages = max(1, (int) ceil($total / $limit));

        return [
            'values' => $values,
            'pagination' => [
                'current_page' => $page,
                'total_pages'  => $totalPages,
                'total_items'  => $total,
                'per_page'     => $limit,
            ],
        ];
    }

    public function save(array $dsl, int $userId, ?int $queryId = null): Query
    {
        $this->validate($dsl['query']);

        if ($queryId) {
            $query = Query::query()
                ->where('user_id', $userId)
                ->find($queryId);

            if (Gate::denies('update-query', $query)) {
                abort(403);
            }

            if ($query) {
                $query->fill([
                    'title'    => $dsl['title'],
                    'query'    => $dsl['query'],
                    'sources'  => $this->getAvailableSources(),
                    'metadata' => $this->getMetadata(),
                ]);
                $query->save();

                return $query;
            }
        }

        return Query::query()->create([
            'user_id'  => $userId,
            'title'    => $dsl['title'],
            'query'    => $dsl['query'],
            'sources'  => $this->getAvailableSources(),
            'metadata' => $this->getMetadata(),
        ]);
    }

    public function updateTitle(int $userId, int $queryId, string $title): Query
    {
        $query = Query::query()
            ->where('user_id', $userId)
            ->find($queryId);

        if (Gate::denies('update-query', $query)) {
            abort(403);
        }

        $query->fill(['title' => $title]);
        $query->save();

        return $query;
    }

    public function deleteQuery(int $userId, int $queryId): bool
    {
        $query = Query::query()
            ->where('user_id', $userId)
            ->find($queryId);

        if (Gate::denies('delete-query', $query)) {
            abort(403);
        }

        return $query->delete();
    }

    public function export(array $dsl, int $userId, int $queryId): Report
    {
        try {
            $this->validate($dsl);

            $countRows = $this->countResults($dsl);

            $report = Report::query()->create([
                'user_id' => $userId,
                'query_id' => $queryId,
                'status' => ReportStatusEnum::PENDING,
                'query'    => $dsl,
                'total_records'    => $countRows,
                'processed_records'    => 0,
            ]);

            $report = Report::query()->with(['user'])->find($report->id);

            event(new ReportEvent($report->asDTO()));

            GenerateReport::dispatch($report);

            return $report;

        } catch (\Throwable $e) {
            dd($e->getMessage(), $e->getFile(), $e->getLine(), $e->getCode(), $e->getTraceAsString());
        }
    }

    /**
     * Returns saved queries for the UI.
     */
    public function getSavedQueries(): array
    {
        return Query::query()
            ->with('user')
            ->latest()
            ->get(['id', 'user_id', 'title', 'query', 'created_at', 'updated_at'])
            ->map(fn (Query $query) => [
                'id'         => $query->id,
                'user_id'    => $query->user_id,
                'title'      => $query->title,
                'query'      => $query->query,
                'user_name'  => $query->user?->name,
                'created_at' => $query->created_at?->toIso8601String(),
                'updated_at' => $query->updated_at?->toIso8601String(),
            ])
            ->all();
    }

    public function searchSavedQueries(int $userId, string $term): array
    {
        $query = Query::query()
            ->where('user_id', $userId)
            ->where('title', 'like', '%' . $term . '%')
            ->with('user')
            ->latest();

        if ($term === '') {
            return $this->getSavedQueries($userId);
        }

        return $query->get(['id', 'user_id', 'title', 'query', 'created_at', 'updated_at'])
            ->map(fn (Query $query) => [
                'id'         => $query->id,
                'user_id'    => $query->user_id,
                'title'      => $query->title,
                'query'      => $query->query,
                'user_name'  => $query->user?->name,
                'created_at' => $query->created_at?->toIso8601String(),
                'updated_at' => $query->updated_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * Validates and executes the DSL query.
     *
     * @throws \InvalidArgumentException on invalid input
     * @return array{rows: array, total: int}
     */
    public function execute(array $dsl, int $page = 1, int $perPage = null): array
    {
        $this->validate($dsl);

        if ($perPage) {
            $perPage = min(50, $this->config['max_result_rows']);
            $perPage = max(1, min($perPage, $this->config['max_result_rows']));
            $offset = max(0, ($page - 1) * $perPage);
        } else{
            $offset = null;
        }

        [$sql, $bindings] = $this->buildSql($dsl, $perPage, $offset);

        Log::debug('sql', [
            'sql' => $sql,
            'bindings' => $bindings
        ]);

        Log::debug('Before query', [
            'memory' => memory_get_usage(true)
        ]);
        $rows = DB::connection('mysql2')->select($sql, $bindings);
        Log::debug('After query', [
            'memory' => memory_get_usage(true)
        ]);

//        $data = array_map(fn($row) => (array) $row, $rows);
//
//        $total = $this->countResults($dsl);

        return [
            'rows'    => $rows,
            'total'   => $this->countResults($dsl),
            'raw_sql' => $this->interpolateBindings($sql, $bindings),
        ];
    }

    public function exportRows(array $dsl, ?Report $report = null): \Generator
    {
        $this->validate($dsl);

        [$sql, $bindings] = $this->buildSql($dsl, null, null);

        Log::info('generated sql', ['sql' => $sql, 'bindings' => $bindings]);

        $pdo = DB::connection('mysql2')->getPdo();
        $pdo->setAttribute(
            \PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,
            false
        );

        $stmt = $pdo->prepare($sql);
        $stmt->execute($bindings);

        Log::debug($sql, $bindings);

        $count = 0;

        Log::debug(sprintf('Report %s: total_records=%d', $report?->id, $report?->total_records));

        $onePercent = $report->total_records > 100 ? intval($report->total_records / 100) : 10;

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $count++;

            if ($count % $onePercent === 0) {
                if ($report) {
                    $report->processed_records = $count;
                    $report->save();
                    Log::debug('Report Payload', ($report->asDTO()->toArray()));
                    event(new ReportEvent($report->asDTO()));
                }
            }

//            $row['x'] = $count;
//            Log::info('row value::'.gettype($row), $row);

            yield $row;
        }
    }

    public function countResults(array $dsl): int
    {
        [$sql, $bindings] = $this->buildCountSql($dsl);
        $countRow = DB::connection('mysql2')->selectOne($sql, $bindings);

        return (int) ($countRow->total ?? array_values((array) $countRow)[0] ?? 0);
    }

    private function buildCountSql(array $dsl): array
    {
        $bindings = [];

        $this->buildTableAliases($dsl);

        $from = $this->quoteIdentifier($this->getAlias($dsl['from']));
        [$joinSql, $joinBindings] = $this->buildJoins($dsl['joins'] ?? []);
        [$whereSql, $whereBindings] = $this->buildWhere($dsl['conditions'] ?? []);

        $bindings = array_merge($bindings, $joinBindings, $whereBindings);

        $groupBy = $dsl['group_by'] ?? [];

        if (!empty($groupBy)) {
            [$innerSql, $innerBindings] = $this->buildSql($dsl, null, null);
            $bindings = $innerBindings;
            $sql = "SELECT COUNT(*) as total FROM ({$innerSql}) AS __groupby_count";
        } else {
            $sql = "SELECT COUNT(*) as total FROM {$from}";

            if ($joinSql) {
                $sql .= " {$joinSql}";
            }

            if ($whereSql) {
                $sql .= " WHERE {$whereSql}";
            }
        }

        return [$sql, $bindings];
    }

    private function buildSql(array $dsl, ?int $limit = null, ?int $offset = null): array
    {
        $bindings = [];

        $this->buildTableAliases($dsl);

        // SELECT
        $selectParts = $this->buildSelect($dsl);

        // FROM
        $from = $this->quoteIdentifier($this->getAlias($dsl['from']));

        // JOINs
        [$joinSql, $joinBindings] = $this->buildJoins($dsl['joins'] ?? []);
        $bindings = array_merge($bindings, $joinBindings);

        // WHERE
        [$whereSql, $whereBindings] = $this->buildWhere($dsl['conditions'] ?? []);
        $bindings = array_merge($bindings, $whereBindings);

        // ORDER BY
        $orderSql = $this->buildOrderBy($dsl['order_by'] ?? null);

        // GROUP BY
        $groupSql = $this->buildGroupBy($dsl['group_by'] ?? []);

        // HAVING
        $havingSql = $this->buildHaving($dsl['having'] ?? []);

        // Assemble
        $sql = "SELECT {$selectParts} FROM {$from}";

        if ($joinSql) {
            $sql .= " {$joinSql}";
        }

        if ($whereSql) {
            $sql .= " WHERE {$whereSql}";
        }

        if ($groupSql) {
            $sql .= " GROUP BY {$groupSql}";
        }

        if ($havingSql) {
            $sql .= " HAVING {$havingSql}";
            $havingBindings = array_map(fn ($cond) => $cond['value'] ?? '', $dsl['having'] ?? []);
            $bindings = array_merge($bindings, $havingBindings);
        }

        if ($orderSql) {
            $sql .= " ORDER BY {$orderSql}";
        }

        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit;
            if ($offset !== null && $offset > 0) {
                $sql .= ' OFFSET ' . (int) $offset;
            }
        }

        return [$sql, $bindings];
    }

    // -------------------------------------------------------------------------
    // Validation
    // -------------------------------------------------------------------------

    private function validate(array $dsl): void
    {
        // Validate main source
        $this->assertAllowedSource($dsl['from'] ?? null);

        // Validate selected columns
        if (!empty($dsl['select'])) {
            foreach ($dsl['select'] as $item) {
                $this->assertAllowedColumn($item['source'], $item['column']);
                $agg = strtoupper($item['aggregate'] ?? '');
                if ($agg && !in_array($agg, self::ALLOWED_AGGREGATES, true)) {
                    throw new \InvalidArgumentException("Aggregate function '{$agg}' is not allowed.");
                }
            }
        }

        // Validate JOIN count and type
        $joins = $dsl['joins'] ?? [];
        if (count($joins) > $this->config['max_joins']) {
            throw new \InvalidArgumentException(
                "Maximum allowed JOIN count is {$this->config['max_joins']}."
            );
        }

        foreach ($joins as $join) {
            $this->assertAllowedJoinType($join['type'] ?? '');
            $this->assertAllowedSource($join['source'] ?? null);
        }

        // Validate conditions count
        $conditions = $dsl['conditions'] ?? [];
        $totalConditions = $this->countConditions($conditions);
        if ($totalConditions > $this->config['max_conditions']) {
            throw new \InvalidArgumentException(
                "Maximum allowed condition count is {$this->config['max_conditions']}."
            );
        }

        $this->validateConditions($conditions);

        // Validate ORDER BY
        if (!empty($dsl['order_by'])) {
            $this->assertAllowedColumn($dsl['order_by']['source'], $dsl['order_by']['column']);
            if (!in_array(strtoupper($dsl['order_by']['direction'] ?? 'ASC'), ['ASC', 'DESC'])) {
                throw new \InvalidArgumentException('Sort direction must be ASC or DESC.');
            }
            $agg = strtoupper($dsl['order_by']['aggregate'] ?? '');
            if ($agg && !in_array($agg, self::ALLOWED_AGGREGATES, true)) {
                throw new \InvalidArgumentException("Aggregate function '{$agg}' is not allowed in ORDER BY.");
            }
        }

        // Validate GROUP BY
        if (!empty($dsl['group_by'])) {
            foreach ($dsl['group_by'] as $item) {
                $this->assertAllowedColumn($item['source'], $item['column']);
            }
        }

        // Validate HAVING
        if (!empty($dsl['having'])) {
            $allowedHavingOps = ['=', '!=', '>', '<', '>=', '<=', 'LIKE', 'NOT LIKE'];
            foreach ($dsl['having'] as $cond) {
                $agg = strtoupper($cond['aggregate'] ?? '');
                if (!in_array($agg, self::ALLOWED_AGGREGATES, true)) {
                    throw new \InvalidArgumentException("Aggregate function '{$agg}' is not allowed in HAVING.");
                }
                if (($cond['column'] ?? '') !== '*') {
                    $this->assertAllowedColumn($cond['source'], $cond['column']);
                }
                $op = strtoupper($cond['operator'] ?? '');
                if (!in_array($op, array_map('strtoupper', $allowedHavingOps))) {
                    throw new \InvalidArgumentException("Operator '{$op}' is not allowed in HAVING.");
                }
            }
        }
    }

    private function assertAllowedSource(?string $source): void
    {
        if (!$source || !array_key_exists($source, $this->config['sources'])) {
            throw new \InvalidArgumentException("Source \"{$source}\" is not allowed.");
        }
    }

    private function assertAllowedColumn(string $source, string $column): void
    {
        $this->assertAllowedSource($source);

        if (!array_key_exists($column, $this->config['sources'][$source]['columns'])) {
            throw new \InvalidArgumentException("Column \"{$column}\" in \"{$source}\" is not allowed.");
        }
    }

    private function assertAllowedJoinType(string $type): void
    {
        if (!in_array(strtoupper($type), $this->config['join_types'])) {
            throw new \InvalidArgumentException("Join type \"{$type}\" is not allowed.");
        }
    }

    private function assertAllowedOperator(string $source, string $column, string $operator): void
    {
        $colType   = $this->config['sources'][$source]['columns'][$column]['type'];
        $allowedOps = array_keys($this->config['operators'][$colType] ?? []);

        if (!in_array(strtoupper($operator), array_map('strtoupper', $allowedOps))) {
            throw new \InvalidArgumentException(
                "Operator \"{$operator}\" is not allowed for column \"{$column}\"."
            );
        }
    }

    private function buildTitle(array $dsl): string
    {
        $parts = [$this->getSourceLabel($dsl['from'] ?? null)];

        if (!empty($dsl['select'])) {
            $selectLabels = array_map(
                fn (array $item) => $this->getColumnLabel($item['source'] ?? null, $item['column'] ?? null),
                array_slice($dsl['select'], 0, 3)
            );

            $selectLabels = array_filter($selectLabels, fn ($label) => $label !== '');
            if ($selectLabels) {
                $parts[] = implode(', ', $selectLabels);
            }
        }

        return Str::limit(implode(' - ', array_filter($parts)), 80, '');
    }

    private function getSourceLabel(?string $source): string
    {
        return $this->config['sources'][$source]['label'] ?? ($source ?: 'Query');
    }

    private function getColumnLabel(?string $source, ?string $column): string
    {
        if (!$source || !$column) {
            return '';
        }

        return $this->config['sources'][$source]['columns'][$column]['label'] ?? $column;
    }

    // -------------------------------------------------------------------------
    // SQL Builder
    // -------------------------------------------------------------------------

    private const ALLOWED_AGGREGATES = [
        'AVG', 'BIT_AND', 'BIT_OR', 'BIT_XOR',
        'COUNT', 'COUNT DISTINCT',
        'GROUP_CONCAT', 'JSON_ARRAYAGG', 'JSON_OBJECTAGG',
        'MAX', 'MIN', 'STD', 'STDDEV', 'STDDEV_POP', 'STDDEV_SAMP',
        'SUM', 'VAR_POP', 'VAR_SAMP', 'VARIANCE',
    ];

    private function buildSelect(array $dsl): string
    {
        $select = $dsl['select'] ?? [];

        if (empty($select)) {
            throw new \InvalidArgumentException('Please specify column names.');
        }

        $parts = [];
        $usedAliases = [];
        $columnNames = [];

        foreach ($select as $item) {
            $columnNames[] = strtolower($item['column'] ?? '');
        }

        $duplicateColumns = array_filter(array_count_values($columnNames), fn ($count) => $count > 1);

        foreach ($select as $item) {
            $source    = $item['source'] ?? '';
            $column    = $item['column'] ?? '';
            $aggregate = strtoupper($item['aggregate'] ?? '');
            $occurrence = (int) ($item['occurrence'] ?? 0);
            $col       = $this->quoteIdentifier($this->getAlias($source, $occurrence)) . '.' . $this->quoteIdentifier($column);
            $alias     = $item['alias'] ?? null;

            if ($aggregate && in_array($aggregate, self::ALLOWED_AGGREGATES, true)) {
                if ($aggregate === 'COUNT DISTINCT') {
                    $col = "COUNT(DISTINCT {$col})";
                } else {
                    $col = "{$aggregate}({$col})";
                }

                if (!$alias) {
                    $aggSlug = str_replace(' ', '_', strtolower($aggregate));
                    $baseAlias = $aggSlug . '_' . $this->normalizeAliasSegment($source) . '_' . $this->normalizeAliasSegment($column);
                    $alias = $this->makeUniqueAlias($baseAlias, $usedAliases);
                }
            } elseif (!$alias && array_key_exists(strtolower($column), $duplicateColumns)) {
                $baseAlias = $this->normalizeAliasSegment($source) . '_' . $this->normalizeAliasSegment($column);
                $alias = $this->makeUniqueAlias($baseAlias, $usedAliases);
            }

            $parts[] = $alias
                ? "{$col} AS " . $this->quoteIdentifier($alias)
                : $col;
            $usedAliases[] = $alias;
        }

        return implode(', ', $parts);
    }

    private function buildJoins(array $joins): array
    {
        $parts    = [];
        $bindings = [];
        $joinOccurrences = [];

        foreach ($joins as $i => $join) {
            $type      = strtoupper($join['type']);
            $realTable = $this->quoteIdentifier($join['source']);
            $alias     = $this->getJoinAlias($join['source'], $i, $joins);

            if ($alias !== $join['source']) {
                $tableSql = "{$realTable} AS " . $this->quoteIdentifier($alias);
            } else {
                $tableSql = $realTable;
            }

            // Resolve left source occurrence
            $leftSource = $join['on']['left_source'];
            $leftOccurrence = (int) ($join['on']['left_occurrence'] ?? $joinOccurrences[$leftSource] ?? 0);
            $leftCol   = $this->quoteIdentifier($this->getAlias($leftSource, $leftOccurrence))  . '.' . $this->quoteIdentifier($join['on']['left_column']);

            // Track and resolve right source occurrence (the join target)
            $rightSource = $join['source'];
            $joinOccurrences[$rightSource] = ($joinOccurrences[$rightSource] ?? -1) + 1;
            $rightOccurrence = (int) ($join['on']['right_occurrence'] ?? $joinOccurrences[$rightSource]);
            $rightCol  = $this->quoteIdentifier($alias) . '.' . $this->quoteIdentifier($join['on']['right_column']);

            $parts[] = "{$type} {$tableSql} ON {$leftCol} = {$rightCol}";
        }

        return [implode(' ', $parts), $bindings];
    }

    private function buildWhere(array $conditions): array
    {
        if (empty($conditions)) {
            return ['', []];
        }

        return $this->buildConditionItems($conditions);
    }

    private function buildConditionItems(array $items): array
    {
        $parts    = [];
        $bindings = [];

        foreach ($items as $index => $item) {
            if (isset($item['group'])) {
                [$groupSql, $groupBindings] = $this->buildConditionItems($item['group']);
                if ($groupSql !== '') {
                    $logic  = ($index === 0) ? '' : strtoupper($item['logic'] ?? 'AND');
                    $prefix = $logic ? "{$logic} " : '';
                    $parts[]    = "{$prefix}({$groupSql})";
                    $bindings   = array_merge($bindings, $groupBindings);
                }
            } else {
                $source    = $item['source'] ?? '';
                $occurrence = (int) ($item['occurrence'] ?? 0);
                $col      = $this->quoteIdentifier($this->getAlias($source, $occurrence)) . '.' . $this->quoteIdentifier($item['column']);
                $operator = strtoupper($item['operator']);
                $value    = $item['value'];
                $logic    = ($index === 0) ? '' : strtoupper($item['logic'] ?? 'AND');

                [$condSql, $condBindings] = $this->buildCondition($col, $operator, $value);

                $prefix  = $logic ? "{$logic} " : '';
                $parts[] = "{$prefix}{$condSql}";
                $bindings = array_merge($bindings, $condBindings);
            }
        }

        return [implode(' ', $parts), $bindings];
    }

    private function buildCondition(string $col, string $operator, mixed $value): array
    {
        return match ($operator) {
            'LIKE', 'NOT LIKE' => [
                "{$col} {$operator} ?",
                ['%' . $value . '%'],
            ],
            'BETWEEN' => [
                "{$col} BETWEEN ? AND ?",
                [$value['from'], $value['to']],
            ],
            'IN' => [
                "{$col} IN (" . implode(',', array_fill(0, count((array)$value), '?')) . ")",
                array_values((array)$value),
            ],
            default => [
                "{$col} {$operator} ?",
                [$value],
            ],
        };
    }

    private function countConditions(array $items): int
    {
        $count = 0;
        foreach ($items as $item) {
            if (isset($item['group'])) {
                $count += $this->countConditions($item['group']);
            } else {
                $count++;
            }
        }
        return $count;
    }

    private function validateConditions(array $items): void
    {
        foreach ($items as $item) {
            if (isset($item['group'])) {
                $this->validateConditions($item['group']);
            } else {
                $this->assertAllowedColumn($item['source'], $item['column']);
                $this->assertAllowedOperator($item['source'], $item['column'], $item['operator']);
            }
        }
    }

    private function buildOrderBy(?array $orderBy): string
    {
        if (!$orderBy) {
            return '';
        }

        $aggregate  = strtoupper($orderBy['aggregate'] ?? '');
        $occurrence = (int) ($orderBy['occurrence'] ?? 0);
        $col        = $this->quoteIdentifier($this->getAlias($orderBy['source'], $occurrence)) . '.' . $this->quoteIdentifier($orderBy['column']);
        $direction = strtoupper($orderBy['direction'] ?? 'ASC');

        if ($aggregate && in_array($aggregate, self::ALLOWED_AGGREGATES, true)) {
            if ($aggregate === 'COUNT DISTINCT') {
                $expr = "COUNT(DISTINCT {$col})";
            } else {
                $expr = "{$aggregate}({$col})";
            }
        } else {
            $expr = $col;
        }

        return "{$expr} {$direction}";
    }

    private function buildGroupBy(array $groupBy): string
    {
        if (empty($groupBy)) {
            return '';
        }

        $parts = [];
        foreach ($groupBy as $item) {
            $occurrence = (int) ($item['occurrence'] ?? 0);
            $parts[] = $this->quoteIdentifier($this->getAlias($item['source'], $occurrence)) . '.' . $this->quoteIdentifier($item['column']);
        }

        return implode(', ', $parts);
    }

    private function buildHaving(array $having): string
    {
        if (empty($having)) {
            return '';
        }

        $parts = [];
        foreach ($having as $index => $cond) {
            $aggregate = strtoupper($cond['aggregate'] ?? '');
            $column    = $cond['column'] ?? '';
            $operator  = strtoupper($cond['operator'] ?? '=');
            $value     = $cond['value'] ?? '';

            if ($column === '*') {
                $expr = "{$aggregate}(*)";
            } elseif ($aggregate === 'COUNT DISTINCT') {
                $occurrence = (int) ($cond['occurrence'] ?? 0);
                $col = $this->quoteIdentifier($this->getAlias($cond['source'], $occurrence)) . '.' . $this->quoteIdentifier($column);
                $expr = "COUNT(DISTINCT {$col})";
            } else {
                $occurrence = (int) ($cond['occurrence'] ?? 0);
                $col = $this->quoteIdentifier($this->getAlias($cond['source'], $occurrence)) . '.' . $this->quoteIdentifier($column);
                $expr = "{$aggregate}({$col})";
            }

            $logic = ($index === 0) ? '' : ' AND ';
            $parts[] = "{$logic}{$expr} {$operator} ?";
        }

        return implode('', $parts);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function buildTableAliases(array $dsl): void
    {
        $this->tableAliases = [];

        $sources = [$dsl['from']];
        foreach ($dsl['joins'] ?? [] as $join) {
            $sources[] = $join['source'];
        }

        $counts = array_count_values($sources);
        $seen   = [];

        foreach ($sources as $source) {
            $seen[$source] = ($seen[$source] ?? 0) + 1;
            if ($counts[$source] > 1) {
                $this->tableAliases[$source][] = [
                    'occurrence' => $seen[$source],
                    'alias'      => $seen[$source] === 1 ? $source : $source . '_j' . ($seen[$source] - 1),
                ];
            }
        }
    }

    private function getAlias(string $source, int $occurrence = 0): string
    {
        if (!isset($this->tableAliases[$source])) {
            return $source;
        }

        $entries = $this->tableAliases[$source];

        if (count($entries) === 1) {
            return $entries[0]['alias'];
        }

        // Multiple occurrences — resolve by occurrence index (0-based)
        $target = $occurrence + 1; // internal occurrence is 1-based
        foreach ($entries as $entry) {
            if ($entry['occurrence'] === $target) {
                return $entry['alias'];
            }
        }

        return $source;
    }

    private function getJoinAlias(string $source, int $joinIndex, array $joins): string
    {
        if (!isset($this->tableAliases[$source])) {
            return $source;
        }

        $entries = $this->tableAliases[$source];
        if (count($entries) <= 1) {
            return $source;
        }

        $joinCount = count(array_filter(
            array_map(fn($j) => $j['source'], array_slice($joins, 0, $joinIndex + 1)),
            fn($s) => $s === $source
        ));
        $occurrence = 1 + $joinCount;

        foreach ($entries as $entry) {
            if ($entry['occurrence'] === $occurrence) {
                return $entry['alias'];
            }
        }

        return $source;
    }

    private function normalizeAliasSegment(string $value): string
    {
        $normalized = preg_replace('/[^a-zA-Z0-9]+/', '_', $value) ?? '';
        $normalized = trim($normalized, '_');

        return $normalized !== '' ? $normalized : 'column';
    }

    private function makeUniqueAlias(string $baseAlias, array &$usedAliases): string
    {
        $alias = $baseAlias;
        $counter = 1;

        while (in_array($alias, $usedAliases, true)) {
            $alias = $baseAlias . '_' . $counter;
            $counter++;
        }

        return $alias;
    }

    public function buildRawSql(array $dsl, ?int $limit = null, ?int $offset = null): string
    {
        $this->validate($dsl);

        [$sql, $bindings] = $this->buildSql($dsl, $limit, $offset);

        return $this->interpolateBindings($sql, $bindings);
    }

    private function interpolateBindings(string $sql, array $bindings): string
    {
        $i = 0;
        return preg_replace_callback('/\?/', function () use (&$i, $bindings) {
            if (!array_key_exists($i, $bindings)) {
                return '?';
            }
            $value = $bindings[$i];
            $i++;
            if ($value === null) {
                return 'NULL';
            }
            if (is_int($value) || is_float($value)) {
                return (string) $value;
            }
            return "'" . addslashes((string) $value) . "'";
        }, $sql);
    }

    private function quoteIdentifier(string $name): string
    {
        // Only letters, numbers, and underscores are allowed
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            throw new \InvalidArgumentException("Invalid identifier: \"{$name}\"");
        }

        return "`{$name}`";
    }
}
