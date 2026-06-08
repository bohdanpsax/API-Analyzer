<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\AnthropicService;
use App\Services\DocsFetcherService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AnalyzerController extends Controller
{
    public function __construct(
        private AnthropicService $anthropic,
        private DocsFetcherService $fetcher,
    ) {}

    public function index()
    {
        return Inertia::render('Analyzer');
    }

    public function analyze(Request $request)
{
    \Log::info('Analyze called', [
        'has_file' => $request->hasFile('file'),
        'file_mime' => $request->hasFile('file') ? $request->file('file')->getMimeType() : 'none',
        'file_ext'  => $request->hasFile('file') ? $request->file('file')->getClientOriginalExtension() : 'none',
    ]);

    $request->validate([
        'file' => 'required|file|max:10240',
    ]);

    $file     = $request->file('file');
    $json     = file_get_contents($file->getRealPath());
    $filename = $file->getClientOriginalName();

    \Log::info('File received', ['filename' => $filename, 'size' => strlen($json)]);

    $report = Report::create([
        'filename' => $filename,
        'raw_docs' => $json,
        'status'   => 'analyzing',
    ]);

    \Log::info('Report created', ['id' => $report->id]);

    try {
        \Log::info('Calling Claude API...');
        $scores = $this->anthropic->analyze($json);
        \Log::info('Claude responded', ['scores' => $scores]);

        $report->update([
            'scores' => $scores,
            'status' => 'analyzed',
        ]);
    } catch (\Exception $e) {
        \Log::error('Claude error', ['message' => $e->getMessage()]);
        $report->update(['status' => 'failed']);
        return back()->withErrors(['error' => $e->getMessage()]);
    }

    return redirect()->route('report.show', $report->id);
}

    public function show(Report $report)
    {
        return Inertia::render('Report', [
            'report' => $report,
        ]);
    }
}