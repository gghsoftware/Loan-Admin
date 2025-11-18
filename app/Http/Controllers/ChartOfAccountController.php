<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChartOfAccountController extends Controller
{
    /** List + filter */
    public function index(Request $request)
    {
        $filters = $request->all();

        $rows = ChartOfAccount::query()
            ->filter($filters)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        $meta = [
            'page'      => $rows->currentPage(),
            'last_page' => $rows->lastPage(),
            'per_page'  => $rows->perPage(),
            'total'     => $rows->total(),
        ];

        return view('chart-of-accounts.index', [
            'rows'       => $rows,
            'meta'       => $meta,
            'filters'    => $filters,
            'reports'    => ChartOfAccount::REPORTS,
            'groups'     => ChartOfAccount::GROUPS,
        ]);
    }

    /** Show create form */
    public function create()
    {
        return view('chart-of-accounts.create', [
            'account'      => new ChartOfAccount(),
            'reports'      => ChartOfAccount::REPORTS,
            'groups'       => ChartOfAccount::GROUPS,
            'normalBalances' => ChartOfAccount::NORMAL_BALANCES,
            'effects'      => ChartOfAccount::EFFECTS,
        ]);
    }

    /** Store new */
    public function store(Request $request)
    {
        $data = $this->validateData($request);

        ChartOfAccount::create($data);

        return redirect()
            ->route('chart-of-accounts.index')
            ->with('success', 'Account created successfully.');
    }

    /** Show edit form */
    public function edit(ChartOfAccount $chartOfAccount)
    {
        return view('chart-of-accounts.edit', [
            'account'        => $chartOfAccount,
            'reports'        => ChartOfAccount::REPORTS,
            'groups'         => ChartOfAccount::GROUPS,
            'normalBalances' => ChartOfAccount::NORMAL_BALANCES,
            'effects'        => ChartOfAccount::EFFECTS,
        ]);
    }

    /** Update */
    public function update(Request $request, ChartOfAccount $chartOfAccount)
    {
        $data = $this->validateData($request, $chartOfAccount->id);

        $chartOfAccount->update($data);

        return redirect()
            ->route('chart-of-accounts.index')
            ->with('success', 'Account updated successfully.');
    }

    /** Delete (hard delete) */
    public function destroy(ChartOfAccount $chartOfAccount)
    {
        $chartOfAccount->delete();

        return redirect()
            ->route('chart-of-accounts.index')
            ->with('success', 'Account deleted.');
    }

    /** Common validation rules */
    protected function validateData(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('chart_of_accounts', 'code')->ignore($id),
            ],
            'name' => [
                'required',
                'string',
                'max:128',
            ],
            'description'   => ['nullable', 'string', 'max:512'],
            'report'        => ['required', Rule::in(ChartOfAccount::REPORTS)],
            'group_account' => ['required', Rule::in(ChartOfAccount::GROUPS)],
            'normal_balance'=> ['nullable', Rule::in(ChartOfAccount::NORMAL_BALANCES)],
            'debit_effect'  => ['nullable', Rule::in(ChartOfAccount::EFFECTS)],
            'credit_effect' => ['nullable', Rule::in(ChartOfAccount::EFFECTS)],
            'is_active'     => ['nullable', 'boolean'],
            'sort_order'    => ['nullable', 'integer', 'min:0'],
        ], [
            'code.required'   => 'The account code is required.',
            'code.unique'     => 'This account code is already in use.',
            'name.required'   => 'The account name is required.',
        ]) + [
            // Default values
            'is_active'  => $request->boolean('is_active', true),
            'sort_order' => $request->integer('sort_order', 0),
        ];
    }
}