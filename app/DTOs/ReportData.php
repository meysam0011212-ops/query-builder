<?php

namespace App\DTOs;

use Illuminate\Support\Facades\Log;

class ReportData
{
    public int $id;
    public int $user_id;
    public ?string $user_name = null;
    public int $query_id;
    public ?string $filename = null;
    public string $status;
    public int $total_records;
    public int $processed_records;
    public ?int $file_size = 0;
    public ?string $error_message = null;
    public ?array $metadata = null;
    public ?string $started_at = null;
    public ?string $completed_at = null;

    public static function from(array $fields): self
    {
        $new = new self();
        foreach ($fields as $field => $value) {
            if(property_exists($new, $field)) {
                $new->{$field} = $value;
            }
        }
        return $new;
    }

    public function toArray(): array
    {
        $result = [];
        foreach ((array)get_object_vars($this) as $key => $value) {
            if(property_exists($this, $key)) {
                $result[$key] = $value;
            }
        }
        return $result;
    }
}
