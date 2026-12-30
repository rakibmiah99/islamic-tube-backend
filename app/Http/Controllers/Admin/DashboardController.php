<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoWatchCount;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'Videos' => ['value' => Video::count(), 'icon' => 'video'],
                'Users' => ['value' => User::count(), 'icon' => 'users'],
                'Total Watches' => ['value' => (int) VideoWatchCount::sum('watch_count'), 'icon' => 'eye'],
                'Comments' => ['value' => Comment::count(), 'icon' => 'message-square'],
            ],
            'latestVideos' => Video::withSum('watch_counts', 'watch_count')->latest('id')->limit(10)->get(),
        ]);
    }
}
