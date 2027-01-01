<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Working = 'working';
    case Drafted = 'drafted';
    case NoAnswer = 'no_answer';
    case Failed = 'failed';
    case Answered = 'answered';
}
