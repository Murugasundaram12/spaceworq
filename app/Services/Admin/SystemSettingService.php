<?php

namespace App\Services\Admin;

use App\Models\SystemSetting;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SystemSettingService
{
    private const BOOLEAN_TRUE_VALUES = ['true', '1', 'yes', 'on'];

    private const BOOLEAN_FALSE_VALUES = ['false', '0', 'no', 'off'];

    private const NON_NEGATIVE_GROUPS = [
        'tax',
        'pricing',
        'fee',
        'fees',
        'booking',
        'cancellation',
        'payment',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    /**
     * Validate and save either a single setting or an atomic batch (`settings` array).
     * Returns either the single SystemSetting or array<int, SystemSetting>.
     */
    public function upsertFromRequest(Request $request): SystemSetting|array
    {
        if ($request->has('settings')) {
            $batchInput = $request->input('settings');
            if (! is_array($batchInput) || $batchInput === []) {
                throw ValidationException::withMessages([
                    'settings' => ['Settings batch payload must be a non-empty list.'],
                ]);
            }

            $normalizedItems = [];
            foreach (array_values($batchInput) as $idx => $item) {
                if (! is_array($item)) {
                    throw ValidationException::withMessages([
                        "settings.{$idx}" => ['Each setting entry must be an object.'],
                    ]);
                }
                $normalizedItems[] = $this->validateSinglePayload($item, "settings.{$idx}.", false);
            }

            return DB::transaction(function () use ($normalizedItems, $request): array {
                $saved = [];
                foreach ($normalizedItems as $payload) {
                    $saved[] = $this->persistSetting($payload, $request);
                }

                return $saved;
            });
        }

        $payload = $this->validateSinglePayload($request->all(), '', $request->has('is_public') ? null : false);

        return DB::transaction(fn (): SystemSetting => $this->persistSetting($payload, $request));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function validateSinglePayload(array $input, string $errorPrefix, ?bool $defaultPublic): array
    {
        $valueType = is_string($input['value_type'] ?? null) ? $input['value_type'] : null;

        if (array_key_exists('value', $input) && $input['value'] !== null) {
            $raw = $input['value'];
            if (is_bool($raw)) {
                $input['value'] = $raw ? 'true' : 'false';
            } elseif (is_int($raw) || is_float($raw)) {
                $input['value'] = (string) $raw;
            } elseif (is_array($raw)) {
                if ($valueType === 'json') {
                    $encoded = json_encode($raw, JSON_UNESCAPED_UNICODE);
                    $input['value'] = $encoded !== false ? $encoded : '';
                } else {
                    throw ValidationException::withMessages([
                        "{$errorPrefix}value" => ['Setting value cannot be an array or object for this value_type.'],
                    ]);
                }
            } elseif (! is_string($raw)) {
                throw ValidationException::withMessages([
                    "{$errorPrefix}value" => ['Setting value must be a valid scalar string.'],
                ]);
            }
        }

        $validator = Validator::make($input, [
            'key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_.-]+$/i'],
            'value' => ['nullable', 'string', 'max:2000'],
            'value_type' => ['required', 'string', 'in:string,boolean,integer,decimal,json'],
            'group' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            $prefixedErrors = [];
            foreach ($validator->errors()->messages() as $field => $messages) {
                $prefixedErrors["{$errorPrefix}{$field}"] = $messages;
            }
            throw ValidationException::withMessages($prefixedErrors);
        }

        $validated = $validator->validated();
        $key = trim($validated['key']);
        $group = ! empty($validated['group']) ? trim((string) $validated['group']) : 'general';
        $rawVal = $validated['value'] ?? null;
        $storedValue = $rawVal;

        if ($rawVal !== null && trim($rawVal) !== '') {
            $trimmedVal = trim($rawVal);

            if ($validated['value_type'] === 'boolean') {
                $lower = strtolower($trimmedVal);
                if (in_array($lower, self::BOOLEAN_TRUE_VALUES, true)) {
                    $storedValue = 'true';
                } elseif (in_array($lower, self::BOOLEAN_FALSE_VALUES, true)) {
                    $storedValue = 'false';
                } else {
                    throw ValidationException::withMessages([
                        "{$errorPrefix}value" => ['Value must be a valid boolean (true/false, 1/0, yes/no, or on/off).'],
                    ]);
                }
            } elseif ($validated['value_type'] === 'integer') {
                if (filter_var($trimmedVal, FILTER_VALIDATE_INT) === false) {
                    throw ValidationException::withMessages([
                        "{$errorPrefix}value" => ['Value must be a valid integer.'],
                    ]);
                }
                $numVal = (int) $trimmedVal;
                $this->validateNumericDomainBounds($key, $group, (float) $numVal, $errorPrefix);
                $storedValue = (string) $numVal;
            } elseif ($validated['value_type'] === 'decimal') {
                if (! is_numeric($trimmedVal) || ! is_finite((float) $trimmedVal)) {
                    throw ValidationException::withMessages([
                        "{$errorPrefix}value" => ['Value must be a valid decimal number.'],
                    ]);
                }
                $floatVal = (float) $trimmedVal;
                $this->validateNumericDomainBounds($key, $group, $floatVal, $errorPrefix);
                $storedValue = $trimmedVal;
            } elseif ($validated['value_type'] === 'json') {
                json_decode($trimmedVal, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw ValidationException::withMessages([
                        "{$errorPrefix}value" => ['Value must be valid JSON.'],
                    ]);
                }
                $storedValue = $trimmedVal;
            }
        } elseif ($rawVal !== null && $validated['value_type'] === 'boolean') {
            // Empty whitespace-only string for boolean should clear to null cleanly
            $storedValue = null;
        }

        $isPublic = array_key_exists('is_public', $validated)
            ? filter_var($validated['is_public'], FILTER_VALIDATE_BOOLEAN)
            : ($defaultPublic ?? false);

        return [
            'key' => $key,
            'value' => $storedValue,
            'value_type' => $validated['value_type'],
            'group' => $group,
            'description' => $validated['description'] ?? null,
            'is_public' => $isPublic,
        ];
    }

    private function validateNumericDomainBounds(string $key, string $group, float $value, string $errorPrefix): void
    {
        $normalizedKey = strtolower($key);
        $normalizedGroup = strtolower($group);

        if ($normalizedKey === 'default_tax_rate') {
            if ($value < 0 || $value > 100) {
                throw ValidationException::withMessages([
                    "{$errorPrefix}value" => ['Default tax rate must be between 0 and 100.'],
                ]);
            }

            return;
        }

        if ($normalizedKey === 'half_day_multiplier') {
            if ($value <= 0) {
                throw ValidationException::withMessages([
                    "{$errorPrefix}value" => ['Half-day multiplier must be greater than 0.'],
                ]);
            }

            return;
        }

        if ($normalizedKey === 'booking_hold_minutes') {
            if ($value < 1) {
                throw ValidationException::withMessages([
                    "{$errorPrefix}value" => ['Booking hold minutes must be at least 1.'],
                ]);
            }

            return;
        }

        if ($normalizedKey === 'max_instant_booking_seats') {
            if ($value < 1) {
                throw ValidationException::withMessages([
                    "{$errorPrefix}value" => ['Maximum instant booking seats must be at least 1.'],
                ]);
            }

            return;
        }

        if ($normalizedKey === 'cancellation_cutoff_hours') {
            if ($value < 0) {
                throw ValidationException::withMessages([
                    "{$errorPrefix}value" => ['Cancellation cutoff hours cannot be negative.'],
                ]);
            }

            return;
        }

        $isDomainNonNegativeKey = in_array($normalizedGroup, self::NON_NEGATIVE_GROUPS, true)
            || preg_match('/(?:fee|price|pricing|tax|rate|amount|multiplier|hold|minutes|hours|seats|cutoff|limit|percent|percentage|discount|charge|timeout|duration)/i', $normalizedKey) === 1;

        if ($isDomainNonNegativeKey && $value < 0) {
            throw ValidationException::withMessages([
                "{$errorPrefix}value" => ["Numeric setting [{$key}] cannot be negative."],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function persistSetting(array $payload, Request $request): SystemSetting
    {
        $setting = SystemSetting::query()->updateOrCreate(
            ['key' => $payload['key']],
            [
                'value' => $payload['value'],
                'value_type' => $payload['value_type'],
                'group' => $payload['group'],
                'description' => $payload['description'],
                'is_public' => $payload['is_public'],
                'updated_by' => $request->user()->id,
            ]
        );

        $this->auditLogService->log('admin.setting_updated', $request->user(), $setting, [
            'key' => $setting->key,
            'value' => $setting->value,
        ], null, $request);

        return $setting;
    }
}
