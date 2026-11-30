<?php

declare(strict_types=1);

namespace App\Support;

use App\Auth;
use App\Repositories\AuditRepository;
use Throwable;

final class Audit
{
    public static function log(
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $details = null
    ): void {
        try {
            (new AuditRepository())->create([
                'user_id' => Auth::id(),
                'action' => mb_substr($action, 0, 50),
                'entity' => $entity !== null ? mb_substr($entity, 0, 50) : null,
                'entity_id' => $entityId,
                'details' => $details !== null ? mb_substr($details, 0, 255) : null,
                'ip' => Security::clientIp(),
                'user_agent' => Security::userAgent(),
            ]);
        } catch (Throwable $exception) {
            // Auditoria nunca deve derrubar a operação principal.
            error_log('Falha ao registrar auditoria: ' . $exception->getMessage());
        }
    }
}
