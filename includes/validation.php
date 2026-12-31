<?php
declare(strict_types=1);

/** Count UTF-8 characters without requiring mbstring to be loaded. */
function validation_strlen(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? strlen($value) : $count;
}

/** Common result shape for reusable server-side validators. */
function validation_result(bool $valid, mixed $value = null, ?string $code = null, ?string $message = null): array
{
    return [
        'valid' => $valid,
        'value' => $valid ? $value : null,
        'error' => $valid ? null : ['code' => $code ?? 'invalid_value', 'message' => $message ?? 'The supplied value is invalid.'],
    ];
}

function validate_string(mixed $value, string $field, int $minLength = 0, int $maxLength = 255, bool $required = false): array
{
    if (!is_string($value)) {
        if ($value === null && !$required) {
            return validation_result(true, null);
        }
        return validation_result(false, null, 'invalid_type', $field . ' must be text.');
    }

    $normalized = trim($value);
    $length = validation_strlen($normalized);
    if ($required && $length === 0) {
        return validation_result(false, null, 'required', $field . ' is required.');
    }
    if ($length < $minLength || $length > $maxLength) {
        return validation_result(false, null, 'invalid_length', $field . ' must contain between ' . $minLength . ' and ' . $maxLength . ' characters.');
    }

    return validation_result(true, $normalized);
}

function validate_email(mixed $value, string $field = 'Email'): array
{
    $string = validate_string($value, $field, 3, 254, true);
    if (!$string['valid']) {
        return $string;
    }
    if (filter_var($string['value'], FILTER_VALIDATE_EMAIL) === false) {
        return validation_result(false, null, 'invalid_email', $field . ' must be a valid email address.');
    }
    return validation_result(true, strtolower($string['value']));
}

function validate_integer(mixed $value, string $field, int $minimum, ?int $maximum = null): array
{
    $integer = filter_var($value, FILTER_VALIDATE_INT);
    if ($integer === false || $integer < $minimum || ($maximum !== null && $integer > $maximum)) {
        $range = $maximum === null ? 'at least ' . $minimum : 'between ' . $minimum . ' and ' . $maximum;
        return validation_result(false, null, 'invalid_integer', $field . ' must be an integer ' . $range . '.');
    }
    return validation_result(true, $integer);
}

function validate_enum(mixed $value, array $allowedValues, string $field): array
{
    if (!is_string($value) || !in_array($value, $allowedValues, true)) {
        return validation_result(false, null, 'invalid_choice', $field . ' contains an unsupported value.');
    }
    return validation_result(true, $value);
}

/** Validate an exact calendar date in YYYY-MM-DD form (not a relative date). */
function validate_date(mixed $value, string $field = 'Date', bool $required = false): array
{
    if ($value === null || $value === '') {
        return $required
            ? validation_result(false, null, 'required', $field . ' is required.')
            : validation_result(true, null);
    }
    if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
        return validation_result(false, null, 'invalid_date', $field . ' must use YYYY-MM-DD format.');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
        return validation_result(false, null, 'invalid_date', $field . ' must be a real calendar date.');
    }
    return validation_result(true, $value);
}
