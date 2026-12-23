<?php

namespace App\Services\Notification;

use App\Enums\NotificationType;
use Core\Models\User;
use App\Services\Firebase\FCMService;
use Core\Models\UserNotificationToken;
use Lucid\Units\Job;

/**
 * Class PushNotification
 * @package App\Services\Notification
 */
class TestPushNotification extends Job
{
    private array  $tokensFcm;
    private string $content;
    private string $title;
    private array  $options;
    protected bool $isPushImage;

    /**
     * @param array $tokensFcm
     * @param string $content
     * @param string $title
     * @param array $options
     * @param bool $isPushImage
     */
    public function __construct(array $tokensFcm, string $content, string $title, array $options = [], bool $isPushImage = false)
    {
        $this->tokensFcm   = $tokensFcm;
        $this->content     = $content;
        $this->title       = $title;
        $this->options     = $options;
        $this->isPushImage = $isPushImage;
    }

    public function handle(): mixed
    {
        $tokens = $this->tokensFcm;
        if (empty($tokens)) {
            return null;
        }

        return resolve(FCMService::class)->sendByMultipleToken(
            $tokens,
            $this->content,
            $this->title,
            $this->options['data'] ?? []
        );
    }

    /**
     * @return array
     */
    public function tokensCanPushNotificationToUser(): array
    {
        $dataUserIdTokens = UserNotificationToken::whereIn('token', $this->tokensFcm)->get()->pluck('user_id', 'token')->toArray();
        $usersDetail      = User::with('tokensPush')->whereIn('id', $dataUserIdTokens)->get();
        $arrayTokenTrue   = [];

        foreach ($usersDetail as $user) {
            if (!empty($user->notificationSetting)) {
                $arrayTokenTrue = array_merge($arrayTokenTrue, $user->tokensPush->pluck('token')->toArray());
            }
        }

        return $arrayTokenTrue;
    }
}
