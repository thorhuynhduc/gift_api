<?php

namespace App\Modules\Blog\Update;

use App\Services\BlogLocalizer;
use App\Services\BlogTranslationWriter;
use Core\Models\Blog;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;

class UpdateFeature extends BaseFeatures
{
    /**
     * Chỉ sửa trường có gửi. Không gửi `translations` → bản dịch giữ nguyên;
     * gửi `translations.<mã>: null` → xoá bản đó.
     */
    public function handle(UpdateRequest $request, $id): array
    {
        $writer = app(BlogTranslationWriter::class);
        $entity = Blog::findOrFail($id);

        DB::transaction(function () use ($request, $writer, $entity) {
            if ($request->filled('title')) {
                $entity->title = $request->input('title');
            }
            if ($request->filled('slug') && $request->input('slug') !== $entity->slug) {
                $entity->slug = $writer->uniqueSlug($request->input('slug'), $entity->id);
            }
            foreach (['excerpt', 'content', 'category', ...BlogTranslationWriter::SEO_FIELDS] as $f) {
                if ($request->has($f)) {
                    $entity->{$f} = $request->input($f);
                }
            }

            if ($request->filled('status')) {
                $entity->status = $request->input('status');
                if ($entity->status === 'published' && empty($entity->published_at)) {
                    $entity->published_at = now();
                }
            }

            $entity->save();

            if ($request->has('images')) {
                $writer->syncImages($entity, $request->input('images', []));
            }
            if ($request->has('translations')) {
                $writer->sync($entity, $request->input('translations') ?? []);
            }
        });

        return app(BlogLocalizer::class)->forAdmin($entity);
    }
}
