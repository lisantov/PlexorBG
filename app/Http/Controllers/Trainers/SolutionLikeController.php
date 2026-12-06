<?php

namespace App\Http\Controllers\Trainers;

use App\Http\Controllers\Controller;
use App\Models\Solution;
use App\Services\LikeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SolutionLikeController extends Controller
{
    public function __construct(private readonly LikeService $likes) {}

    /**
     * Переключает лайк решения.
     */
    public function toggle(Request $request, Solution $solution): RedirectResponse
    {
        $this->likes->ensureSolutionIsPublic($solution);
        $this->likes->toggle($solution, $request->user());

        return back();
    }
}