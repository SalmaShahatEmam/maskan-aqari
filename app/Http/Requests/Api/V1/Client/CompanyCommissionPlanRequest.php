<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Models\Company;
use App\Models\CompanyCommissionPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @bodyParam months integer required Number of months for this commission plan (1-120). Example: 12
 * @bodyParam commission_percentage number required Broker commission percentage (0-100). Example: 10.5
 * @bodyParam is_active boolean optional Whether this commission plan is active. Example: true
 */
class CompanyCommissionPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $companyId = $this->resolveCompanyId();

        /** @var CompanyCommissionPlan|int|string|null $routePlan */
        $routePlan = $this->route('commissionPlan');
        $planId = $routePlan instanceof CompanyCommissionPlan ? $routePlan->id : $routePlan;

        $uniqueMonths = Rule::unique('company_commission_plans', 'months')
            ->where(fn ($query) => $query->where('company_id', $companyId));

        if ($planId) {
            $uniqueMonths->ignore($planId);
        }

        return [
            'months' => array_filter([
                $isUpdate ? 'sometimes' : null,
                'required',
                'integer',
                'min:1',
                'max:120',
                $uniqueMonths,
            ]),
            'commission_percentage' => array_filter([
                $isUpdate ? 'sometimes' : null,
                'required',
                'numeric',
                'min:0',
                'max:100',
            ]),
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'months' => __('Months'),
            'commission_percentage' => __('Commission Percentage'),
            'is_active' => __('Is Active'),
        ];
    }

    private function resolveCompanyId(): ?int
    {
        $user = $this->user();
        if (! $user) {
            return null;
        }

        if ($user->company_id) {
            return (int) $user->company_id;
        }

        return Company::query()->where('owner_id', $user->id)->value('id');
    }
}
