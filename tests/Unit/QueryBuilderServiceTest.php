<?php

use App\Services\QueryBuilderService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config([
        'database.connections.mysql2' => [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ],
    ]);

    DB::purge('mysql2');

    Schema::connection('mysql2')->create('players', function (Blueprint $table) {
        $table->id();
        $table->string('first_name');
        $table->string('last_name');
        $table->string('sex');
        $table->date('birth_date')->nullable();
        $table->timestamps();
    });

    Schema::connection('mysql2')->create('teams', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    DB::connection('mysql2')->table('players')->insert([
        ['first_name' => 'Mohammad', 'last_name' => 'Hoseini',  'sex' => 'M', 'birth_date' => '1990-01-15', 'created_at' => now(), 'updated_at' => now()],
        ['first_name' => 'Ali',      'last_name' => 'Rezaei',   'sex' => 'M', 'birth_date' => '1985-06-20', 'created_at' => now(), 'updated_at' => now()],
        ['first_name' => 'Sara',     'last_name' => 'Ahmadi',   'sex' => 'F', 'birth_date' => '1992-03-10', 'created_at' => now(), 'updated_at' => now()],
        ['first_name' => 'Mohammad', 'last_name' => 'Karimi',   'sex' => 'M', 'birth_date' => '1988-11-05', 'created_at' => now(), 'updated_at' => now()],
        ['first_name' => 'Zahra',    'last_name' => 'Hosseini', 'sex' => 'F', 'birth_date' => null,         'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::connection('mysql2')->table('teams')->insert([
        ['name' => 'Team A', 'created_at' => now(), 'updated_at' => now()],
        ['name' => 'Team B', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $this->service = app(QueryBuilderService::class);
});

afterEach(function () {
    DB::purge('mysql2');
});

// ---------------------------------------------------------------------------
// buildSql — SELECT
// ---------------------------------------------------------------------------

it('builds correct SELECT sql for single column', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'first_name'],
        ],
    ];

    [$sql] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('SELECT `players`.`first_name`')
        ->and($sql)->toContain('FROM `players`');
});

it('builds correct SELECT with aggregate function', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'id', 'aggregate' => 'COUNT'],
        ],
    ];

    [$sql] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('COUNT(`players`.`id`)');
});

it('generates alias for duplicate column names across sources', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'id'],
            ['source' => 'teams', 'column' => 'id'],
        ],
    ];

    [$sql] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('`players`.`id` AS `players_id`')
        ->and($sql)->toContain('`teams`.`id` AS `teams_id`');
});

it('throws on empty select', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [],
    ];

    (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);
})->throws(\InvalidArgumentException::class, 'Please specify column names.');

// ---------------------------------------------------------------------------
// buildSql — WHERE conditions
// ---------------------------------------------------------------------------

it('builds WHERE clause with equals operator', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'first_name'],
        ],
        'conditions' => [
            ['source' => 'players', 'column' => 'sex', 'operator' => '=', 'value' => 'M', 'logic' => 'AND'],
        ],
    ];

    [$sql, $bindings] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('WHERE `players`.`sex` = ?')
        ->and($bindings)->toBe(['M']);
});

it('builds WHERE clause with LIKE operator wrapping value in %', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'first_name'],
        ],
        'conditions' => [
            ['source' => 'players', 'column' => 'first_name', 'operator' => 'LIKE', 'value' => 'Moh', 'logic' => 'AND'],
        ],
    ];

    [$sql, $bindings] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('WHERE `players`.`first_name` LIKE ?')
        ->and($bindings)->toBe(['%Moh%']);
});

it('builds WHERE clause with BETWEEN operator', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'id'],
        ],
        'conditions' => [
            ['source' => 'players', 'column' => 'id', 'operator' => 'BETWEEN', 'value' => ['from' => 1, 'to' => 3], 'logic' => 'AND'],
        ],
    ];

    [$sql, $bindings] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('WHERE `players`.`id` BETWEEN ? AND ?')
        ->and($bindings)->toBe([1, 3]);
});

it('builds WHERE clause with IN operator', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'id'],
        ],
        'conditions' => [
            ['source' => 'players', 'column' => 'sex', 'operator' => 'IN', 'value' => ['M', 'F'], 'logic' => 'AND'],
        ],
    ];

    [$sql, $bindings] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('`players`.`sex` IN (?,?)')
        ->and($bindings)->toBe(['M', 'F']);
});

