<?php

namespace App\Policies;

use App\Models\Factura;
use App\Models\User;

/**
 * Cada usuario solo ve, descarga y guarda sus facturas.
 * El administrador puede ver todas (las lista en su panel).
 */
class FacturaPolicy
{
    public function view(User $user, Factura $factura): bool
    {
        return $user->is_admin || $factura->user_id === $user->id;
    }

    public function download(User $user, Factura $factura): bool
    {
        return $this->view($user, $factura);
    }
}
