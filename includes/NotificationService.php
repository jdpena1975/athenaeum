<?php
/**
 * NotificationService.php
 *
 * Event-driven notification dispatcher for all booking lifecycle events.
 * Each event fetches the booking data it needs, renders a template,
 * sends via Mailer, and logs the result to notification_log.
 *
 * Supported events:
 *   booking_submitted              → researcher confirm + admin alert
 *   booking_approved               → researcher
 *   booking_denied                 → researcher
 *   booking_suggested              → researcher  (extra: ['note' => string])
 *   booking_cancelled_by_researcher → admin
 *   booking_reschedule_requested   → admin        (extra: ['note' => string])
 *   booking_cancelled_by_staff     → researcher
 */
final class NotificationService {

    public function __construct(
        private readonly PDO    $db,
        private readonly Mailer $mailer,
        private readonly array  $settings
    ) {}

    /**
     * Dispatch a notification event for a booking.
     *
     * @param string $event     One of the event constants listed above.
     * @param string $bookingId UUID of the booking.
     * @param array  $extra     Optional extra context (e.g. ['note' => '...']).
     */
    public function dispatch(string $event, string $bookingId, array $extra = []): void {
        $booking = $this->fetchBooking($bookingId);
        if (!$booking) {
            return; // Booking doesn't exist — nothing to notify.
        }

        $adminEmail = trim($this->settings['email_admin'] ?? '');
        $site       = htmlspecialchars($this->settings['site_title'] ?? 'Athenaeum', ENT_QUOTES, 'UTF-8');
        $researcherEmail = $booking['email'] ?? '';
        $firstName       = htmlspecialchars($booking['first_name'] ?? 'Researcher', ENT_QUOTES, 'UTF-8');
        $fullName        = htmlspecialchars(trim(($booking['name_prefix'] ?? '') . ' ' . ($booking['first_name'] ?? '') . ' ' . ($booking['last_name'] ?? '')), ENT_QUOTES, 'UTF-8');
        $shortId         = strtoupper(substr($bookingId, 0, 8));
        $slots           = $this->formatSlots($bookingId);

        $enabled = fn(string $k): bool => ($this->settings[$k] ?? '1') === '1';

        switch ($event) {
            // ── Researcher submits a new booking ────────────────────────
            case 'booking_submitted':
                if ($enabled('notify_booking_submitted')) {
                    $this->send(
                        $researcherEmail,
                        "Booking Request Received – {$site}",
                        "<h2 style='color:#1e3a5f'>Your request has been received.</h2>
                        <p>Hi {$firstName},</p>
                        <p>We've received your research visit request and will review it shortly. You'll be notified once a decision is made.</p>
                        <p><b>Request ID:</b> {$shortId}</p>
                        " . ($slots ? "<p><b>Requested date(s):</b><br>{$slots}</p>" : ''),
                        $bookingId,
                        $event
                    );
                }
                if ($adminEmail && $enabled('notify_admin_new_booking')) {
                    $this->send(
                        $adminEmail,
                        "New Booking Request – {$fullName} [{$site}]",
                        "<h2 style='color:#1e3a5f'>New booking request submitted.</h2>
                        <p><b>{$fullName}</b> ({$researcherEmail}) has submitted a new research visit request.</p>
                        " . ($slots ? "<p><b>Requested date(s):</b><br>{$slots}</p>" : '') . "
                        <p>Log in to your admin panel to review it.</p>",
                        $bookingId,
                        $event
                    );
                }
                break;

            // ── Staff approves ───────────────────────────────────────────
            case 'booking_approved':
                if ($enabled('notify_booking_approved')) {
                    $this->send(
                        $researcherEmail,
                        "Booking Approved – {$site}",
                        "<h2 style='color:#166534'>Your visit has been approved.</h2>
                        <p>Hi {$firstName},</p>
                        <p>Your research visit request has been <strong>approved</strong>.</p>
                        " . ($slots ? "<p><b>Date(s):</b><br>{$slots}</p>" : '') . "
                        <p>Please review the details and arrive on time. Contact us if you need to make changes.</p>",
                        $bookingId,
                        $event
                    );
                }
                break;

            // ── Staff denies ─────────────────────────────────────────────
            case 'booking_denied':
                if ($enabled('notify_booking_denied')) {
                    $this->send(
                        $researcherEmail,
                        "Booking Update – {$site}",
                        "<h2 style='color:#991b1b'>Booking not approved.</h2>
                        <p>Hi {$firstName},</p>
                        <p>Unfortunately your research visit request could not be approved at this time.</p>
                        <p>If you have questions please contact the archives directly.</p>",
                        $bookingId,
                        $event
                    );
                }
                break;

            // ── Staff suggests an alternative ────────────────────────────
            case 'booking_suggested':
                if ($enabled('notify_booking_suggested')) {
                    $note = htmlspecialchars($extra['note'] ?? '', ENT_QUOTES, 'UTF-8');
                    $this->send(
                        $researcherEmail,
                        "Alternative Date Suggested – {$site}",
                        "<h2 style='color:#92400e'>We have a suggestion for you.</h2>
                        <p>Hi {$firstName},</p>
                        <p>Our team has reviewed your request and has a suggested alternative:</p>
                        <blockquote style='border-left:3px solid #d97706;padding:8px 16px;margin:16px 0;color:#555;background:#fffbeb'>" . nl2br($note) . "</blockquote>
                        <p>Log in to your account to review and respond.</p>",
                        $bookingId,
                        $event
                    );
                }
                break;

            // ── Researcher cancels ───────────────────────────────────────
            case 'booking_cancelled_by_researcher':
                if ($adminEmail && $enabled('notify_booking_cancelled')) {
                    $this->send(
                        $adminEmail,
                        "Booking Cancelled by Researcher – {$site}",
                        "<h2 style='color:#374151'>Booking cancelled.</h2>
                        <p><b>{$fullName}</b> ({$researcherEmail}) has cancelled their research visit request.</p>
                        " . ($slots ? "<p><b>Date(s) cancelled:</b><br>{$slots}</p>" : '') . "
                        <p><b>Request ID:</b> {$shortId}</p>",
                        $bookingId,
                        $event
                    );
                }
                break;

            // ── Researcher requests reschedule ───────────────────────────
            case 'booking_reschedule_requested':
                if ($adminEmail && $enabled('notify_booking_reschedule')) {
                    $note = htmlspecialchars($extra['note'] ?? '', ENT_QUOTES, 'UTF-8');
                    $this->send(
                        $adminEmail,
                        "Reschedule Request from {$fullName} – {$site}",
                        "<h2 style='color:#1e3a5f'>Reschedule request received.</h2>
                        <p><b>{$fullName}</b> ({$researcherEmail}) has requested a change to their booking.</p>
                        " . ($note ? "<blockquote style='border-left:3px solid #6b7280;padding:8px 16px;margin:16px 0;color:#555'>{$note}</blockquote>" : '') . "
                        " . ($slots ? "<p><b>Current date(s):</b><br>{$slots}</p>" : '') . "
                        <p><b>Request ID:</b> {$shortId}</p>
                        <p>Log in to review and respond.</p>",
                        $bookingId,
                        $event
                    );
                }
                break;

            // ── Staff cancels ────────────────────────────────────────────
            case 'booking_cancelled_by_staff':
                if ($enabled('notify_booking_cancelled')) {
                    $this->send(
                        $researcherEmail,
                        "Booking Cancelled – {$site}",
                        "<h2 style='color:#374151'>Your booking has been cancelled.</h2>
                        <p>Hi {$firstName},</p>
                        <p>Your research visit booking has been cancelled by the archives team.</p>
                        " . ($slots ? "<p><b>Date(s):</b><br>{$slots}</p>" : '') . "
                        <p>Please contact us if you have questions or would like to re-book.</p>",
                        $bookingId,
                        $event
                    );
                }
                break;
        }
    }

