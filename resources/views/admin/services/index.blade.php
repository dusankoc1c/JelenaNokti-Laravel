@extends('layouts.admin-panel')

@section('title', 'Usluge - Admin')

@section('content')
    <div class="page-header page-header--with-action">
        <div>
            <h1 class="page-header__title">Usluge</h1>
            <p class="page-header__subtitle">Sve što klijenti mogu da zakažu</p>
        </div>
        <a href="{{ route('admin.services.create') }}" class="btn btn--primary">+ Nova usluga</a>
    </div>

    <div class="section-box">
        @if (count($services) == 0)
            <div class="empty-state">
                Još nema usluga. Prvo dodaj bar jednu kategoriju, pa onda prvu uslugu.
            </div>
        @else
            <table class="data-table">
                <thead>
                <tr>
                    <th></th>
                    <th>Naziv</th>
                    <th>Kategorija</th>
                    <th>Cena</th>
                    <th>Trajanje</th>
                    <th>Status</th>
                    <th class="data-table__actions">Akcije</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($services as $service)
                    <tr>
                        <td>
                            @if ($service->image_url != null)
                                <img src="{{ $service->image_url }}" alt="" class="thumb">
                            @else
                                <div class="thumb thumb--empty"></div>
                            @endif
                        </td>
                        <td>{{ $service->name }}</td>
                        <td>
                            @if ($service->category->parent != null)
                                {{ $service->category->parent->name }} ›
                            @endif
                            {{ $service->category->name }}
                        </td>
                        <td>{{ $service->price_label }}</td>
                        <td>{{ $service->duration_label }}</td>
                        <td>
                            @if ($service->is_active)
                                <span class="badge badge--active">Aktivna</span>
                            @else
                                <span class="badge badge--inactive">Neaktivna</span>
                            @endif
                        </td>
                        <td class="data-table__actions">
                            <a href="{{ route('admin.services.edit', $service) }}" class="btn btn--small btn--ghost">Izmeni</a>

                            <form method="POST" action="{{ route('admin.services.toggle', $service) }}" class="inline-form">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn--small btn--ghost">
                                    @if ($service->is_active)
                                        Deaktiviraj
                                    @else
                                        Aktiviraj
                                    @endif
                                </button>
                            </form>

                            <form method="POST" action="{{ route('admin.services.destroy', $service) }}" class="inline-form"
                                  onsubmit="return confirm('Obrisati uslugu?')">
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
