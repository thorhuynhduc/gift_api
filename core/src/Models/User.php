<?php

namespace Core\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

/**
 * @method static create(array $array)
 * @method static where(string $string, $email)
 * @method static findOrFail($id)
 *
 * @property mixed $password
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, Notifiable;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable
        = [
            'name',
            'email',
            'password',
            'full_name',
            'address',
            'is_allow_notification',
            'age',
            'phone',
            'init_password',
            'role',
            'status',
            'email_verified_at',
            'shift_role',
            'personality_type',
            'sensitivity_level',
            'attendance_score',
            'available_days',
        ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden
        = [
            'password',
            'remember_token',
            // Mật khẩu khởi tạo lưu dạng CHỮ THƯỜNG khi tạo user (xem
            // User/Store/StoreFeature). Không ẩn thì GET /users trả mật khẩu của
            // mọi nhân viên cho bất kỳ tài khoản nào đăng nhập — mà hệ thống chưa
            // có phân quyền nên "bất kỳ" là đúng nghĩa.
            'init_password',
        ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'available_days' => 'array',
            'sensitivity_level' => 'integer',
            'attendance_score' => 'float',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(UserImage::class);
    }
}
