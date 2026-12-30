<?php

namespace App\Enums;

enum MessageStatus: string
{
    case Received = 'received';
    case Draft = 'draft';
    case Queued = 'queued';
    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';
}
