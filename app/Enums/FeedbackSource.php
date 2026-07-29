<?php

namespace App\Enums;

enum FeedbackSource: string
{
    case Review = 'review';
    case Support = 'support';
    case Survey = 'survey';
    case Nps = 'nps';
}
