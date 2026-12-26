@props(['label', 'valeur', 'note' => null, 'href' => null, 'alerte' => false])
{{-- Un chiffre du tableau de bord. « alerte » : quelque chose attend une réponse. --}}
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class([
    'flex min-w-0 flex-col rounded-3xl p-4 shadow-carte sm:p-5',
    'bg-jaune text-encre' => $alerte,
    'bg-white dark:bg-gray-900' => ! $alerte,
    'outline-none transition hover:-translate-y-0.5 focus-visible:ring-2 focus-visible:ring-primary-600' => $href,
]) }}>
    <span @class(['text-sm font-bold', 'text-gray-600 dark:text-gray-400' => ! $alerte])>{{ $label }}</span>
    <span @class(['mt-1 text-2xl leading-tight font-extrabold tabular-nums sm:text-3xl', 'text-gray-950 dark:text-white' => ! $alerte])>{{ $valeur }}</span>
    @if ($note)
        <span @class(['mt-1 text-xs', 'text-gray-500 dark:text-gray-400' => ! $alerte])>{{ $note }}</span>
    @endif
</{{ $href ? 'a' : 'div' }}>
