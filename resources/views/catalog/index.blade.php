@extends('layouts.client')

@section('title', 'Usluge')

@section('content')
    <header class="catalog-header">
        <h1>Naše usluge</h1>
        <p>Izaberi uslugu koju želiš da zakažeš</p>
    </header>

    @if (count($tree) == 0)
        <div class="catalog-empty">Usluge će uskoro biti dostupne.</div>
    @else
        @foreach ($tree as $node)
            @include('catalog._node', ['node' => $node, 'depth' => 0])
        @endforeach
    @endif
@endsection
