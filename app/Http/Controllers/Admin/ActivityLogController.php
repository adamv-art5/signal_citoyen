<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index()
    {
        $logs = \Spatie\Activitylog\Models\Activity::latest()->paginate(15);

        return view('admin.logs.index', compact('logs'));
    }
}