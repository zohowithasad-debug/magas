<x-app-layout>
    <x-slot name="header">Enquiries</x-slot>
    <div class="page py-8">
        <div class="mb-5 flex flex-wrap items-center gap-2 text-sm">
            @foreach (['open' => "Open ($openCount)", 'handled' => 'Handled', 'all' => 'All'] as $f => $label)
                <a href="{{ route('admin.leads.index', ['filter' => $f]) }}" @if ($filter === $f) aria-current="page" @endif
                   class="tab {{ $filter === $f ? 'is-active' : '' }}">{{ $label }}</a>
            @endforeach
            <x-ui.button variant="secondary" size="sm" :href="route('admin.leads.export', request()->query())" class="ms-auto">Download CSV</x-ui.button>
        </div>

        <div class="space-y-3">
            @forelse ($leads as $l)
                <div class="panel p-5 text-sm {{ $l->handled_at ? 'bg-ink-50 text-ink-600' : '' }}">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p><strong class="text-ink-900">{{ $l->name }}</strong>
                               <a class="ms-2 text-brand-700 underline" href="mailto:{{ $l->email }}">{{ $l->email }}</a>
                               @if ($l->phone)<span class="ms-2">{{ $l->phone }}</span>@endif</p>
                            <p class="mt-0.5 text-xs text-ink-500">{{ $l->created_at->diffForHumans() }}, via {{ $l->source }}@if ($l->leadable), about "{{ $l->leadable->title }}"@endif</p>
                        </div>
                        <form method="post" action="{{ route('admin.leads.toggle', $l) }}">@csrf @method('patch')
                            <x-ui.button type="submit" variant="secondary" size="sm">{{ $l->handled_at ? 'Reopen' : 'Mark as handled' }}</x-ui.button>
                        </form>
                    </div>
                    <p class="mt-3 max-w-prose whitespace-pre-line">{{ $l->message }}</p>
                    @if ($l->details)
                        <dl class="mt-3 grid gap-x-6 gap-y-2 border-t border-ink-200 pt-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($l->details['answers'] ?? [] as $label => $value)
                                <div class="min-w-0"><dt class="text-xs text-ink-500">{{ $label }}</dt><dd class="break-words">{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                        <p class="mt-3 flex flex-wrap gap-4">
                            @foreach (['id_proof' => 'ID proof', 'brochure' => 'CV / brochure'] as $file => $label)
                                @isset($l->details['files'][$file])<a class="font-semibold text-brand-700 underline" href="{{ route('admin.leads.file', [$l, $file]) }}">Download {{ $label }}</a>@endisset
                            @endforeach
                        </p>
                    @endif
                </div>
            @empty
                <x-ui.empty-state title="No enquiries here" />
            @endforelse
        </div>
        <div class="mt-6">{{ $leads->links() }}</div>
    </div>
</x-app-layout>
