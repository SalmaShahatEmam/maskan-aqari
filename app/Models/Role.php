<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Spatie\Translatable\HasTranslations;

class   Role extends  \Spatie\Permission\Models\Role
{
    use ModelTrait;

    use HasTranslations;
    public $translatable = ['name'];

    public const DEFAULT_ROLE_SUPER_ADMIN = 'admin';
    public const DEFAULT_ROLE_CLIENT = 'client';
    public const ROLE_INDIVIDUAL = 'individual';
    public const ROLE_OWNER = 'owner';
    public const ROLE_BROKER = 'broker';
    public const ROLE_COMPANY_OWNER = 'company-owner';
    public const ROLE_COMPANY_MANAGER = 'company-manager';
    public const ROLE_COMPANY_EMPLOYEE = 'company-employee';


    protected array $filters = [
        'keyword'
    ];
   
    protected function asJson($value, $flag = JSON_UNESCAPED_UNICODE)
    {
        return json_encode($value, $flag);
    }
    # public array $definedRelations = [];
    public function scopeOfKeyword($query, $keyword)
    {
        $columns = implode(',', $this->searchable ?? []);

        if (empty($keyword) || empty($columns)) {
            return $query;
        }

        return $query->whereRaw("CONCAT_WS(' ', {$columns}) like '%{$keyword}%'");
    }
}
