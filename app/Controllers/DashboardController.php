<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Usuario;
use Core\Response;
use Core\View;

/**
 * Dashboard de inicio. Resume el estado del módulo de usuarios con datos
 * reales (sin contenido ficticio).
 */
final class DashboardController
{
    public function index(): Response
    {
        $total     = Usuario::query()->count();
        $activos   = Usuario::where('activo', 1)->count();
        $inactivos = $total - $activos;
        $pctActivos = $total > 0 ? (int) round(($activos / $total) * 100) : 0;

        $recientes = Usuario::query()
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();

        return (new Response())->body((new View())->render('dashboard.index', [
            'total'      => $total,
            'activos'    => $activos,
            'inactivos'  => $inactivos,
            'pctActivos' => $pctActivos,
            'recientes'  => $recientes,
        ]));
    }
}
