<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Personalização da empresa: nome público, logotipo e cor de destaque (usados no site e nos painéis).
 */
class BrandingController extends Controller
{
    public function edit()
    {
        return view('admin.branding.edit', ['business' => Company::business()]);
    }

    public function update(Request $request)
    {
        $business = Company::business();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'brand_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'logo.image' => 'O logotipo precisa ser uma imagem.',
            'logo.mimes' => 'Formatos aceitos: JPG, PNG ou WEBP.',
            'logo.max' => 'O logotipo deve ter no máximo 2 MB.',
            'brand_color.regex' => 'Escolha uma cor válida (ex: #C2941D).',
        ], [
            'name' => 'nome público',
            'logo' => 'logotipo',
            'brand_color' => 'cor da empresa',
        ]);

        $oldLogo = $business->logo_path;

        $business->name = $validated['name'];
        // Cor de destaque: vazia = padrão (âmbar)
        $business->brand_color = !empty($validated['brand_color']) ? strtoupper($validated['brand_color']) : null;

        if ($request->hasFile('logo')) {
            $business->logo_path = $request->file('logo')->store('businesses/logos', 'public');
        }

        $business->save();

        // Substituição: remove o arquivo antigo somente após salvar o novo
        if ($request->hasFile('logo') && $oldLogo && $oldLogo !== $business->logo_path) {
            Storage::disk('public')->delete($oldLogo);
        }

        return redirect()->route('admin.branding.edit')->with('success', 'Personalização salva com sucesso!');
    }
}
