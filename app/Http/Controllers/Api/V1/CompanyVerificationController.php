<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompanyVerificationController extends ApiController
{
    public function update(Request $request, Company $company)
    {
        $this->authorize('verify', $company);

        $validated = $request->validate([
            'is_verified' => ['required', 'boolean'],
        ]);

        $updatedCompany = DB::transaction(function () use (
            $request,
            $company,
            $validated
        ) {
            $company = Company::query()
                ->lockForUpdate()
                ->findOrFail($company->id);

            $oldValue = $company->is_verified;
            $newValue = (bool) $validated['is_verified'];

            if ($oldValue !== $newValue) {
                $company->is_verified = $newValue;
                $company->save();

                $company->auditLogs()->create([
                    'user_id' => $request->user()->id,
                    'action' => 'company_verification_updated',
                    'old_values' => [
                        'is_verified' => $oldValue,
                    ],
                    'new_values' => [
                        'is_verified' => $newValue,
                    ],
                    'ip_address' => $request->ip(),
                ]);
            }

            return $company->fresh();
        });

        return $this->success([
            'id' => $updatedCompany->id,
            'name' => $updatedCompany->name,
            'is_verified' => $updatedCompany->is_verified,
        ], 'Company verification updated successfully.');
    }
}
