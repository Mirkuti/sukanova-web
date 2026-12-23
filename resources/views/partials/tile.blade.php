{{--
    One stat tile. Port of StatTile.

    Top row: the icon in its tinted chip on the left, the progress ring on
    the right. Then the label, the reading, and a caption saying what the
    reading means. Everything shown comes from ReadingTiles, so this file
    decides nothing.

    --c is the tile's colour, read by the icon, the ring and the value. A
    custom property rather than three inline styles: live.js recolours the
    whole tile with one assignment, and the greyed-out state is a class
    that overrides it rather than three more.
--}}
@php
    // 2πr, with r = 16 in the 36×36 viewBox.
    $circumference = 100.53;
@endphp
<button type="button"
        class="tile{{ $tile['filled'] && $tile['on'] ? ' filled' : '' }}{{ $tile['on'] ? '' : ' off' }}"
        data-tile="{{ $key }}"
        data-tour="{{ $tile['tourId'] }}"
        data-explain="{{ $tile['tourId'] }}"
        @if ($tile['on']) style="--c: {{ $tile['color'] }}" @endif>

    <span class="tile-top">
        <span class="tile-icon">
            <span class="material-symbols-rounded" aria-hidden="true">{{ $tile['icon'] }}</span>
        </span>

        {{-- Decorative: the ring repeats what the value and caption below
             already say, so a screen reader gains nothing from "87%" on
             its own. --}}
        <span class="ring{{ $tile['ring'] > 0 ? '' : ' empty' }}" aria-hidden="true">
            <svg viewBox="0 0 36 36">
                <circle class="track" cx="18" cy="18" r="16"></circle>
                <circle class="arc" cx="18" cy="18" r="16"
                        stroke-dasharray="{{ $circumference }}"
                        stroke-dashoffset="{{ number_format($circumference * (1 - $tile['ring']), 2, '.', '') }}"></circle>
            </svg>
            <span class="ring-label">{{ round($tile['ring'] * 100) }}%</span>
        </span>
    </span>

    <span class="label">{{ $tile['label'] }}</span>
    <span class="value">{{ $tile['value'] }}</span>
    <span class="caption">{{ $tile['caption'] }}</span>
</button>
