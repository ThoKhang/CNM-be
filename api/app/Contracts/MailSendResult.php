<?php

namespace App\Contracts;

enum MailSendResult
{
    case Success;
    case TemporaryFailure;
    case PermanentFailure;
    case Unknown;

    public static function thanhCong(): self
    {
        return self::Success;
    }

    public static function loiTamThoi(): self
    {
        return self::TemporaryFailure;
    }

    public static function loiVinhVien(): self
    {
        return self::PermanentFailure;
    }

    public static function chuaRo(): self
    {
        return self::Unknown;
    }
}
