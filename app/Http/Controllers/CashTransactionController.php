<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashTransactionRequest;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Services\BookkeepingGuard;
use App\Services\LedgerService;
use Illuminate\Http\Request;

class CashTransactionController extends Controller
{
    public function index(Request $request, LedgerService $ledger)
    {
        $request->validate(['start' => ['nullable', 'date'], 'end' => ['nullable', 'date', 'after_or_equal:start']]);
        $start = $request->date('start') ?? today()->startOfMonth();
        $end = $request->date('end') ?? today();

        $query = CashTransaction::with(['category', 'user'])
            ->when($request->search, fn ($q, $s) => $q->where('description', 'like', "%{$s}%"))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->group, fn ($q, $g) => $q->whereHas('category', fn ($c) => $c->where('group', $g)))
            ->when($request->cash_category_id, fn ($q, $c) => $q->where('cash_category_id', $c))
            ->whereDate('date', '>=', $start)->whereDate('date', '<=', $end);
        $transactions = apply_sort($query, ['date' => 'date', 'amount' => 'amount'], '-date')
            ->orderByDesc('id')->paginate(20)->withQueryString();

        $period = $ledger->periodCash($start, $end);

        return view('cash.index', [
            'transactions' => $transactions,
            'categories' => CashCategory::orderBy('group')->orderBy('name')->get(),
            'start' => $start, 'end' => $end,
            'periodIn' => $period['in'], 'periodOut' => $period['out'],
            'balance' => $ledger->cashBalance(),
            'balanceEnd' => $ledger->cashBalance($end),
        ]);
    }

    public function create()
    {
        return $this->formResponse('cash.form', [
            'transaction' => new CashTransaction(['date' => today()]),
            'categories' => $this->manualCategories(),
        ], 'Catatan kas manual', 'Buku kas');
    }

    public function store(CashTransactionRequest $request)
    {
        BookkeepingGuard::ensureTransactionDate($request->date);
        $category = CashCategory::findOrFail($request->cash_category_id);
        CashTransaction::create($request->validated() + [
            'type' => $category->type(), 'source' => 'manual', 'user_id' => $request->user()->id,
        ]);

        return $this->successResponse($request, route('cash.index'), 'Catatan kas berhasil ditambahkan.');
    }

    public function edit(CashTransaction $cash)
    {
        $this->ensureManual($cash);

        return $this->formResponse('cash.form', [
            'transaction' => $cash,
            'categories' => $this->manualCategories(),
        ], 'Ubah catatan kas', 'Buku kas');
    }

    public function update(CashTransactionRequest $request, CashTransaction $cash)
    {
        $this->ensureManual($cash);
        BookkeepingGuard::ensureTransactionDate($request->date);
        $category = CashCategory::findOrFail($request->cash_category_id);
        $cash->update($request->validated() + ['type' => $category->type()]);

        return $this->successResponse($request, route('cash.index'), 'Catatan kas berhasil diubah.');
    }

    public function destroy(CashTransaction $cash)
    {
        $this->ensureManual($cash);
        $cash->delete();

        return redirect()->route('cash.index')->with('success', 'Catatan kas berhasil dihapus.');
    }

    private function ensureManual(CashTransaction $cash): void
    {
        abort_unless($cash->isManual(), 403, 'Catatan kas otomatis hanya berubah melalui transaksi asalnya.');
    }

    private function manualCategories()
    {
        return CashCategory::where('is_system', false)->orderBy('group')->orderBy('name')->get()->groupBy(fn ($c) => $c->groupLabel());
    }
}
