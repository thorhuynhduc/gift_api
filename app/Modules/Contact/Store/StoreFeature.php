<?php

namespace App\Modules\Contact\Store;

use App\Jobs\SendContactMailJob;
use App\Jobs\SendContactTelegramJob;
use Core\Models\Contact;
use Core\Models\ContactImage;
use Core\Services\BaseFeatures;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request)
    {
        $entity = Contact::create([
            'name'  => request('name'),
            'email' => request('email'),
            'phone' => request('phone'),
            'input' => request('input') ?? request('message'),
        ]);

        if ($request->get('images')) {
            foreach ($request->get('images') as $image) {
                if (!ContactImage::where('uuid', $image)->where('contact_id', $entity->id)->exists()) {
                    ContactImage::where('uuid', $image)->update(['contact_id' => $entity->id]);
                }
            }
        }

        SendContactMailJob::dispatch($entity);
        // `topic` không lưu DB, chỉ đưa vào tin báo.
        SendContactTelegramJob::dispatch($entity, is_string(request('topic')) ? request('topic') : null);

        return $entity;
    }
}
