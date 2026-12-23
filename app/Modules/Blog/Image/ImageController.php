<?php

namespace App\Modules\Blog\Image;

use Core\Http\Controllers\Controller;
use Core\Models\BlogImage;
use Illuminate\Http\RedirectResponse;

class ImageController extends Controller
{
    public function __invoke($uuid): RedirectResponse
    {
        $image = BlogImage::where('uuid', $uuid)->firstOrFail();

        return redirect()->away($image->url);
    }
}
