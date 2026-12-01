@if (session('status'))
    <x-ui.alert class="mb-6">{{ session('status') }}</x-ui.alert>
@endif
@if ($errors->any())
    <x-ui.alert tone="error" class="mb-6">
        <p class="font-semibold">Fix these and try again:</p>
        <ul class="mt-1 list-disc ps-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </x-ui.alert>
@endif
