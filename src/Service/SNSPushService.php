<?php

namespace App\Service;

use Aws\Sns\SnsClient;

class SNSPushService
{
    private SnsClient $sns;
    private string $platformArnAndroid;

    public function __construct(
        string $region,
        string $accessKey,
        string $secretKey,
        string $platformArnAndroid
    ) {
        $this->platformArnAndroid = $platformArnAndroid;

        $this->sns = new SnsClient([
            'region' => $region,
            'version' => 'latest',
            // 'credentials' => [
            //     'key' => $accessKey,
            //     'secret' => $secretKey,
            // ],
            'profile' => 'pushvipproduction', 
            // or use 'profile' => 'pushvipproduction' if using AWS CLI profiles
            'http' => [
                'timeout' => 5,
                'connect_timeout' => 3,
            ],
        ]);
    }

    /**
     * Register device → returns endpointArn
     */
    public function registerDevice(string $deviceToken, string $platform): string
    {
        $result = $this->sns->createPlatformEndpoint([
            'PlatformApplicationArn' => $this->platformArnAndroid,
            'Token' => $deviceToken
        ]);

        return $result->get('EndpointArn');
    }

    /**
     * Send push to specific endpoint
     */
    public function sendToDevice(string $endpointArn, array $payload): string
    {
        $gcmPayload = [
            "notification" => $payload["notification"] ?? [],
            "android"      => $payload["android"] ?? [],
            "data"         => $payload["data"] ?? [],
        ];

        $snsMessage = [
            "default" => "SNS Push",
            "GCM" => json_encode($gcmPayload)
        ];

        $result = $this->sns->publish([
            'TargetArn' => $endpointArn,
            'MessageStructure' => 'json',
            'Message' => json_encode($snsMessage)
        ]);

        return $result['MessageId'];
    }
}
