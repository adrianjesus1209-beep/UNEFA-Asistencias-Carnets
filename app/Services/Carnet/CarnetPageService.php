<?php

namespace App\Services\Carnet;

use App\Exceptions\ApiException;

class CarnetPageService
{
    public function __construct(private readonly CarnetPdfService $pdfService)
    {
    }

    public function renderPages(array $carnet, $account): array
    {
        $tmpDir = sys_get_temp_dir() . '/unefa_carnet_' . uniqid('', true);
        if (!@mkdir($tmpDir, 0777, true) && !is_dir($tmpDir)) {
            throw new ApiException('No se pudo crear el directorio temporal para renderizar el PDF.', 500);
        }

        $images    = [];
        $lastError = null;

        try {
            [$pdfBinary] = $this->pdfService->render($carnet, (int) $account->id);
            $pdfFile     = $tmpDir . '/carnet.pdf';
            file_put_contents($pdfFile, $pdfBinary);

            $prefix = $tmpDir . '/page';
            $cmd    = 'pdftoppm -png -r 180 ' . escapeshellarg($pdfFile) . ' ' . escapeshellarg($prefix) . ' 2>&1';
            @exec($cmd, $output, $exitCode);

            $pngFiles = glob($prefix . '*.png') ?: [];
            sort($pngFiles);

            foreach ($pngFiles as $png) {
                $rawPng = @file_get_contents($png);
                if ($rawPng !== false && $rawPng !== '') {
                    $images[] = 'data:image/png;base64,' . base64_encode($rawPng);
                }
            }

            if (empty($images) && !empty($output)) {
                $lastError = trim(implode(' | ', $output));
            }
        } catch (\Throwable $e) {
            $lastError = $e->getMessage();
        }

        if (empty($images)) {
            $fallbackPng = $this->pdfService->buildFallbackCardPng($carnet, $tmpDir);
            if ($fallbackPng && is_file($fallbackPng)) {
                $images[] = 'data:image/png;base64,' . base64_encode((string) file_get_contents($fallbackPng));
            }
        }

        foreach (glob($tmpDir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($tmpDir);

        if (empty($images)) {
            throw new ApiException(
                $lastError
                    ? 'No se pudieron renderizar las páginas del PDF oficial: ' . $lastError
                    : 'No se pudieron renderizar las páginas del PDF oficial.',
                500
            );
        }

        return ['images' => $images];
    }
}