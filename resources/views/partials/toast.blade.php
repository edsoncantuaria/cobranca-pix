@if (session('toast'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition.opacity role="status"
         class="fixed inset-x-4 top-4 z-50 mx-auto max-w-md rounded-md border-2 border-field-ink bg-foreground px-4 py-3 text-sm font-semibold text-card shadow-lg sm:left-auto sm:right-4 sm:mx-0">
        {{ session('toast') }}
    </div>
@endif
