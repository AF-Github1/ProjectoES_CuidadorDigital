<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('client.profile.edit', [
            'client' => $request->user('client'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $client = $request->user('client');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('client', 'email')->ignore($client?->id_user, 'id_user'),
                'unique:admin,email',
            ],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'current_password' => ['nullable', 'required_with:password', 'current_password:client'],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
        ], [
            'email.unique' => 'Este endereço de e-mail já está registado noutra conta.',
            'current_password.required_with' => 'Indique a sua palavra-passe atual para definir uma nova.',
            'current_password.current_password' => 'A palavra-passe atual está incorreta.',
            'password.confirmed' => 'A confirmação da nova palavra-passe não coincide.',
        ], [
            'name' => 'nome',
            'email' => 'e-mail',
            'phone' => 'telefone',
            'address' => 'morada',
            'current_password' => 'palavra-passe atual',
            'password' => 'nova palavra-passe',
        ]);

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $attributes['password'] = $validated['password'];
        }

        $client->update($attributes);

        return redirect()
            ->route('client.profile.edit')
            ->with('success', 'Perfil atualizado com sucesso.');
    }
}
