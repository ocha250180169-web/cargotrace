@extends('layouts.app')
@section('title', 'Create Shipment')
@section('heading', 'Create Shipment')
@section('content')
    @include('shipments._form', ['editing' => false])
@endsection
