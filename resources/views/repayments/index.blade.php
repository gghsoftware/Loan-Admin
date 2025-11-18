@extends('layouts.app')

@php
  $pageTitle = 'Repayments for ' . ($loan->reference ?? 'Loan');

  $totals = [
    'due'         => $repayments->sum('amount_due'),
    'paid'        => $repayments->sum('amount_paid'),
    'outstanding' => $repayments->sum(fn($r) => (float)$r->outstanding),
  ];
@endphp

@section('content')

  {{-- HEADER --}}
  <div class="mb-6 rounded-2xl bg-gradient-to-r from-emerald-600 via-emerald-500 to-indigo-500 text-white shadow-lg">
    <div class="px-6 py-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
      <div>
        <h1 class="text-xl font-semibold">
          Repayment Schedule — {{ $loan->reference }}
        </h1>
        <p class="text-sm text-emerald-100">
          Borrower: {{ $loan->borrower_name ?? 'N/A' }} &middot;
          Principal: ₱{{ number_format($loan->principal_amount, 2) }} &middot;
          Status: <span class="font-semibold">{{ ucfirst(str_replace('_',' ', $loan->status)) }}</span>
        </p>
      </div>

      <div class="flex flex-wrap gap-2">
        <a href="{{ route('loans.index') }}"
           class="inline-flex items-center px-3 py-2 rounded-lg bg-emerald-800/70 hover:bg-emerald-900 text-xs font-semibold">
          Back to Loans
        </a>

        @if (Route::has('repayments.create'))
          <a href="{{ route('repayments.create', $loan) }}"
             class="inline-flex items-center px-3 py-2 rounded-lg bg-white text-emerald-700 text-xs font-semibold hover:bg-emerald-50">
            + Add Repayment Row
          </a>
        @endif
      </div>
    </div>
  </div>

  {{-- SUMMARY --}}
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
      <div class="text-[11px] font-semibold text-slate-500 uppercase mb-1">Total Due</div>
      <div class="text-xl font-bold text-slate-800">₱{{ number_format($totals['due'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
      <div class="text-[11px] font-semibold text-slate-500 uppercase mb-1">Total Paid</div>
      <div class="text-xl font-bold text-emerald-600">₱{{ number_format($totals['paid'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
      <div class="text-[11px] font-semibold text-slate-500 uppercase mb-1">Outstanding</div>
      <div class="text-xl font-bold {{ $totals['outstanding'] > 0 ? 'text-rose-600':'text-slate-800' }}">
        ₱{{ number_format($totals['outstanding'], 2) }}
      </div>
    </div>
  </div>

  {{-- TABLE --}}
  <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="min-w-full text-xs">
        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wide border-b border-slate-100">
          <tr>
            <th class="px-3 py-2 text-left">#</th>
            <th class="px-3 py-2 text-left">Due Date</th>
            <th class="px-3 py-2 text-right">Amount Due</th>
            <th class="px-3 py-2 text-right">Amount Paid</th>
            <th class="px-3 py-2 text-right">Outstanding</th>
            <th class="px-3 py-2 text-left">Paid At</th>
            <th class="px-3 py-2 text-left">Note</th>
            <th class="px-3 py-2 text-left">Overdue</th>
            <th class="px-3 py-2 text-right">Penalty</th>
            <th class="px-3 py-2 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($repayments as $i => $repayment)
            @php
              $outstanding = (float)$repayment->outstanding;
              $days = $repayment->days_overdue;
              $penalty = (float)$repayment->computePenalty();
            @endphp
            <tr class="border-b border-slate-100 hover:bg-slate-50/60">
              <td class="px-3 py-2 text-slate-700">
                {{ $i + 1 }}
              </td>
              <td class="px-3 py-2 text-slate-800">
                {{ optional($repayment->due_date)->toDateString() ?? '—' }}
              </td>
              <td class="px-3 py-2 text-right text-slate-800">
                ₱{{ number_format($repayment->amount_due, 2) }}
              </td>
              <td class="px-3 py-2 text-right {{ $repayment->amount_paid > 0 ? 'text-emerald-600':'text-slate-800' }}">
                ₱{{ number_format($repayment->amount_paid, 2) }}
              </td>
              <td class="px-3 py-2 text-right {{ $outstanding > 0 ? 'text-rose-600':'text-slate-800' }}">
                ₱{{ number_format($outstanding, 2) }}
              </td>
              <td class="px-3 py-2 text-slate-700">
                {{ optional($repayment->paid_at)->format('Y-m-d H:i') ?? '—' }}
              </td>
              <td class="px-3 py-2 text-slate-700">
                {{ $repayment->note ?? '—' }}
              </td>
              <td class="px-3 py-2">
                @if ($days > 0 && $outstanding > 0)
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[11px] font-semibold">
                    {{ $days }} days
                  </span>
                @else
                  <span class="text-[11px] text-slate-400">On time</span>
                @endif
              </td>
              <td class="px-3 py-2 text-right {{ $penalty > 0 ? 'text-rose-600':'text-slate-800' }}">
                ₱{{ number_format($penalty, 2) }}
              </td>
              <td class="px-3 py-2 text-right space-x-1">
                @if (Route::has('repayments.edit'))
                  <a href="{{ route('repayments.edit', [$loan, $repayment]) }}"
                     class="inline-flex items-center px-2 py-1 rounded-lg border border-slate-200 text-[11px] text-slate-700 hover:bg-slate-100">
                    Edit
                  </a>
                @endif

                @if (Route::has('repayments.destroy'))
                  <form action="{{ route('repayments.destroy', [$loan, $repayment]) }}"
                        method="POST"
                        class="inline-block"
                        onsubmit="return confirm('Delete this repayment row?');">
                    @csrf
                    @method('DELETE')
                    <button class="inline-flex items-center px-2 py-1 rounded-lg border border-rose-200 text-[11px] text-rose-700 hover:bg-rose-50">
                      Delete
                    </button>
                  </form>
                @endif

                @if (Route::has('repayments.applyPenalty') && $penalty > 0)
                  <form action="{{ route('repayments.applyPenalty', $repayment) }}"
                        method="POST"
                        class="inline-block"
                        onsubmit="return confirm('Apply suggested penalty to this repayment?');">
                    @csrf
                    <button class="inline-flex items-center px-2 py-1 rounded-lg bg-rose-600 text-white text-[11px] hover:bg-rose-700">
                      Apply Penalty
                    </button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="10" class="px-3 py-6 text-center text-slate-400 text-[11px] italic">
                No repayment rows have been scheduled for this loan yet.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection