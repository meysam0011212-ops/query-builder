# Query Builder

A Laravel-based visual query builder with drag-and-drop UI, secure JSON DSL, async Excel export via WebSockets, and Sanctum authentication.

## Requirements

- PHP 8.3+
- Laravel 11+
- MySQL 8+
- Node.js (for frontend assets, optional)

## Installation

### 1. Install Dependencies

```bash
composer require laravel/sanctum
composer require rap2hpoutre/fast-excel
composer require phpoffice/phpspreadsheet
composer require laravel/reverb    # for WebSocket report progress
```

### 2. Publish Assets

Copy the following into your Laravel project:

```
config/query_builder.php          ← sources, limits, operators
app/Http/Controllers/QueryBuilderController.php
app/Http/Controllers/ReportController.php
app/Http/Requests/QueryRequest.php
app/Http/Requests/SaveQueryRequest.php
app/Http/Requests/GenerateQueryRequest.php
app/Http/Requests/SuggestedValuesRequest.php
app/Services/QueryBuilderService.php
app/Services/ReportService.php
app/Models/Query.php
app/Models/Report.php
app/Models/ReportDownload.php
app/Jobs/GenerateReport.php
app/Events/ReportEvent.php
app/DTOs/ReportData.php
app/Enum/ReportStatusEnum.php
app/Http/Resources/ReportResource.php
resources/views/query-builder.blade.php
public/css/query-builder.css
public/js/query-builder.js
```

### 3. Register Routes

In `routes/api.php`:

```php
Route::middleware(['auth:sanctum'])->prefix('query-builder')->name('query-builder.')->group(function () {

    Route::prefix('reports')->name('report.')->group(function () {
        Route::get('/', [ReportController::class, 'list'])->name('list');
        Route::post('generate', [ReportController::class, 'generate'])->name('generate');
        Route::get('/{id}/download', [ReportController::class, 'download'])->name('download');
        Route::get('/{id}', [ReportController::class, 'show'])->name('show');
    });

    Route::get('sources', [QueryBuilderController::class, 'sources'])->name('sources');
    Route::post('execute', [QueryBuilderController::class, 'execute'])->name('execute');
    Route::post('suggested-values', [QueryBuilderController::class, 'suggestedValues'])->name('suggested-values');
    Route::post('export', [QueryBuilderController::class, 'export'])->name('export');
    Route::post('save', [QueryBuilderController::class, 'save'])->name('save');
    Route::get('saved', [QueryBuilderController::class, 'saved'])->name('saved');
    Route::get('saved/search', [QueryBuilderController::class, 'searchSaved'])->name('saved.search');
    Route::put('saved/{id}/title', [QueryBuilderController::class, 'updateTitle'])->name('saved.update-title');
    Route::delete('saved/{id}', [QueryBuilderController::class, 'destroy'])->name('saved.destroy');
});
```

### 4. Register View Route

In `routes/web.php`:

```php
Route::get('/query-builder', function () {
    return view('query-builder');
})->middleware('auth');
```

### 5. Run Migrations

```bash
php artisan migrate
```

---

## Configuration (`config/query_builder.php`)

### Sources (Tables & Views)

Define which database tables and views are accessible through the API. Each source includes a label, type (`table` or `view`), and a whitelist of allowed columns with their display label and data type.

```php
'sources' => [
    'players' => [
        'label'   => 'Players',
        'type'    => 'table',
        'columns' => [
            'first_name' => ['label' => 'First Name', 'type' => 'string'],
            'birth_date' => ['label' => 'Birth Date', 'type' => 'date'],
            'id'         => ['label' => 'ID',         'type' => 'number'],
        ],
    ],
],
```

**Supported column types:** `string`, `number`, `date`, `datetime`, `boolean`

### Limits

```php
'max_joins'                    => 7,     // Max JOIN count per query
'max_conditions'               => 10,    // Max WHERE condition count per query
'max_result_rows'              => 100,   // Default page size
'limitation_time_for_export'   => 60,    // Seconds between same-query report generation
'job_timeout'                  => 90,    // Timeout in seconds for async report generation jobs
```

### Join Types

```php
'join_types' => ['INNER JOIN', 'LEFT JOIN', 'RIGHT JOIN'],
```

### Operators

Operators are whitelisted per column type:

