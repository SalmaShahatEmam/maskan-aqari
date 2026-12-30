<?php

namespace App\Services\Client;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;

class EmployeeWhatsAppInvitationService
{
    private const PERMISSION_LABELS_AR = [
        'company-properties-index' => 'عرض عقارات الشركة',
        'company-properties-show' => 'عرض تفاصيل العقارات',
        'company-properties-create' => 'إضافة عقارات جديدة',
        'company-properties-edit' => 'تعديل بيانات العقارات والأسعار وحالة الإتاحة',
        'company-properties-delete' => 'حذف العقارات',
        'company-employees-index' => 'عرض قائمة الموظفين',
        'company-employees-show' => 'عرض تفاصيل الموظفين',
        'company-employees-create' => 'إضافة موظفين جدد',
        'company-employees-edit' => 'تعديل بيانات وصلاحيات الموظفين',
        'company-employees-delete' => 'حذف الموظفين',
        'company-employees-activate' => 'تفعيل وإيقاف حسابات الموظفين',
        'company-profile-edit' => 'تعديل بيانات الشركة',
    ];

    private const DIVIDER = '──────────────';

    /**
     * Build a ready-to-share WhatsApp invitation payload (wa.me URL + message).
     *
     * @return array{phone: string, company_logo: ?string, message: string, url: string}
     */
    public function build(Employee $employee, User $inviter, string $plainPassword): array
    {
        $inviter->loadMissing(['company', 'ownedCompany']);
        $company = $employee->company ?? $inviter->company ?? $inviter->ownedCompany;

        $companyName = trim((string) ($company?->name ?: config('app.name')));
        $companyLogo = $company?->logo_url ?: null;
        $inviterName = trim((string) ($inviter->name ?: ''));

        $roleLabel = $employee->role_slug === Role::ROLE_COMPANY_MANAGER
            ? 'مدير شركة (صلاحيات كاملة)'
            : 'موظف شركة (صلاحيات محدودة)';

        $permissionLines = $this->resolvePermissionLabels($employee);
        $formattedPermissions = implode("\n", array_map(fn (string $label) => "- {$label}", $permissionLines));

        $lines = [
            "مرحباً *{$employee->name}*،",
            '',
            "أهلاً بك معنا في فريق عمل *{$companyName}*.",
            $inviterName !== '' && $inviterName !== $companyName
                ? "تمت دعوتك للانضمام إلى المنصة بواسطة *{$inviterName}*."
                : 'تمت دعوتك للانضمام إلى حساب الشركة على المنصة.',
        ];

        if ($companyLogo) {
            $lines[] = '';
            $lines[] = 'شعار الشركة:';
            $lines[] = $companyLogo;
        }

        $lines = array_merge($lines, [
            '',
            self::DIVIDER,
            '',
            '*بيانات تسجيل الدخول:*',
            '',
            'البريد الإلكتروني:',
            $employee->email,
            '',
            'كلمة المرور:',
            $plainPassword,
            '',
            self::DIVIDER,
            '',
            '*الدور الوظيفي:*',
            $roleLabel,
            '',
            '*الصلاحيات المتاحة لك:*',
            $formattedPermissions,
            '',
            self::DIVIDER,
            '',
            'نتمنى لك تجربة عمل موفقة مع فريقنا.',
            'يرجى تغيير كلمة المرور بعد أول تسجيل دخول للحفاظ على أمان حسابك.',
        ]);

        $message = implode("\n", $lines);
        $phone = $this->normalizePhone($employee->whatsapp_country_code, $employee->whatsapp);
        $url = "https://wa.me/{$phone}?text=" . rawurlencode($message);

        return [
            'phone' => $phone,
            'company_logo' => $companyLogo,
            'message' => $message,
            'url' => $url,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function resolvePermissionLabels(Employee $employee): array
    {
        $role = Role::query()
            ->where('slug', $employee->role_slug)
            ->where('guard_name', 'api')
            ->with('permissions')
            ->first();

        $permissionNames = $role?->permissions->pluck('name')->all() ?? [];

        if (empty($permissionNames)) {
            $permissionNames = $employee->role_slug === Role::ROLE_COMPANY_MANAGER
                ? array_keys(self::PERMISSION_LABELS_AR)
                : [
                    'company-properties-index',
                    'company-properties-show',
                    'company-properties-create',
                    'company-properties-edit',
                ];
        }

        $labels = [];
        foreach ($permissionNames as $name) {
            if (isset(self::PERMISSION_LABELS_AR[$name])) {
                $labels[] = self::PERMISSION_LABELS_AR[$name];
            }
        }

        return array_values(array_unique($labels));
    }

    private function normalizePhone(?string $countryCode, ?string $number): string
    {
        $cc = preg_replace('/\D+/', '', (string) $countryCode);
        $local = preg_replace('/\D+/', '', (string) $number);

        // Remove redundant trunk '0' after Egyptian country code (e.g. +20 010... -> 2010...)
        if ($cc === '20' && str_starts_with($local, '0')) {
            $local = ltrim($local, '0');
        }

        return $cc . $local;
    }
}
