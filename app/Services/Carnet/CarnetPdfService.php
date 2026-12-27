<?php

namespace App\Services\Carnet;

use App\Services\CarnetFormatterService;
use Carbon\Carbon;
use setasign\Fpdi\Fpdi;

class CarnetPdfService
{
    public function renderForRequest($account, ?string $activeRoleSlug = null): array
    {
        $carnet = $this->buildCarnet($account, $activeRoleSlug);
        return $this->render($carnet, (int) $account->id);
    }

    public function render(array $carnet, int $accountId): array
    {
        $roleLabel    = $carnet['role_label'] ?? 'ESTUDIANTE';
        $templatePath = $this->resolveTemplatePdfPath($roleLabel);

        $tmpDir = sys_get_temp_dir() . '/unefa_stamp_' . uniqid('', true);
        @mkdir($tmpDir, 0777, true);

        $photoFile = $this->prepareRoundedPhotoPng($carnet, $tmpDir);
        $qrFile    = $this->generateQrPng($carnet, $tmpDir);

        $pdf          = new Fpdi();
        $usedTemplate = false;

        if (is_file($templatePath)) {
            try {
                $pageCount = $pdf->setSourceFile($templatePath);
                for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                    $tplId = $pdf->importPage($pageNo);
                    $size  = $pdf->getTemplateSize($tplId);

                    $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                    $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                    $pdf->useTemplate($tplId, 0, 0, $size['width'], $size['height']);

                    if ($pageNo === 1) {
                        $this->stampFrontData($pdf, $carnet, $size['width'], $size['height'], $photoFile, $qrFile);
                    }
                }
                $usedTemplate = true;
            } catch (\Throwable) {
                $usedTemplate = false;
            }
        }

        if (!$usedTemplate) {
            $pdf    = new Fpdi();
            $width  = 210.0;
            $height = 297.0;
            $pdf->AddPage('P', [$width, $height]);
            $pdf->SetFillColor(10, 36, 99);
            $pdf->Rect(0, 0, $width, 36, 'F');
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('Helvetica', 'B', 18);
            $pdf->SetXY(12, 12);
            $pdf->Cell($width - 24, 10, $this->toLatin1('UNEFA - CARNET OFICIAL ' . $roleLabel), 0, 1, 'C');
            $this->stampFrontData($pdf, $carnet, $width, $height, $photoFile, $qrFile);
        }

        $binary = $pdf->Output('S');

        foreach (glob($tmpDir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($tmpDir);

        $filename = 'carnet-' . strtolower($roleLabel) . '-' . $accountId . '.pdf';

        return [$binary, $filename];
    }

    public function buildFallbackCardPng(array $carnet, string $tmpDir): ?string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }

        $w    = 720;
        $h    = 960;
        $img  = imagecreatetruecolor($w, $h);
        $bg   = imagecolorallocate($img, 241, 245, 249);
        $navy = imagecolorallocate($img, 10, 36, 99);
        $gold = imagecolorallocate($img, 245, 158, 11);
        $white= imagecolorallocate($img, 255, 255, 255);
        $dark = imagecolorallocate($img, 15, 23, 42);

        imagefill($img, 0, 0, $bg);
        imagefilledrectangle($img, 0, 0, $w, 120, $navy);
        imagefilledrectangle($img, 0, 120, $w, 130, $gold);

        imagestring($img, 5, 40, 35, $this->toLatin1('UNEFA - ' . ($carnet['role_label'] ?? 'ESTUDIANTE')), $white);
        imagestring($img, 4, 40, 70, $this->toLatin1('CARNET INSTITUCIONAL'), $gold);

        $photoPath = $carnet['photo_disk_path'] ?? null;
        if (is_string($photoPath) && is_file($photoPath)) {
            $src = $this->createImageResourceFromFile($photoPath);
            if ($src) {
                imagecopyresampled($img, $src, 40, 160, 0, 0, 220, 260, imagesx($src), imagesy($src));
                imagedestroy($src);
            }
        }

        $cedula = (string) ($carnet['cedula'] ?? 'N/A');
        $nombre = (string) ($carnet['full_name'] ?? '');
        $vence  = (string) ($carnet['expiration_label'] ?? '');

