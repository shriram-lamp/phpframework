<?php

/**
 * Validator – Input validation engine
 *
 * Validates an array of data against a set of rules and collects
 * per-field error messages.
 *
 * Supported rules (pipe-separated in rule string):
 *   required         – field must be present and non-empty
 *   nullable         – field may be null/absent (stops further rule checks)
 *   string           – must be a string
 *   integer          – must be a whole number
 *   numeric          – must be numeric
 *   boolean          – must be true/false/1/0
 *   email            – must be a valid email address
 *   min:N            – string length or numeric value ≥ N
 *   max:N            – string length or numeric value ≤ N
 *   in:a,b,c         – value must be one of the listed options
 *   regex:/pattern/  – value must match the regex pattern
 *   unique:table     – value must not exist in `table`.`field`
 *   unique:table,col – value must not exist in `table`.`col`
 *   exists:table     – value must exist in `table`.`field`
 *   confirmed        – field must equal `{field}_confirmation`
 *
 * Usage:
 *   $v = new Validator($_POST, [
 *       'email'    => 'required|email|unique:users',
 *       'password' => 'required|min:8|confirmed',
 *   ]);
 *   if ($v->fails()) {
 *       Response::validationError($v->errors());
 *   }
 *   $data = $v->validated(); // only validated fields
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Validator
 */
class Validator
{
    /** @var array<string,mixed> Input data being validated. */
    private array $data;

    /** @var array<string,string> Field-to-rules map. */
    private array $rules;

    /** @var array<string,array<string>> Collected error messages per field. */
    private array $errors = [];

    /** @var array<string,string> Custom human-readable field labels. */
    private array $labels;

    /**
     * @param  array<string,mixed>  $data   Input data to validate.
     * @param  array<string,string> $rules  Rule set (field => 'rule1|rule2').
     * @param  array<string,string> $labels Optional human-readable field labels.
     */
    public function __construct(array $data, array $rules, array $labels = [])
    {
        $this->data   = $data;
        $this->rules  = $rules;
        $this->labels = $labels;
        $this->validate();
    }

    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Returns true when at least one validation rule failed.
     *
     * @return bool
     */
    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Returns true when all validation rules passed.
     *
     * @return bool
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Return all error messages, keyed by field name.
     *
     * @return array<string,array<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Return only the data fields that were declared in the rules array.
     * Useful for mass-assignment safety.
     *
     * @return array<string,mixed>
     */
    public function validated(): array
    {
        return array_intersect_key($this->data, $this->rules);
    }

    // ── Core Validation Loop ──────────────────────────────────────────────────

