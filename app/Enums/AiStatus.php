<?php

namespace App\Enums;

enum AiStatus: string
{
    case Pending = 'pending';
    case Drafted = 'drafted';
    case NoAnswer = 'no_answer';
    case Failed = 'failed';
    case NoCredits = 'no_credits';
}
