<?php

return [
    'bad_request' => 'Bad Request',
    'auth'        => [
        'login_fail'                            => 'These credentials do not match our records.',
        'send_link_reset_fail'                  => 'Failed to send password reset link.',
        'reset_password_fail'                   => 'Password reset failed!',
        'wrong_password'                        => 'Password wrong',
        'email_has_been_verified'               => 'Email has been verified!',
        'unauthenticated'                       => 'Unauthenticated.',
        'email_exits'                           => 'This email is already associated with an account.',
        'email_or_otp_not_exits'                => "The email or OTP you entered doesn't exist. Please try again later.",
        'current_password_wrong'                => 'Your current password is incorrect.',
        'wrong_otp'                             => 'Incorrect OTP, please try again!',
        'otp_expired'                           => 'The OTP entered has expired',
        'email_or_token_reset_password_invalid' => 'Email or otp reset password invalid',
        'not_enough_super_like'                 => 'Not enough super likes',
    ],
    'limit'       => [
        'files_per_note'  => 'Cannot add more than 5 files per note. If you want to add more files, please suggest a file/drive link.',
        'total_file_note' => 'Your account has exceeded the limit of 1000 files.',
    ],
    'group'       => [
        'name_already' => 'Group name already in use.',
        'not_existed'  => 'Group not existed.',
    ],

    'contact' => [
        'name_already'        => 'Contact name already in use.',
        'email_phone_already' => 'Email or Phone already in use.',
        'not_existed'         => 'Contact not existed.',
    ],

    'note' => [
        'already'     => 'Note already in use.',
        'not_existed' => 'Note not existed.',
    ],

    'event'    => [
        'already'     => 'Event has been noted.',
        'not_existed' => 'Event not existed.',
    ],
    'reminder' => [
        'already'     => 'Reminder has been noted.',
        'not_existed' => 'Reminder not existed.',
    ],

    'summary_event' => 'You’ve had :number meetings, most recently :day days ago.',

    'email_duplicate' => 'This email is already registered as a Ketchup account.',
    'free'            => [
        'limit_contact'  => 'Your free package allows up to 1000 contacts for import. Upgrade for more. Thank you!',
        'limit_function' => 'This feature is not applicable to the free package. Upgrade for more. Thank you!',
    ]
];
