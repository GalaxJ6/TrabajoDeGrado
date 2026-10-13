<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('icfes:analyze {path?}')]
#[Description('Calcula estadísticas académicas agregadas a partir de los microdatos Saber 11.')]
class AnalyzeIcfesDataset extends Command
{
    public function handle(): int
    {
        $path = $this->argument('path') ?? config('vocational.dataset_path');
        $previousSetting = ini_get('auto_detect_line_endings');
        @ini_set('auto_detect_line_endings', '1');

        try {
            return $this->analyzeFile($path);
        } finally {
            @ini_set('auto_detect_line_endings', $previousSetting === false ? '0' : $previousSetting);
        }
    }

    private function analyzeFile(string $path): int
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            $this->components->error('No se pudo abrir el archivo CSV: '.$path);

            return self::FAILURE;
        }

        $headers = $this->readCsvRow($handle);

        if (! is_array($headers)) {
            fclose($handle);
            $this->components->error('El archivo no contiene una fila de encabezados válida.');

            return self::FAILURE;
        }

        $columns = array_flip($headers);
        $scoreColumns = [
            'punt_c_naturales' => 'natural_sciences',
            'punt_global' => 'global',
            'punt_ingles' => 'english',
            'punt_lectura_critica' => 'critical_reading',
            'punt_matematicas' => 'mathematics',
            'punt_sociales_ciudadanas' => 'social_studies',
        ];
        $requiredColumns = [...array_keys($scoreColumns), 'estu_genero', 'cole_area_ubicacion'];
        $missingColumns = array_diff($requiredColumns, array_keys($columns));

        if ($missingColumns !== []) {
            fclose($handle);
            $this->components->error('Faltan columnas requeridas: '.implode(', ', $missingColumns));

            return self::FAILURE;
        }

        $overall = $this->emptyAggregate($scoreColumns);
        $byGender = [];
        $byArea = [];
        $records = 0;

        while (($row = $this->readCsvRow($handle)) !== false) {
            if (! is_array($row)) {
                continue;
            }

            $scores = [];
            $validScores = true;

            foreach ($scoreColumns as $sourceColumn => $targetColumn) {
                $score = $row[$columns[$sourceColumn]] ?? null;
                $maximum = $sourceColumn === 'punt_global' ? 500 : 100;

                if (! is_numeric($score) || (float) $score < 0 || (float) $score > $maximum) {
                    $validScores = false;
                    break;
                }

                $scores[$targetColumn] = (float) $score;
            }

            if (! $validScores) {
                continue;
            }

            $records++;
            $this->addScores($overall, $scores);

            $gender = strtoupper(trim((string) ($row[$columns['estu_genero']] ?? '')));
            if (in_array($gender, ['F', 'M'], true)) {
                $byGender[$gender] ??= $this->emptyAggregate($scoreColumns);
                $this->addScores($byGender[$gender], $scores);
            }

            $area = strtoupper(trim((string) ($row[$columns['cole_area_ubicacion']] ?? '')));
            if (in_array($area, ['RURAL', 'URBANA'], true)) {
                $byArea[$area] ??= $this->emptyAggregate($scoreColumns);
                $this->addScores($byArea[$area], $scores);
            }
        }

        fclose($handle);

        if ($records === 0) {
            $this->components->error('No se encontraron puntajes válidos para analizar.');

            return self::FAILURE;
        }

        $summary = [
            'source' => basename($path),
            'records' => $records,
            'generated_at' => now()->toIso8601String(),
            'overall' => $this->summarize($overall),
            'by_gender' => array_map($this->summarize(...), $byGender),
            'by_area' => array_map($this->summarize(...), $byArea),
        ];

        $saved = Storage::disk('local')->put(
            'academic-benchmark.json',
            json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );

        if (! $saved) {
            $this->components->error('No se pudo guardar el resumen agregado.');

            return self::FAILURE;
        }

        $this->components->info("Resumen anonimizado generado con {$records} registros válidos.");

        return self::SUCCESS;
    }

    /** @param array<string, string> $scoreColumns
     *  @return array<string, float|int>
     */
    private function emptyAggregate(array $scoreColumns): array
    {
        return array_merge(['count' => 0], array_fill_keys(array_values($scoreColumns), 0.0));
    }

    /** @param array<string, float|int> $aggregate
     *  @param array<string, float> $scores
     */
    private function addScores(array &$aggregate, array $scores): void
    {
        $aggregate['count']++;

        foreach ($scores as $key => $score) {
            $aggregate[$key] += $score;
        }
    }

    /**
     * @param array<string, float|int> $aggregate
     * @return array<string, float|int>
     */
    private function summarize(array $aggregate): array
    {
        $summary = ['students' => $aggregate['count']];

        foreach ($aggregate as $key => $scoreTotal) {
            if ($key !== 'count') {
                $summary[$key] = round($scoreTotal / $aggregate['count'], 1);
            }
        }

        return $summary;
    }

    /** @param resource $handle */
    private function readCsvRow(mixed $handle): array|false|null
    {
        return fgetcsv($handle, 0, ',', '"', '');
    }
}
