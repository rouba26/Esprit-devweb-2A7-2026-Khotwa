<?php
declare(strict_types=1);
final class MedicalAudit {
    public static function record(string $action, string $entity, int $id, string $status = ''): void {
        try {
            $s = Database::getConnexion()->prepare("INSERT INTO logs (user_id,action,details,ip) VALUES (?,?,?,?)");
            $s->execute([(int)$_SESSION['user_id'], $action, $entity.' #'.$id.($status !== '' ? ' · '.$status : ''), substr($_SERVER['REMOTE_ADDR'] ?? '',0,45)]);
        } catch (Throwable $e) { error_log('M2 audit write failed'); }
    }
}
