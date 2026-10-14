@php
    $groupOptions = $group['options'] ?? [];
    $nextOptionIndex = 0;

    foreach ($groupOptions as $optionKey => $unusedOption) {
        if ($optionKey >= $nextOptionIndex) {
            $nextOptionIndex = $optionKey + 1;
        }
    }
@endphp

<div class="option-group" data-group-index="{{ $groupIndex }}" data-next-option="{{ $nextOptionIndex }}">
    <div class="option-group__header">
        <input type="text" name="option_groups[{{ $groupIndex }}][name]"
               value="{{ $group['name'] ?? '' }}" placeholder="Naziv grupe, npr. Dužina noktiju">

        <label class="option-group__required">
            <input type="hidden" name="option_groups[{{ $groupIndex }}][is_required]" value="0">
            <input type="checkbox" name="option_groups[{{ $groupIndex }}][is_required]" value="1"
                   @if (!empty($group['is_required'])) checked @endif>
            Klijent mora da izabere
        </label>

        <button type="button" class="btn btn--small btn--danger js-remove-group">Ukloni grupu</button>
    </div>

    <div class="option-row option-row--head">
        <span>Opcija</span>
        <span>Doplata (RSD)</span>
        <span>Dodatno minuta</span>
        <span></span>
    </div>

    <div class="option-group__options">
        @foreach ($groupOptions as $optionKey => $option)
            @include('admin.services._option-row', [
                'groupIndex' => $groupIndex,
                'optionIndex' => $optionKey,
                'option' => $option,
            ])
        @endforeach
    </div>

    <button type="button" class="btn btn--small btn--ghost js-add-option">+ Dodaj opciju</button>
</div>
