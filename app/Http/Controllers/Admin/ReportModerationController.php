<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;

class ReportModerationController extends Controller
{
    public function pending()
    {
        $reports = Report::with(['category','road','user'])
            ->where('status', 'pending')
            ->latest()
            ->paginate(15);

        return view('admin.reports.pending', compact('reports'));
    }

    public function approve(Report $report)
    {
        $report->update(['status' => 'active']);
        return back()->with('success', 'Report approved (active).');
    }

    public function resolve(Report $report)
    {
        $report->update(['status' => 'resolved']);
        return back()->with('success', 'Report marked as resolved.');
    }
}
