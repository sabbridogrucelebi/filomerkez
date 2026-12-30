{{-- Renkli sayı kartı: üstte etiket ve ikon, altta değer ve kısa açıklama. empty: bilgi yoksa sade gri kart --}}
@props(['label', 'icon', 'value', 'tone' => '62 128 242', 'note' => null, 'href' => null, 'on' => false, 'empty' => false])
<{{ $href ? 'a' : 'div' }} @if($href) href="{{ $href }}" @endif style="--tone:{{ $tone }}" {{ $attributes->class(['v-stat', 'is-on' => $on, 'is-none' => $empty]) }}><em>{{ $label }}</em><i><img src="{{ asset("assets/{$icon}.webp") }}" alt=""></i><b>{{ $value }}</b>@if($note)<small>{{ $note }}</small>@endif</{{ $href ? 'a' : 'div' }}>
