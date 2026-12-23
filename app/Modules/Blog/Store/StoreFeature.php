<?php

namespace App\Modules\Blog\Store;

use App\Services\BlogLocalizer;
use App\Services\BlogTranslationWriter;
use Core\Models\Blog;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class StoreFeature extends BaseFeatures
{
    /** Trả bản tiếng Việt + `translations` (chỉ admin gọi được route này). */
    public function handle(StoreRequest $request): array
    {
        $writer = app(BlogTranslationWriter::class);
        $status = $request->input('status', 'published');

        $entity = DB::transaction(function () use ($request, $writer, $status) {
            $entity = Blog::create([
                'uuid' => (string) Uuid::uuid4(),
                'title' => $request->input('title'),
                'slug' => $writer->uniqueSlug($request->input('slug') ?: $request->input('title')),
                'excerpt' => $request->input('excerpt'),
                'content' => $request->input('content'),
                'category' => $request->input('category'),
                'status' => $status,
                'published_at' => $status === 'published' ? now() : null,
            ] + $request->only(BlogTranslationWriter::SEO_FIELDS));

            $writer->syncImages($entity, $request->input('images', []));
            $writer->sync($entity, $request->input('translations') ?? []);

            return $entity;
        });

        return app(BlogLocalizer::class)->forAdmin($entity);
    }
}
