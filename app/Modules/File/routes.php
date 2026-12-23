<?php

// Định nghĩa routes cho module File
use App\Modules\File\GeneratePresignedUrl\GeneratePresignedUrlController;
use App\Modules\File\Media\MediaController;
use App\Modules\File\Upload\UploadController;
use Illuminate\Support\Facades\Route;

Route::get('media/{path}', MediaController::class)->where('path', '.*');
Route::post('file/generate-presigned-url', GeneratePresignedUrlController::class);
Route::post('file/upload', UploadController::class);
