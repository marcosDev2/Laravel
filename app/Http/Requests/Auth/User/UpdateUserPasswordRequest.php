<?php

namespace App\Http\Requests\Auth\User;

use App\Models\User;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdateUserPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = User::query()->with('gruposPermissao')->where('uuid', $this->route('id'))->first();

        if ($actor instanceof User && $target instanceof User) {
            abort_unless(
                app(PermissaoGrupoAccessService::class)->userPodeAcessarUsuario($actor, $target),
                404
            );
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(9)->mixedCase()->numbers()->symbols(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'A senha é obrigatória.',
            'password.confirmed' => 'A confirmação de senha não confere.',
        ];
    }
}
