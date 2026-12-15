<?php

namespace App\Console\Commands;

use App\Services\InstagramFeed;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class InstagramRefreshToken extends Command
{
    protected $signature = 'instagram:refresh-token';

    protected $description = 'Refresh the long-lived Instagram access token and store it in the cache';

    public function handle(InstagramFeed $instagramFeed): int
    {
        $result = $instagramFeed->refreshToken();

        if (! $result['ok']) {
            $this->error('Instagram token refresh failed: '.$result['error']);

            return self::FAILURE;
        }

        $expiry = $result['expires_at'] !== null
            ? Carbon::createFromTimestamp($result['expires_at'])->toDateTimeString()
            : 'unknown';

        $this->info('Instagram token refreshed. New expiry: '.$expiry);

        return self::SUCCESS;
    }
}
