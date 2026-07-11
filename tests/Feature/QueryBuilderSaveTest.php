<?php

use App\Models\Query;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

beforeEach(function () {
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.driver' => 'sqlite',
        'database.connections.sqlite.database' => ':memory:',
    ]);

    DB::purge('sqlite');
    DB::setDefaultConnection('sqlite');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('queries', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->index();
        $table->string('title');
        $table->json('sources')->nullable();
        $table->json('metadata')->nullable();
        $table->json('query')->nullable();
        $table->timestamps();
    });
});

afterEach(function () {
    DB::purge('sqlite');

    if (!empty($this->sqlitePath) && file_exists($this->sqlitePath)) {
        unlink($this->sqlitePath);
    }
});

it('saves a query for the authenticated user', function () {
    $user = User::factory()->create();

    $payload = [
        'title' => 'Saved query title',
        'query' => [
            'from' => 'players',
            'select' => [
                ['source' => 'players', 'column' => 'id'],
                ['source' => 'players', 'column' => 'first_name'],
            ],
        ],
    ];

    $response = $this->actingAs($user, 'sanctum')
        ->postJson('/api/query-builder/save', $payload);

    $response->assertOk()
        ->assertJsonPath('message', 'کوئری با موفقیت ذخیره شد')
        ->assertJsonPath('data.query.from', 'players');

    $this->assertDatabaseCount('queries', 1);

    $savedQuery = Query::query()->first();
    expect($savedQuery)->not->toBeNull();
    expect($savedQuery->user_id)->toBe($user->id);
    expect($savedQuery->query['from'])->toBe('players');
    expect($savedQuery->title)->not->toBe('');
});

it('updates an existing saved query when a query id is provided', function () {
    $user = User::factory()->create();

    $existingQuery = Query::query()->create([
        'user_id' => $user->id,
        'title' => 'Original title',
        'query' => [
            'from' => 'players',
            'select' => [
                ['source' => 'players', 'column' => 'id'],
            ],
        ],
        'sources' => [],
        'metadata' => [],
    ]);

    $payload = [
        'query_id' => $existingQuery->id,
        'title' => 'Updated title',
        'query' => [
            'from' => 'players',
            'select' => [
                ['source' => 'players', 'column' => 'first_name'],
            ],
        ],
    ];

    $response = $this->actingAs($user, 'sanctum')
        ->postJson('/api/query-builder/save', $payload);

    $response->assertOk()
        ->assertJsonPath('data.id', $existingQuery->id)
        ->assertJsonPath('data.title', 'Updated title');

    $this->assertDatabaseCount('queries', 1);

    $existingQuery->refresh();
    expect($existingQuery->title)->toBe('Updated title');
    expect($existingQuery->query['select'][0]['column'])->toBe('first_name');
});

it('builds distinct aliases for duplicate column names in selects', function () {
    $service = app(App\Services\QueryBuilderService::class);
    $method = new ReflectionMethod($service, 'buildSql');
    $method->setAccessible(true);

    $dsl = [
        'from' => 'export_test_data',
        'select' => [
            ['source' => 'export_test_data', 'column' => 'id'],
            ['source' => 'highlight_details', 'column' => 'id'],
        ],
    ];

    [$sql] = $method->invoke($service, $dsl, null, null);

    expect($sql)->toContain('`export_test_data`.`id` AS `export_test_data_id`')
        ->and($sql)->toContain('`highlight_details`.`id` AS `highlight_details_id`');
});

it('returns saved queries for the authenticated user', function () {
    $user = User::factory()->create(['name' => 'Jane Doe']);

    Query::query()->create([
        'user_id' => $user->id,
        'title' => 'Saved query',
        'query' => [
            'from' => 'players',
            'select' => [
                ['source' => 'players', 'column' => 'id'],
            ],
        ],
        'sources' => [],
        'metadata' => [],
    ]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/query-builder/saved');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Saved query')
        ->assertJsonPath('data.0.query.from', 'players')
        ->assertJsonPath('data.0.user_name', 'Jane Doe');
});
