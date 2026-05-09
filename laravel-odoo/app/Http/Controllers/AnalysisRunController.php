<?php

namespace App\Http\Controllers;

use App\Models\AnalysisRun;
use Illuminate\Http\Request;

class AnalysisRunController extends Controller
{
    /**
     * Display a listing of the analysis runs.
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 25);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 25;

        $runs = AnalysisRun::query()
            ->latest('ran_at')
            ->paginate($perPage);

        $stats = [
            'total_runs' => AnalysisRun::count(),
            'successful_runs' => AnalysisRun::where('status', 'success')->count(),
            'failed_runs' => AnalysisRun::where('status', 'failed')->count(),
            'total_products_analyzed' => (int) AnalysisRun::where('status', 'success')->sum('total_products'),
            'avg_low_stock' => round(AnalysisRun::where('status', 'success')->avg('low_stock'), 2),
        ];

        return view('analysis-runs.index', [
            'runs' => $runs,
            'stats' => $stats,
            'perPage' => $perPage,
        ]);
    }

    /**
     * Display the specified analysis run.
     */
    public function show(AnalysisRun $analysisRun)
    {
        return view('analysis-runs.show', [
            'run' => $analysisRun,
        ]);
    }

    /**
     * Clear all analysis runs (admin only).
     */
    public function destroy(Request $request)
    {
        AnalysisRun::truncate();

        return redirect()
            ->route('analysis-runs.index')
            ->with('success', 'All analysis runs have been cleared.');
    }
}
