<?php

namespace App;

enum UserStatus: string
{
    case Idle = 'idle';
    case Working = 'working';

    public function label(): string
    {
        return match ($this) {
            self::Idle => 'Idle',
            self::Working => 'Working',
        };
    }
}
