@props(['product', 'size' => 'base'])
{{-- Prix du moment (flash éventuel) et prix barré. --}}
@php($strike = $product->strikePrice())
<span {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-baseline gap-x-1.5']) }}>
    @if ($strike)
        <span class="text-xs text-gris line-through">{{ number_format($strike, 0, ',', ' ') }} F</span>
    @endif
    <span @class(['font-extrabold', 'text-rouge' => $product->isOnFlashSale(), 'text-base' => $size === 'base', 'text-3xl' => $size === 'xl'])>{{ number_format($product->priceNow(), 0, ',', ' ') }} F</span>
</span>
