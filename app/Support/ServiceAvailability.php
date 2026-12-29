<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Which kinds of provider patients can use, set by an administrator:
 * active, coming soon (shown, cannot be requested) or hidden. Only new requests
 * and sign-ups are affected; what is already under way carries on.
 */
class ServiceAvailability
{
    public const ACTIVE = 'active';

    public const COMING_SOON = 'coming_soon';

    public const HIDDEN = 'hidden';

    public const STATUSES = [self::ACTIVE, self::COMING_SOON, self::HIDDEN];

    public const SERVICES = [
        'doctor' => ['ar' => 'أطباء وعيادات', 'en' => 'Doctors & clinics'],
        'medical_center' => ['ar' => 'مراكز طبية', 'en' => 'Medical centers'],
        'test_lab' => ['ar' => 'معامل تحاليل', 'en' => 'Test labs'],
        'radiology_lab' => ['ar' => 'مراكز أشعة', 'en' => 'Radiology labs'],
        'pharmacy' => ['ar' => 'صيدليات', 'en' => 'Pharmacies'],
        'nursing' => ['ar' => 'تمريض منزلي', 'en' => 'Home nursing'],
        'charity' => ['ar' => 'منظمات خيرية', 'en' => 'Charitable organizations'],
    ];

    /** Names used by request types, lab types and the sign-up pages. */
    private const ALIASES = [
        'medicine' => 'pharmacy',
        'test' => 'test_lab', 'laboratory' => 'test_lab',
        'radiology' => 'radiology_lab',
        'nurse' => 'nursing',
        'charitable_organization' => 'charity',
    ];

    public static function settingKey(string $service): string
    {
        return 'service_status_'.$service;
    }

    public static function status(string $service): string
    {
        $status = Setting::get(self::settingKey(self::ALIASES[$service] ?? $service));

        return in_array($status, self::STATUSES, true) ? $status : self::ACTIVE;
    }

    public static function isActive(string $service): bool
    {
        return self::status($service) === self::ACTIVE;
    }

    public static function isHidden(string $service): bool
    {
        return self::status($service) === self::HIDDEN;
    }

    public static function label(string $service): string
    {
        return self::SERVICES[$service][app()->getLocale() === 'ar' ? 'ar' : 'en'];
    }

    /** @return list<string> values of laboratories.type patients can use now */
    public static function activeLabTypes(): array
    {
        $types = array_values(array_filter(['test', 'radiology'], self::isActive(...)));

        return $types ? [...$types, 'both'] : [];
    }
}
