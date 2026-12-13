@extends('layouts.portal')

@section('titulo', 'Mi lotería')

@section('pagina')
    @include('loteria._propia', ['vinculado' => true])
    <p class="small text-muted mt-3">Si ves algún error, habla con quien te entregó la lotería o con la tesorería de la Hermandad.</p>
@endsection
