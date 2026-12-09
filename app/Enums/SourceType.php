<?php

namespace App\Enums;

enum SourceType: string
{
    case Ai = 'ai';
    case Agent = 'agent';

    public function label(): string
    {
        return match ($this) {
            self::Ai => 'AI',
            self::Agent => 'Agent',
        };
    }
}
