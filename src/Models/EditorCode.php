<?php

namespace TimoDeWinter\FilamentMonacoEditor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Cache;
use TimoDeWinter\FilamentMonacoEditor\Contracts\MutatesCodeBeforeCompilation;
use TimoDeWinter\FilamentMonacoEditor\Facades\FilamentMonacoEditor;

class EditorCode extends Model
{
    public function getTable(): string
    {
        return config('filament-monaco-editor.table', 'editor_codes');
    }

    protected $fillable = [
        'code',
        'collection',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $editorCode) {
            if ($editorCode->getAttribute('collection') === 'scss') {
                Cache::forever($editorCode->cacheKey('cached-css'), $editorCode->compileToCss());
            }
        });

        static::deleted(function (self $editorCode) {
            FilamentMonacoEditor::forgetBladeTemplate($editorCode->getBladeTemplateKey());
        });
    }

    public function cacheKey(string $key): string
    {
        return $this->getKey().'.'.$key;
    }

    public function model(): MorphTo
    {
        return $this->morphTo('model');
    }

    public function getCompiledCss(): ?string
    {
        return Cache::get($this->cacheKey('cached-css'), function () {
            $css = $this->compileToCss();

            Cache::forever($this->cacheKey('cached-css'), $css);

            return $css;
        });
    }

    /**
     * Render the code of this editor code as Blade. Every record keeps a
     * single stored template, which is replaced when its code changes.
     *
     * @param  array<string, mixed>  $data
     */
    public function renderBlade(array $data = []): string
    {
        return FilamentMonacoEditor::renderBlade(
            $this->getAttribute('code'),
            $data,
            $this->exists ? $this->getBladeTemplateKey() : null,
        );
    }

    public function getBladeTemplateKey(): string
    {
        return 'editor-code.'.$this->getKey();
    }

    public function compileToCss(): ?string
    {
        $this->loadMissing('model');

        $scss = $this->model instanceof MutatesCodeBeforeCompilation
            ? $this->model->getMutatedCodeForCompilation('scss', $this->getAttribute('code'))
            : $this->getAttribute('code');

        return FilamentMonacoEditor::compileScssToCss($scss);
    }
}
