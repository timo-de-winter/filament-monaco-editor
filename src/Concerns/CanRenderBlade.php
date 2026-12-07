<?php

namespace TimoDeWinter\FilamentMonacoEditor\Concerns;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;

/**
 * Renders Blade that is stored in the database (editor codes, custom templates)
 * without letting the compiled view cache grow forever.
 *
 * Blade::render() writes every unique template string to a file named after a
 * hash of its contents, and compiles that file next to it in the compiled view
 * directory. Neither file is ever deleted, so every edit of a stored template
 * leaves two files behind. Here each template gets a file in a dedicated
 * directory instead (by default "blade-templates" inside the compiled view
 * directory), named after its key and a hash of its contents. When the
 * contents of a key change, the new version replaces the old one (source and
 * compiled file), so there is one version per key. A new version always has a
 * new path, so a stale compiled file, opcache entry or the engine's
 * compiled-or-not-expired cache can never serve the old contents.
 *
 * Templates without a key are stored by contents only; prune them (and files
 * of keys that no longer exist) with `prune:blade-templates`.
 */
trait CanRenderBlade
{
    /**
     * @param  array<string, mixed>  $data
     * @param  string|null  $key  A stable identity for the template, e.g. "editor-code.12". Pass null when there is none.
     */
    public function renderBlade(?string $template, array $data = [], ?string $key = null): string
    {
        if (is_null($template) || $template === '') {
            return '';
        }

        // Blade::render() renders an existing view when the string is a view name.
        if (! preg_match('/\s/', $template) && View::exists($template)) {
            return View::make($template, $data)->render();
        }

        $path = $this->getBladeTemplatePath($template, $key);

        if (! is_file($path)) {
            $this->writeBladeTemplate($path, $template, $key);
        }

        return View::file($path, $data)->render();
    }

    /**
     * Delete the stored template (and its compiled view) of the given key.
     */
    public function forgetBladeTemplate(string $key): void
    {
        foreach ($this->getBladeTemplateFiles($key) as $file) {
            $this->deleteBladeTemplateFile($file);
        }
    }

    /**
     * Delete stored templates (and their compiled views) that were written
     * before the given number of seconds ago. A template that is still in use
     * is written again the next time it renders.
     *
     * @return int The number of templates deleted.
     */
    public function pruneBladeTemplates(int $olderThanSeconds): int
    {
        $threshold = time() - $olderThanSeconds;
        $deleted = 0;

        foreach ($this->getBladeTemplateFiles() as $file) {
            if (@filemtime($file) < $threshold) {
                $this->deleteBladeTemplateFile($file);

                $deleted++;
            }
        }

        return $deleted;
    }

    public function getBladeTemplatesDirectory(): string
    {
        return rtrim(config('filament-monaco-editor.blade_templates_path') ?? config('view.compiled').'/blade-templates', '/');
    }

    public function getBladeTemplatePath(string $template, ?string $key = null): string
    {
        $contentHash = hash('xxh128', $template);

        $filename = is_null($key)
            ? $contentHash
            : $this->getBladeTemplateKeyHash($key).'-'.$contentHash;

        return $this->getBladeTemplatesDirectory().'/'.$filename.'.blade.php';
    }

    /**
     * Write a new version of a template, compile it and remove the previous
     * versions of its key. Compiling here (instead of leaving it to the view
     * engine) guarantees the compiled file exists even when the engine still
     * remembers an earlier compile of this path from before a prune.
     */
    protected function writeBladeTemplate(string $path, string $template, ?string $key): void
    {
        $files = new Filesystem;

        $files->ensureDirectoryExists(dirname($path));
        $files->replace($path, $template);

        Blade::compile($path);

        if (is_null($key)) {
            return;
        }

        foreach ($this->getBladeTemplateFiles($key) as $file) {
            if ($file !== $path) {
                $this->deleteBladeTemplateFile($file);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    protected function getBladeTemplateFiles(?string $key = null): array
    {
        $pattern = is_null($key) ? '*' : $this->getBladeTemplateKeyHash($key).'-*';

        return glob($this->getBladeTemplatesDirectory().'/'.$pattern.'.blade.php') ?: [];
    }

    protected function getBladeTemplateKeyHash(string $key): string
    {
        return hash('xxh128', $key);
    }

    protected function deleteBladeTemplateFile(string $path): void
    {
        $files = new Filesystem;

        $files->delete([$path, Blade::getCompiledPath($path)]);
    }
}
