<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('admin:create-user {name} {email} {document_type} {document_number}')]
#[Description('Crea una cuenta de administrador con contraseña solicitada de forma segura.')]
class CreateAdminUser extends Command
{
    public function handle(): int
    {
        $password = $this->secret('Contraseña (mínimo 12 caracteres)');
        $confirmation = $this->secret('Confirma la contraseña');
        $validated = Validator::make([
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'document_type' => $this->argument('document_type'),
            'document_number' => $this->argument('document_number'),
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'document_type' => ['required', 'string', 'in:cedula_ciudadania,tarjeta_identidad,cedula_extranjeria'],
            'document_number' => ['required', 'string', 'max:30', 'regex:/^[0-9]+$/', 'unique:users,id'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ])->validate();

        User::create([
            'id' => $validated['document_number'],
            'document_type' => $validated['document_type'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'gender' => 'prefiero_no_decir',
            'password' => $validated['password'],
            'is_admin' => true,
        ]);

        $this->components->info('La cuenta administradora se creó correctamente.');

        return self::SUCCESS;
    }
}
