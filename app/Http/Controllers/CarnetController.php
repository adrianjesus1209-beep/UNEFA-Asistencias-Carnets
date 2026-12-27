<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Exceptions\NotFoundException;
use App\Http\Requests\Carnet\ScanInfoRequest;
use App\Services\Carnet\CarnetPageService;
use App\Services\Carnet\CarnetPdfService;
use App\Services\Carnet\CarnetScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CarnetController extends Controller
{
    public function __construct(
        private readonly CarnetScanService $scanService,
        private readonly CarnetPdfService $pdfService,
        private readonly CarnetPageService $pageService,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        $payload = $this->scanService->buildCarnetForUser(
            $request->user(),
            $request->query('role') ?? $request->header('X-Active-Role'),
        );

        return response()->json([
            'ok'     => true,
            'carnet' => $payload,
        ]);
    }

    public function download(Request $request): Response
    {
        [$pdfBinary, $filename] = $this->pdfService->renderForRequest(
            $request->user(),
            $request->query('role') ?? $request->header('X-Active-Role'),
        );

        return response($pdfBinary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function pages(Request $request): JsonResponse
    {
        $carnet = $this->scanService->buildCarnetForUser(
            $request->user(),
            $request->query('role') ?? $request->header('X-Active-Role'),
        );

        $result = $this->pageService->renderPages($carnet, $request->user());

        return response()->json([
            'ok'           => true,
            'front'        => $result['images'][0] ?? null,
            'back'         => $result['images'][1] ?? null,
            'pages'        => $result['images'],
            'primary_role' => $carnet['primary_role'] ?? null,
            'active_role'  => $carnet['active_role'] ?? null,
            'all_roles'    => $carnet['all_roles'] ?? [],
        ]);
    }

    public function scanInfo(ScanInfoRequest $request): JsonResponse
    {
        $data = $this->scanService->resolvePublicScanData(
            $request->validated('qr_token'),
            $request->validated('role'),
        );

        if (!$data) {
            throw new NotFoundException('Carnet no válido o usuario no encontrado.');
        }

        return response()->json([
            'ok'   => true,
            'data' => $data,
        ]);
    }

    public function scanPage(Request $request, string $token): Response
    {
        $data = $this->scanService->resolvePublicScanData($token, $request->query('role'));

        if (!$data) {
            return response()->view('carnet.scan-error', [
                'message' => 'El código QR escaneado no corresponde a un carnet UNEFA válido.',
            ], 404);
        }

        return response()->view('carnet.scan-result', [
            'data' => $data,
        ]);
    }
}