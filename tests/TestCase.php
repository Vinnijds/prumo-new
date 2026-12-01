<?php

namespace Tests;

use App\Models\Business;
use App\Support\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Empresa do sistema no teste: todo dado operacional pertence a ela, como no sistema real. */
    protected ?Business $business = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (in_array(RefreshDatabase::class, class_uses_recursive($this), true) && $this->usesDefaultBusiness()) {
            $this->business = Business::factory()->create(['name' => 'Empresa Teste', 'slug' => 'empresa-teste']);
            $this->useCompany($this->business);
        }
    }

    /**
     * Testes que montam o próprio cenário (ex: outra empresa no banco, como o de produção) desligam a padrão.
     */
    protected function usesDefaultBusiness(): bool
    {
        return true;
    }

    /** Define a empresa do sistema (COMPANY_SLUG), mesmo com outras empresas no banco. */
    protected function useCompany(Business $business): void
    {
        config(['app.company_slug' => $business->slug]);
        Company::forget();
    }
}
