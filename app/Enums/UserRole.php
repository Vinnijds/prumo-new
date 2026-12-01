<?php

namespace App\Enums;

/**
 * Papel do usuário: admin (gestor da empresa), professional (instalador) ou customer (cliente).
 */
enum UserRole: string
{
    case ADMIN = 'admin';
    case PROFESSIONAL = 'professional';
    case CUSTOMER = 'customer';
}
