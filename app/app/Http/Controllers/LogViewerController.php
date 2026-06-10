<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use SplFileObject;

class LogViewerController extends Controller implements HasMiddleware
{
    /** @var array<int, string> */
    private array $levels = [
        'emergency',
        'alert',
        'critical',
        'error',
        'warning',
        'notice',
        'info',
        'debug',
    ];

    public static function middleware(): array
    {
        return [
            new Middleware(function (Request $request, $next) {
                if ($request->user()->role !== 'admin') {
                    abort(403, 'Solo los administradores pueden consultar logs.');
                }

                return $next($request);
            }),
        ];
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'level' => ['nullable', 'string', 'in:'.implode(',', $this->levels)],
            'search' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:50', 'max:1000'],
        ]);

        $limit = (int) ($filters['limit'] ?? 300);
        $path = storage_path('logs/laravel.log');

        $entries = $this->readLastLines($path, $limit)
            ->map(fn (string $line) => $this->parseLine($line))
            ->when($filters['level'] ?? null, fn (Collection $entries, string $level) => $entries->filter(
                fn (array $entry) => $entry['level'] === $level
            ))
            ->when($filters['search'] ?? null, fn (Collection $entries, string $search) => $entries->filter(
                fn (array $entry) => str_contains(mb_strtolower($entry['raw']), mb_strtolower($search))
            ))
            ->values();

        return view('admin.logs.index', [
            'entries' => $entries,
            'filters' => $filters,
            'levels' => $this->levels,
            'logExists' => file_exists($path),
            'logPath' => $path,
            'limit' => $limit,
        ]);
    }

    /**
     * @return Collection<int, string>
     */
    private function readLastLines(string $path, int $lines): Collection
    {
        if (! file_exists($path) || ! is_readable($path)) {
            return collect();
        }

        $file = new SplFileObject($path, 'r');
        $file->seek(PHP_INT_MAX);

        $lastLine = $file->key();
        $startLine = max(0, $lastLine - $lines);
        $file->seek($startLine);

        $result = [];

        while (! $file->eof()) {
            $line = trim((string) $file->fgets());

            if ($line !== '') {
                $result[] = $line;
            }
        }

        return collect($result)->reverse()->values();
    }

    /**
     * @return array{date: string|null, environment: string|null, level: string|null, message: string, raw: string}
     */
    private function parseLine(string $line): array
    {
        preg_match('/^\[(?<date>[^\]]+)\]\s+(?<environment>[^.]+)\.(?<level>[A-Z]+):\s+(?<message>.*)$/', $line, $matches);

        return [
            'date' => $matches['date'] ?? null,
            'environment' => $matches['environment'] ?? null,
            'level' => isset($matches['level']) ? mb_strtolower($matches['level']) : null,
            'message' => $matches['message'] ?? $line,
            'raw' => $line,
        ];
    }
}
