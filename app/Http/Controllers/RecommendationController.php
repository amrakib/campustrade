<?php

namespace App\Http\Controllers;

use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F5: the For You page, built from what the student has looked at. */
class RecommendationController extends Controller
{
    public function __invoke(Request $request, RecommendationService $recommendations): View
    {
        $user = $request->user();

        return view('recommendations.index', [
            'listings' => $recommendations->forYou($user),
            'hasHistory' => $recommendations->hasHistory($user),
        ]);
    }
}
