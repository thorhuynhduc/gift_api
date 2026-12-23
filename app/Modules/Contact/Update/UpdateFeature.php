<?php

namespace App\Modules\Contact\Update;

use Core\Models\PatrolReport;
use Core\Models\PatrolReportImage;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id)
    {
        $entity = PatrolReport::findOrFail($id);

        $entity->task_id = !empty(request('task_id')) ? request('task_id') : $entity->task_id;
        $entity->note    = !empty(request('note')) ? request('note') : $entity->note;
        $entity->image   = !empty(request('image')) ? request('image') : $entity->image;
        $entity->save();

        if ($request->get('images')) {
            PatrolReportImage::where('patrol_report_id', $entity->id)->whereNotIn('uuid', $request->get('images'))->delete();

            foreach ($request->get('images') as $image) {
                if (!PatrolReportImage::where('uuid', $image)->where('patrol_report_id', $entity->id)->exists()) {
                    PatrolReportImage::where('uuid', $image)->update(['patrol_report_id' => $entity->id]);
                }
            }
        }

        return $entity;
    }
}
