<?php
namespace App\Controller;

use App\Service\WithdrawService;
use Psr\Http\Message\ServerRequestInterface;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\PostMapping;
use Psr\Http\Message\ResponseInterface;
use Hyperf\HttpServer\Contract\ResponseInterface as PsrResponse;
use Symfony\Component\HttpFoundation\Response;

#[Controller(prefix: "/account")]
class WithdrawController
{
    private WithdrawService $service;
    private PsrResponse $response;

    public function __construct(WithdrawService $service, PsrResponse $response)
    {
        $this->service = $service;
        $this->response = $response;
    }

    #[PostMapping(path: "{accountId}/balance/withdraw")]
    public function withdraw(ServerRequestInterface $request, string $accountId): ResponseInterface
    {
        $body = json_decode((string)$request->getBody(), true) ?? [];

        $method = $body['method'] ?? null;
        $pix = $body['pix'] ?? null;
        $amount = isset($body['amount']) ? floatval($body['amount']) : null;
        $schedule = $body['schedule'] ?? null;

        if ($method !== 'PIX') {
            return $this->response->json(['success'=>false, 'error'=>'unsupported_method'], Response::HTTP_BAD_REQUEST);
        }

        if (!is_array($pix) || !isset($pix['type']) || !isset($pix['key'])) {
            return $this->response->json(['success'=>false, 'error'=>'invalid_pix'], Response::HTTP_BAD_REQUEST);
        }

        $result = $this->service->withdraw($accountId, $amount, $pix, $schedule);

        if (isset($result['success']) && $result['success']) {
            return $this->response->json($result, Response::HTTP_OK);
        }

        $status = ($result['error'] ?? '') === 'internal' ? Response::HTTP_INTERNAL_SERVER_ERROR : Response::HTTP_BAD_REQUEST;
        return $this->response->json($result, $status);
    }
}