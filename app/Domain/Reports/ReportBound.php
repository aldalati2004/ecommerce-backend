<?php

namespace App\Domain\Reports;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Validation\ValidationException;

final class ReportBound
{
    public static function apply($query, string $column, string $operator, mixed $value): void
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/D', $value)) {
            throw ValidationException::withMessages(['period' => 'Use an ISO 8601 date and offset.']);
        }
        try {
            $date = CarbonImmutable::createFromFormat(DATE_ATOM, $value);
        } catch (InvalidFormatException) {
            $date = null;
        }
        if (! $date || $date->toIso8601String() !== $value) {
            throw ValidationException::withMessages(['period' => 'Use a valid date and offset.']);
        }
        $query->where($column, $operator, $date->utc());
    }
}
