@extends('layouts.admin-panel')

@php
    $nameValue = '';
    $categoryValue = null;
    $descriptionValue = '';
    $priceValue = '';
    $priceOnRequestValue = false;
    $durationValue = 60;
    $sortValue = 0;
    $isActiveValue = true;
    $currentImageUrl = null;

    if ($service == null) {
        $pageTitle = 'Nova usluga';
        $formAction = route('admin.services.store');
    } else {
        $pageTitle = 'Izmena usluge';
        $formAction = route('admin.services.update', $service);
        $nameValue = $service->name;
        $categoryValue = $service->category_id;
        $descriptionValue = $service->description;
        $durationValue = $service->duration_minutes;
        $sortValue = $service->sort_order;
        $isActiveValue = $service->is_active;
        $currentImageUrl = $service->image_url;

        if ($service->price === null) {
            $priceOnRequestValue = true;
        } else {
            $priceValue = $service->price;
        }
    }

    $nextGroupIndex = 0;
    foreach ($groups as $groupKey => $unusedGroup) {
        if ($groupKey >= $nextGroupIndex) {
            $nextGroupIndex = $groupKey + 1;
        }
    }
@endphp

@section('title', $pageTitle . ' - Admin')

@section('content')
    <div class="page-header">
        <h1 class="page-header__title">{{ $pageTitle }}</h1>
    </div>

    @if (count($categoryOptions) == 0)
        <div class="alert alert--error">
            Prvo napravi bar jednu kategoriju.
            <a href="{{ route('admin.categories.create') }}">Dodaj kategoriju</a>
        </div>
    @endif

    <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data">
        @csrf
        @if ($service != null)
            @method('PUT')
        @endif

        <div class="section-box form-box">
            <div class="form-group">
                <label for="name">Naziv usluge</label>
                <input type="text" id="name" name="name" value="{{ old('name', $nameValue) }}"
                       placeholder="npr. Gel lak na prirodnim noktima">
                @error('name')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="category_id">Kategorija</label>
                <select id="category_id" name="category_id">
                    <option value="">- Izaberi kategoriju -</option>
                    @foreach ($categoryOptions as $option)
                        <option value="{{ $option['category']->id }}"
                                @if (old('category_id', $categoryValue) == $option['category']->id) selected @endif>
                            {{ str_repeat('— ', $option['depth']) }}{{ $option['category']->name }}
                            @if (!$option['category']->is_active)
                                (neaktivna)
                            @endif
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="description">Opis (nije obavezan)</label>
                <textarea id="description" name="description" rows="3"
                          placeholder="Kratak opis koji klijent vidi uz uslugu">{{ old('description', $descriptionValue) }}</textarea>
                @error('description')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="price">Cena (RSD)</label>
                    <input type="number" id="price" name="price" min="0" step="1"
                           value="{{ old('price', $priceValue) }}">
                    <div class="form-group--checkbox form-group--inline">
                        <input type="hidden" name="price_on_request" value="0">
                        <input type="checkbox" id="price_on_request" name="price_on_request" value="1"
                               @if (old('price_on_request', $priceOnRequestValue)) checked @endif>
                        <label for="price_on_request">Cena na upit</label>
                    </div>
                    @error('price')
                    <div class="error-message">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="duration_minutes">Trajanje (minuta)</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" min="5" step="5"
                           value="{{ old('duration_minutes', $durationValue) }}">
                    <div class="form-hint">Na primer 60 za sat vremena, 90 za sat i po.</div>
                    @error('duration_minutes')
                    <div class="error-message">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="image">Slika (primer kako usluga izgleda)</label>
                <img id="image-preview" class="image-preview" src="{{ $currentImageUrl }}" alt=""
                     @if ($currentImageUrl == null) style="display: none" @endif>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                <div class="form-hint">JPG, PNG ili WEBP, najviše 10 MB. Sajt je sam smanjuje.</div>
                @if ($currentImageUrl != null)
                    <div class="form-group--checkbox form-group--inline">
                        <input type="hidden" name="remove_image" value="0">
                        <input type="checkbox" id="remove_image" name="remove_image" value="1">
                        <label for="remove_image">Ukloni trenutnu sliku</label>
                    </div>
                @endif
                @error('image')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="sort_order">Redosled prikaza</label>
                    <input type="number" id="sort_order" name="sort_order" min="0"
                           value="{{ old('sort_order', $sortValue) }}">
                    <div class="form-hint">Manji broj se prikazuje pre.</div>
                </div>

                <div class="form-group form-group--checkbox">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" id="is_active" name="is_active" value="1"
                           @if (old('is_active', $isActiveValue)) checked @endif>
                    <label for="is_active">Aktivna (vidljiva klijentima)</label>
                </div>
            </div>
        </div>

        <div class="section-box form-box">
            <div class="section-box__title">Opcije koje bira klijent</div>
            <p class="form-hint form-hint--block">
                Na primer „Dužina noktiju" sa opcijama Kratki, Srednji i Dugi. Doplata se dodaje na cenu usluge,
                a dodatne minute na trajanje. Ako je cena na upit, doplate se ne prikazuju klijentu.
            </p>

            @error('option_groups.*')
            <div class="error-message">{{ $message }}</div>
            @enderror
            @foreach ($errors->get('option_groups.*') as $groupErrors)
                @foreach ($groupErrors as $groupError)
                    <div class="error-message">{{ $groupError }}</div>
                @endforeach
            @endforeach

            <div id="option-groups" data-next-group="{{ $nextGroupIndex }}">
                @foreach ($groups as $groupKey => $group)
                    @include('admin.services._option-group', ['groupIndex' => $groupKey, 'group' => $group])
                @endforeach
            </div>

            <div class="form-actions form-actions--tight">
                <button type="button" class="btn btn--small btn--ghost" id="add-nail-length-group">
                    + Dodaj „Dužina noktiju"
                </button>
                <button type="button" class="btn btn--small btn--ghost" id="add-empty-group">
                    + Nova grupa opcija
                </button>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Sačuvaj</button>
            <a href="{{ route('admin.services.index') }}" class="btn btn--ghost">Otkaži</a>
        </div>
    </form>

    <template id="template-group">
        @include('admin.services._option-group', [
            'groupIndex' => '__G__',
            'group' => ['name' => '', 'is_required' => true, 'options' => []],
        ])
    </template>

    <template id="template-option">
        @include('admin.services._option-row', [
            'groupIndex' => '__G__',
            'optionIndex' => '__O__',
            'option' => [],
        ])
    </template>

    <script>
        var groupsContainer = document.getElementById('option-groups');
        var templateGroup = document.getElementById('template-group').innerHTML;
        var templateOption = document.getElementById('template-option').innerHTML;
        var nextGroupIndex = parseInt(groupsContainer.dataset.nextGroup, 10);

        // ----- Cena na upit gasi polje za cenu -----
        var priceInput = document.getElementById('price');
        var priceOnRequest = document.getElementById('price_on_request');

        function syncPriceField() {
            if (priceOnRequest.checked) {
                priceInput.disabled = true;
                priceInput.value = '';
            } else {
                priceInput.disabled = false;
            }
        }

        priceOnRequest.addEventListener('change', syncPriceField);
        syncPriceField();

        var imageInput = document.getElementById('image');
        var imagePreview = document.getElementById('image-preview');

        imageInput.addEventListener('change', function () {
            if (imageInput.files && imageInput.files[0]) {
                imagePreview.src = URL.createObjectURL(imageInput.files[0]);
                imagePreview.style.display = 'block';
            }
        });

        function addOption(groupElement, optionName) {
            var groupIndex = groupElement.dataset.groupIndex;
            var optionIndex = groupElement.dataset.nextOption;

            var html = templateOption.replace(/__G__/g, groupIndex).replace(/__O__/g, optionIndex);
            var wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            var row = wrapper.firstChild;

            if (optionName) {
                row.querySelector('input[type="text"]').value = optionName;
            }

            groupElement.querySelector('.option-group__options').appendChild(row);
            groupElement.dataset.nextOption = parseInt(optionIndex, 10) + 1;
        }

        function addGroup(groupName, optionNames) {
            var html = templateGroup.replace(/__G__/g, nextGroupIndex);
            var wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            var groupElement = wrapper.firstChild;

            groupsContainer.appendChild(groupElement);
            nextGroupIndex = nextGroupIndex + 1;

            if (groupName) {
                groupElement.querySelector('.option-group__header input[type="text"]').value = groupName;
            }

            if (optionNames && optionNames.length > 0) {
                for (var i = 0; i < optionNames.length; i++) {
                    addOption(groupElement, optionNames[i]);
                }
            } else {
                addOption(groupElement, '');
            }
        }

        document.getElementById('add-nail-length-group').addEventListener('click', function () {
            addGroup('Dužina noktiju', ['Kratki', 'Srednji', 'Dugi']);
        });

        document.getElementById('add-empty-group').addEventListener('click', function () {
            addGroup('', null);
        });

        groupsContainer.addEventListener('click', function (event) {
            var target = event.target;

            if (target.classList.contains('js-add-option')) {
                addOption(target.closest('.option-group'), '');
            }

            if (target.classList.contains('js-remove-option')) {
                target.closest('.option-row').remove();
            }

            if (target.classList.contains('js-remove-group')) {
                target.closest('.option-group').remove();
            }
        });
    </script>
@endsection
