<?php

namespace App\Enums;

enum BoardRole: string
{
    case Manager = 'manager';
    case Member = 'member';
    case Viewer = 'viewer';
}
