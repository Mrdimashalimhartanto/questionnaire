<?php

namespace App\Helpers;

class MaskHelper
{
    public static function encodeQnrId($qnrId)
    {
        return base64_encode($qnrId);
    }

    public static function decodeQnrId($encoded)
    {
        return base64_decode($encoded);
    }
}
