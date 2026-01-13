<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Philippine Mobile Number Cast
 * 
 * Validates and normalizes Philippine mobile numbers to the format: 09XXXXXXXXX
 * - Strips all non-numeric characters
 * - Ensures 11 digits starting with 09
 */
class PhilippineMobileNumber implements CastsAttributes
{
    /**
     * Cast the given value.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value;
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if (empty($value)) {
            return null;
        }

        // Strip all non-numeric characters (spaces, dashes, parentheses)
        $cleaned = preg_replace('/[^0-9]/', '', $value);

        // Handle +63 prefix (convert to 0)
        if (str_starts_with($cleaned, '63') && strlen($cleaned) === 12) {
            $cleaned = '0' . substr($cleaned, 2);
        }

        // Validate: must be 11 digits starting with 09
        if (strlen($cleaned) !== 11) {
            return null; // Allow null for invalid, validation should catch this
        }

        if (!str_starts_with($cleaned, '09')) {
            return null;
        }

        return $cleaned;
    }
}
