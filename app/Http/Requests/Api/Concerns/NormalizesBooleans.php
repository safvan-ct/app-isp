<?php
namespace App\Http\Requests\Api\Concerns;

trait NormalizesBooleans
{
    /**
     * Turn "true", "false", "on", "yes"... into real booleans before validation.
     * Unrecognised values are left alone so the "boolean" rule can reject them.
     */
    protected function normalizeBooleans(string ...$keys): void
    {
        foreach ($keys as $key) {
            $value = $this->has($key) ? filter_var($this->input($key), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null;

            if ($value !== null) {
                $this->merge([$key => $value]);
            }
        }
    }
}
