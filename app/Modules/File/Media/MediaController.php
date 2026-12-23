<?php

namespace App\Modules\File\Media;

use Core\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    protected MediaFeature $feature;

    public function __construct()
    {
        $this->feature = app(MediaFeature::class);
    }

    /** Cần cả Request để đọc header Range khi phát video. */
    public function __invoke(Request $request, string $path): Response
    {
        return $this->feature->handle($path, $request);
    }
}
