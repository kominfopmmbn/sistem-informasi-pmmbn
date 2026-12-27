<?php

namespace App\Http\Controllers;

use App\Support\MemberStatistics;
use Illuminate\Http\Request;

class StatistikController extends Controller
{
   public function index()
{
    $statsData = MemberStatistics::data();

    return view('front.statistik.index', compact('statsData'));
}

public function detail(Request $request)
{
    $statsData = MemberStatistics::data();
    $selectedSlug = $request->query('w');

    return view('front.statistik.detail', compact('statsData', 'selectedSlug'));
}
}
