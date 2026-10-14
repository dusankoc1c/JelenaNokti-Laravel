@extends('layouts.admin-panel')

@php
    $nameValue = '';
    $parentValue = null;
    $sortValue = 0;
    $isActiveValue = true;

    if ($category == null) {
        $pageTitle = 'Nova kategorija';
        $formAction = route('admin.categories.store');
    } else {
        $pageTitle = 'Izmena kategorije';
        $formAction = route('admin.categories.update', $category);
        $nameValue = $category->name;
        $parentValue = $category->parent_id;
        $sortValue = $category->sort_order;
        $isActiveValue = $category->is_active;
    }
@endphp

@section('title', $pageTitle . ' - Admin')

@section('content')
    <div class="page-header">
        <h1 class="page-header__title">{{ $pageTitle }}</h1>
    </div>

    <div class="section-box form-box">
        <form method="POST" action="{{ $formAction }}">
            @csrf
            @if ($category != null)
                @method('PUT')
            @endif

            <div class="form-group">
                <label for="name">Naziv</label>
                <input type="text" id="name" name="name" value="{{ old('name', $nameValue) }}"
                       placeholder="npr. Gel lak">
                @error('name')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="parent_id">Pripada kategoriji</label>
                <select id="parent_id" name="parent_id">
                    <option value="">- Glavna kategorija -</option>
                    @foreach ($parentOptions as $option)
                        <option value="{{ $option['category']->id }}"
                                @if (old('parent_id', $parentValue) == $option['category']->id) selected @endif>
                            {{ str_repeat('— ', $option['depth']) }}{{ $option['category']->name }}
                        </option>
                    @endforeach
                </select>
                <div class="form-hint">Ostavi prazno ako je ovo glavna kategorija (npr. Manikir).</div>
                @error('parent_id')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="sort_order">Redosled prikaza</label>
                <input type="number" id="sort_order" name="sort_order" min="0"
                       value="{{ old('sort_order', $sortValue) }}">
                <div class="form-hint">Manji broj se prikazuje pre. Ako je isti, ide po abecedi.</div>
                @error('sort_order')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group form-group--checkbox">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" id="is_active" name="is_active" value="1"
                       @if (old('is_active', $isActiveValue)) checked @endif>
                <label for="is_active">Aktivna (vidljiva klijentima)</label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Sačuvaj</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn--ghost">Otkaži</a>
            </div>
        </form>
    </div>
@endsection
