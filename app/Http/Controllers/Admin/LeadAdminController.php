<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadAdminController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'open');

        return view('admin.leads.index', [
            'filter' => $filter,
            'leads' => $this->query($request)->with('leadable')->latest()->paginate(20)->withQueryString(),
            'openCount' => Lead::whereNull('handled_at')->count(),
        ]);
    }

    public function toggle(Lead $lead)
    {
        $lead->update(['handled_at' => $lead->handled_at ? null : now()]);

        return back();
    }

    public function file(Lead $lead, string $file): StreamedResponse
    {
        $path = $lead->details['files'][$file] ?? null;
        abort_unless($path && Storage::exists($path), 404);

        return Storage::download($path, "lead-{$lead->id}-{$file}.".pathinfo($path, PATHINFO_EXTENSION));
    }

    public function export(Request $request)
    {
        $rows = $this->query($request)->with('leadable')->latest();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Name', 'Email', 'Phone', 'Source', 'About', 'Message', 'Handled', 'Details']);
            $rows->lazy()->each(fn (Lead $l) => fputcsv($out, array_map($this->safe(...), [
                $l->created_at->toDateTimeString(), $l->name, $l->email, $l->phone, $l->source,
                $l->leadable?->title ?? '', $l->message, $l->handled_at ? 'yes' : 'no',
                collect($l->details['answers'] ?? [])->map(fn ($value, $label) => "$label: $value")->implode('; '),
            ])));
            fclose($out);
        }, 'leads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function query(Request $request)
    {
        return Lead::query()
            ->when($request->query('filter', 'open') === 'open', fn ($q) => $q->whereNull('handled_at'))
            ->when($request->query('filter') === 'handled', fn ($q) => $q->whereNotNull('handled_at'))
            ->when($request->query('source'), fn ($q, $s) => $q->where('source', $s));
    }

    // Stops spreadsheet formula injection from user-submitted text (=, +, -, @ at the start).
    private function safe(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
