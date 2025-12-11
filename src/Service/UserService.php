<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Device;
use App\Repository\UserRepository;
use App\Repository\DeviceRepository;

class UserService
{
    private UserRepository $userRepo;
    private DeviceRepository $deviceRepo;
    private SNSPushService $snsPushService;

    public function __construct(
        UserRepository $userRepo,
        DeviceRepository $deviceRepo,
        SNSPushService $snsPushService
    ) {
        $this->userRepo = $userRepo;
        $this->deviceRepo = $deviceRepo;
        $this->snsPushService = $snsPushService;
    }

    /**
     * Register user and device.
     */
    public function registerDevice(
        string $email, 
        string $deviceToken, 
        string $platform = 'ANDROID', 
        array $metadata = [],
        string $mode = "auto"
    ): string 
    {
        // Find or create User
        $user = $this->userRepo->findOneBy(['email' => $email]);
        if (!$user) {
            $user = new User();
            $user->setEmail($email);
            $user->setMetadata($metadata);
            $this->userRepo->save($user, false);
        }

        // Check if device exists
        $device = $this->deviceRepo->findByDeviceToken($deviceToken);

        if ($mode === "manual") {
            
            if ($device) {
                // CASE A: Device exists → get existing ARN
                $endpointArn = $device->getEndpointArn();
            } else {
                // CASE B: Device NOT exist → create new endpoint
                $endpointArn = $this->snsPushService->registerDevice($deviceToken, $platform);

                // Save device
                $device = new Device();
                $device->setDeviceToken($deviceToken);
                $device->setPlatform($platform);
                $device->setEndpointArn($endpointArn);
                $device->setUser($user);

                $this->deviceRepo->save($device);
            }

            // ⭐ Predefined Notification Payload
            $predefinedPayload = [
                "notification" => [
                    "title" => "Welcome User!.",
                    "body"  => "Red Arrow Loans is here to offer you fast and reliable money solutions in every life situation. Red Arrow Loans provides short-term installment loans."
                ],
                "data" => [
                    "type"  => "promo",
                    "id"    => "1001",
                    "url"   => "https://www.redarrowloans.com/",
                    "image" => "https://picsum.photos/200"
                ],
                "android" => [
                    "priority" => "high"
                ]
            ];

            $this->snsPushService->sendToDevice($endpointArn, $predefinedPayload);

            return $endpointArn;
        }

        // ----------- DEFAULT AUTO MODE -------------
        // Register device in SNS
        $endpointArn = $this->snsPushService->registerDevice($deviceToken, $platform);

        if (!$device) {
            $device = new Device();
        }

        $device->setDeviceToken($deviceToken);
        $device->setPlatform($platform);
        $device->setEndpointArn($endpointArn);
        $device->setUser($user);

        $this->deviceRepo->save($device);

        return $endpointArn;
    }


    /**
     * Send push notification to a device by token
     */
    public function sendNotificationToDevice(string $deviceToken, array $payload): string
    {
        $device = $this->deviceRepo->findByPlatFormEndpoinArn($deviceToken);

        if (!$device) {
            throw new \Exception("Device not registered: $deviceToken");
        }

        return $this->snsPushService->sendToDevice($device->getEndpointArn(), $payload);
    }
}
