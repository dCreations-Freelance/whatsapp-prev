<?php

namespace App\Services\Import;

use App\Models\Client;
use App\Models\ImportLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use League\Csv\Reader;
use League\Csv\Statement;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ClientImportService
{
    private const EXPECTED_COLUMNS = [
        'nombre' => 'name',
        'name' => 'name',
        'telefono' => 'phone',
        'phone' => 'phone',
        'tel' => 'phone',
        'dia' => 'visit_day',
        'dia_visita' => 'visit_day',
        'visit_day' => 'visit_day',
        'pedido' => 'usual_order',
        'pedido_habitual' => 'usual_order',
        'usual_order' => 'usual_order',
        'notas' => 'notes',
        'notes' => 'notes',
        'observaciones' => 'notes',
    ];

    private const VALID_VISIT_DAYS = [
        'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo',
        'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday',
    ];

    public function parseFile(UploadedFile $file): Collection
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'csv') {
            return $this->parseCsv($file);
        }

        if (in_array($extension, ['xlsx', 'xls'])) {
            return $this->parseExcel($file);
        }

        throw new \InvalidArgumentException('Formato no soportado. Use CSV o Excel (.xlsx/.xls).');
    }

    private function parseCsv(UploadedFile $file): Collection
    {
        $csv = Reader::createFromStream(fopen($file->getRealPath(), 'r'));
        $csv->setHeaderOffset(0);
        $csv->delimiter = $this->detectDelimiter($file->getRealPath());

        $stmt = new Statement;
        $records = $stmt->process($csv);

        $headers = $records->getHeaders();
        $mappedHeaders = $this->mapHeaders($headers);

        return $records->map(function (array $record) use ($mappedHeaders) {
            return $this->mapRow($record, $mappedHeaders);
        })->values();
    }

    private function parseExcel(UploadedFile $file): Collection
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();

        if (count($rows) < 2) {
            return collect();
        }

        $headers = array_map(fn ($h) => trim((string) $h), $rows[0]);
        $mappedHeaders = $this->mapHeaders($headers);

        $data = [];
        for ($i = 1; $i < count($rows); $i++) {
            $data[] = $this->mapRow($rows[$i], $mappedHeaders);
        }

        return collect($data);
    }

    private function detectDelimiter(string $filepath): string
    {
        $handle = fopen($filepath, 'r');
        $firstLine = fgets($handle);
        fclose($handle);

        $delimiters = ["\t", ';', ','];
        $maxCount = 0;
        $detected = ',';

        foreach ($delimiters as $delimiter) {
            $count = substr_count($firstLine, $delimiter);
            if ($count > $maxCount) {
                $maxCount = $count;
                $detected = $delimiter;
            }
        }

        return $detected;
    }

    private function mapHeaders(array $headers): array
    {
        $mapped = [];
        foreach ($headers as $index => $header) {
            $normalized = mb_strtolower(trim((string) $header));
            $normalized = str_replace([' ', '-', '_'], '', $normalized);
            $mapped[$index] = self::EXPECTED_COLUMNS[$normalized] ?? $normalized;
        }

        return $mapped;
    }

    private function mapRow(array $row, array $mappedHeaders): array
    {
        $mapped = [];
        foreach ($row as $index => $value) {
            $column = $mappedHeaders[$index] ?? "unknown_{$index}";
            $mapped[$column] = trim((string) $value);
        }

        return $mapped;
    }

    public function validateRows(Collection $rows): array
    {
        $valid = collect();
        $errors = collect();

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $rowErrors = [];

            if (empty($row['name'] ?? '')) {
                $rowErrors[] = 'Nombre es obligatorio';
            }

            if (empty($row['phone'] ?? '')) {
                $rowErrors[] = 'Telefono es obligatorio';
            } elseif (! $this->isValidPhone($row['phone'])) {
                $rowErrors[] = 'Formato de telefono invalido';
            }

            if (! empty($row['visit_day'] ?? '')) {
                $normalizedDay = mb_strtolower(trim($row['visit_day']));
                if (! in_array($normalizedDay, self::VALID_VISIT_DAYS)) {
                    $rowErrors[] = 'Dia de visita invalido: '.$row['visit_day'];
                } else {
                    $row['visit_day'] = $normalizedDay;
                }
            }

            if (! empty($rowErrors)) {
                $errors->push([
                    'row' => $rowNumber,
                    'data' => $row,
                    'errors' => $rowErrors,
                ]);
            } else {
                $valid->push($row);
            }
        }

        return [
            'valid' => $valid,
            'errors' => $errors,
        ];
    }

    private function isValidPhone(string $phone): bool
    {
        $cleaned = preg_replace('/[\s\-\(\)\+]/', '', $phone);

        return strlen($cleaned) >= 7 && ctype_digit($cleaned);
    }

    public function detectDuplicates(Collection $rows): array
    {
        $duplicates = collect();
        $unique = collect();
        $seenPhones = [];

        foreach ($rows as $index => $row) {
            $phone = $this->normalizePhone($row['phone'] ?? '');

            if (in_array($phone, $seenPhones)) {
                $duplicates->push([
                    'row' => $index + 2,
                    'phone' => $row['phone'],
                    'reason' => 'Telefono duplicado en el archivo',
                ]);

                continue;
            }

            $existing = Client::where('phone', $phone)->exists();
            if ($existing) {
                $duplicates->push([
                    'row' => $index + 2,
                    'phone' => $row['phone'],
                    'reason' => 'Telefono ya existe en el sistema',
                ]);

                continue;
            }

            $seenPhones[] = $phone;
            $unique->push($row);
        }

        return [
            'unique' => $unique,
            'duplicates' => $duplicates,
        ];
    }

    public function import(Collection $rows, int $userId): ImportLog
    {
        $importLog = ImportLog::create([
            'user_id' => $userId,
            'filename' => 'import_'.now()->timestamp.'.csv',
            'status' => 'processing',
            'total_rows' => $rows->count(),
        ]);

        $imported = 0;
        $errors = collect();

        DB::transaction(function () use ($rows, &$imported, &$errors) {
            foreach ($rows as $index => $row) {
                try {
                    Client::create([
                        'name' => $row['name'] ?? '',
                        'phone' => $this->normalizePhone($row['phone'] ?? ''),
                        'visit_day' => $row['visit_day'] ?? '',
                        'usual_order' => $row['usual_order'] ?? null,
                        'notes' => $row['notes'] ?? null,
                        'consent_status' => 'pending',
                        'is_active' => true,
                    ]);
                    $imported++;
                } catch (\Exception $e) {
                    $errors->push([
                        'row' => $index + 2,
                        'phone' => $row['phone'] ?? '',
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        $importLog->update([
            'status' => 'completed',
            'imported_rows' => $imported,
            'error_rows' => $errors->count(),
            'errors' => $errors->isEmpty() ? null : $errors->toArray(),
        ]);

        return $importLog;
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/[\s\-\(\)\+]/', '', trim($phone));
    }
}
