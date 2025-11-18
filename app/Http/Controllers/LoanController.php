<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Repayment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LoanController extends Controller
{
    public function index(Request $request)
    {
        $status  = $request->query('status');
        $q       = $request->query('q');
        $months  = max(1, min((int) $request->query('months', 6), 24));
        $perPage = max(5, min((int) $request->query('per_page', 10), 100));

        $loans = Loan::query()
            ->status($status)
            ->search($q)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $tileRows = Loan::select('status', DB::raw('COUNT(*) as cnt'))
            ->whereIn('status', [
                Loan::ST_NEW, Loan::ST_REVIEW, Loan::ST_APPROVED,
                Loan::ST_FOR_RELEASE, Loan::ST_DISBURSED,
            ])
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $summary = [
            'new_application' => (int) ($tileRows[Loan::ST_NEW] ?? 0),
            'under_review'    => (int) ($tileRows[Loan::ST_REVIEW] ?? 0),
            'approved'        => (int) ($tileRows[Loan::ST_APPROVED] ?? 0),
            'for_release'     => (int) ($tileRows[Loan::ST_FOR_RELEASE] ?? 0),
            'disbursed'       => (int) ($tileRows[Loan::ST_DISBURSED] ?? 0),
            'missed'          => Repayment::whereColumn('amount_paid','<','amount_due')
                                   ->whereDate('due_date','<', now('Asia/Manila')->toDateString())
                                   ->count(),
        ];

        $missedQuery = Repayment::with('loan:id,reference,borrower_name,penalty_grace_days,penalty_daily_rate')
            ->whereColumn('amount_paid', '<', 'amount_due')
            ->whereDate('due_date', '<', now('Asia/Manila')->toDateString())
            ->orderBy('due_date')
            ->take(5)
            ->get();

        $missed = [];
        foreach ($missedQuery as $r) {
            $missed[] = [
                'repayment_id'      => $r->id,
                'reference'         => optional($r->loan)->reference,
                'borrower_name'     => optional($r->loan)->borrower_name,
                'overdue_amount'    => (string) $r->outstanding,
                'due_date'          => optional($r->due_date)->toDateString(),
                'days_overdue'      => $r->days_overdue,
                'suggested_penalty' => $r->computePenalty(),
            ];
        }

        $end = CarbonImmutable::now('Asia/Manila')->startOfMonth();
        $chartLabels = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $chartLabels[] = $end->subMonths($i)->format('Y-m');
        }

        $statusMap = [
            'New'           => Loan::ST_NEW,
            'Under Review'  => Loan::ST_REVIEW,
            'Approved'      => Loan::ST_APPROVED,
            'For Release'   => Loan::ST_FOR_RELEASE,
            'Disbursed'     => Loan::ST_DISBURSED,
        ];

        $from = $end->subMonths($months - 1)->toDateString();

        $raw = Loan::selectRaw("DATE_FORMAT(application_date, '%Y-%m') as ym, status, COUNT(*) as cnt")
            ->whereDate('application_date', '>=', $from)
            ->whereIn('status', array_values($statusMap))
            ->groupBy('ym', 'status')
            ->get();

        $map = [];
        foreach ($raw as $r) {
            $map[$r->ym][$r->status] = (int) $r->cnt;
        }

        $chartDatasets = [];
        foreach ($statusMap as $legend => $code) {
            $series = [];
            foreach ($chartLabels as $ym) {
                $series[] = (int) ($map[$ym][$code] ?? 0);
            }
            $chartDatasets[$legend] = $series;
        }

        return view('loan', [
            'loans'         => $loans,
            'summary'       => $summary,
            'missed'        => $missed,
            'chartLabels'   => $chartLabels,
            'chartDatasets' => $chartDatasets,
            'filters'       => [
                'status'   => $status,
                'q'        => $q,
                'months'   => $months,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function transition(Request $request, Loan $loan)
    {
        $data = $request->validate([
            'to_status'    => ['required', Rule::in([
                Loan::ST_REVIEW, Loan::ST_APPROVED, Loan::ST_FOR_RELEASE,
                Loan::ST_DISBURSED, Loan::ST_CLOSED, Loan::ST_REJECTED,
                Loan::ST_RESTRUCTURED,
            ])],
            'release_date' => ['nullable','date'],
        ]);

        DB::beginTransaction();
        try {
            $to = $data['to_status'];

            if ($to === Loan::ST_DISBURSED) {
                $loan->update([
                    'status'          => $to,
                    'release_date'    => $data['release_date'] ?? now('Asia/Manila')->toDateString(),
                    'total_disbursed' => $loan->principal_amount,
                    'is_active'       => 1,
                ]);
            } elseif (in_array($to, [Loan::ST_CLOSED, Loan::ST_REJECTED], true)) {
                $loan->update(['status' => $to, 'is_active' => 0]);
            } else {
                $loan->update(['status' => $to]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors('Failed to update status: '.$e->getMessage());
        }

        return back()->with('success', "Loan {$loan->reference} moved to {$data['to_status']}.");
    }
}
