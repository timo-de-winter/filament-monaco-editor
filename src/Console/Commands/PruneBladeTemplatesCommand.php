<?php

namespace TimoDeWinter\FilamentMonacoEditor\Console\Commands;

use Illuminate\Console\Command;
use TimoDeWinter\FilamentMonacoEditor\Facades\FilamentMonacoEditor;

class PruneBladeTemplatesCommand extends Command
{
    protected $signature = 'prune:blade-templates
                            {--days=7 : Delete templates that were written more than this many days ago}';

    protected $description = 'Prunes stored Blade templates (and their compiled views) that were rendered from the database. Templates that are still in use are written again when they render.';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        if ($days < 0) {
            $this->components->error('The number of days cannot be negative.');

            return self::FAILURE;
        }

        $deleted = FilamentMonacoEditor::pruneBladeTemplates($days * 86400);

        $this->components->info("Pruned {$deleted} Blade template(s).");

        return self::SUCCESS;
    }
}
