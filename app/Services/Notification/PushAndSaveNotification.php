<?php

namespace App\Services\Notification;

use Core\Models\User;
use Core\Models\UserNotificationToken;
use Throwable;

class PushAndSaveNotification
{
    protected string      $title;
    protected string      $content;
    protected string      $entityType;
    protected string      $actionType;
    protected int         $entityId;
    protected int         $actorId;
    protected int         $receiveId;
    protected array       $options;
    protected string|null $entityActionType;
    protected int|null    $entityActionId;


    public function __construct($title, $content, $entityType, $entityId, $actorId, $receiveId, $options = [], $actionType = '', $entityActionType = null, $entityActionId = null)
    {
        $this->title            = $title;
        $this->content          = $content;
        $this->entityType       = $entityType;
        $this->actionType       = $actionType;
        $this->entityId         = $entityId;
        $this->actorId          = $actorId;
        $this->receiveId        = $receiveId;
        $this->options          = $options;
        $this->entityActionType = $entityActionType;
        $this->entityActionId   = $entityActionId;
    }

    /**
     * @return bool
     */
    public function handle(): bool
    {
        $notificationId = $this->saveNotification();
        $receive        = User::find($this->receiveId);
        if (empty($receive)) {
            return false;
        }

        $this->options['data']['notification_id'] = $notificationId;
        $tokens                                   = UserNotificationToken::where('user_id', $this->receiveId)->get('token')->pluck('token')->toArray();
        count($tokens) && $this->pushNotification($tokens);
        return true;
    }

    /**
     * @param array $tokens
     * @return void
     */
    private function pushNotification(array $tokens): void
    {
        $pushNotification = new PushNotification($tokens, $this->content, $this->title, $this->options);

        try {
            $pushNotification->handle();
        } catch (Throwable) {
        }
    }

    private function saveNotification(): bool|int
    {
        $notification = new StoreNotificationJob(
            $this->entityType,
            $this->entityId,
            $this->actorId,
            $this->receiveId,
            $this->actionType,
            $this->entityActionType,
            $this->entityActionId
        );

        try {
            return $notification->handle();
        } catch (Throwable) {
            return false;
        }
    }
}
