<?php

namespace App\Services\Firebase;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\ApnsConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Exception\FirebaseException;
use Kreait\Firebase\Exception\MessagingException;

/**
 * Class FCMService
 * @package App\Services\Firebase
 */
class FCMService
{
    /**
     * @var Messaging $messaging
     */
    protected Messaging $messaging;

    /**
     * FCMService constructor.
     */
    public function __construct()
    {
        $factory = (new Factory)->withServiceAccount(base_path(substr(config('firebase.projects.app.credentials.file'), 2)));
        $this->messaging = $factory->createMessaging();
    }

    /**
     * @param $token
     * @param $message
     * @param null $title
     * @param string $imageUrl
     * @param array $data
     * @return array
     * @throws FirebaseException
     * @throws MessagingException
     */
    public function sendBySingleToken($token, $message, $title = null, $imageUrl = '', $data = []): array
    {
        if (empty($token)) {
            return [];
        }

        $notification = Notification::fromArray([
            'title' => $title,
            'body' => $message,
            'image' => $imageUrl,
        ]);

        $message = CloudMessage::withTarget('token', $token)
            ->withNotification($notification)
            ->withData($data);

        return $this->messaging->send($message);
    }

    /**
     * @param $tokens
     * @param $message
     * @param null $title
     * @param array $data
     * @return bool
     * @throws FirebaseException
     */
    public function sendByMultipleToken($tokens, $message, $title = null, $data = []): bool
    {
        if (empty($tokens)) {
            return false;
        }

        try {
            $notification = Notification::create($title, $message);

            // max 500 message once
            foreach (array_chunk($tokens, 500) as $tokenDevices) {
                $messages = [];
                foreach ($tokenDevices as $token) {
                    $message = CloudMessage::withTarget('token', $token)
                        ->withNotification($notification)
                        ->withData($data);
                    array_push($messages, $message);
                }

                $this->messaging->sendAll($messages);
            }
        } catch (MessagingException $exception) {
            dd($exception);
        }

        return true;
    }

    /**
     * @param $deviceToken
     * @param $content
     * @param null $title
     * @param array $data
     * @param string $imageUrl
     * @return array
     * @throws FirebaseException
     * @throws MessagingException
     */
    public function sendBySingleTokenHaveImage($deviceToken, $content, $title = null, $data = [], $imageUrl = ''): array
    {
        if (empty($token)) {
            return [];
        }

        // Max content size is 4kb -> so will remove key not use
        if (isset($data['image'])) unset($data['image']);
        if (isset($data['type_chat'])) unset($data['type_chat']);
        if (isset($data['navigate'])) unset($data['navigate']);

        $message = CloudMessage::withTarget('token', $deviceToken);
        $message = $message->withData($data);

        $configIos = ApnsConfig::fromArray([
            'headers' => [
                'apns-priority' => '10',
            ],
            'payload' => [
                'aps' => [
                    'alert' => [
                        'title' => $title,
                        'body' => $content,
                    ],
                ],
            ],
            'fcmOptions' => [
                'image' => $imageUrl
            ],
        ]);

        $message = $message->withApnsConfig($configIos);

        $configAndroid = AndroidConfig::fromArray([
            'ttl' => '3600s',
            'priority' => 'normal',
            'notification' => [
                'title' => $title,
                'body' => $content,
                'sound' => 'default',
                'image' => $imageUrl
            ],
        ]);

        $message = $message->withAndroidConfig($configAndroid);

        return $this->messaging->send($message);
    }
}
