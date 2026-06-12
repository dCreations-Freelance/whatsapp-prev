<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportClientsRequest;
use App\Services\Import\AIClientGeneratorService;
use App\Services\Import\ClientImportService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Session;

class ImportController extends Controller
{
    public function __construct(
        private ClientImportService $importService,
        private AIClientGeneratorService $aiGenerator,
    ) {
    }

    public function show()
    {
        return view('admin.import');
    }

    public function preview(ImportClientsRequest $request)
    {
        $file = $request->file('file');

        try {
            $rows = $this->importService->parseFile($file);
        } catch (\Exception $e) {
            return back()->withErrors(['file' => 'Error al leer el archivo: ' . $e->getMessage()]);
        }

        $validation = $this->importService->validateRows($rows);
        $duplicates = $this->importService->detectDuplicates($validation['valid']);

        $previewData = [
            'total_rows' => $rows->count(),
            'valid_rows' => $duplicates['unique']->count(),
            'error_rows' => $validation['errors']->count(),
            'duplicate_rows' => $duplicates['duplicates']->count(),
            'valid' => $duplicates['unique']->take(50)->toArray(),
            'errors' => $validation['errors']->toArray(),
            'duplicates' => $duplicates['duplicates']->toArray(),
        ];

        Session::put('import_preview', $previewData);
        Session::put('import_file', $file->storeAs('temp', 'import_' . time() . '.' . $file->getClientOriginalExtension()));

        return view('admin.import', ['preview' => $previewData]);
    }

    public function confirm(Request $request)
    {
        $preview = Session::get('import_preview');
        $filePath = Session::get('import_file');

        if (!$preview || !$filePath) {
            return redirect()->route('import.index')
                ->withErrors(['session' => 'Sesion de importacion expirada. Suba el archivo de nuevo.']);
        }

        $file = storage_path('app/' . $filePath);
        if (!file_exists($file)) {
            return redirect()->route('import.index')
                ->withErrors(['file' => 'Archivo no encontrado. Suba el archivo de nuevo.']);
        }

        try {
            $uploadedFile = new UploadedFile($file, basename($file));
            $rows = $this->importService->parseFile($uploadedFile);
        } catch (\Exception $e) {
            return redirect()->route('import.index')
                ->withErrors(['file' => 'Error al re-leer el archivo: ' . $e->getMessage()]);
        }

        $validation = $this->importService->validateRows($rows);
        $duplicates = $this->importService->detectDuplicates($validation['valid']);
        $finalRows = $duplicates['unique'];

        $importLog = $this->importService->import($finalRows, auth()->id());

        @unlink($file);
        Session::forget('import_preview');
        Session::forget('import_file');

        return redirect()->route('import.index')
            ->with('import_result', [
                'imported' => $importLog->imported_rows,
                'errors' => $importLog->error_rows,
                'log_id' => $importLog->id,
            ]);
    }

    public function download(string $type)
    {
        $files = [
            'template' => [
                'path' => base_path('plantilla_clientes.csv'),
                'name' => 'plantilla_clientes.csv',
            ],
            'example' => [
                'path' => base_path('ejemplo_clientes.csv'),
                'name' => 'ejemplo_clientes.csv',
            ],
        ];

        if (!isset($files[$type])) {
            abort(404);
        }

        $file = $files[$type];

        if (!file_exists($file['path'])) {
            abort(404);
        }

        return response()->download($file['path'], $file['name']);
    }

    public function generate(Request $request)
    {
        $request->validate([
            'prompt' => 'required|string|max:500',
        ]);

        $csvContent = $this->aiGenerator->generate($request->input('prompt'));

        $filename = 'clientes_generados_' . time() . '.csv';
        $filepath = storage_path('app/temp/' . $filename);

        if (!is_dir(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        file_put_contents($filepath, $csvContent);

        return response()->download($filepath, $filename)->deleteFileAfterSend(true);
    }
}
