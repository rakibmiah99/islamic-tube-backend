<?php

namespace Database\Seeders;

use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use App\Utils\YoutubeImporter;
use Illuminate\Database\Seeder;

class YoutubeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $channels = [
            [
                'name' => 'Rose TV',
                'channel_id' => 'UCmzT7IffenKCFiqcJkyU7oQ',
            ],
        ];

        YoutubeChannel::insert($channels);

        $youtube = new YoutubeImporter;
        YoutubeChannel::fromYoutube()->where('is_finished', false)->get()->each(fn (YoutubeChannel $channel) => $youtube->importPlaylists($channel));
        YoutubePlayList::where('is_finished', false)->get()->each(fn (YoutubePlayList $playlist) => $youtube->importVideos($playlist));
    }
}
