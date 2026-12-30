@extends('layouts.app')
@section('title', $vehicle->plate)
@section('subtitle', 'Araç bilgilerini düzenle')
@section('content')
    @include('vehicles.partials.form')
@endsection
