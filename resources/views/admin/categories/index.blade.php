@extends('layouts.admin-panel')

@section('title', 'Kategorije - Admin')

@section('content')
    <div class="page-header page-header--with-action">
        <div>
            <h1 class="page-header__title">Kategorije</h1>
            <p class="page-header__subtitle">Grupiši usluge u kategorije i podkategorije</p>
        </div>
        <a href="{{ route('admin.categories.create') }}" class="btn btn--primary">+ Nova kategorija</a>
    </div>

    <div class="section-box">
        @if (count($flatList) == 0)
            <div class="empty-state">
                Još nema kategorija. Dodaj prvu, na primer „Manikir" ili „Pedikir".
            </div>
        @else
            <table class="data-table">
                <thead>
                <tr>
                    <th>Naziv</th>
                    <th>Usluge</th>
                    <th>Status</th>
                    <th class="data-table__actions">Akcije</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($flatList as $item)
                    @php
                        $category = $item['category'];
                        $indent = $item['depth'] * 28;
                    @endphp
                    <tr>
                        <td>
                                <span style="padding-left: {{ $indent }}px">
                                    @if ($item['depth'] > 0)
                                        ↳
                                    @endif
                                    {{ $category->name }}
                                </span>
                        </td>
                        <td>{{ $category->services_count }}</td>
                        <td>
                            @if ($category->is_active)
                                <span class="badge badge--active">Aktivna</span>
                            @else
                                <span class="badge badge--inactive">Neaktivna</span>
                            @endif
                        </td>
                        <td class="data-table__actions">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn--small btn--ghost">Izmeni</a>

                            <form method="POST" action="{{ route('admin.categories.toggle', $category) }}" class="inline-form">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn--small btn--ghost">
                                    @if ($category->is_active)
                                        Deaktiviraj
                                    @else
                                        Aktiviraj
                                    @endif
                                </button>
                            </form>

                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline-form"
                                  onsubmit="return confirm('Obrisati kategoriju?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--small btn--danger">Obriši</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
