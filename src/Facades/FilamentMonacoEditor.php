<?php

namespace TimoDeWinter\FilamentMonacoEditor\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string|null compileScssToCss(?string $scss, \ScssPhp\ScssPhp\OutputStyle $outputStyle = \ScssPhp\ScssPhp\OutputStyle::COMPRESSED)
 * @method static string renderBlade(?string $template, array $data = [], ?string $key = null)
 * @method static void forgetBladeTemplate(string $key)
 * @method static int pruneBladeTemplates(int $olderThanSeconds)
 * @method static string getBladeTemplatesDirectory()
 * @method static string getBladeTemplatePath(string $template, ?string $key = null)
 *
 * @see \TimoDeWinter\FilamentMonacoEditor\FilamentMonacoEditor
 */
class FilamentMonacoEditor extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \TimoDeWinter\FilamentMonacoEditor\FilamentMonacoEditor::class;
    }
}
