<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeatureFlag extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const DEFAULTS = [
        'split_awards' => ['Split awards: award one request item by item to several suppliers', true],
        'supplier_registration' => ['Suppliers can register themselves', true],
        'registration_approval' => ['An administrator approves every self-registered account before it can sign in', true],
        'email_notifications' => ['Send every notification by email as well (see the email outbox)', true],
        'feedback' => ['A double click on any page opens the feedback window', true],
    ];

    /** Database defaults, mirrored so a fresh model has them before it is reloaded. */
    protected $attributes = ['enabled' => false];

    protected $fillable = ['key', 'label', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    public static function isOn(string $key): bool
    {
        $row = self::where('key', $key)->first();

        return $row ? $row->enabled : (self::DEFAULTS[$key][1] ?? false);
    }
}
