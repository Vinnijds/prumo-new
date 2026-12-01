<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Necessário para $this->authorize() (usado no cancelamento e na edição de perfil do cliente)
    use AuthorizesRequests;
}
