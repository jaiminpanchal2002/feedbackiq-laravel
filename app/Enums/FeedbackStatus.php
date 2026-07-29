<?php

namespace App\Enums;

enum FeedbackStatus: string
{
    case Pending = 'pending';
    case Classified = 'classified';
    case Failed = 'failed';
}
