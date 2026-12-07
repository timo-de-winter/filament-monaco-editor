<?php

namespace TimoDeWinter\FilamentMonacoEditor;

use TimoDeWinter\FilamentMonacoEditor\Concerns\CanCompileScss;
use TimoDeWinter\FilamentMonacoEditor\Concerns\CanRenderBlade;

class FilamentMonacoEditor
{
    use CanCompileScss;
    use CanRenderBlade;
}
