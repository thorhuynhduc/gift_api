<?php

namespace App\Modules\Product\GetTag;

use App\Modules\Product\Get\GetRequest;
use Core\Http\Controllers\Controller;
use Core\Models\Tag;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GetTagController extends Controller
{
    /**
     * @param  GetRequest  $request
     *
     * @throws Exception
     */
    public function __invoke(Request $request): JsonResponse
    {
        $result = Tag::whereNotNull('id')->orderBy('name')->get();

        return $this->success($result);
    }
}
