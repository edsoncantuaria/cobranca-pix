@if (session('toast'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition.opacity role="status"
         class="fixed inset-x-4 top-4 z-50 mx-auto max-w-md rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground sm:left-auto sm:right-4 sm:mx-0">
        {{ session('toast') }}
    </div>
@endif
