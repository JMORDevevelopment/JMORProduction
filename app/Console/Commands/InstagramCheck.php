<?php

namespace App\Console\Commands;

use App\Services\InstagramFeed;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class InstagramCheck extends Command
{
    protected $signature = 'instagram:check {--limit=3 : Number of posts to print}';

    protected $description = 'Check the Instagram credentials and print the newest posts';

    public function handle(InstagramFeed $instagramFeed): int
    {
        $handle = trim((string) config('services.instagram.handle'));
        $profileUrl = trim((string) config('services.instagram.profile_url'));

        $this->line('Handle: '.($handle !== '' ? '@'.ltrim($handle, '@') : '(not set)'));
        $this->line('Profile URL: '.($profileUrl !== '' ? $profileUrl : '(not set)'));

        $result = $instagramFeed->check(max(1, (int) $this->option('limit')));

        if (! $result['configured']) {
            $this->warn('Instagram feed is not configured. Set INSTAGRAM_USER_ID and INSTAGRAM_ACCESS_TOKEN.');

            return self::SUCCESS;
        }

        $this->line('Graph URL: '.$result['graph_url']);
        $this->line('Access token: '.$result['token'].' (source: '.$result['token_source'].')');
        $this->line('Token expiry: '.$this->formatExpiry($result['expires_at']));

        if ($result['error'] !== null) {
            $this->error('Token check failed: '.$result['error']);

            return self::FAILURE;
        }

        $this->info('Token is valid. Connected as @'.($result['username'] ?? 'unknown'));

        if ($result['posts'] === []) {
            $this->warn('No posts were returned for this account.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Type', 'Permalink', 'Image'],
            array_map(fn (array $post): array => [
                $post['id'],
                $post['media_type'],
                $post['permalink'],
                $post['image'],
            ], $result['posts'])
        );

        return self::SUCCESS;
    }

    private function formatExpiry(?int $expiresAt): string
    {
        if ($expiresAt === null) {
            return 'unknown (not refreshed by this app yet)';
        }

        return Carbon::createFromTimestamp($expiresAt)->toDateTimeString();
    }
}
