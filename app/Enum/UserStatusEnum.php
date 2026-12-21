<?php

namespace App\Enum;

enum UserStatusEnum: string
{
    public const ACTIVE = 'ACTIVE';
    public const PENDING = 'PENDING';
    public const SUSPENDED = 'SUSPENDED';
    public const REJECTED = 'REJECTED';
}
