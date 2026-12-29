<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Client\UpdateCompanyDocumentsRequest;
use App\Http\Requests\Api\V1\Client\UpdateCompanyProfileRequest;
use App\Http\Resources\Api\V1\Client\CompanyResource;
use App\Services\Client\CompanyProfileService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyProfileController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly CompanyProfileService $companyProfileService
    ) {
    }

    /**
     * Get Company Profile.
     *
     * Return the authenticated company's profile details, city, location, and uploaded official documents.
     * Accessible by company owners and company employees.
     */
    public function show(Request $request): JsonResponse
    {
        $company = $this->companyProfileService->show($request->user());

        return $this->respondWithModelData(new CompanyResource($company));
    }

    /**
     * Update Company Profile.
     *
     * Update the authenticated company's basic details (name, contact numbers, city, location, address, and logo).
     * Allowed for company owners and company managers. Supports PUT/PATCH or multipart POST.
     */
    public function update(UpdateCompanyProfileRequest $request): JsonResponse
    {
        $company = $this->companyProfileService->updateProfile($request->user(), $request);

        return $this->respondWithModelData(new CompanyResource($company));
    }

    /**
     * Update Company Documents.
     *
     * Upload or replace the company's official documents (commercial register, tax card, national ID front/back, passport, or identity proof).
     * Allowed for company owners and company managers.
     */
    public function updateDocuments(UpdateCompanyDocumentsRequest $request): JsonResponse
    {
        $company = $this->companyProfileService->updateDocuments($request->user(), $request);

        return $this->respondWithModelData(new CompanyResource($company));
    }
}
