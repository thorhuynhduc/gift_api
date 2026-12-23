<?php

namespace App\Modules\User\SetPassword;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SetPasswordController extends Controller
{
    protected SetPasswordFeature $feature;

    public function __construct()
    {
        $this->feature = app(SetPasswordFeature::class);
    }

    public function __invoke(SetPasswordRequest $request, $id): JsonResponse
    {
        return $this->success($this->feature->handle($request, $id));
    }
}
