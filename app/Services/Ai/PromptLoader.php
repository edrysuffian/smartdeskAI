<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\File;
use RuntimeException;

class PromptLoader
{
    public function load(string $name): string
    {
        $path = resource_path('prompts/'.$name.'.txt');

        if (! File::exists($path)) {
            throw new RuntimeException("Prompt file [{$name}] was not found.");
        }

        return trim(File::get($path));
    }
}
