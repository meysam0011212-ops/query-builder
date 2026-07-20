<?php

use App\Models\User;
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
        $table->timestamps();
    });

    DB::connection('mysql2')->table('players')->insert([
        ['first_name' => 'Mohammad', 'last_name' => 'Hoseini', 'sex' => 'M', 'created_at' => now(), 'updated_at' => now()],
        ['first_name' => 'Ali',      'last_name' => 'Rezaei',  'sex' => 'M', 'created_at' => now(), 'updated_at' => now()],
        ['first_name' => 'Sara',     'last_name' => 'Ahmadi',  'sex' => 'F', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $this->user = User::factory()->create();
});

afterEach(function () {
    DB::purge('mysql2');
});

// ---------------------------------------------------------------------------
// POST /api/query-builder/suggested-values
// ---------------------------------------------------------------------------

it('returns suggested values for a valid column', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/suggested-values', [
            'source' => 'players',
            'column' => 'first_name',
        ]);

    $response->assertOk()
        ->assertJsonPath('pagination.total_items', 3)
        ->assertJsonCount(3, 'values');

    $names = array_column($response->json('values'), 'value');
    expect($names)->toContain('Ali')
        ->and($names)->toContain('Mohammad')
        ->and($names)->toContain('Sara');
});

it('filters values by search term', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/suggested-values', [
            'source' => 'players',
            'column' => 'first_name',
            'search' => 'Ali',
        ]);

    $response->assertOk()
        ->assertJsonPath('pagination.total_items', 1)
        ->assertJsonCount(1, 'values')
        ->assertJsonPath('values.0.value', 'Ali');
});

it('paginates suggested values', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/suggested-values', [
            'source' => 'players',
            'column' => 'first_name',
            'limit'  => 2,
            'page'   => 1,
        ]);

    $response->assertOk()
        ->assertJsonCount(2, 'values')
        ->assertJsonPath('pagination.current_page', 1)
        ->assertJsonPath('pagination.total_pages', 2)
        ->assertJsonPath('pagination.total_items', 3);
});

it('applies contextual filters', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/suggested-values', [
            'source'  => 'players',
            'column'  => 'first_name',
            'filters' => [
                ['source' => 'players', 'column' => 'sex', 'operator' => '=', 'value' => 'F'],
            ],
        ]);

    $response->assertOk()
        ->assertJsonPath('pagination.total_items', 1)
        ->assertJsonCount(1, 'values')
        ->assertJsonPath('values.0.value', 'Sara');
});

it('returns 422 for missing source', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/suggested-values', [
            'column' => 'first_name',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('source');
});

it('returns 422 for missing column', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/suggested-values', [
            'source' => 'players',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('column');
});

it('returns 422 for disallowed source', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/suggested-values', [
            'source' => 'nonexistent_table',
            'column' => 'id',
        ]);

    $response->assertUnprocessable();
});

it('returns 401 for unauthenticated request', function () {
    $response = $this->postJson('/api/query-builder/suggested-values', [
        'source' => 'players',
        'column' => 'first_name',
    ]);

    $response->assertUnauthorized();
});

// ---------------------------------------------------------------------------
// POST /api/query-builder/execute
// ---------------------------------------------------------------------------

it('executes a query and returns data with raw_sql', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/execute', [
            'query' => [
                'from'   => 'players',
                'select' => [
                    ['source' => 'players', 'column' => 'first_name'],
                    ['source' => 'players', 'column' => 'id'],
                ],
            ],
        ]);

    $response->assertOk()
        ->assertJsonStructure([
            'data',
            'total',
            'page',
            'per_page',
            'last_page',
            'raw_sql',
        ])
        ->assertJsonPath('total', 3)
        ->assertJsonCount(3, 'data');

    $rawSql = $response->json('raw_sql');
    expect($rawSql)->toContain('SELECT')
        ->and($rawSql)->toContain('FROM')
        ->and($rawSql)->not->toContain('?');
});

it('executes a query with WHERE condition', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/execute', [
            'query' => [
                'from'   => 'players',
                'select' => [
                    ['source' => 'players', 'column' => 'first_name'],
                ],
                'conditions' => [
                    ['source' => 'players', 'column' => 'sex', 'operator' => '=', 'value' => 'F', 'logic' => 'AND'],
                ],
            ],
        ]);

    $response->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.first_name', 'Sara');
});

it('returns correct pagination metadata', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/execute', [
            'query' => [
                'from'   => 'players',
                'select' => [
                    ['source' => 'players', 'column' => 'id'],
                ],
            ],
        ]);

    $response->assertOk()
        ->assertJsonPath('page', 1)
        ->assertJsonPath('total', 3)
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data',
            'total',
            'page',
            'per_page',
            'last_page',
            'raw_sql',
        ]);
});

it('returns 422 when query from is missing', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/query-builder/execute', [
            'query' => [
                'select' => [
                    ['source' => 'players', 'column' => 'id'],
                ],
            ],
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('query.from');
});

it('returns 401 for unauthenticated execute', function () {
    $response = $this->postJson('/api/query-builder/execute', [
        'query' => [
            'from'   => 'players',
            'select' => [['source' => 'players', 'column' => 'id']],
        ],
    ]);

    $response->assertUnauthorized();
});
