<?php

namespace App\Http\Controllers\Commentary;

use App\Http\Controllers\Controller;
use App\Models\Commentary;
use App\Services\LikeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    public function __construct(private readonly LikeService $likes) {}

    /**
     * Переключает лайк комментария.
     */
    public function toggle(Request $request, Commentary $commentary): RedirectResponse
    {
        $this->likes->toggle($commentary, $request->user());

        return back();
    }
}