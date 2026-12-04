@props(['title', 'id', 'danger' => false, 'text' => null])
<section aria-labelledby="{{ $id }}" class="ficha {{ $danger ? 'border-destructive' : '' }}">
    <div class="px-5 pb-4 pt-5 sm:px-7">
        <h2 id="{{ $id }}" class="text-xl font-bold tracking-tight {{ $danger ? 'text-destructive' : '' }}">{{ $title }}</h2>
        @if ($text)<p class="mt-1 text-sm text-muted-foreground">{{ $text }}</p>@endif
    </div>
    <div class="picote" @if ($danger) style="border-color: var(--q-destructive); --picote-border: var(--q-destructive)" @endif></div>
    <div class="px-5 pb-6 pt-5 sm:px-7">{{ $slot }}</div>
</section>
