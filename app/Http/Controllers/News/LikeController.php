<?php

namespace App\Http\Controllers\News;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Services\LikeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    public function __construct(private readonly LikeService $likes) {}

    /**
     * Переключает лайк новости.
     */
    public function toggle(Request $request, News $news): RedirectResponse
    {
        $this->likes->toggle($news, $request->user());

        return back();
    }
}