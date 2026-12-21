<?php

require_once __DIR__ . '/StatusManager.php';
require_once __DIR__ . '/AuditLogger.php';
require_once __DIR__ . '/ApiError.php';

final class BookingStatusService {
    public function __construct(
        private PDO $db,
        private StatusManager $statusManager,
        private AuditLogger $auditLogger
    ) {}

    public function changeStatus(
        string $bookingId,
        string $newStatus,
        ?string $actorUserId,
        string $actorName,
        string $actorRole,
        ?string $expectedUserId = null
    ): array {
        $stmt = $this->db->prepare('SELECT id, user_id, status FROM bookings WHERE id = ? LIMIT 1');
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            return [
                'ok' => false,
                'error' => ApiError::make('conflict_409', 'Booking not found.', [
                    'booking_id' => $bookingId,
                ]),
            ];
        }

        if ($expectedUserId !== null && (string)($booking['user_id'] ?? '') !== $expectedUserId) {
            return [
                'ok' => false,
                'error' => ApiError::make('unauthorized', 'You are not authorized to modify this booking.', [
                    'booking_id' => $bookingId,
                ]),
            ];
        }

        $currentStatus = (string)$booking['status'];
        $validation = $this->statusManager->validateTransition($currentStatus, $newStatus, $actorRole);
        if (!$validation['ok']) {
            return $validation;
        }

        // NO_SHOW guard: visit date must be within 48 hours of now.
        if ($newStatus === BookingStatus::NO_SHOW) {
            $slotStmt = $this->db->prepare(
                'SELECT MIN(booking_date) as earliest_date FROM booking_slots WHERE booking_id = ?'
            );
            $slotStmt->execute([$bookingId]);
            $earliestDate = $slotStmt->fetchColumn();

            if ($earliestDate) {
                $visitTs = strtotime($earliestDate . ' 00:00:00');
                $hoursUntilVisit = ($visitTs - time()) / 3600;

                if ($hoursUntilVisit > 48) {
                    return [
                        'ok' => false,
                        'error' => ApiError::make(
                            'transition_blocked',
                            'NO_SHOW can only be recorded within 48 hours of the visit date.',
                            [
                                'booking_id'       => $bookingId,
                                'visit_date'       => $earliestDate,
                                'hours_until_visit' => round($hoursUntilVisit, 1),
                            ]
                        ),
                    ];
                }
            }
        }

        try {
            $this->db->beginTransaction();

            $now = date('Y-m-d H:i:s');
            $update = $this->db->prepare(
                'UPDATE bookings SET status = ?, actioned_at = ?, actioned_by = ?, actioned_by_name = ? WHERE id = ?'
            );
            $update->execute([$newStatus, $now, $actorUserId, $actorName, $bookingId]);

            $this->auditLogger->log(
                $actorUserId,
                $actorName,
                'status_changed',
                'booking',
                $bookingId,
                [
                    'from' => $currentStatus,
                    'to' => $newStatus,
                    'actor_role' => $actorRole,
                ]
            );

            $this->db->commit();

            return [
                'ok' => true,
                'booking_id' => $bookingId,
                'from' => $currentStatus,
                'to' => $newStatus,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return [
                'ok' => false,
                'error' => ApiError::make('conflict_409', 'Unable to change booking status.', [
                    'booking_id' => $bookingId,
                ]),
            ];
        }
    }

    /**
     * System sweep: transition all APPROVED bookings whose last slot date
     * is strictly before today to HISTORICAL.  Actor is always "System".
     *
     * @return array{marked: int, errors: list<array>}
     */
    public function markPastBookingsHistorical(): array {
        $today = date('Y-m-d');

        // Find APPROVED bookings whose latest slot date is before today.
        $stmt = $this->db->prepare(
            'SELECT b.id
             FROM bookings b
             INNER JOIN booking_slots s ON s.booking_id = b.id
             WHERE b.status = :status
             GROUP BY b.id
             HAVING MAX(s.booking_date) < :today'
        );
        $stmt->execute([':status' => BookingStatus::APPROVED, ':today' => $today]);
        $candidates = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $marked = 0;
        $errors = [];

        foreach ($candidates as $bookingId) {
            $result = $this->changeStatus(
                $bookingId,
                BookingStatus::HISTORICAL,
                null,          // system actor has no user ID
                'System',
                'System'
            );

            if ($result['ok']) {
                $marked++;
            } else {
                $errors[] = [
                    'booking_id' => $bookingId,
                    'error'      => $result['error'] ?? null,
                ];
            }
        }

        return ['marked' => $marked, 'errors' => $errors];
    }
}