it('builds multiple WHERE conditions with AND logic', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'id'],
        ],
        'conditions' => [
            ['source' => 'players', 'column' => 'sex', 'operator' => '=', 'value' => 'M', 'logic' => 'AND'],
            ['source' => 'players', 'column' => 'first_name', 'operator' => 'LIKE', 'value' => 'Moh', 'logic' => 'AND'],
        ],
    ];

    [$sql, $bindings] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('WHERE')
        ->and($sql)->toContain('AND')
        ->and($bindings)->toBe(['M', '%Moh%']);
});

it('builds WHERE conditions inside a group', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'id'],
        ],
        'conditions' => [
            [
                'group' => [
                    ['source' => 'players', 'column' => 'sex', 'operator' => '=', 'value' => 'M', 'logic' => 'OR'],
                    ['source' => 'players', 'column' => 'first_name', 'operator' => 'LIKE', 'value' => 'Ali', 'logic' => 'OR'],
                ],
                'logic' => 'AND',
            ],
        ],
    ];

    [$sql, $bindings] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('(')
        ->and($sql)->toContain('OR')
        ->and($bindings)->toBe(['M', '%Ali%']);
});

// ---------------------------------------------------------------------------
// buildSql — LIMIT / OFFSET
// ---------------------------------------------------------------------------

it('appends LIMIT and OFFSET to SQL', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'id'],
        ],
    ];

    [$sql] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, 10, 20);

    expect($sql)->toContain('LIMIT 10')
        ->and($sql)->toContain('OFFSET 20');
});

it('appends LIMIT without OFFSET when offset is 0', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'id'],
        ],
    ];

    [$sql] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, 10, 0);

    expect($sql)->toContain('LIMIT 10')
        ->and($sql)->not->toContain('OFFSET');
});

it('does not append LIMIT when limit is null', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'id'],
        ],
    ];

    [$sql] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->not->toContain('LIMIT')
        ->and($sql)->not->toContain('OFFSET');
});

// ---------------------------------------------------------------------------
// buildSql — ORDER BY / GROUP BY
// ---------------------------------------------------------------------------

it('builds ORDER BY clause', function () {
    $dsl = [
        'from'     => 'players',
        'select'   => [['source' => 'players', 'column' => 'id']],
        'order_by' => ['source' => 'players', 'column' => 'first_name', 'direction' => 'DESC'],
    ];

    [$sql] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('ORDER BY `players`.`first_name` DESC');
});

it('builds GROUP BY clause', function () {
    $dsl = [
        'from'     => 'players',
        'select'   => [['source' => 'players', 'column' => 'sex']],
        'group_by' => [['source' => 'players', 'column' => 'sex']],
    ];

    [$sql] = (new ReflectionMethod($this->service, 'buildSql'))
        ->invoke($this->service, $dsl, null, null);

    expect($sql)->toContain('GROUP BY `players`.`sex`');
});

// ---------------------------------------------------------------------------
// buildRawSql
// ---------------------------------------------------------------------------

it('interpolates bindings into raw SQL', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [['source' => 'players', 'column' => 'id']],
        'conditions' => [
            ['source' => 'players', 'column' => 'sex', 'operator' => '=', 'value' => 'M', 'logic' => 'AND'],
        ],
    ];

    $rawSql = $this->service->buildRawSql($dsl);

    expect($rawSql)->toContain("= 'M'")
        ->and($rawSql)->not->toContain('?');
});

it('interpolates BETWEEN bindings as numeric values', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [['source' => 'players', 'column' => 'id']],
        'conditions' => [
            ['source' => 'players', 'column' => 'id', 'operator' => 'BETWEEN', 'value' => ['from' => 1, 'to' => 5], 'logic' => 'AND'],
        ],
    ];

    $rawSql = $this->service->buildRawSql($dsl);

    expect($rawSql)->toContain('BETWEEN 1 AND 5')
        ->and($rawSql)->not->toContain('?');
});

it('interpolates NULL values correctly', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [['source' => 'players', 'column' => 'id']],
        'conditions' => [
            ['source' => 'players', 'column' => 'first_name', 'operator' => '=', 'value' => null, 'logic' => 'AND'],
        ],
    ];

    $rawSql = $this->service->buildRawSql($dsl);

    expect($rawSql)->toContain('= NULL');
});

