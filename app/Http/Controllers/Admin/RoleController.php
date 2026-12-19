<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\StoreRequest;
use App\Repository\Permission\PermissionInterface;
use App\Repository\Role\RoleInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class RoleController extends Controller implements HasMiddleware
{
    public function __construct(
        protected RoleInterface $roleRepository,
        protected PermissionInterface $permissionRepository
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view roles'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('store role'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update role'), only: ['update']),
            new Middleware(PermissionMiddleware::using('delete role'), only: ['destroy']),
        ];
    }

    public function index(): View
    {
        $permissions = $this->permissionRepository->getGrouped();

        return view('admin.role.index', compact('permissions'));
    }

    public function store(StoreRequest $request): JsonResponse
    {
        try {
            $this->roleRepository->store($request->validated());
            return response()->json(['message' => 'Role created successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(StoreRequest $request, Role $role): JsonResponse
    {
        try {
            $this->roleRepository->update($request->validated(), $role);
            return response()->json(['message' => 'Role updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->roleRepository->destroy($role);
        return response()->json(['message' => 'Role deleted successfully']);
    }

    public function dataTable(): JsonResponse
    {
        return DataTables::of($this->roleRepository->dataTable())->make(true);
    }
}
