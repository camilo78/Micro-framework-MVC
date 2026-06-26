<?php
$this->extend('layouts.app');
$title = 'Sin permiso';
?>

<div class="page-head">
    <div>
        <h1>403 — Sin permiso</h1>
        <p class="page-head__sub">No tenés autorización para acceder a este recurso</p>
    </div>
    <a class="btn btn--ghost" href="/"><i class="ti ti-arrow-left" aria-hidden="true"></i> Volver al inicio</a>
</div>

<div class="card">
    <div class="empty-state">Tu rol no incluye el permiso necesario para esta acción.</div>
</div>
