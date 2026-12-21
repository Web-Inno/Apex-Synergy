<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemSetting extends Model
{
    use HasFactory;

    /**
     * Explicit allowlist of managed site settings with metadata, defaults, and validation rules.
     *
     * @var array<string, array{group: string, type: string, is_public: bool, default: mixed, rules: list<string>}>
     */
    public const ALLOWLIST = [
        'site_name' => [
            'group' => 'identity',
            'type' => 'string',
            'is_public' => true,
            'default' => 'Apex Synergy',
            'rules' => ['required', 'string', 'max:100'],
        ],
        'site_tagline' => [
            'group' => 'identity',
            'type' => 'string',
            'is_public' => true,
            'default' => 'Delicious Food, Delivered to Your Door!',
            'rules' => ['nullable', 'string', 'max:160'],
        ],
        'site_logo_path' => [
            'group' => 'identity',
            'type' => 'string',
            'is_public' => true,
            'default' => null,
            'rules' => ['nullable', 'string', 'max:255'],
        ],
        'contact_email' => [
            'group' => 'contact',
            'type' => 'email',
            'is_public' => true,
            'default' => 'hello@example.test',
            'rules' => ['nullable', 'email', 'max:255'],
        ],
        'contact_phone' => [
            'group' => 'contact',
            'type' => 'string',
            'is_public' => true,
            'default' => '+95 9 000 000 000',
            'rules' => ['nullable', 'string', 'max:40'],
        ],
        'contact_address' => [
            'group' => 'contact',
            'type' => 'string',
            'is_public' => true,
            'default' => 'Yangon, Myanmar',
            'rules' => ['nullable', 'string', 'max:500'],
        ],
        'social_links' => [
            'group' => 'social',
            'type' => 'json',
            'is_public' => true,
            'default' => [
                'facebook' => null,
                'instagram' => null,
                'tiktok' => null,
            ],
            'rules' => ['nullable', 'array'],
        ],
        'policy_version' => [
            'group' => 'policy',
            'type' => 'string',
            'is_public' => true,
            'default' => '1.0.0',
            'rules' => ['required', 'string', 'max:30'],
        ],
        'currency' => [
            'group' => 'general',
            'type' => 'string',
            'is_public' => true,
            'default' => 'MMK',
            'rules' => ['required', 'string', 'max:10'],
        ],
    ];

    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
        'is_public',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function isAllowedKey(string $key): bool
    {
        return array_key_exists($key, self::ALLOWLIST);
    }

    /**
     * @return list<string>
     */
    public static function publicKeys(): array
    {
        return array_keys(array_filter(
            self::ALLOWLIST,
            fn (array $meta) => $meta['is_public'] === true
        ));
    }

    public function typedValue(): mixed
    {
        if ($this->value === null) {
            return self::ALLOWLIST[$this->key]['default'] ?? null;
        }

        return match ($this->type) {
            'json' => json_decode($this->value, true) ?? (self::ALLOWLIST[$this->key]['default'] ?? []),
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->value,
            'decimal' => (float) $this->value,
            default => $this->value,
        };
    }
}
