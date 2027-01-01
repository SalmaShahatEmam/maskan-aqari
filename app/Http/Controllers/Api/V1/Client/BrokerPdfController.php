<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Client\GenerateBrokerPropertiesPdfRequest;
use App\Services\Client\BrokerPdfExportService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class BrokerPdfController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly BrokerPdfExportService $pdfExportService
    ) {
    }

    /**
     * Generate Broker Properties PDF Brochure.
     *
     * Generate a customized PDF brochure for selected properties using the broker's public identity,
     * custom PDF-only offer prices, and display toggles (`show_phone`, `show_whatsapp`, `show_brand`, `include_map`).
     *
     * Set `download=true` to stream the raw PDF binary directly; otherwise returns JSON with `pdf_url` ready for viewing or sharing.
     */
    public function generate(GenerateBrokerPropertiesPdfRequest $request): JsonResponse|Response
    {
        $result = $this->pdfExportService->generate(
            $request->user(),
            $request->validated()
        );

        if ($request->boolean('download')) {
            return response($result['binary'], 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $result['file_name'] . '"',
            ]);
        }

        return $this->respondWithSuccess(__('PDF brochure generated successfully'), [
            'pdf_url' => $result['pdf_url'],
            'file_name' => $result['file_name'],
            'properties_count' => $result['properties_count'],
        ]);
    }
}
