<?php

namespace Core\Models;

use Core\Models\Concerns\HasImageUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 * @method static where(string $string, mixed $value)
 */
class Feedback extends Model
{
    use HasImageUrls;

    protected $table = 'feedbacks';

    protected $fillable
        = [
            'placement', 'name', 'uuid', 'extension', 'path', 'key',
            'path_medium', 'path_thumbnail', 'sort_order', 'status',
        ];

    protected $appends
        = [
            'url',
            'url_thumbnail',
            'url_medium',
            'medium_width',
            'medium_height',
        ];

    /** Kích thước bản medium, đọc một lần cho mỗi bản ghi. */
    private ?array $kichThuocMedium = null;

    /**
     * Website cần width/height thật để đặt lên thẻ <img> — thiếu thì PageSpeed
     * báo "ảnh không có width/height" và lưới feedback nhảy layout khi ảnh về.
     * Ảnh feedback là ảnh chụp màn hình tin nhắn, tỉ lệ mỗi ảnh một khác nên
     * không đoán được ở phía web. `getimagesize` chỉ đọc phần header file,
     * trang chủ có ~12 ảnh nên không đáng kể. Không đọc được → null.
     */
    private function kichThuocMedium(): array
    {
        if ($this->kichThuocMedium !== null) {
            return $this->kichThuocMedium;
        }

        $duongDan = $this->path_medium ? Storage::path($this->path_medium) : null;
        $info = $duongDan && is_file($duongDan) ? @getimagesize($duongDan) : false;

        return $this->kichThuocMedium = $info ? [$info[0], $info[1]] : [null, null];
    }

    public function getMediumWidthAttribute(): ?int
    {
        return $this->kichThuocMedium()[0];
    }

    public function getMediumHeightAttribute(): ?int
    {
        return $this->kichThuocMedium()[1];
    }
}
