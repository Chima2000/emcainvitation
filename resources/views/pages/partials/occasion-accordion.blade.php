{{-- Marketing only: light expanding occasion panels. --}}
@php
    /** @var list<array{0: string, 1: string, 2: string}> $occasions */
@endphp
<div class="emca-occasion-accordion" data-emca-occasion-accordion>
    @foreach ($occasions as $index => [$title, $photo, $copy])
        <button
            type="button"
            @class(['emca-occasion-accordion__panel', 'is-open' => $index === 0])
            data-emca-occasion-panel
            aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
            style="--emca-occasion-bg: url('{{ asset('images/home/'.$photo) }}')"
        >
            <span class="emca-occasion-accordion__media" aria-hidden="true"></span>
            <span class="emca-occasion-accordion__shade" aria-hidden="true"></span>
            <span class="emca-occasion-accordion__body">
                <span class="emca-occasion-accordion__title">{{ $title }}</span>
                <span class="emca-occasion-accordion__copy">{{ $copy }}</span>
            </span>
        </button>
    @endforeach
</div>