| Column Type | Operators |
|---|---|
| `string` | `=`, `!=`, `LIKE`, `NOT LIKE`, `IN` |
| `number` | `=`, `!=`, `>`, `>=`, `<`, `<=`, `BETWEEN`, `IN` |
| `date` | `=`, `>`, `>=`, `<`, `<=`, `BETWEEN` |
| `datetime` | `=`, `>`, `>=`, `<`, `<=`, `BETWEEN` |
| `boolean` | `=` |

---

## API Endpoints

All endpoints require a valid Sanctum API token (`Authorization: Bearer <token>`).

### GET `/api/query-builder/sources`

Returns the list of allowed sources, their columns, and metadata (operators, join types, limits).

**Response:**

```json
{
  "sources": {
    "players": {
      "label": "Players",
      "type": "table",
      "columns": {
        "first_name": { "label": "First Name", "type": "string" },
        "id": { "label": "ID", "type": "number" }
      }
    }
  },
  "metadata": {
    "operators": { "string": {"=": "Equals", "!=": "Not Equals", ...}, ... },
    "join_types": ["INNER JOIN", "LEFT JOIN", "RIGHT JOIN"],
    "max_joins": 7,
    "max_conditions": 10
  }
}
```

---

### POST `/api/query-builder/execute`

Execute a query and receive paginated results as JSON.

**Request Body:**

```json
{
  "query": {
    "from": "players",
    "select": [
      { "source": "players", "column": "first_name" },
      { "source": "players", "column": "last_name" },
      { "source": "teams", "column": "name", "aggregate": "COUNT", "alias": "team_count" }
    ],
    "joins": [
      {
        "type": "LEFT JOIN",
        "source": "player_team",
        "on": {
          "left_source": "players",
          "left_column": "id",
          "right_source": "player_team",
          "right_column": "player_id"
        }
      },
      {
        "type": "INNER JOIN",
        "source": "teams",
        "on": {
          "left_source": "player_team",
          "left_column": "team_id",
          "right_source": "teams",
          "right_column": "id"
        }
      }
    ],
    "conditions": [
      {
        "source": "players",
        "column": "sex",
        "operator": "=",
        "value": "M",
        "logic": "AND"
      },
      {
        "group": [
          { "source": "teams", "column": "name", "operator": "LIKE", "value": "United", "logic": "OR" },
          { "source": "teams", "column": "name", "operator": "LIKE", "value": "City", "logic": "OR" }
        ],
        "logic": "AND"
      }
    ],
    "order_by": {
      "source": "players",
      "column": "last_name",
      "direction": "ASC"
    },
    "group_by": [
      { "source": "players", "column": "id" }
    ],
    "having": [
      {
        "aggregate": "COUNT",
        "source": "highlight_details",
        "column": "*",
        "operator": ">",
        "value": 5
      }
    ]
  },
  "page": 1,
  "per_page": 50
}
```

**Validation Rules:**

| Field | Rules |
|---|---|
| `query` | required, array |
| `query.from` | required, string (must be an allowed source name) |
| `query.select` | optional, array of `{source, column, aggregate?, alias?}` |
| `query.joins` | optional, array of `{type, source, on: {left_source, left_column, right_source, right_column}}` |
| `query.conditions` | optional, array of flat conditions or nested `{group: [...], logic}` |
| `query.order_by` | optional, object `{source, column, direction, aggregate?}` |
| `page` | optional, integer, default 1 |
| `per_page` | optional, integer, default 100 |

**Response:**

```json
{
  "data": [
    { "first_name": "John", "last_name": "Doe", "team_count": 3 },
    { "first_name": "Jane", "last_name": "Smith", "team_count": 1 }
  ],
  "total": 150,
  "page": 1,
  "per_page": 50,
  "last_page": 3,
  "raw_sql": "SELECT `players`.`first_name`, `players`.`last_name`, COUNT(`teams`.`name`) AS `team_count` FROM `players` LEFT JOIN `player_team` ON `players`.`id` = `player_team`.`player_id` INNER JOIN `teams` ON `player_team`.`team_id` = `teams`.`id` WHERE `players`.`sex` = 'M' AND (`teams`.`name` LIKE '%United%' OR `teams`.`name` LIKE '%City%') GROUP BY `players`.`id` HAVING COUNT(`highlight_details`.`*`) > 5 ORDER BY `players`.`last_name` ASC LIMIT 50"
}
```

