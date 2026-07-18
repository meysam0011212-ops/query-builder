<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if (!isset($this->resource->downloads_count)) {
            $this->resource->loadCount('downloads');
        }

        return [
            'id' => $this->resource->id,
            'user_id' => $this->resource->user_id,
            'query_id' => $this->resource->query_id,
            'query_string' => $this->resource->query_string,
            'filename' => $this->resource->filename,
            'status' => $this->resource->status,
            'total_records' => $this->resource->total_records,
            'processed_records' => $this->resource->processed_records,
            'file_path' => $this->resource->file_path,
            'file_size' => $this->resource->file_size,
            'error_message' => $this->resource->error_message,
            'query' => $this->resource->query,
            'metadata' => $this->resource->metadata,
            'started_at' => $this->resource->started_at,
            'created_at' => $this->resource->created_at,
            'completed_at' => $this->resource->completed_at,
            'user' => $this->whenLoaded('user'),
            'q' => $this->whenLoaded('q'),
            'download_count' => $this->resource->downloads_count ?? 0,
        ];
    }
}
