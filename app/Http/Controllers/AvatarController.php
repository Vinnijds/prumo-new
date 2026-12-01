<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Foto do perfil do próprio profissional: cadastrar, trocar ou remover.
 * A imagem chega já enquadrada pelo editor (resources/js/image-cropper.js), em 512x512.
 */
class AvatarController extends Controller
{
    public function update(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'Escolha uma foto.',
            'avatar.image' => 'A foto precisa ser uma imagem.',
            'avatar.mimes' => 'Formatos aceitos: JPG, PNG ou WEBP.',
            'avatar.max' => 'A foto deve ter no máximo 2 MB.',
        ]);

        $user = $request->user();
        $old = $user->avatar;
        $user->forceFill(['avatar' => $request->file('avatar')->store('avatars', 'public')])->save();
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('success', 'Foto atualizada.');
    }

    public function destroy(Request $request)
    {
        self::remove($request->user());

        return back()->with('success', 'Foto removida.');
    }

    /** Apaga a foto (também usada pelo admin em caso de abuso). */
    public static function remove(\App\Models\User $user): void
    {
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->forceFill(['avatar' => null])->save();
        }
    }
}
