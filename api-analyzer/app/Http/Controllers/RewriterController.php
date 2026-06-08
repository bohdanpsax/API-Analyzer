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
        $report->update(['status' => 'rewriting']);

        try {
            $rewritten = $this->anthropic->rewrite(
                $report->raw_docs,
                $report->scores
            );

            $report->update([
                'rewritten_docs' => $rewritten,
                'status'         => 'rewritten',
            ]);
        } catch (\Exception $e) {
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