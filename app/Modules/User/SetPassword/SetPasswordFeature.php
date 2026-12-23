<?php

namespace App\Modules\User\SetPassword;

use Core\Models\User;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Admin đặt mật khẩu mới cho một user, KHÔNG cần mật khẩu cũ.
 *
 * Khác `ChangePassword` ở chỗ đó: `ChangePassword` là user tự đổi mật khẩu của
 * mình và phải nhập đúng mật khẩu hiện tại. Cái này dành cho trường hợp nhân
 * viên quên mật khẩu và không nhận được mail đặt lại.
 *
 * ⚠️ Hệ thống CHƯA có phân quyền theo role (xem docs/SECURITY.md): mọi tài khoản
 * đăng nhập đều gọi được endpoint này, nghĩa là ai cũng đặt lại được mật khẩu của
 * người khác — kể cả của admin chính. Đây không phải lỗ hổng mới (sẵn có: ai cũng
 * xoá được user và sửa được cấu hình thanh toán), nhưng là lý do nữa để làm RBAC.
 */
class SetPasswordFeature extends BaseFeatures
{
    public function handle(SetPasswordRequest $request, $id): array
    {
        $user = User::findOrFail($id);

        // Gán chuỗi thô: cột `password` có cast `hashed` nên Eloquent tự băm.
        // Hash::make() ở đây cũng không sai (cast kiểm Hash::isHashed trước khi
        // băm nên không băm hai lần), nhưng để một chỗ băm cho khỏi rối.
        $user->password = $request->input('password');

        // Xoá mật khẩu khởi tạo: nó là mật khẩu CHỮ THƯỜNG lưu lúc tạo user, giờ
        // không còn đúng nữa và không có lý do gì giữ lại trong DB.
        $user->init_password = null;

        $user->save();

        // Đổi mật khẩu mà token cũ vẫn dùng được thì việc đổi gần như vô nghĩa —
        // ai đang đăng nhập bằng máy khác vẫn vào được. Thu hồi hết token của
        // người đó, TRỪ token đang gọi request này (để admin tự đặt lại mật khẩu
        // của chính mình không bị đăng xuất giữa lúc đang làm việc).
        $tokenHienTai = Auth::user()?->token()?->id;

        $daThuHoi = DB::table('oauth_access_tokens')
            ->where('user_id', $user->id)
            ->where('revoked', false)
            ->when($tokenHienTai, fn ($q) => $q->where('id', '!=', $tokenHienTai))
            ->update(['revoked' => true]);

        Log::info('Admin dat lai mat khau cho user', [
            'target_user_id' => $user->id,
            'by_user_id' => Auth::id(),
            'tokens_revoked' => $daThuHoi,
        ]);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            // Để admin biết người kia bị đăng xuất ở bao nhiêu thiết bị.
            'revoked_tokens' => $daThuHoi,
        ];
    }
}
