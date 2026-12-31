<?php

namespace App\Policies;

use App\Models\Consulta;
use App\Models\Prontuario;
use App\Models\User;

class ProntuarioPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'medico']);
    }

    public function view(User $user, Prontuario $prontuario): bool
    {
        return $this->ehAdminOuDono($user, $prontuario);
    }

    public function create(User $user, Consulta $consulta): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'medico' && $user->medico?->id === $consulta->medico_id);
    }

    public function update(User $user, Prontuario $prontuario): bool
    {
        return $this->ehAdminOuDono($user, $prontuario);
    }

    public function delete(User $user, Prontuario $prontuario): bool
    {
        return $user->role === 'admin';
    }

    private function ehAdminOuDono(User $user, Prontuario $prontuario): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'medico' && $user->medico?->id === $prontuario->medico_id);
    }
}