<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use EventHub\Database;
use EventHub\Http\JsonResponse;
use EventHub\Repositories\TicketValidationRepository;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo  = Database::getConnection();
    $repo = new TicketValidationRepository($pdo);
    $body = $method === 'POST' ? JsonResponse::readJsonBody() : [];
    $validadorId = (int) ($_SESSION['user_id'] ?? ($_GET['validador_id'] ?? ($body['validador_id'] ?? 0)));

    if ($method === 'GET') {
        if (isset($_GET['list'])) {
            $filterId = $validadorId > 0 ? $validadorId : null;
            JsonResponse::send(['data' => $repo->listRecentForPortaria($filterId)]);
        }

        $qr = (string) ($_GET['qr'] ?? '');
        if (trim($qr) === '') {
            JsonResponse::error('BAD_REQUEST', 'Informe o parâmetro qr.', 400);
        }

        $filterId = $validadorId > 0 ? $validadorId : null;
        JsonResponse::send($repo->inspectQrCode($qr, $filterId));
    }

    if ($method === 'POST') {
        $qr = (string) ($body['codigo_qr'] ?? '');
        if ($validadorId <= 0) {
            JsonResponse::error('FORBIDDEN', 'Autentique-se como Validador para dar baixa na portaria.', 403);
        }
        if (trim($qr) === '') {
            JsonResponse::error('BAD_REQUEST', 'Informe o codigo_qr para validação.', 400);
        }

        JsonResponse::send($repo->confirmCheckIn($qr, $validadorId));
    }

    JsonResponse::error('METHOD_NOT_ALLOWED', 'Método HTTP não suportado.', 405);
} catch (DomainException $e) {
    JsonResponse::error('VALIDATION_ERROR', $e->getMessage(), $e->getCode() ?: 400);
} catch (RuntimeException $e) {
    JsonResponse::error('DB_UNAVAILABLE', $e->getMessage(), 503);
}
