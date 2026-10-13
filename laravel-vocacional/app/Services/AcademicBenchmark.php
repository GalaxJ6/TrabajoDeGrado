<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class AcademicBenchmark
{
    /**
     * @return array<string, mixed>|null
     */
    public function summary(): ?array
    {
        if (! Storage::disk('local')->exists('academic-benchmark.json')) {
            return null;
        }

        $summary = json_decode(Storage::disk('local')->get('academic-benchmark.json'), true);

        return is_array($summary) ? $summary : null;
    }
}
