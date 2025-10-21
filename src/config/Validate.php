<?php

namespace config;

class Validate {

    public static function sanitize(&$value, $rule, array &$dVueErreur = []) {
        switch ($rule) {
            case 'string':
                if($value != filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS)) {
                    $dVueErreur[] = "code injection attempt : Enter a valid string";
                }
                break;
            case 'email':
                if($value != filter_var($value, FILTER_SANITIZE_EMAIL)) {
                    $dVueErreur[] = "code injection attempt : Enter a valid email";
                }
                break;
            case 'int':
                if($value != filter_var($value, FILTER_SANITIZE_NUMBER_INT)) {
                    $dVueErreur[] = "code injection attempt : Enter a valid integer";
                }
                break;
            default:
                break;
        }
    }
}

