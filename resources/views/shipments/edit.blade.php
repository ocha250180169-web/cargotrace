@extends('layouts.app')
@section('title', 'Edit Shipment')
@section('heading', 'Edit Shipment')
@section('content')
    @include('shipments._form', ['editing' => true])
@endsection
