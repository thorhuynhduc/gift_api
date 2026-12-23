<?php

namespace Core\Models\Concerns;

use Core\Enums\Language;

/**
 * Model có cột dịch `<field>_<mã>`. Khai báo `public const TRANSLATABLE = ['name', …]`
 * trong model — trait tự thêm mọi cột dịch vào $fillable.
 *
 *   $product->tr('name')        // theo locale của request, thiếu bản dịch → tiếng Việt
 *   $product->tr('name', 'ko')
 */
trait Translatable
{
    public function initializeTranslatable(): void
    {
        $this->mergeFillable(Language::columns(static::TRANSLATABLE));
    }

    public function tr(string $field, ?string $locale = null): ?string
    {
        $lang = Language::fromLocale($locale ?? app()->getLocale());
        if ($lang && ($v = $this->getAttribute($field.'_'.$lang->value))) {
            return $v;
        }

        return $this->getAttribute($field);
    }
}
