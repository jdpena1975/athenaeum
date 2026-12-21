<?php

require_once __DIR__ . '/BookingStatus.php';
require_once __DIR__ . '/ApiError.php';

final class StatusManager {
    private const MATRIX = [
        BookingStatus::PENDING => [
            BookingStatus::APPROVED,
            BookingStatus::DENIED,
            BookingStatus::SUGGESTED,
            BookingStatus::CANCELLED,
        ],
        BookingStatus::APPROVED => [
            BookingStatus::RESCHEDULE_REQUESTED,
            BookingStatus::CANCELLED,
            BookingStatus::NO_SHOW,
            BookingStatus::HISTORICAL,
        ],
        BookingStatus::DENIED => [],
        BookingStatus::SUGGESTED => [
            BookingStatus::APPROVED,
            BookingStatus::CANCELLED,
        ],
        BookingStatus::CANCELLED => [],
        BookingStatus::RESCHEDULE_REQUESTED => [
            BookingStatus::APPROVED,
            BookingStatus::DENIED,
            BookingStatus::SUGGESTED,
        ],
        BookingStatus::NO_SHOW => [
            BookingStatus::HISTORICAL,
        ],
        BookingStatus::HISTORICAL => [],
    ];

    private const ROLE_PERMISSIONS = [
        'Staff' => [
            BookingStatus::APPROVED,
            BookingStatus::DENIED,
            BookingStatus::SUGGESTED,
            BookingStatus::CANCELLED,
            BookingStatus::RESCHEDULE_REQUESTED,
            BookingStatus::NO_SHOW,
            BookingStatus::HISTORICAL,
        ],
        'Researcher' => [
            BookingStatus::CANCELLED,
        ],
        'System' => [
            BookingStatus::HISTORICAL,
        ],
    ];

    public function canTransition(string $from, string $to): bool {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));

        if (!BookingStatus::isValid($from) || !BookingStatus::isValid($to)) {
            return false;
        }

        return in_array($to, self::MATRIX[$from] ?? [], true);
    }

    public function getAllowedTransitions(string $from): array {
        $from = strtoupper(trim($from));
        if (!BookingStatus::isValid($from)) {
            return [];
        }
        return self::MATRIX[$from] ?? [];
    }

    public function canRoleTargetStatus(string $actorRole, string $to): bool {
        $actorRole = trim($actorRole);
        $to = strtoupper(trim($to));
        return in_array($to, self::ROLE_PERMISSIONS[$actorRole] ?? [], true);
    }

    public function validateTransition(string $from, string $to, ?string $actorRole = null): array {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));

        if (!BookingStatus::isValid($from)) {
            return [
                'ok' => false,
                'error' => ApiError::make('invalid_transition', "Unknown source status '{$from}'.", [
                    'from' => $from,
                    'to' => $to,
                ]),
            ];
        }

        if (!BookingStatus::isValid($to)) {
            return [
                'ok' => false,
                'error' => ApiError::make('invalid_transition', "Unknown target status '{$to}'.", [
                    'from' => $from,
                    'to' => $to,
                ]),
            ];
        }

        if ($actorRole !== null && !$this->canRoleTargetStatus($actorRole, $to)) {
            return [
                'ok' => false,
                'error' => ApiError::make('unauthorized', "Role '{$actorRole}' cannot set status '{$to}'.", [
                    'from' => $from,
                    'to' => $to,
                    'actor_role' => $actorRole,
                ]),
            ];
        }

        if (!$this->canTransition($from, $to)) {
            return [
                'ok' => false,
                'error' => ApiError::make('invalid_transition', "Transition '{$from}' -> '{$to}' is not allowed.", [
                    'from' => $from,
                    'to' => $to,
                    'allowed' => $this->getAllowedTransitions($from),
                ]),
            ];
        }

        return [
            'ok' => true,
            'from' => $from,
            'to' => $to,
        ];
    }
}
