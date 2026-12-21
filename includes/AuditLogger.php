<?php

final class AuditLogger {
    public function __construct(private PDO $db) {}

    public function log(
        ?string $actorId,
        string $actorName,
        string $action,
        ?string $targetType = null,
        ?string $targetId = null,
        ?array $detail = null
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO audit_log (actor_id, actor_name, action, target_type, target_id, detail) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $actorId,
            $actorName,
            $action,
            $targetType,
            $targetId,
            $detail !== null ? json_encode($detail, JSON_UNESCAPED_SLASHES) : null,
        ]);
    }
}
