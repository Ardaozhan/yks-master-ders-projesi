<?php
declare(strict_types=1);

namespace App\Core;

use DomainException;
use Throwable;

final class StudyWrite
{
    /** Serialize this student's changes. An outer transaction may belong to a test. */
    public static function run(int $user, string $action, ?string $key, callable $write, ?string $fingerprint = null): int
    {
        if ($key !== null && !preg_match('/^[a-f0-9]{32}$/D', $key)) {
            throw new DomainException('İşlem kodu geçersiz. Sayfayı yenileyin.');
        }
        $db = Database::connection();
        $nested = $db->inTransaction();
        $nested ? $db->exec('SAVEPOINT study_write') : $db->beginTransaction();
        try {
            $lock = $db->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
            $lock->execute([$user]);
            if (!$lock->fetchColumn()) {
                throw new DomainException('Kullanıcı bulunamadı.');
            }
            $prior = false;
            if ($key !== null) {
                $read = $db->prepare('SELECT * FROM study_requests WHERE user_id=? AND request_key=? FOR UPDATE');
                $read->execute([$user, $key]);
                $prior = $read->fetch();
                if ($prior && ($prior['action_name'] !== $action || $prior['payload_hash'] !== $fingerprint)) {
                    throw new DomainException('İşlem kodu kullanılmış. Sayfayı yenileyin.');
                }
            }
            $result = $prior ? (int) $prior['result_id'] : $write($db);
            if (!$prior && $key !== null && $result > 0) {
                $db->prepare('INSERT INTO study_requests (user_id,request_key,action_name,result_id,payload_hash) VALUES (?,?,?,?,?)')
                    ->execute([$user, $key, $action, $result, $fingerprint]);
            }
            $nested ? $db->exec('RELEASE SAVEPOINT study_write') : $db->commit();
            return $result;
        } catch (Throwable $e) {
            $nested ? $db->exec('ROLLBACK TO SAVEPOINT study_write') : $db->rollBack();
            throw $e;
        }
    }
}
