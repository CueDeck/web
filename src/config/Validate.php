<?php

namespace config;

class Validate {

    public static function sanitize($value, string $rule, array &$dVueError = []){
        switch ($rule) {
            case 'string':
                if ($value !== filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS)) {
                    $dVueError[] = "code injection attempt : Enter a valid string";
                }
                break;
            case 'email':
                if ($value !== filter_var($value, FILTER_SANITIZE_EMAIL)) {
                    $dVueError[] = "code injection attempt : Enter a valid email";
                }
                break;
            case 'int':
                if ($value !== filter_var($value, FILTER_SANITIZE_NUMBER_INT)) {
                    $dVueError[] = "code injection attempt : Enter a valid integer";
                }
                break;
            case 'float':
                if ($value !== filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION)) {
                    $dVueError[] = "code injection attempt : Enter a valid float";
                }
                break;
            default:
                break;
        }
    }
}