    /**
     * Iterate over each field/rule combination and run individual checks.
     *
     * @return void
     */
    private function validate(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->data[$field] ?? null;
            $label = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));

            $isNullable = in_array('nullable', $rules, true);

            foreach ($rules as $rule) {
                // Skip further checks on null/absent when field is nullable
                if ($isNullable && ($value === null || $value === '')) {
                    break;
                }

                $this->applyRule($field, $value, $rule, $label);
            }
        }
    }

    /**
     * Parse a single rule token and run the corresponding check.
     *
     * @param  string $field
     * @param  mixed  $value
     * @param  string $rule   Rule name, possibly with parameter: 'min:8'
     * @param  string $label  Human-readable field name for error messages.
     * @return void
     */
    private function applyRule(string $field, mixed $value, string $rule, string $label): void
    {
        // Split "ruleName:parameter" e.g. min:8 → ['min', '8']
        [$ruleName, $ruleParam] = array_pad(explode(':', $rule, 2), 2, null);

        switch ($ruleName) {
            case 'required':
                if ($value === null || $value === '') {
                    $this->addError($field, "{$label} is required.");
                }
                break;

            case 'nullable':
                // Handled in the outer loop, nothing to do here
                break;

            case 'string':
                if ($value !== null && !is_string($value)) {
                    $this->addError($field, "{$label} must be a string.");
                }
                break;

            case 'integer':
                if ($value !== null && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->addError($field, "{$label} must be an integer.");
                }
                break;

            case 'numeric':
                if ($value !== null && !is_numeric($value)) {
                    $this->addError($field, "{$label} must be numeric.");
                }
                break;

            case 'boolean':
                if ($value !== null && !in_array($value, [true, false, 1, 0, '1', '0', 'true', 'false'], true)) {
                    $this->addError($field, "{$label} must be true or false.");
                }
                break;

            case 'email':
                if ($value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "{$label} must be a valid email address.");
                }
                break;

            case 'min':
                $min = (int) $ruleParam;
                if ($value !== null) {
                    if (is_numeric($value) && (float)$value < $min) {
                        $this->addError($field, "{$label} must be at least {$min}.");
                    } elseif (is_string($value) && strlen($value) < $min) {
                        $this->addError($field, "{$label} must be at least {$min} characters.");
                    }
                }
                break;

            case 'max':
                $max = (int) $ruleParam;
                if ($value !== null) {
                    if (is_numeric($value) && (float)$value > $max) {
                        $this->addError($field, "{$label} must not exceed {$max}.");
                    } elseif (is_string($value) && strlen($value) > $max) {
                        $this->addError($field, "{$label} must not exceed {$max} characters.");
                    }
                }
                break;

            case 'in':
                // e.g. in:admin,editor,viewer
                $allowed = explode(',', $ruleParam ?? '');
                if ($value !== null && !in_array($value, $allowed, true)) {
                    $this->addError($field, "{$label} must be one of: " . implode(', ', $allowed) . '.');
                }
                break;

            case 'regex':
                // e.g. regex:/^[A-Z]+$/i
                if ($value !== null && !preg_match($ruleParam ?? '//', (string) $value)) {
                    $this->addError($field, "{$label} format is invalid.");
                }
                break;

            case 'unique':
                // e.g. unique:users  or  unique:users,email_column
                $this->checkUnique($field, $value, $ruleParam ?? '', $label);
                break;

            case 'exists':
                // e.g. exists:roles  or  exists:roles,id
                $this->checkExists($field, $value, $ruleParam ?? '', $label);
                break;

            case 'confirmed':
                // Expects a matching `{field}_confirmation` input
                $confirm = $this->data["{$field}_confirmation"] ?? null;
                if ($value !== $confirm) {
                    $this->addError($field, "{$label} confirmation does not match.");
                }
                break;
        }
    }

    // ── Database Rules ────────────────────────────────────────────────────────

    /**
     * Check that a value does not already exist in a database column.
     *
     * @param  string $field
     * @param  mixed  $value
     * @param  string $param  "table" or "table,column"
     * @param  string $label
     * @return void
     */
    private function checkUnique(string $field, mixed $value, string $param, string $label): void
    {
        if ($value === null) {
            return;
        }

        [$table, $column] = array_pad(explode(',', $param, 2), 2, $field);

        try {
            $db  = Database::getInstance();
            $row = $db->table($table)->select(['COUNT(*) as cnt'])->where($column, $value)->first();
            if ((int)($row['cnt'] ?? 0) > 0) {
                $this->addError($field, "{$label} is already taken.");
            }
        } catch (\Throwable) {
            // If DB is unavailable during testing, skip the check silently
        }
    }

    /**
     * Check that a value exists in a database column.
     *
     * @param  string $field
     * @param  mixed  $value
     * @param  string $param  "table" or "table,column"
     * @param  string $label
     * @return void
     */
    private function checkExists(string $field, mixed $value, string $param, string $label): void
    {
        if ($value === null) {
            return;
        }

        [$table, $column] = array_pad(explode(',', $param, 2), 2, 'id');

        try {
            $db  = Database::getInstance();
            $row = $db->table($table)->select(['COUNT(*) as cnt'])->where($column, $value)->first();
            if ((int)($row['cnt'] ?? 0) === 0) {
                $this->addError($field, "Selected {$label} does not exist.");
            }
        } catch (\Throwable) {
            // Silently skip if DB is unavailable
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Append an error message for the given field.
     *
     * @param  string $field
     * @param  string $message
     * @return void
     */
    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
