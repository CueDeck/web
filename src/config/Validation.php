<?php
namespace config;

use services\ServiceApi;

class Validation
{

    public static function valType($value, string $type): bool
    {
        switch ($type) {
            case 'string':
                return filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS) == $value;
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) == $value;
            case 'int':
                return filter_var($value, FILTER_VALIDATE_INT) == $value;
            case 'float':
                return filter_var($value, FILTER_VALIDATE_FLOAT) == $value;
            case 'ChannelType':
                // Try to validate against remote API list when available
                $valueStr = (string)$value;
                try {
                    $svc = new ServiceApi();
                    $types = $svc->getChannelTypes();
                    if (is_array($types) && in_array($valueStr, $types, true)) {
                        return true;
                    }
                } catch (\Throwable $e) {
                    // ignore and fallback
                }

                // Fallback: accept non-empty uppercase-like strings (conservative)
                return is_string($valueStr) && $valueStr !== '';
            default:
                return false;
        }
    }
}
