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
        $report->update(['status' => 'rewriting', 'rewrite_progress' => 0]);

        try {
            $rewritten = $this->anthropic->rewriteInChunks(
                $report->raw_docs,
                $report->scores,
                function ($current, $total, $message) use ($report) {
                    $progress = (int) round(($current / $total) * 100);
                    $report->update([
                        'rewrite_progress' => $progress,
                        'rewrite_status_message' => $message,
                    ]);
                    \Log::info('Rewrite progress', [
                        'progress' => $progress,
                        'message' => $message,
                    ]);
                }
            );

            $report->update([
                'rewritten_docs' => $rewritten,
                'status' => 'rewritten',
                'rewrite_progress' => 100,
                'rewrite_status_message' => 'Done!',
            ]);

        } catch (\Exception $e) {
            \Log::error('Rewrite error', ['message' => $e->getMessage()]);
            $report->update(['status' => 'analyzed', 'rewrite_progress' => 0]);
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

    public function progress(Report $report)
    {
        return response()->json([
            'status' => $report->status,
            'progress' => $report->rewrite_progress ?? 0,
            'message' => $report->rewrite_status_message ?? '',
        ]);
    }
}