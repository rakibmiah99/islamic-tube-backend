<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserPlalistVideoAddRequest;
use App\Http\Requests\UserPlayListRequest;
use App\Http\Resources\UserPlayListDetailsResource;
use App\Models\UserPlayList;
use App\Models\UserPlayListVideo;
use App\Models\Video;
use App\Utils\Helper;
use Illuminate\Support\Facades\DB;

class UserPlayListController extends Controller
{
    public function get()
    {
        $video_id = (int) \request()->get('video_id');
        $user_id = auth()->id();
        $query = UserPlayList::where('user_id', $user_id);

        if ($video_id) {
            $query->with(['play_list_videos' => function ($query) use ($video_id) {
                if ($video_id) {
                    $query->where('video_id', $video_id);
                }
            }]);
        } else {
            $cover = Video::visible()
                ->selectRaw('coalesce(videos.thumbnail_md, videos.thumbnail)')
                ->join('user_play_list_videos', 'user_play_list_videos.video_id', '=', 'videos.id')
                ->whereColumn('user_play_list_videos.user_play_list_id', 'user_play_lists.id')
                ->orderByDesc('user_play_list_videos.id')
                ->limit(1);

            $query->select('user_play_lists.*')->addSelect(['cover' => $cover])
                ->withCount(['play_list_videos as total_videos' => function ($query) {
                    $query->whereRelation('video', 'is_hidden', false);
                }]);
        }

        $data = $query->orderBy('id')->get()->map(function ($playlist) use ($video_id) {
            $new_data = [
                'id' => $playlist->id,
                'user_id' => $playlist->user_id,
                'name' => $playlist->name,
            ];

            if ($video_id) {
                $is_in_list = (bool) $playlist->play_list_videos->isNotEmpty();
                $new_data['video_in_list'] = $is_in_list;
            } else {
                $new_data['thumbnail'] = $playlist->cover;
                $new_data['total_videos'] = $playlist->total_videos;
            }

            return $new_data;
        });

        return Helper::ApiResponse('', $data);
    }

    public function create(UserPlayListRequest $request)
    {
        $name = $request->input('name');
        $user_id = auth()->id();
        $play_list = new UserPlayList;
        $play_list->name = $name;
        $play_list->user_id = $user_id;

        if ($play_list->where(['name' => $name, 'user_id' => $user_id])->exists()) {
            return Helper::ApiResponse('playlist already exist!', [], 409, false);
        } else {
            $play_list->save();

            return Helper::ApiResponse('created successfully', $play_list);
        }
    }

    public function delete($id)
    {
        $user_id = auth()->id();
        $data = UserPlayList::where('user_id', $user_id)->findOrFail($id);
        DB::transaction(function () use ($data) {
            $data->play_list_videos()->delete();
            $data->delete();
        });

        return Helper::ApiResponse('deleted successfully', $data);
    }

    public function update($id, UserPlayListRequest $request)
    {
        $name = $request->input('name');
        $user_id = auth()->id();
        $data = UserPlayList::where('user_id', $user_id)->findOrFail($id);

        if ($data->name != $name) {
            if (UserPlayList::where(['name' => $name, 'user_id' => $user_id])->exists()) {
                return Helper::ApiResponse('playlist already exist!', [], 409, false);
            }

            $data->name = $name;
            $data->save();
        }

        return Helper::ApiResponse('updated successfully', $data);
    }

    public function getVideos($id)
    {
        $user_id = auth()->id();
        $playlist = UserPlayList::where('user_id', $user_id)->findOrFail($id);

        return $data = UserPlayListDetailsResource::make($playlist);
    }

    public function addVideoInPlayList(UserPlalistVideoAddRequest $request)
    {
        $user_id = auth()->id();
        $video_id = $request->input('video_id');
        $playlist_id = $request->input('playlist_id');
        $playlist_video = new UserPlayListVideo;
        $condition = [
            'user_id' => $user_id,
            'user_play_list_id' => $playlist_id,
            'video_id' => $video_id,
        ];

        if ($playlist_video->where($condition)->exists()) {
            $playlist_video->where($condition)->delete();

            return Helper::ApiResponse('video removed from list successfully!', ['video_in_list' => false]);
        }

        try {
            $playlist_video->insert($condition);

            return Helper::ApiResponse('video inserted in list successfully', [
                ...$playlist_video->where($condition)->first()->toArray(),
                'video_in_list' => true,
            ]);
        } catch (\Exception $exception) {
            return Helper::ApiResponse('error', [], 500, false);
        }
    }
}
