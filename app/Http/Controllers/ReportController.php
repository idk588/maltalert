<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Category;
use App\Models\Road;
use Illuminate\Http\Request;
use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\UpdateReportRequest;


class ReportController extends Controller
{
    // AUTH ONLY: map markers data
    public function live()
{
    $reports = \App\Models\Report::query()
        ->with(['category', 'user:id,name,reputation_points'])
        ->withCount('confirmations')
        ->where('status', 'active')
        ->latest()
        ->get()
        ->map(function ($r) {
            // severity base
            $sevBase = match ($r->severity) {
                'high' => 50,
                'medium' => 35,
                default => 20,
            };

            $conf = (int) ($r->confirmations_count ?? 0);
            $rep  = (int) ($r->user?->reputation_points ?? 0);

            // freshness bonus: newer reports feel more relevant
            $hours = max(1, now()->diffInHours($r->created_at));
            $freshBonus = max(0, 30 - ($hours * 2)); // cools down over time

            // reputation bonus capped
            $repBonus = min(20, (int) floor($rep / 5)); // +1 per 5 rep, max +20

            // confirmations bonus capped
            $confBonus = min(30, $conf * 5); // +5 per confirmation, max +30

            $credibility = min(100, $sevBase + $freshBonus + $repBonus + $confBonus);

            return [
                'id' => $r->id,
                'title' => $r->title,
                'slug' => $r->slug,
                'lat' => (float) $r->lat,
                'lng' => (float) $r->lng,
                'severity' => $r->severity,
                'status' => $r->status,
                'category' => $r->category?->name ?? 'Unknown',
                'confirmations' => $conf,
                'created_at' => $r->created_at?->toIso8601String(),
                'locality' => $r->api_locality,
                'api_road_name' => $r->api_road_name,

                // NEW:
                'reporter' => $r->user?->name ?? 'Unknown',
                'reporter_rep' => $rep,
                'credibility' => $credibility,
            ];
        });

    return response()->json($reports);
}



public function index(Request $request)
{
    $query = Report::query()
        ->with(['category','road'])
        ->withCount('confirmations');

    // Filtering
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }
    if ($request->filled('category_id')) {
        $query->where('category_id', $request->category_id);
    }
    if ($request->filled('road_id')) {
        $query->where('road_id', $request->road_id);
    }
    if ($request->filled('severity')) {
        $query->where('severity', $request->severity);
    }

    // Sorting
    $sort = $request->get('sort', 'newest');
    if ($sort === 'oldest') {
        $query->orderBy('created_at', 'asc');
    } elseif ($sort === 'severity') {
        $query->orderByRaw("FIELD(severity,'high','medium','low')");
        $query->orderBy('created_at', 'desc');
    } elseif ($sort === 'confirmed') {
        $query->orderBy('confirmations_count', 'desc');
        $query->orderBy('created_at', 'desc');
    } else {
        $query->latest();
    }

    $reports = $query->paginate(10);

    $categories = Category::orderBy('name')->get();
    $roads = Road::orderBy('name')->get();

    return view('reports.index', compact('reports','categories','roads'));
}


    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $roads = Road::orderBy('name')->get();

        return view('reports.create', compact('categories', 'roads'));
    }



    public function show(Report $report)
    {
        $report->load(['category','road','user']);
        return view('reports.show', compact('report'));
    }

    public function edit(Report $report)
    {
    abort_unless($report->user_id === auth()->id(), 403);

    $categories = Category::orderBy('name')->get();
    $roads = Road::orderBy('name')->get();

    return view('reports.edit', compact('report','categories','roads'));
    }

    public function store(StoreReportRequest $request)
{
    $validated = $request->validated();
    $validated['user_id'] = auth()->id();
    $validated['status'] = 'pending';
    $report = Report::create($validated);
    return redirect()->route('reports.show', $report)->with('success', 'Report created.');
}

    public function update(UpdateReportRequest $request, Report $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        $validated = $request->validated();

        $report->update($validated);

        return redirect()->route('reports.show', $report)->with('success', 'Report updated.');
    }



    public function destroy(Report $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        $report->delete();

        return redirect()->route('reports.index')->with('success', 'Report deleted.');
    }

    public function heat()
    {
        $points = Report::query()
            ->withCount('confirmations')
            ->where('status', 'active')
            ->get(['id','lat','lng','severity'])
            ->map(function ($r) {
                $base = match ($r->severity) {
                    'high' => 1.0,
                    'medium' => 0.7,
                    default => 0.4,
                    
                };

                // Adds a little weight from confirmations (cap so it doesn’t go crazy)
                $bonus = min(0.6, ($r->confirmations_count ?? 0) * 0.1);

                // Leaflet.heat expects [lat, lng, intensity]
                return [(float)$r->lat, (float)$r->lng, $base + $bonus];
            })
            ->values();

        return response()->json($points);
    }

}
