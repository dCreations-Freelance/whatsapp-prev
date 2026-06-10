<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIClientGeneratorService
{
    private const DAYS = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];

    public function generate(string $prompt): string
    {
        $systemPrompt = <<<'EOT'
Eres un generador de datos de clientes para un sistema de preventa por WhatsApp.
Genera exactamente 10 clientes ficticios en formato CSV con estas columnas:
nombre,telefono,dia,pedido,notas

Reglas:
- nombre: Nombre completo realista en espanol
- telefono: Numero español con formato +34XXXXXXXXXX (9 digitos despues de +34)
- dia: Uno de estos valores: lunes, martes, miercoles, jueves, viernes, sabado, domingo
- pedido: Producto o productos realistas relacionados con el negocio descrito
- notas: 1 breve observacion del cliente (maximo 50 caracteres)

Responde SOLO con el CSV, sin explicaciones, sin markdown, sin comillas.
La primera linea debe ser el encabezado: nombre,telefono,dia,pedido,notas
EOT;

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.ai.api_key', ''),
                'Content-Type' => 'application/json',
            ])->timeout(30)->post('https://api.openai.com/v1/chat/completions', [
                        'model' => config('services.ai.model', 'gpt-4o-mini'),
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => "Genera clientes para: {$prompt}"],
                        ],
                        'temperature' => 0.8,
                        'max_tokens' => 1000,
                    ]);

            if ($response->failed()) {
                Log::error('AI CSV generation failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return $this->generateFallback($prompt);
            }

            $content = $response->json('choices.0.message.content', '');

            return $this->cleanCsvResponse($content);
        } catch (\Exception $e) {
            Log::error('AI CSV generation error', ['message' => $e->getMessage()]);

            return $this->generateFallback($prompt);
        }
    }

    private function cleanCsvResponse(string $content): string
    {
        $content = trim($content);
        $content = preg_replace('/^```csv\s*/i', '', $content);
        $content = preg_replace('/^```\s*/i', '', $content);
        $content = preg_replace('/\s*```$/i', '', $content);
        $content = trim($content);

        $lines = explode("\n", $content);
        $validLines = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = str_getcsv($line);
            if (count($parts) >= 5) {
                $validLines[] = $line;
            }
        }

        if (empty($validLines)) {
            return $this->generateFallback('clientes de prueba');
        }

        if (strtolower($validLines[0]) !== 'nombre,telefono,dia,pedido,notas') {
            array_unshift($validLines, 'nombre,telefono,dia,pedido,notas');
        }

        return implode("\n", $validLines);
    }

    private function generateFallback(string $prompt): string
    {
        $names = [
            'Maria Lopez',
            'Juan Perez',
            'Ana Garcia',
            'Carlos Rodriguez',
            'Laura Martinez',
            'Pedro Martínez',
            'Sofia Hernandez',
            'Roberto Diaz',
            'Carmen Flores',
            'Miguel Torres',
        ];

        $products = [
            '2 cajas de leche 1L',
            '1 caja de huevo 30 piezas',
            '3 litros de aceite vegetal',
            '1 paquete de arroz 5kg',
            '5 cajas de agua 600ml',
            '2 botellas de salsa 1kg',
            '1 caja de detergente 5kg',
            '4 paquetes de jabon',
            '1 caja de papel higienico',
            '2 cajas de galletas',
        ];

        $notes = [
            'Cliente fiel',
            'Prefiere entrega temprana',
            'Compra quincenal',
            'Solo marcas premium',
            'Direccion conocida',
            'Cliente nuevo',
            'Productos de limpieza tambien',
            'Muy importante',
            'Entregar en recepcion',
            'Sin gluten preferente',
        ];

        $csv = "nombre,telefono,dia,pedido,notas\n";

        for ($i = 0; $i < 10; $i++) {
            $phone = '+34' . rand(1000000000, 9999999999);
            $day = self::DAYS[array_rand(self::DAYS)];
            $csv .= "{$names[$i]},{$phone},{$day},{$products[$i]},{$notes[$i]}\n";
        }

        return $csv;
    }
}