**Condition Groups (nested AND/OR):**

```json
{
  "conditions": [
    {
      "group": [
        { "source": "t", "column": "x", "operator": "=", "value": "A", "logic": "OR" },
        { "source": "t", "column": "y", "operator": "=", "value": "B", "logic": "OR" }
      ],
      "logic": "AND"
    }
  ]
}
```

Generates: `WHERE (t.x = 'A' OR t.y = 'B')`

**Special Operator Value Formats:**

| Operator | Value Format |
|---|---|
| `LIKE`, `NOT LIKE` | String — automatically wrapped with `%` wildcards |
| `BETWEEN` | Object: `{ "from": "2024-01-01", "to": "2024-12-31" }` |
| `IN` | Array: `["val1", "val2"]` |
| All others | Scalar: `"value"` or `123` |

---

### POST `/api/query-builder/suggested-values`

Fetch autocomplete/suggestion values for a specific column, with optional filtering.

**Request Body:**

```json
{
  "source": "players",
  "column": "first_name",
  "search": "Joh",
  "limit": 50,
  "page": 1,
  "filters": [
    { "source": "players", "column": "sex", "operator": "=", "value": "M" }
  ]
}
```

**Response:**

```json
{
  "values": [
    { "value": "John", "label": "John" },
    { "value": "Johnny", "label": "Johnny" }
  ],
  "pagination": {
    "current_page": 1,
    "total_pages": 2,
    "total_items": 75,
    "per_page": 50
  }
}
```

---

### POST `/api/query-builder/export`

Execute a query and download the result as an `.xlsx` Excel file. Uses the same `QueryRequest` payload as `execute`.

**Response:** Binary `.xlsx` file download, or `422` JSON if no data.

---

### POST `/api/query-builder/save`

Save a query for later use. If `query_id` is provided, updates the existing saved query.

**Request Body:**

```json
{
  "title": "My Saved Query",
  "query_id": null,
  "query": { "from": "players", "select": [...] }
}
```

**Response:**

```json
{
  "message": "Query saved successfully",
  "data": {
    "id": 1,
    "title": "My Saved Query",
    "query": { "from": "players", "select": [...] },
    "created_at": "2026-07-15T10:30:00.000000Z"
  }
}
```

---

### GET `/api/query-builder/saved`

List all saved queries for the authenticated user.

**Response:**

```json
{
  "data": [
    { "id": 1, "title": "My Saved Query", "query": {...}, "created_at": "..." }
  ]
}
```

---

### GET `/api/query-builder/saved/search?query={term}`

Search saved queries by title.

---

### PUT `/api/query-builder/saved/{id}/title`

Update the title of a saved query.

**Request Body:**

```json
{ "title": "Updated Title" }
```

**Response:**

```json
{
  "message": "Query title updated",
  "data": { "id": 1, "title": "Updated Title" }
}
```

---

### DELETE `/api/query-builder/saved/{id}`

Delete a saved query. Only the owner can delete.

---

### Report Endpoints (Async Export)

Reports are processed asynchronously via queued jobs with real-time progress over WebSockets.

| Method | URL | Description |
|---|---|---|
| GET | `/api/query-builder/reports` | List all reports |
| POST | `/api/query-builder/reports/generate` | Create a new report generation job |
| GET | `/api/query-builder/reports/{id}` | Get report status/details |
| GET | `/api/query-builder/reports/{id}/download` | Download the generated `.xlsx` file |

**POST `/api/query-builder/reports/generate`:**

```json
{
  "query": { "from": "players", "select": [...] },
  "query_id": 1
}
```

- `query_id` is required and must reference an existing saved query.
- Rate limited: one pending report per user+query combination (cooldown: `limitation_time_for_export` seconds from config).

**Report Status Values:** `pending`, `processing`, `completed`, `cancelled`

**WebSocket Channel:** `reports.{reportId}` (private, authenticated)

---

## Security

- All table and column names are validated against the **whitelist** in `config/query_builder.php`
- Condition values are bound via **PDO Prepared Statements**
- Operators are restricted by **column type**
- Identifiers are validated to contain only `[a-zA-Z0-9_]`
- No raw SQL is accepted from users — only the structured JSON DSL
- All API routes require **Sanctum authentication**
- Saved queries can only be updated/deleted by their **owner**
