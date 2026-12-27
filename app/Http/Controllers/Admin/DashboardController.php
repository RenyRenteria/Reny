<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaypalRefundReview;
use App\Reports\DashboardActivityService;
use App\Reports\DashboardReportService;
use App\Reports\ReportRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $range = ReportRange::fromRequest($request);
        $productSort = (string) $request->query('product_sort', 'sales');
        $reports = (new DashboardReportService($range))->modules($productSort);
        $activityStats = (new DashboardActivityService($range))->metrics();

        return view('admin.stats', [
            'refundReviews' => $request->user()->canPublishContent()
                ? PaypalRefundReview::with('orders.ticket')->whereNull('assigned_at')->oldest('id')->limit(20)->get()
                : collect(),
            'range' => $range,
            'reports' => $reports,
            'activityStats' => $activityStats,
            'productSort' => $productSort,
        ]);
    }
}
