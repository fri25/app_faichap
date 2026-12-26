{{-- Logo blanc : dans la barre bleue du haut, ou dans une pastille bleue sur la page de connexion. --}}
@if (auth()->check())
    <span class="flex items-center gap-2.5">
        <img src="/images/logo-blanc.png" alt="FaiChap" width="123" height="28" class="h-7 w-auto">
        <span class="rounded-full bg-jaune px-2.5 py-1 text-xs leading-none font-extrabold whitespace-nowrap text-encre">{{ $space }}</span>
    </span>
@else
    <span class="connexion-logo"><img src="/images/logo-blanc.png" alt="FaiChap" width="141" height="32" class="h-8 w-auto"></span>
@endif
