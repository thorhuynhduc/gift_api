<?php

namespace App\Services\Notification;

use Carbon\Carbon;
use Core\Models\Notification;
use Core\Models\NotificationChange;
use Core\Models\NotificationObject;
use Exception;
use Illuminate\Support\Facades\DB;
use Throwable;

class StoreNotificationJob
{
    protected int         $entityId;
    protected string      $entityType;
    protected int|null    $entityActionId;
    protected string|null $entityActionType;
    protected int         $actorId;
    protected int         $receiveId;
    protected mixed       $actionType;
    protected string|null $keyword;

    public function  __construct($entityType, $entityId, $actorId, $receiveId, $actionType , $entityActionType = null, $entityActionId = null, $keyword = null)
    {
        $this->entityId         = $entityId;
        $this->entityType       = $entityType;
        $this->entityActionId   = $entityActionId;
        $this->entityActionType = $entityActionType;
        $this->actorId          = $actorId;
        $this->receiveId        = $receiveId;
        $this->actionType       = $actionType;
        $this->keyword          = $keyword;
    }

    /**
     * @throws Throwable
     */
    public function handle(): bool|int
    {
        try {
            DB::beginTransaction();
            $idNotificationObject = NotificationObject::query()->insertGetId([
                'entity_type'        => $this->entityType,
                'entity_id'          => $this->entityId,
                'entity_action_type' => $this->entityActionType,
                'entity_action_id'   => $this->entityActionId,
                'action_type'        => $this->actionType,
                'status'             => true,
                'keyword'            => $this->keyword,
                'created_at'         => Carbon::now(),
                'updated_at'         => Carbon::now(),
            ]);

            $notificationId = Notification::query()->insertGetId([
                'notification_object_id' => $idNotificationObject,
                'receive_id'             => $this->receiveId,
                'created_at'             => Carbon::now(),
                'updated_at'             => Carbon::now(),
            ]);

            NotificationChange::insert([
                'notification_object_id' => $idNotificationObject,
                'actor_id'               => $this->actorId,
                'status'                 => true,
                'created_at'             => Carbon::now(),
                'updated_at'             => Carbon::now(),
            ]);

            DB::commit();

            return $notificationId;
        } catch (Exception ) {
            DB::rollBack();

            return false;
        }
    }
}
