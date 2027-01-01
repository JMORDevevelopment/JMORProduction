<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SquareImages extends Command
{
    protected $signature = 'images:square
        {--path=* : Legacy option (ignored)}
        {--dry-run : Legacy option (ignored)}
        {--force : Legacy option (ignored)}';

    protected $description = 'Disabled: never modifies source images';

    public function handle(): int
    {
        $this->warn('The images:square command is disabled: original images are never modified.');

        return self::SUCCESS;
    }
}