// ---------------------------------------------------------------------------
// Validation
// ---------------------------------------------------------------------------

it('rejects disallowed source', function () {
    $dsl = [
        'from'   => 'nonexistent_table',
        'select' => [['source' => 'nonexistent_table', 'column' => 'id']],
    ];

    $this->service->buildRawSql($dsl);
})->throws(\InvalidArgumentException::class, 'not allowed');

it('rejects disallowed column', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [['source' => 'players', 'column' => 'nonexistent_column']],
    ];

    $this->service->buildRawSql($dsl);
})->throws(\InvalidArgumentException::class, 'not allowed');

it('rejects disallowed operator for column type', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [['source' => 'players', 'column' => 'id']],
        'conditions' => [
            ['source' => 'players', 'column' => 'id', 'operator' => 'LIKE', 'value' => 'test', 'logic' => 'AND'],
        ],
    ];

    $this->service->buildRawSql($dsl);
})->throws(\InvalidArgumentException::class, 'not allowed');

it('rejects exceeding max joins', function () {
    $joins = [];
    for ($i = 0; $i < 8; $i++) {
        $joins[] = [
            'type'   => 'LEFT JOIN',
            'source' => 'teams',
            'on'     => [
                'left_source'  => 'players',
                'left_column'  => 'id',
                'right_source' => 'teams',
                'right_column' => 'id',
            ],
        ];
    }

    $dsl = [
        'from'   => 'players',
        'select' => [['source' => 'players', 'column' => 'id']],
        'joins'  => $joins,
    ];

    $this->service->buildRawSql($dsl);
})->throws(\InvalidArgumentException::class, 'Maximum allowed JOIN');

// ---------------------------------------------------------------------------
// columnValues — requires mysql2 in-memory database
// ---------------------------------------------------------------------------

it('returns distinct non-null values for a column', function () {
    $result = $this->service->columnValues('players', 'first_name');

    expect($result['values'])->not->toBeEmpty()
        ->and($result['pagination']['total_items'])->toBe(4);

    $names = array_column($result['values'], 'value');
    expect($names)->toContain('Mohammad')
        ->and($names)->toContain('Ali')
        ->and($names)->toContain('Sara');
});

it('filters out null values', function () {
    $result = $this->service->columnValues('players', 'birth_date');

    $values = array_column($result['values'], 'value');
    expect($values)->not->toContain(null);
    expect($result['pagination']['total_items'])->toBe(4);
});

it('searches values with LIKE', function () {
    $result = $this->service->columnValues('players', 'first_name', 'Moh');

    expect($result['values'])->toHaveCount(1)
        ->and($result['pagination']['total_items'])->toBe(1);

    $names = array_column($result['values'], 'value');
    expect($names)->toContain('Mohammad')
        ->and($names)->not->toContain('Ali');
});

it('paginates results correctly', function () {
    $page1 = $this->service->columnValues('players', 'first_name', null, 2, 1);

    expect($page1['values'])->toHaveCount(2)
        ->and($page1['pagination']['current_page'])->toBe(1)
        ->and($page1['pagination']['total_pages'])->toBe(2)
        ->and($page1['pagination']['total_items'])->toBe(4);

    $page2 = $this->service->columnValues('players', 'first_name', null, 2, 2);

    expect($page2['values'])->toHaveCount(2)
        ->and($page2['pagination']['current_page'])->toBe(2);
});

it('applies contextual filters', function () {
    $result = $this->service->columnValues('players', 'first_name', null, 50, 1, [
        ['source' => 'players', 'column' => 'sex', 'operator' => '=', 'value' => 'F'],
    ]);

    expect($result['pagination']['total_items'])->toBe(2);

    $names = array_column($result['values'], 'value');
    expect($names)->toContain('Sara')
        ->and($names)->toContain('Zahra')
        ->and($names)->not->toContain('Mohammad');
});

it('rejects column values for disallowed source', function () {
    $this->service->columnValues('nonexistent', 'col');
})->throws(\InvalidArgumentException::class, 'not allowed');

it('rejects column values for disallowed column', function () {
    $this->service->columnValues('players', 'nonexistent_column');
})->throws(\InvalidArgumentException::class, 'not allowed');

// ---------------------------------------------------------------------------
// getAvailableSources / getMetadata
// ---------------------------------------------------------------------------

