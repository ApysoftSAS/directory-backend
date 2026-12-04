<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BranchValidator;
use App\Models\Business;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * El propietario del negocio crea, edita y revoca validadores.
 */
class ValidatorController extends Controller
{
    public function __construct(
        private readonly PlanLimitService $planLimits
    ) {}

    public function index(string $businessId): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        $validators = BranchValidator::where('business_id', $business->business_id)
            ->with('branch:business_branches_id,name')
            ->orderBy('name')
            ->get()
            ->map(fn ($v) => [
                'branch_validator_id'  => $v->branch_validator_id,
                'name'                 => $v->name,
                'email'                => $v->email,
                'branch'               => $v->branch?->name,
                'business_branches_id' => $v->business_branches_id,
                'active'               => $v->active,
                'created_at'           => $v->created_at,
            ]);

        return response()->json([
            'validators' => $validators,
            'max_per_branch' => $this->planLimits->maxValidatorsPerBranch($business),
        ]);
    }

    public function store(Request $request, string $businessId): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        $data = $request->validate([
            'name'                  => ['required', 'string', 'max:120'],
            'email'                 => ['required', 'email', Rule::unique('branch_validators', 'email')],
            'password'              => ['required', 'string', 'min:6', 'max:60'],
            'pin'                   => ['nullable', 'string', 'size:6'],
            'business_branches_id'  => ['required', 'uuid'],
        ]);

        // La sucursal debe ser del propio negocio
        $branch = $business->branches()->where('business_branches_id', $data['business_branches_id'])->first();

        if (! $branch) {
            return response()->json(['error' => 'La sucursal no pertenece a este negocio.'], 422);
        }

        // Verificar límite del plan
        $current = BranchValidator::where('business_branches_id', $branch->business_branches_id)
            ->where('active', true)->count();
        $max = $this->planLimits->maxValidatorsPerBranch($business);

        if ($current >= $max) {
            return response()->json([
                'error' => "Esta sucursal ya tiene {$current} validador(es). Su plan permite {$max} por sucursal.",
            ], 402);
        }

        $validator = BranchValidator::create([
            'branch_validator_id'  => (string) Str::uuid(),
            'business_id'          => $business->business_id,
            'business_branches_id' => $branch->business_branches_id,
            'name'                 => $data['name'],
            'email'                => mb_strtolower($data['email']),
            'password'             => $data['password'],
            'pin'                  => $data['pin'] ?? null,
            'active'               => true,
            'created_by'           => Auth::guard('api')->id(),
        ]);

        return response()->json([
            'message'   => 'Validador creado.',
            'validator' => $validator->only(['branch_validator_id', 'name', 'email', 'active']),
        ], 201);
    }

    public function update(Request $request, string $validatorId): JsonResponse
    {
        $validator = BranchValidator::findOrFail($validatorId);
        $business  = Business::findOrFail($validator->business_id);
        $this->authorize('manageContent', $business);

        $data = $request->validate([
            'name'                  => ['sometimes', 'string', 'max:120'],
            'password'              => ['sometimes', 'string', 'min:6', 'max:60'],
            'pin'                   => ['sometimes', 'nullable', 'string', 'size:6'],
            'business_branches_id'  => ['sometimes', 'uuid'],
            'active'                => ['sometimes', 'boolean'],
        ]);

        if (isset($data['business_branches_id'])) {
            $branch = $business->branches()->where('business_branches_id', $data['business_branches_id'])->first();
            if (! $branch) {
                return response()->json(['error' => 'La sucursal no pertenece a este negocio.'], 422);
            }
        }

        $validator->fill($data)->save();

        return response()->json(['message' => 'Validador actualizado.', 'validator' => $validator->fresh()]);
    }

    public function destroy(string $validatorId): JsonResponse
    {
        $validator = BranchValidator::findOrFail($validatorId);
        $business  = Business::findOrFail($validator->business_id);
        $this->authorize('manageContent', $business);

        $validator->delete();

        return response()->json(['message' => 'Validador eliminado.']);
    }
}
