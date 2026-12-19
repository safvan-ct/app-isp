<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Permission\StoreRequest;
use App\Repository\Permission\PermissionInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Models\Permission;
use Yajra\DataTables\Facades\DataTables;

class PermissionController extends Controller implements HasMiddleware
{
    public function __construct(
        protected PermissionInterface $permissionRepository
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view permissions'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('store permission'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update permission'), only: ['update']),
            new Middleware(PermissionMiddleware::using('delete permission'), only: ['destroy']),
        ];
    }

    public function index(): View
    {
        return view('admin.permission.index');
    }

    public function dataTable(): JsonResponse
    {
        return DataTables::of($this->permissionRepository->dataTable())->make(true);
    }

    public function store(StoreRequest $request): JsonResponse
    {
        try {
            $this->permissionRepository->store($request->validated());
            return response()->json(['message' => 'Permission created successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(StoreRequest $request, Permission $permission): JsonResponse
    {
        try {
            $this->permissionRepository->update($request->validated(), $permission);
            return response()->json(['message' => 'Permission updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function destroy(Permission $permission): JsonResponse
    {
        $this->permissionRepository->destroy($permission);
        return response()->json(['message' => 'Permission deleted successfully']);
    }
}