        imagestring($img, 5, 290, 180, $this->toLatin1('C.I.: ' . $cedula), $dark);
        imagestring($img, 5, 290, 220, $this->toLatin1(mb_substr($nombre, 0, 34, 'UTF-8')), $dark);
        if (mb_strlen($nombre, 'UTF-8') > 34) {
            imagestring($img, 5, 290, 245, $this->toLatin1(mb_substr($nombre, 34, 34, 'UTF-8')), $dark);
        }
        imagestring($img, 4, 290, 295, $this->toLatin1('VENCE: ' . $vence), $navy);

        $qrFile = $this->generateQrPng($carnet, $tmpDir);
        if ($qrFile && is_file($qrFile)) {
            $qrSrc = @imagecreatefrompng($qrFile);
            if ($qrSrc) {
                imagecopyresampled($img, $qrSrc, 220, 460, 0, 0, 280, 280, imagesx($qrSrc), imagesy($qrSrc));
                imagedestroy($qrSrc);
            }
        }

        $out = $tmpDir . '/fallback_card.png';
        imagepng($img, $out);
        imagedestroy($img);

        return is_file($out) ? $out : null;
    }

    private function buildCarnet($account, ?string $activeRoleSlug): array
    {
        $activeRole = $this->resolveActiveRole($account);

        return CarnetFormatterService::buildCarnetPayload(
            $account,
            $activeRole?->role_name ?? 'Student',
            $activeRole?->credential_issued_at,
            $activeRole?->credential_expires_at,
            $activeRole?->credential_number,
            $activeRoleSlug,
        );
    }

    private function resolveActiveRole($account)
    {
        if (!$account || !method_exists($account, 'roles')) {
            return null;
        }

        $activeRoles = $account->roles()
            ->wherePivot('is_active', 1)
            ->orderBy('user_role.created_at', 'asc')
            ->get();

        return $activeRoles->first() ?? $account->roles()->first();
    }

    private function createImageResourceFromFile(string $filePath)
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $img = match ($ext) {
            'png'  => @imagecreatefrompng($filePath),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : false,
            'gif'  => function_exists('imagecreatefromgif') ? @imagecreatefromgif($filePath) : false,
            default => @imagecreatefromjpeg($filePath),
        };

        if ($img) {
            return $img;
        }

        $raw = @file_get_contents($filePath);
        if ($raw !== false && $raw !== '' && function_exists('imagecreatefromstring')) {
            $fromStr = @imagecreatefromstring($raw);
            if ($fromStr) {
                return $fromStr;
            }
        }

        return false;
    }

    private function prepareRoundedPhotoPng(array $carnet, string $tmpDir): ?string
    {
        $photoPath = $carnet['photo_disk_path'] ?? null;
        if (!is_string($photoPath) || $photoPath === '' || !is_file($photoPath)) {
            return null;
        }

        $ext = strtolower(pathinfo($photoPath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        if (!function_exists('imagecreatetruecolor')) {
            return $photoPath;
        }

        $src = $this->createImageResourceFromFile($photoPath);
        if (!$src) {
            return null;
        }

        $targetW = 720;
        $targetH = 720;
        $radius  = 60;

        $dst = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $transparent);

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        $targetRatio = $targetW / $targetH;
        $srcRatio    = $srcW / max(1, $srcH);

        if ($srcRatio > $targetRatio) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $targetRatio);
            $cropX = (int) round(($srcW - $cropW) / 2);
            $cropY = 0;
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $targetRatio);
            $cropX = 0;
            $cropY = (int) round(($srcH - $cropH) / 2);
        }

        imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $targetW, $targetH, $cropW, $cropH);

        $mask = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($mask, false);
        imagesavealpha($mask, true);
        $maskBg = imagecolorallocatealpha($mask, 0, 0, 0, 127);
        $maskFg = imagecolorallocatealpha($mask, 255, 255, 255, 0);
        imagefill($mask, 0, 0, $maskBg);

        imagefilledrectangle($mask, $radius, 0, $targetW - $radius, $targetH, $maskFg);
        imagefilledrectangle($mask, 0, $radius, $targetW, $targetH - $radius, $maskFg);
        imagefilledellipse($mask, $radius, $radius, $radius * 2, $radius * 2, $maskFg);
        imagefilledellipse($mask, $targetW - $radius, $radius, $radius * 2, $radius * 2, $maskFg);
        imagefilledellipse($mask, $radius, $targetH - $radius, $radius * 2, $radius * 2, $maskFg);
        imagefilledellipse($mask, $targetW - $radius, $targetH - $radius, $radius * 2, $radius * 2, $maskFg);

        for ($y = 0; $y < $targetH; $y++) {
            for ($x = 0; $x < $targetW; $x++) {
                $mAlpha = (imagecolorat($mask, $x, $y) >> 24) & 0x7F;
                if ($mAlpha > 0) {
                    $sColor   = imagecolorat($dst, $x, $y);
                    $r        = ($sColor >> 16) & 0xFF;
                    $g        = ($sColor >> 8) & 0xFF;
                    $b        = $sColor & 0xFF;
                    $sAlpha   = ($sColor >> 24) & 0x7F;
                    $finalAlpha = min(127, max($sAlpha, $mAlpha));
                    $newCol   = imagecolorallocatealpha($dst, $r, $g, $b, $finalAlpha);
                    imagesetpixel($dst, $x, $y, $newCol);
                }
            }
        }

        $outPng = $tmpDir . '/photo_rounded.png';
        imagepng($dst, $outPng);

        imagedestroy($src);
        imagedestroy($dst);
        imagedestroy($mask);

        return is_file($outPng) && filesize($outPng) > 0 ? $outPng : null;
    }

    private function generateQrPng(array $carnet, string $tmpDir): ?string
    {
        $qrValue = trim((string) (
            $carnet['qr_token']
            ?? $carnet['credential_number']
            ?? $carnet['cedula']
            ?? ''
        ));

        if ($qrValue === '') {
            return null;
        }

        $baseUrl = rtrim((string) config('app.url', ''), '/');
        if ($baseUrl === '') {
            $baseUrl = rtrim(url('/'), '/');
        }

        $activeRoleSlug = $carnet['active_role'] ?? $carnet['role_label'] ?? null;
        $roleSlug       = $activeRoleSlug
            ? CarnetFormatterService::slugifyRole((string) $activeRoleSlug)
            : null;

        $scanUrl = $baseUrl . '/carnet/scan/' . urlencode($qrValue);
        if ($roleSlug) {
            $scanUrl .= '?role=' . urlencode($roleSlug);
        }

        $rawPng = $tmpDir . '/qr_raw.png';
        $cmd    = 'qrencode -o ' . escapeshellarg($rawPng) . ' -s 10 -m 2 ' . escapeshellarg($scanUrl) . ' 2>&1';
        @exec($cmd, $output, $exitCode);

        if (!is_file($rawPng) || filesize($rawPng) <= 0) {
            return null;
        }

        if (!function_exists('imagecreatetruecolor')) {
            return $rawPng;
        }

        $src = @imagecreatefrompng($rawPng);
        if (!$src) {
            return $rawPng;
        }

        $size   = 520;
        $radius = 104;

        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, true);
        imagesavealpha($dst, true);

        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, imagesx($src), imagesy($src));

        $cornerMask = imagecreatetruecolor($size, $size);
        imagealphablending($cornerMask, false);
        imagesavealpha($cornerMask, true);
        $keepPixel  = imagecolorallocatealpha($cornerMask, 0, 0, 0, 127);
        $paintWhite = imagecolorallocatealpha($cornerMask, 255, 255, 255, 0);
        imagefill($cornerMask, 0, 0, $paintWhite);

        imagefilledrectangle($cornerMask, $radius, 0, $size - $radius, $size, $keepPixel);
        imagefilledrectangle($cornerMask, 0, $radius, $size, $size - $radius, $keepPixel);
        imagefilledellipse($cornerMask, $radius, $radius, $radius * 2, $radius * 2, $keepPixel);
        imagefilledellipse($cornerMask, $size - $radius, $radius, $radius * 2, $radius * 2, $keepPixel);
        imagefilledellipse($cornerMask, $radius, $size - $radius, $radius * 2, $radius * 2, $keepPixel);
        imagefilledellipse($cornerMask, $size - $radius, $size - $radius, $radius * 2, $radius * 2, $keepPixel);

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $mAlpha = (imagecolorat($cornerMask, $x, $y) >> 24) & 0x7F;
                if ($mAlpha === 0) {
                    imagesetpixel($dst, $x, $y, $white);
                }
            }
        }

        $outPng = $tmpDir . '/qr_rounded.png';
        imagepng($dst, $outPng);

        imagedestroy($src);
        imagedestroy($dst);
        imagedestroy($cornerMask);
        @unlink($rawPng);

        return is_file($outPng) && filesize($outPng) > 0 ? $outPng : $rawPng;
    }

    private function resolveTemplatePdfPath(string $roleLabel): string
    {
        $roleKey = match (strtoupper(trim($roleLabel))) {
            'COORDINADOR'         => 'Coordinador',
            'DIRECTOR'            => 'Director',
            'SUPER ADMINISTRADOR' => 'Super_Administrador',
            'DOCENTE'             => 'Docente',
            default               => 'Estudiante',
        };

        $candidateNames = [
            "CARNET_UNEFA_Plantilla_{$roleKey}.pdf",
            "CARNET_UNEFA_Plantilla_{$roleKey}_2.pdf",
            "plantilla_carnet_" . strtolower($roleKey) . ".pdf",
        ];

        $candidateDirs = [
            storage_path('app/carnet-templates/fpdi-ready'),
            storage_path('app/carnet-templates'),
            storage_path('app/carnets_templates'),
            storage_path('app/public/carnet-templates'),
            public_path('carnet-templates'),
        ];

        foreach ($candidateDirs as $dir) {
            foreach ($candidateNames as $name) {
                $fullPath = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
                if (is_file($fullPath)) {
                    return $fullPath;
                }
            }
        }

        return storage_path("app/carnet-templates/fpdi-ready/CARNET_UNEFA_Plantilla_{$roleKey}.pdf");
    }

    private function formatExpirationCompact(array $carnet): string
    {
        $expiresAt = trim((string) ($carnet['expires_at'] ?? ''));
        if ($expiresAt !== '') {
            try {
                $dt = Carbon::parse($expiresAt);
                $months = [
                    1 => 'ENE', 2 => 'FEB', 3 => 'MAR', 4 => 'ABR',
                    5 => 'MAY', 6 => 'JUN', 7 => 'JUL', 8 => 'AGO',
                    9 => 'SEP', 10 => 'OCT', 11 => 'NOV', 12 => 'DIC',
                ];
                $m = $months[(int) $dt->format('n')] ?? strtoupper($dt->format('M'));
                return $m . $dt->format('Y');
            } catch (\Throwable) {
                // Continúa al respaldo
            }
        }

        return (string) ($carnet['expiration_label'] ?? '');
    }

    private function formatCarnetName(array $carnet): string
    {
        $raw = trim((string) ($carnet['full_name'] ?? $carnet['display_name'] ?? ''));
        if ($raw === '') {
            return '';
        }

        if (str_contains($raw, ',')) {
            [$surnamesPart, $namesPart] = array_map('trim', explode(',', $raw, 2));
            $surnames = preg_split('/\s+/u', $surnamesPart, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $names    = preg_split('/\s+/u', $namesPart, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        } else {
            $tokens = preg_split('/\s+/u', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $count  = count($tokens);

            if ($count >= 4) {
                $names    = array_slice($tokens, 0, 2);
                $surnames = array_slice($tokens, 2, 2);
            } elseif ($count === 3) {
                $names    = [$tokens[0]];
                $surnames = [$tokens[1], $tokens[2]];
            } elseif ($count === 2) {
                $names    = [$tokens[0]];
                $surnames = [$tokens[1]];
            } else {
                $names    = $tokens;
                $surnames = [];
            }
        }

        $firstSurname         = $surnames[0] ?? '';
        $secondSurnameInitial = isset($surnames[1]) ? mb_substr($surnames[1], 0, 1, 'UTF-8') : '';
        $firstName            = $names[0] ?? '';
        $secondNameInitial    = isset($names[1]) ? mb_substr($names[1], 0, 1, 'UTF-8') : '';

        $parts = array_filter([
            $firstSurname,
            $secondSurnameInitial,
            $firstName,
            $secondNameInitial,
        ], static fn (string $v): bool => $v !== '');

        return mb_strtoupper(implode(' ', $parts), 'UTF-8');
    }

    private function stampFrontData(
        Fpdi $pdf,
        array $carnet,
        float $width,
        float $height,
        ?string $photoFile,
        ?string $qrFile
    ): void {
        $pdf->SetTextColor(0, 0, 0);

        $cedulaText   = $this->toLatin1(mb_strtoupper((string) ($carnet['cedula'] ?? 'N/A'), 'UTF-8'));
        $nameText     = $this->toLatin1($this->formatCarnetName($carnet));
        $venceCompact = $this->toLatin1(mb_strtoupper($this->formatExpirationCompact($carnet), 'UTF-8'));

        $photoW = min(120.0, max(10.0, $width - 10.0));
        $photoH = min(120.0, max(10.0, $height - 10.0));
        $maxPhotoX = max(0.0, $width - $photoW - 4.0);
        $photoX = min($maxPhotoX, max(4.0, ($width * 0.052) + 45.1));
        $photoY = max(4.0, ($height * 0.300) - 35.5);

        if ($photoFile && is_file($photoFile)) {
            $pdf->Image($photoFile, $photoX, $photoY, $photoW, $photoH);
        }

        $maxTextY = max(4.0, $height - 8.0);
        $moveLeft5Cm = 50.0;
        $moveRight3Cm = 30.0;
        $moveCedulaRight1Cm = 10.0;

        $textX = max(4.0, ($width * 0.422) - $moveLeft5Cm + $moveRight3Cm);
        $textW = max(10.0, min($width - $textX - 4.0, $width * 0.525));

        $cedulaX = min(max(4.0, $width - 14.0), $textX + $moveCedulaRight1Cm);
        $cedulaW = max(10.0, $width - $cedulaX - 4.0);

        $dropY = 12.0;
        $moveDown11Cm = 110.0;

        $cedulaY = min($maxTextY, ($height * 0.302) + $dropY + $moveDown11Cm);
        $nameY   = min($maxTextY, ($height * 0.338) + $dropY + $moveDown11Cm);

        $pdf->SetFont('Helvetica', 'B', 25);
        $pdf->SetXY($cedulaX, $cedulaY);
        $pdf->Cell($cedulaW, 8.5, $cedulaText, 0, 1, 'L');

        $pdf->SetFont('Helvetica', 'B', 25);
        $pdf->SetXY($textX, $nameY);
        $pdf->MultiCell($textW, 8.2, $nameText, 0, 'L');

        $maxVenceY = max(4.0, $height - 8.0);
        $venceY    = min($maxVenceY, ($height * 0.752) + 50.0);
        $pdf->SetFont('Helvetica', 'B', 20);
        $pdf->SetXY($width * 0.390, $venceY);
        $pdf->Cell($width * 0.220, 7.0, $venceCompact, 0, 1, 'C');

        if ($qrFile && is_file($qrFile)) {
            $qrW = min(65.0, max(10.0, $width - 8.0));
            $qrH = min(65.0, max(10.0, $height - 8.0));
            $maxQrX = max(4.0, $width - $qrW - 4.0);
            $maxQrY = max(4.0, $height - $qrH - 4.0);

            $qrX = max(4.0, min($maxQrX, ($width * 0.695) - 158.5));
            $qrY = max(4.0, min($maxQrY, ($height * 0.555) + 80.5));

            $pdf->Image($qrFile, $qrX, $qrY, $qrW, $qrH);
        }
    }

    private function toLatin1(string $value): string
    {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $value);
        return $converted !== false ? $converted : $value;
    }
}