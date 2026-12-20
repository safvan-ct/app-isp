<?php
namespace App\Http\Controllers\Cms;

use App\Enums\ApiRefusalReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApiSecurity\StoreRequest;
use App\Models\ApiBlockedIp;
use App\Repository\ApiSecurity\ApiSecurityInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;

class ApiSecurityController extends Controller implements HasMiddleware
{
    public function __construct(protected ApiSecurityInterface $apiSecurityRepository) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view api-security'), only: ['index']),
            new Middleware(PermissionMiddleware::using('update api-security'), only: ['store', 'destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $filters = array_filter($request->only('period', 'reason', 'ip'), 'is_string');
        $this->apiSecurityRepository->prune();

        return view('cms.api-security', [
            'refusals' => $this->apiSecurityRepository->paginateForCms($filters),
            'stats'    => $this->apiSecurityRepository->getStats(),
            'blocked'  => $this->apiSecurityRepository->getBlocked(),
            'reasons'  => ApiRefusalReason::cases(),
            'filters'  => $filters,
            'ownIp'    => $request->ip(),
        ]);
    }

    public function store(StoreRequest $request): JsonResponse
    {
        try {
            $this->apiSecurityRepository->store([...$request->validated(), 'created_by' => $request->user()->id]);
            return response()->json(['message' => 'Address blocked successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function destroy(ApiBlockedIp $apiBlockedIp): JsonResponse
    {
        try {
            $this->apiSecurityRepository->destroy($apiBlockedIp);
            return response()->json(['message' => 'Address unblocked successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
