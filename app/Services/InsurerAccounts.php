<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Fleet\Vehicle;
use App\Models\InsurerAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InsurerAccounts
{
    public function companyId(Request $request): int
    {
        abort_unless($request->user()?->isCompanyAdmin() && $request->user()->company_id, 403);
        return $request->user()->company_id;
    }

    public function options(Request $request)
    {
        return Vehicle::where('company_id', $this->companyId($request))->orderBy('plate')->get(['id', 'plate', 'is_active']);
    }

    public function accounts(Request $request)
    {
        return InsurerAccount::where('company_id', $this->companyId($request))->orderBy('name');
    }

    public function save(Request $request, ?int $id = null): InsurerAccount
    {
        $companyId = $this->companyId($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'regex:/^[A-Za-z0-9@._-]+$/', 'max:100', Rule::unique('insurer_accounts', 'username')->ignore($id)],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
            'is_active' => ['required', 'boolean'],
            'vehicle_scope' => ['required', Rule::in(['all', 'selected'])],
            'vehicle_ids' => ['exclude_unless:vehicle_scope,selected', 'required', 'array', 'min:1'],
            'vehicle_ids.*' => ['exclude_unless:vehicle_scope,selected', 'integer', 'distinct',
                Rule::exists('vehicles', 'id')->where('company_id', $companyId)->whereNull('deleted_at')],
        ], [
            'username.regex' => 'Kullanıcı adı sadece harf, rakam ve @ . _ - karakterlerini içerebilir (boşluk içeremez).',
            'password.min' => 'Şifre en az 8 karakter olmalıdır.',
        ]);

        return DB::transaction(function () use ($request, $data, $id, $companyId) {
            $company = Company::lockForUpdate()->findOrFail($companyId);
            $accounts = $this->accounts($request);
            $account = $id ? $accounts->findOrFail($id) : new InsurerAccount(['company_id' => $companyId]);
            if (!$id && $company->hasPackageQuota() && $company->max_users !== null && $company->users()->count() + $accounts->count() >= $company->max_users) {
                throw ValidationException::withMessages(['name' => 'Firma kullanıcı kotası dolu.']);
            }
            $account->name = $data['name'];
            $account->username = $data['username'];
            $account->is_active = $data['is_active'];
            $account->all_vehicles = $data['vehicle_scope'] === 'all';
            $account->vehicle_ids = $account->all_vehicles ? null : array_values(array_map('intval', $data['vehicle_ids']));
            if (!empty($data['password'])) {
                $account->password = $data['password'];
            }
            if (!$id || $account->isDirty(['password', 'username', 'is_active'])) {
                $account->session_version = Str::random(48);
            }
            $account->save();
            return $account;
        });
    }
}
