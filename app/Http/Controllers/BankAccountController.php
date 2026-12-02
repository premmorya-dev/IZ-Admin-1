<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class BankAccountController extends Controller
{
    private function uid(): int
    {
        return (int) auth()->user()->user_id;
    }

    /* ---------------- Listing ---------------- */
    public function list(Request $request)
    {
        $perPage  = 10;
        $sortable = ['account_holder_name', 'bank_name', 'ifsc_code', 'account_type', 'status'];
        $sort     = in_array($request->sort, $sortable) ? $request->sort : 'created_at';
        $dir      = $request->direction === 'asc' ? 'asc' : 'desc';

        $paginator = BankAccount::forUser($this->uid())
            ->orderByDesc('is_default')      // default account hamesha upar
            ->orderBy($sort, $dir)
            ->paginate($perPage)
            ->withQueryString();

        $data = [
            'bank_accounts'   => $paginator->items(),
            'totalRecords'    => $paginator->total(),
            'page'            => $paginator->currentPage(),
            'perPage'         => $perPage,
            'totalPages'      => $paginator->lastPage(),
            'show_pagination' => $paginator->lastPage() > 1,
            'pagination_url'  => $request->fullUrlWithQuery(['page' => '']),
        ];

        return view('pages.bank_account.list', compact('data'));
    }

    /* ---------------- Store ---------------- */
    public function store(Request $request)
    {
        $d = $request->validate($this->rules(true));

        $d['user_id']    = $this->uid();
        $d['status']     = $request->boolean('status');
        $d['is_default'] = 0;

        $account = BankAccount::create($d);

        if ($request->boolean('is_default') && $account->status) {
            $account->makeDefault();
        }

        return response()->json(['message' => 'Bank account added successfully.']);
    }

    /* ---------------- Update ---------------- */
    public function update(Request $request, $id)
    {
        $account = BankAccount::forUser($this->uid())->where('bank_account_id', $id)->firstOrFail();

        $d = $request->validate($this->rules(false));

        // Account number blank hai to purana hi rahega
        if (empty($d['account_number'])) {
            unset($d['account_number']);
        }

        $d['status'] = $request->boolean('status');
        unset($d['is_default']);

        if (! $d['status']) {
            $d['is_default'] = 0; // inactive account default nahi ho sakta
        }

        $account->update($d);

        if ($request->boolean('is_default') && $account->status) {
            $account->makeDefault();
        }

        $this->ensureDefault();

        return response()->json(['message' => 'Bank account updated successfully.']);
    }

    /* ---------------- Set Default ---------------- */
    public function setDefault($id)
    {
        $account = BankAccount::forUser($this->uid())->active()->where('bank_account_id', $id)->firstOrFail();
        $account->makeDefault();

        return response()->json(['message' => 'Default bank account updated.']);
    }

    /* ---------------- Delete (bulk + single) ---------------- */
    public function destroy(Request $request)
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);

        $accounts = BankAccount::forUser($this->uid())
            ->whereIn('bank_account_id', $request->ids)
            ->get();

        $hasInvoiceCol = Schema::hasColumn('invoicezy_invoices', 'bank_account_id');
        $deleted = 0;
        $deactivated = 0;

        foreach ($accounts as $account) {
            $inUse = $hasInvoiceCol && DB::table('invoicezy_invoices')
                ->where('bank_account_id', $account->bank_account_id)->exists();

            if ($inUse) {
                // Invoice me use hua hai to soft delete
                $account->update(['status' => 0, 'is_default' => 0]);
                $deactivated++;
            } else {
                $account->delete();
                $deleted++;
            }
        }

        $this->ensureDefault();

        $msg = "$deleted deleted";
        if ($deactivated) {
            $msg .= ", $deactivated invoices me use hone ki wajah se de-active kiye gaye";
        }

        return response()->json(['message' => $msg . '.']);
    }

    /* ---------------- Helpers ---------------- */
    private function rules(bool $creating): array
    {
        return [
            'account_holder_name' => 'required|string|max:150',
            'bank_name'           => 'required|string|max:150',
            'account_number'      => [$creating ? 'required' : 'nullable', 'digits_between:9,18'],
            'ifsc_code'           => ['required', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'branch_name'         => 'nullable|string|max:150',
            'account_type'        => ['required', Rule::in(['savings', 'current', 'cash_credit', 'overdraft', 'other'])],
            'status'              => 'nullable|boolean',
            'is_default'          => 'nullable|boolean',
        ];
    }

    // Agar koi active default nahi bacha, to pehla active account default bana do
    private function ensureDefault(): void
    {
        $uid = $this->uid();

        $has = BankAccount::forUser($uid)->active()->default()->exists();
        if (! $has) {
            BankAccount::forUser($uid)->active()->orderBy('bank_account_id')->first()?->makeDefault();
        }
    }
}