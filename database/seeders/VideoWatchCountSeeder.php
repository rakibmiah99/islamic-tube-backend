<?php

namespace Database\Seeders;

use App\Models\Video;
use App\Models\VideoWatchCount;
use Illuminate\Database\Seeder;

class VideoWatchCountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $videoIds = Video::pluck('id')->all();

        for ($i = 1; $i <= 500; $i++) {
            $videoId = fake()->randomElement($videoIds);
            $ip = fake()->ipv4();
            $views = fake()->randomDigit();

            VideoWatchCount::insert([
                'video_id' => $videoId,
                'viewer' => $ip,
                'ip' => $ip,
                'watch_date' => fake()->date(),
                'watch_count' => $views,
            ]);
            Video::whereKey($videoId)->increment('views_count', $views);
        }
    }
}
