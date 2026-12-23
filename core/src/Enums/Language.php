<?php

namespace Core\Enums;

/**
 * Ngôn ngữ website ngoài tiếng Việt (ngôn ngữ gốc, không có hậu tố).
 *
 * Nội dung dịch nằm ở cột `<field>_<mã>` (name_en, name_ko, description_ja…).
 * Thêm ngôn ngữ mới: thêm case ở đây + migration thêm cột + `lang/<mã>.json`
 * + `fe/config/locales.js` (xem CLAUDE.md gotcha 30).
 */
enum Language: string
{
    case ENGLISH = 'en';
    case KOREAN = 'ko';
    case CHINESE = 'zh';
    case RUSSIAN = 'ru';
    case JAPANESE = 'ja';
    case SPANISH = 'es';

    /** @return list<string> ['en','ko','zh','ru','ja','es'] */
    public static function codes(): array
    {
        return array_map(fn (self $l) => $l->value, self::cases());
    }

    /**
     * Danh sách cột dịch của các trường: columns(['name']) → ['name_en','name_ko',…].
     *
     * @param  list<string>  $fields
     * @return list<string>
     */
    public static function columns(array $fields): array
    {
        $out = [];
        foreach ($fields as $f) {
            foreach (self::codes() as $code) {
                $out[] = $f.'_'.$code;
            }
        }

        return $out;
    }

    /** Mã locale hợp lệ ('en'…) hoặc null (tiếng Việt / không nhận ra). */
    public static function fromLocale(?string $locale): ?self
    {
        return $locale ? self::tryFrom(strtolower($locale)) : null;
    }
}
