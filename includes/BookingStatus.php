<?php

final class BookingStatus {
    public const PENDING = 'PENDING';
    public const APPROVED = 'APPROVED';
    public const DENIED = 'DENIED';
    public const SUGGESTED = 'SUGGESTED';
    public const CANCELLED = 'CANCELLED';
    public const RESCHEDULE_REQUESTED = 'RESCHEDULE_REQUESTED';
    public const NO_SHOW = 'NO_SHOW';
    public const HISTORICAL = 'HISTORICAL';

    public static function all(): array {
        return [
            self::PENDING,
            self::APPROVED,
            self::DENIED,
            self::SUGGESTED,
            self::CANCELLED,
            self::RESCHEDULE_REQUESTED,
            self::NO_SHOW,
            self::HISTORICAL,
        ];
    }

    public static function isValid(string $status): bool {
        return in_array(strtoupper(trim($status)), self::all(), true);
    }
}
