<?php

namespace App\Services\Routing;

use RuntimeException;

/** O provedor de rotas não respondeu (fora do ar, cota esgotada, chave inválida ou não configurada). */
class RoutingUnavailable extends RuntimeException
{
}
