<?php

namespace App\Enum;

enum UserTypeEnum: string
{
    public const ADMIN = 'admin';
  //  public const INDIVIDUAL = 'individual';
    public const OWNER = 'owner';
    public const BROKER = 'broker';
    public const COMPANY_OWNER = 'company_owner';
    public const COMPANY_EMPLOYEE = 'company_employee';

    public static function appTypes(): array
    {
        return [
            self::INDIVIDUAL,
            self::OWNER,
            self::BROKER,
            self::COMPANY_OWNER,
            self::COMPANY_EMPLOYEE,
        ];
    }

    public static function companyTypes(): array
    {
        return [
            self::COMPANY_OWNER,
            self::COMPANY_EMPLOYEE,
        ];
    }
}
