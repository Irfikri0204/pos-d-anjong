<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(): View
    {
        return view('activity-logs.index');
    }
}
