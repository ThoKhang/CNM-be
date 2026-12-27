<?php

namespace App\Contracts;

enum MailSendResult
{
    case Success;
    case TemporaryFailure;
    case PermanentFailure;
    case Unknown;
}
