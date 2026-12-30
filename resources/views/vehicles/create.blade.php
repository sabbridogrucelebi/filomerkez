@extends('layouts.app')
@section('title', 'Araç ekle')
@section('subtitle', 'Yalnız plaka zorunlu, kalanını sonra tamamlayabilirsiniz')
@section('content')
    @include('vehicles.partials.form', ['vehicle' => new \App\Models\Fleet\Vehicle])
@endsection
