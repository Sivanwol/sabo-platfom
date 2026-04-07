<?php

namespace App\Enums;

enum MessagePollType: string
{
    case SingleChoice = 'single_choice';
    case MultipleChoice = 'multiple_choice';

    public function allowsMultipleChoices(): bool
    {
        return $this === self::MultipleChoice;
    }
}
