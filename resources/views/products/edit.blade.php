@extends('layouts.app')

@section('title', 'Editar producto')

@section('content')
    <div class="product-modal-panel mx-auto">
        <div class="product-modal-body">
            @include('products._form', ['standalone' => true])
        </div>
    </div>
@endsection
