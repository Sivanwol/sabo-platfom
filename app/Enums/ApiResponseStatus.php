<?php

namespace App\Enums;

enum ApiResponseStatus: string
{
    case Pass = 'pass';
    case Fail = 'fail';
}
