<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Services\SettingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function __construct(private SettingService $settings)
    {
    }

    public function edit()
    {
        $setting = Setting::current();

        return view('settings.edit', [
            'setting' => $setting,
            'openingInventory' => $setting->booksStarted()
                ? (float) $setting->opening_inventory
                : (float) StockHistory::where('type', 'opening')->sum(DB::raw('quantity_change * unit_cost')),
        ]);
    }

    public function editForm()
    {
        $setting = Setting::current();

        return $this->formResponse('settings.form', [
            'setting' => $setting,
            'started' => $setting->booksStarted(),
            'locked' => $setting->isLocked(),
            'idPrefix' => 'modal-',
        ], 'Ubah identitas toko', 'Pengaturan');
    }

    public function update(SettingRequest $request)
    {
        $setting = Setting::current();

        if (! $setting->isLocked() && ($request->filled('books_start_date') || $request->filled('opening_cash'))) {
            $startDate = Carbon::parse(
                $request->books_start_date
                    ?: optional($setting->books_start_date)->toDateString()
                    ?: today()->toDateString()
            );
            try {
                $this->settings->updateBookkeeping($startDate, (float) ($request->opening_cash ?? $setting->opening_cash));
            } catch (BusinessRuleException $e) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => $e->getMessage()], 422);
                }

                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        $setting->update($request->safe()->only(['store_name', 'address']));

        return $this->successResponse($request, route('settings.edit'), 'Pengaturan berhasil disimpan.');
    }

    public function start(Request $request)
    {
        $request->validate([
            'books_start_date' => ['required', 'date', 'before_or_equal:today'],
            'opening_cash' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ], [], ['books_start_date' => 'tanggal mulai pembukuan', 'opening_cash' => 'kas awal']);

        $setting = $this->settings->startBooks(Carbon::parse($request->books_start_date), (float) $request->opening_cash);

        return $this->successResponse($request, route('settings.edit'), 'Pembukuan dimulai. Pengaturan pembukuan sekarang terkunci.');
    }

    public function toggleLock(Request $request)
    {
        $request->validate(['locked' => ['required', 'boolean']]);

        $locked = $request->boolean('locked');
        Setting::current()->update(['locked' => $locked]);

        return $this->successResponse(
            $request,
            route('settings.edit'),
            $locked ? 'Pengaturan pembukuan dikunci.' : 'Pengaturan pembukuan dibuka untuk diedit.'
        );
    }
}
