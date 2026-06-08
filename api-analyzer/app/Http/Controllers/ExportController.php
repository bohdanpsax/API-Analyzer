<?php

namespace App\Http\Controllers;

use App\Models\Report;

class ExportController extends Controller
{
    public function export(Report $report)
    {
        if (!$report->rewritten_docs) {
            abort(404, 'No rewritten docs available');
        }

        $clean = preg_replace('/```json|```/', '', $report->rewritten_docs);
        $json  = trim($clean);

        $filename = 'improved-' . $report->filename;

        return response($json, 200, [
            'Content-Type'        => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}