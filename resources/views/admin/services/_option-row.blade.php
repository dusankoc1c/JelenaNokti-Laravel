@php
    $priceDeltaValue = 0;
    $durationDeltaValue = 0;

    if (isset($option['price_delta']) && $option['price_delta'] !== null) {
        $priceDeltaValue = $option['price_delta'];
    }

    if (isset($option['duration_delta']) && $option['duration_delta'] !== null) {
        $durationDeltaValue = $option['duration_delta'];
    }
@endphp

<div class="option-row">
    <input type="text" name="option_groups[{{ $groupIndex }}][options][{{ $optionIndex }}][name]"
           value="{{ $option['name'] ?? '' }}" placeholder="npr. Dugi">
    <input type="number" step="1" name="option_groups[{{ $groupIndex }}][options][{{ $optionIndex }}][price_delta]"
           value="{{ $priceDeltaValue }}">
    <input type="number" step="5" name="option_groups[{{ $groupIndex }}][options][{{ $optionIndex }}][duration_delta]"
           value="{{ $durationDeltaValue }}">
    <button type="button" class="btn btn--small btn--danger js-remove-option">✕</button>
</div>
