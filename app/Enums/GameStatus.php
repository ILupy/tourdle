<?php

namespace App\Enums;

enum GameStatus: string
{
    case Won = 'won';
    case Lost = 'lost';
    case InProgress = 'in_progress';
}
