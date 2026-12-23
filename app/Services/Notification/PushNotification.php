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
class PushNotification extends Job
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
        $tokens = $this->tokensCanPushNotificationToUser();
        if (empty($tokens)) {
            return null;
        }

        if ($this->isPushImage) {
            return resolve(FCMService::class)->sendBySingleTokenHaveImage(
                $tokens,
                $this->content,
                $this->title,
                $this->options['data'] ?? [],
                $this->options['data']['image'] ?? ''
            );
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
        $usersDetail      = User::with(['notificationSetting', 'tokensPush'])->whereIn('id', $dataUserIdTokens)->get();
        $arrayTokenTrue   = [];

        foreach ($usersDetail as $user) {
            if (!empty($user->notificationSetting)) {
                if (empty($user->notificationSetting->on_push_notifications)) {
                    continue;
                }
                if (empty($user->notificationSetting->on_reminder) && (isset($this->options['type']) && $this->options['type'] == NotificationType::REMINDER)) {
                    continue;
                }

                if (empty($user->notificationSetting->on_birthday) && (isset($this->options['type']) && $this->options['type'] == NotificationType::BIRTHDAY)) {
                    continue;
                }

                if (empty($user->notificationSetting->on_pre_meeting) && (isset($this->options['type']) && $this->options['type'] == NotificationType::PRE_MEETING)) {
                    continue;
                }

                if (empty($user->notificationSetting->on_catch_up) && (isset($this->options['type']) && $this->options['type'] == NotificationType::CATCH_UP_FREQUENCY)) {
                    continue;
                }
            }

            $arrayTokenTrue = array_merge($arrayTokenTrue, $user->tokensPush->pluck('token')->toArray());
        }

        return $arrayTokenTrue;
    }
}
