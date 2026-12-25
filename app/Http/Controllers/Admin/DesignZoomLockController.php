<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Support\DesignZoomLock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class DesignZoomLockController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(),403);
        $data=$request->validate(['percent'=>'required|integer|min:50|max:125','locked'=>'required|boolean']);
        return response()->json(DesignZoomLock::saveForBuilder((int)$data['percent'],(bool)$data['locked']));
    }
}
