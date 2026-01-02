<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Confirmation;

class ConfirmationController extends Controller
{
    public function store(Report $report)
{
    abort_unless($report->status === 'active', 403);

    Confirmation::firstOrCreate([
        'report_id' => $report->id,
        'user_id' => auth()->id(),
    ]);

    return back()->with('success', 'Confirmed report.');
}


    public function destroy(Report $report)
    {
        abort_unless($report->status === 'active', 403);

        Confirmation::where('report_id', $report->id)
            ->where('user_id', auth()->id())
            ->delete();

        return back()->with('success', 'Confirmation removed.');
    }
}
