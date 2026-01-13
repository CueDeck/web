<?php
namespace config;

use entities\ChannelType;

class Validation {

    public static function valType($value, string $type): bool
    {
        switch ($type)
        {
            case 'string':
                return filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS) == $value;
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) == $value;
            case 'int':
                return filter_var($value, FILTER_VALIDATE_INT) == $value;
            case 'float':
                return filter_var($value, FILTER_VALIDATE_FLOAT) == $value;
            case 'ChannelType':
                return ChannelType::tryFrom($value) != null;
            default:
                return false;
        }
    }
}