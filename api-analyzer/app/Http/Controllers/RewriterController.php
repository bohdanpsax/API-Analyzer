<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\AnthropicService;
use Inertia\Inertia;

class RewriterController extends Controller
{
    public function __construct(
        private AnthropicService $anthropic,
    ) {}

    public function rewrite(Report $report)
{
    \Log::info('Rewrite called', ['id' => $report->id]);
    $report->update(['status' => 'rewriting']);

    try {
        \Log::info('Calling Claude for rewrite...');
        $rewritten = $this->anthropic->rewrite(
            $report->raw_docs,
            $report->scores
        );
        \Log::info('Rewrite done');

        $report->update([
            'rewritten_docs' => $rewritten,
            'status'         => 'rewritten',
        ]);
    } catch (\Exception $e) {
        \Log::error('Rewrite error', ['message' => $e->getMessage()]);
        $report->update(['status' => 'analyzed']);
        return back()->withErrors(['error' => $e->getMessage()]);
    }

    return redirect()->route('rewriter.show', $report->id);
}

    public function show(Report $report)
    {
        return Inertia::render('Rewriter', [
            'report' => $report,
        ]);
    }
}