<?php

namespace Tests\Feature\Branding;

use App\Models\Business;
use App\Models\User;
use App\Support\BrandPalette;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Cor de destaque escolhida na Personalização: salva, validada e aplicada às telas da empresa. */
class BrandColorTest extends TestCase
{
    use RefreshDatabase;

    protected function usesDefaultBusiness(): bool
    {
        return false;
    }

    private function adminWithShop(?string $color = null): User
    {
        $admin = User::factory()->create(['role' => 'admin', 'business_id' => null]);
        $shop = Business::create(['owner_id' => $admin->id, 'name' => 'Sol', 'slug' => 'sol', 'brand_color' => $color]);
        $admin->forceFill(['business_id' => $shop->id])->save();

        return $admin->fresh();
    }

    public function test_default_color_is_amber_until_the_company_chooses_one()
    {
        $this->assertSame('#C2941D', (new Business())->accentColor());
        $this->assertSame('#1F6F8B', (new Business(['brand_color' => '#1f6f8b']))->accentColor());
    }

    public function test_admin_saves_color_and_pages_use_it()
    {
        $admin = $this->adminWithShop();

        $this->actingAs($admin)->put(route('admin.branding.update'), ['name' => 'Sol', 'brand_color' => '#1f6f8b'])
            ->assertSessionHasNoErrors();

        $this->assertSame('#1F6F8B', $admin->fresh()->business->brand_color);
        $this->actingAs($admin)->get(route('admin.branding.edit'))->assertSee('--brand-rgb:31 111 139', false);
    }

    public function test_invalid_color_is_rejected_and_empty_restores_default()
    {
        $admin = $this->adminWithShop('#1F6F8B');

        $this->actingAs($admin)->put(route('admin.branding.update'), ['name' => 'Sol', 'brand_color' => 'red'])
            ->assertSessionHasErrors('brand_color');
        $this->assertSame('#1F6F8B', $admin->fresh()->business->brand_color);

        $this->actingAs($admin)->put(route('admin.branding.update'), ['name' => 'Sol', 'brand_color' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($admin->fresh()->business->brand_color);
    }

    public function test_light_color_gets_dark_text()
    {
        $this->assertSame(BrandPalette::INK, BrandPalette::textOn('#C2941D'));
        $this->assertSame('#FFFFFF', BrandPalette::textOn('#9B2335'));
    }
}
