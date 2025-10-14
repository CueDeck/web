<?php

namespace config;

class Validate {

    public static function sanitize($value, $rule) {
        switch ($rule) {
            case 'string':
                return filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            case 'email':
                return filter_var($value, FILTER_SANITIZE_EMAIL);
            case 'int':
                return filter_var($value, FILTER_SANITIZE_NUMBER_INT);
            case 'float':
                return filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            default:
                return $value;
        }
    }
}

