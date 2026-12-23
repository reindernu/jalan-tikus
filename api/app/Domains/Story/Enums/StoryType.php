<?php

declare(strict_types=1);

namespace App\Domains\Story\Enums;

enum StoryType: string
{
    case Intro = 'intro';
    case Chapter = 'chapter';
    case Story = 'story';
    case LocalVoice = 'local_voice';
    case Practical = 'practical';
}
