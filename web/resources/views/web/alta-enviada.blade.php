@extends('layouts.publico')

@section('titulo', 'Solicitud enviada')

@section('contenido')
    <section class="container py-5 text-center" style="max-width: 640px">
        <i class="bi bi-check-circle-fill text-success display-3"></i>
        <h1 class="h3 mt-3">¡Gracias! Hemos recibido tu solicitud</h1>
        <p class="text-muted">La secretaría de la Hermandad la revisará y se pondrá en contacto contigo para completar la inscripción. Cuando te dé de alta podrás entrar en la zona de hermanos con tu correo y la contraseña que has elegido.</p>
        <a href="{{ route('web.inicio') }}" class="btn btn-primary mt-2">Volver al inicio</a>
    </section>
@endsection
