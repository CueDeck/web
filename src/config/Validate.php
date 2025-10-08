<?php

namespace validate;

class Validate {
    public static function validate($value, $rule, $data) {
        switch ($rule) {
            case 'required':
                return !empty($value);
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
            case 'minLength':
                return strlen($value) >= $data;
            case 'maxLength':
                return strlen($value) <= $data;
            case 'matches':
                return $value == $data;
            default:
                return false;
        }
    }
}

