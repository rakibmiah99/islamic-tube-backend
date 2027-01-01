<?php

namespace App\Console\Commands;

use App\Models\YoutubeChannel;
use App\Utils\YoutubeImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('youtube:refresh-channels')]
#[Description('Fetch the picture, banner and description of every channel from YouTube')]
class RefreshYoutubeChannels extends Command
{
    public function handle(YoutubeImporter $youtube): int
    {
        $status = self::SUCCESS;

        foreach (YoutubeChannel::fromYoutube()->orderBy('id')->get() as $channel) {
            try {
                $youtube->refreshChannel($channel);
                $this->info("Refreshed {$channel->name}.");
            } catch (RuntimeException $e) {
                $this->error("{$channel->name}: {$e->getMessage()}");
                $status = self::FAILURE;
            }
        }

        return $status;
    }
}
