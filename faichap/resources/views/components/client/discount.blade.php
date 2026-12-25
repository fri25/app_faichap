@props(['product'])
{{-- Étiquette de réduction : rouge pour une vente flash, jaune pour un deal. --}}
@if ($percent = $product->discountPercent())
    <span {{ $attributes->class(['rounded-lg px-2 py-0.5 text-[11px] font-extrabold', 'bg-rouge text-white' => $product->isOnFlashSale(), 'bg-jaune text-encre' => ! $product->isOnFlashSale()]) }}>−{{ $percent }} %</span>
@endif
