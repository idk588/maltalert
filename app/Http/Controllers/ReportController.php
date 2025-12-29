<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Category;
use App\Models\Road;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // AUTH ONLY: map markers data
    public function live()
    {
        $reports = Report::with('category')
            ->where('status', 'active')
            ->latest()
            ->take(200)
            ->get()
            ->map(fn ($r) => [
                'title' => $r->title,
                'slug' => $r->slug,
                'lat' => (float) $r->lat,
                'lng' => (float) $r->lng,
                'severity' => $r->severity,
                'status' => $r->status,
                'category' => $r->category->name,
            ]);

        return response()->json($reports);
    }

    public function index()
    {
        $reports = Report::with(['category', 'road'])
            ->latest()
            ->paginate(10);

        return view('reports.index', compact('reports'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $roads = Road::orderBy('name')->get();

        return view('reports.create', compact('categories', 'roads'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required','string','max:120'],
            'description' => ['nullable','string','max:1000'],
            'category_id' => ['required','exists:categories,id'],
            'road_id' => ['nullable','exists:roads,id'],
            'severity' => ['required','in:low,medium,high'],
            'lat' => ['required','numeric','between:35.7,36.2'],
            'lng' => ['required','numeric','between:14.1,14.7'],
        ]);

        $validated['user_id'] = auth()->id();

        $report = Report::create($validated);

        return redirect()->route('reports.show', $report)->with('success', 'Report created.');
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

    public function update(Request $request, Report $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'title' => ['required','string','max:120'],
            'description' => ['nullable','string','max:1000'],
            'category_id' => ['required','exists:categories,id'],
            'road_id' => ['nullable','exists:roads,id'],
            'severity' => ['required','in:low,medium,high'],
            'status' => ['required','in:active,resolved'],
            'lat' => ['required','numeric','between:35.7,36.2'],
            'lng' => ['required','numeric','between:14.1,14.7'],
        ]);

        $report->update($validated);

        return redirect()->route('reports.show', $report)->with('success', 'Report updated.');
    }

    public function destroy(Report $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        $report->delete();

        return redirect()->route('reports.index')->with('success', 'Report deleted.');
    }
}
