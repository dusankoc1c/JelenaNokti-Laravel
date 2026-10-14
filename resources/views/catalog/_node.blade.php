@php
    if ($depth == 0) {
        $headingClass = 'catalog-section__title';
    } else {
        $headingClass = 'catalog-section__subtitle';
    }
@endphp

<section class="catalog-section">
    <h2 class="{{ $headingClass }}">{{ $node['category']->name }}</h2>

    @if (count($node['services']) > 0)
        <div class="service-grid">
            @foreach ($node['services'] as $service)
                <article class="service-card">
                    @if ($service->image_url != null)
                        <img class="service-card__image" src="{{ $service->image_url }}" alt="{{ $service->name }}">
                    @else
                        <div class="service-card__image service-card__image--empty"></div>
                    @endif

                    <div class="service-card__body">
                        <h3 class="service-card__name">{{ $service->name }}</h3>

                        @if ($service->description != null)
                            <p class="service-card__description">{{ $service->description }}</p>
                        @endif

                        @foreach ($service->optionGroups as $group)
                            <div class="service-card__options">
                                <span class="service-card__options-label">{{ $group->name }}</span>
                                @foreach ($group->options as $option)
                                    @php
                                        // Doplata se prikazuje samo ako usluga ima cenu
                                        $deltaText = '';

                                        if ($service->price !== null && (float) $option->price_delta > 0) {
                                            $deltaText = ' +' . number_format((float) $option->price_delta, 0, ',', '.') . ' RSD';
                                        }
                                    @endphp
                                    <span class="chip">{{ $option->name }}{{ $deltaText }}</span>
                                @endforeach
                            </div>
                        @endforeach

                        <div class="service-card__footer">
                            <span class="service-card__price">{{ $service->price_label }}</span>
                            <span class="service-card__duration">{{ $service->duration_label }}</span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @foreach ($node['children'] as $childNode)
        @include('catalog._node', ['node' => $childNode, 'depth' => $depth + 1])
    @endforeach
</section>
