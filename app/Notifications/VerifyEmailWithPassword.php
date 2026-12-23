<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

class VerifyEmailWithPassword extends VerifyEmail
{
    protected string $initPassword;

    public function __construct($initPassword)
    {
        $this->initPassword = $initPassword;
    }

    public function toMail($notifiable)
    {
        $verifyUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Xác minh email và mật khẩu đăng nhập')
            ->greeting('Xin chào ' . $notifiable->name)
            ->line('Tài khoản của bạn đã được tạo.')
            ->line('Đây là mật khẩu đăng nhập ban đầu của bạn:')
            ->line('**' . $this->initPassword . '**')
            ->line('Vui lòng xác minh địa chỉ email của bạn bằng cách nhấn vào nút bên dưới.')
            ->action('Xác minh Email', $verifyUrl)
            ->line('Sau khi đăng nhập, hãy đổi mật khẩu vì lý do bảo mật.')
            ->line('Cảm ơn bạn đã sử dụng dịch vụ của chúng tôi!');
    }

    protected function verificationUrl($notifiable)
    {
        $id = $notifiable->getKey();
        $hash = sha1($notifiable->getEmailForVerification());

        $temporarySignedUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $id,
                'hash' => $hash,
            ]
        );

        // Lấy query string từ URL Laravel
        $query = parse_url($temporarySignedUrl, PHP_URL_QUERY);

        // Gắn vào FE domain
        return config('app.url_fe')."/verify-email.html?id=$id&hash=$hash&".$query;
    }
}

