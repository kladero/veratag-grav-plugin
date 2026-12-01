<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

enum IssueImpact: string
{
    case ActionRequired = 'action_required';
    case ActionRecommended = 'action_recommended';
}