    // ──────────────────────────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────────────────────────

    private function send(string $to, string $subject, string $bodyHtml, string $bookingId, string $event = 'notification'): void {
        if (!$to) {
            return;
        }

        try {
            $success = $this->mailer->send($to, $subject, $bodyHtml);
        } catch (Throwable) {
            $success = false;
        }

        try {
            $this->db->prepare(
                'INSERT INTO notification_log (booking_id, event, recipient_email, subject, success)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$bookingId, $event, $to, $subject, $success ? 1 : 0]);
        } catch (Throwable) {
            // Logging failure must never break the main flow.
        }
    }

    private function fetchBooking(string $bookingId): ?array {
        $stmt = $this->db->prepare(
            'SELECT b.*, COALESCE(p.email, b.email) AS email
             FROM bookings b
             LEFT JOIN profiles p ON b.user_id = p.id
             WHERE b.id = ?
             LIMIT 1'
        );
        $stmt->execute([$bookingId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function formatSlots(string $bookingId): string {
        $stmt = $this->db->prepare(
            'SELECT booking_date, slot FROM booking_slots
             WHERE booking_id = ?
             ORDER BY booking_date, slot'
        );
        $stmt->execute([$bookingId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return '';
        }

        return implode('<br>', array_map(
            static fn($r) => htmlspecialchars(
                date('F j, Y', strtotime($r['booking_date'])) . ' — ' . ($r['slot'] ?? ''),
                ENT_QUOTES,
                'UTF-8'
            ),
            $rows
        ));
    }
}
