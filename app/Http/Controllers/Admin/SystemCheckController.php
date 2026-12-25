<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Readiness\CmsReadinessReport;
use Illuminate\View\View;

class SystemCheckController extends Controller
{
    public function __invoke(CmsReadinessReport $report): View
    {
        return view('admin.system-check', [
            'checks' => $report->checks(),
        ]);
    }
}
