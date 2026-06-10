<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MakeUserCommand extends Command
{
    protected $signature = 'make:user
        {name? : Nombre completo del usuario}
        {email? : Correo electronico del usuario}
        {--password= : Contrasena del usuario}
        {--role=operator : Rol del usuario (admin o operator)}
        {--inactive : Crear el usuario como inactivo}';

    protected $description = 'Crear un nuevo usuario en el sistema';

    public function handle(): int
    {
        $name = $this->argument('name') ?? $this->ask('Nombre completo');
        $email = $this->argument('email') ?? $this->ask('Correo electronico');
        $role = $this->option('role');

        $password = $this->option('password');
        if (! $password) {
            $password = $this->secret('Contrasena (minimo 8 caracteres)');
            $passwordConfirmation = $this->secret('Confirmar contrasena');

            if ($password !== $passwordConfirmation) {
                $this->error('Las contrasenas no coinciden.');
                return Command::FAILURE;
            }
        }

        $validator = validator(compact('name', 'email', 'password', 'role'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', 'in:admin,operator'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return Command::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role,
            'is_active' => ! $this->option('inactive'),
        ]);

        $this->info("Usuario creado correctamente:");
        $this->line("  Nombre: {$user->name}");
        $this->line("  Email: {$user->email}");
        $this->line("  Rol: {$user->role}");
        $this->line("  Estado: " . ($user->is_active ? 'Activo' : 'Inactivo'));

        return Command::SUCCESS;
    }
}
