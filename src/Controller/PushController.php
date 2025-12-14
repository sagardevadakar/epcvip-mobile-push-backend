<?php

namespace App\Controller;

use App\Service\UserService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;


class PushController extends AbstractController
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * @Route("/register", methods={"POST"})
     */
    public function register(Request $req, LoggerInterface $logger): JsonResponse
    {
        ini_set('max_execution_time', 120); // 120 seconds
         $logger->info('Incoming /register request', [
            'body' => $req->getContent(),
            'headers' => $req->headers->all(),
        ]);

        $body = json_decode($req->getContent(), true);

        $email = $body['email'] ?? "sagaradevadakar@gmail.com";
        $deviceToken = $body['device_token'] ?? null;
        $platform = $body['platform'] ?? 'ANDROID';
        $metadata = $body['metadata'] ?? [];
        $mode = $body['mode'] ?? "auto";

        if (!$email || !$deviceToken) {
            return new JsonResponse(['error' => 'email and device_token required'], 400);
        }

        $endpointArn = $this->userService->registerDevice($email, $deviceToken, $platform, $metadata, $mode);

        return new JsonResponse([
            "status" => "success",
            "endpoint_arn" => $endpointArn
        ]);
    }

    /**
     * @Route("/notify", methods={"POST"})
     */
    public function notify(Request $req): JsonResponse
    {
        ini_set('max_execution_time', 120); // 120 seconds
        $body = json_decode($req->getContent(), true);
        $deviceToken = $body['device_token'] ?? null;

        if (!$deviceToken) {
            return new JsonResponse(['error' => 'device_token missing'], 400);
        }

        try {
            $messageId = $this->userService->sendNotificationToDevice($deviceToken, $body);

            return new JsonResponse([
                "status" => "sent",
                "message_id" => $messageId
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                "status" => "error",
                "message" => $e->getMessage()
            ], 404);
        }
    }

    /**
     * @Route("/health", methods={"GET"})
     */
    public function health(): Response
    {
        return new Response('OK', 200);
    }

    /**
     * @Route("/", methods={"GET"})
     */
    public function home(): Response
    {
        return new Response('OK', 200);
    }
}