it('returns available sources', function () {
    $sources = $this->service->getAvailableSources();

    expect($sources)->not->toBeEmpty();

    $names = array_column($sources, 'name');
    expect($names)->toContain('players')
        ->and($names)->toContain('teams');
});

it('returns metadata with operators and join types', function () {
    $metadata = $this->service->getMetadata();

    expect($metadata['operators'])->not->toBeEmpty()
        ->and($metadata['join_types'])->not->toBeEmpty()
        ->and($metadata['max_joins'])->toBeGreaterThan(0);
});

// ---------------------------------------------------------------------------
// Self-join: occurrence-based alias resolution
// ---------------------------------------------------------------------------

it('builds correct self-join SQL with occurrence', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'first_name', 'occurrence' => 0],
            ['source' => 'players', 'column' => 'id',         'occurrence' => 1],
        ],
        'joins' => [
            [
                'type'   => 'LEFT JOIN',
                'source' => 'players',
                'on'     => [
                    'left_source'  => 'players',
                    'left_column'  => 'id',
                    'right_source' => 'players',
                    'right_column' => 'id',
                ],
            ],
        ],
    ];

    $sql = $this->service->buildRawSql($dsl);

    // FROM players should be bare (first occurrence, no alias needed)
    expect($sql)->toContain('FROM `players`')
        // JOIN should use alias
        ->and($sql)->toContain('LEFT JOIN `players` AS `players_j1`')
        // SELECT should qualify columns with correct aliases
        ->and($sql)->toContain('`players`.`first_name`')
        ->and($sql)->toContain('`players_j1`.`id`')
        // ON clause should use correct aliases
        ->and($sql)->toContain('`players`.`id` = `players_j1`.`id`');
});

it('builds correct self-join SQL with occurrence in conditions', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'first_name', 'occurrence' => 0],
        ],
        'joins' => [
            [
                'type'   => 'LEFT JOIN',
                'source' => 'players',
                'on'     => [
                    'left_source'  => 'players',
                    'left_column'  => 'id',
                    'right_source' => 'players',
                    'right_column' => 'id',
                ],
            ],
        ],
        'conditions' => [
            [
                'source'     => 'players',
                'column'     => 'first_name',
                'operator'   => '=',
                'value'      => 'Ali',
                'occurrence' => 0,
            ],
            [
                'source'     => 'players',
                'column'     => 'sex',
                'operator'   => '=',
                'value'      => 'M',
                'occurrence' => 1,
                'logic'      => 'AND',
            ],
        ],
    ];

    $sql = $this->service->buildRawSql($dsl);

    // WHERE should reference correct aliases
    expect($sql)->toContain('`players`.`first_name` =')
        ->and($sql)->toContain('`players_j1`.`sex` =');
});

it('auto-detects occurrences when occurrence is not provided', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'first_name'],
            ['source' => 'players', 'column' => 'id'],
        ],
        'joins' => [
            [
                'type'   => 'LEFT JOIN',
                'source' => 'players',
                'on'     => [
                    'left_source'  => 'players',
                    'left_column'  => 'id',
                    'right_source' => 'players',
                    'right_column' => 'id',
                ],
            ],
        ],
    ];

    $sql = $this->service->buildRawSql($dsl);

    // Without explicit occurrence, first reference should use base name
    expect($sql)->toContain('`players`.`first_name`')
        ->and($sql)->toContain('`players`.`id`');
});

it('handles self-join with GROUP BY and occurrence', function () {
    $dsl = [
        'from'   => 'players',
        'select' => [
            ['source' => 'players', 'column' => 'first_name', 'occurrence' => 0],
            ['source' => 'players', 'column' => 'id',         'occurrence' => 1, 'aggregate' => 'COUNT'],
        ],
        'joins' => [
            [
                'type'   => 'LEFT JOIN',
                'source' => 'players',
                'on'     => [
                    'left_source'  => 'players',
                    'left_column'  => 'id',
                    'right_source' => 'players',
                    'right_column' => 'id',
                ],
            ],
        ],
        'group_by' => [
            ['source' => 'players', 'column' => 'first_name', 'occurrence' => 0],
        ],
    ];

    $sql = $this->service->buildRawSql($dsl);

    expect($sql)->toContain('GROUP BY `players`.`first_name`')
        ->and($sql)->toContain('COUNT(`players_j1`.`id`)');
});
