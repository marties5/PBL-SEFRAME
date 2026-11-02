<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TokenRate;
use App\Services\Payment\RateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TokenRateController extends Controller
{
    public function __construct(private RateService $rates) {}

    public function index(): View
    {
        return view('admin.payments.rates', [
            'rates' => TokenRate::with(['creator', 'approver'])->latest('id')->limit(30)->get(),
            'activeRate' => $this->rates->activeRate(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token_units' => ['required', 'integer', 'min:1', 'max:1000000'],
            'idr_units' => ['required', 'integer', 'min:1', 'max:100000000'],
            'min_topup_idr' => ['required', 'integer', 'min:1'],
            'max_topup_idr' => ['required', 'integer', 'gte:min_topup_idr'],
            'step_idr' => ['required', 'integer', 'min:1'],
            'effective_from' => ['nullable', 'date', 'after_or_equal:now'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $data['effective_from'] = $data['effective_from'] ?? now();

        $this->rates->propose($request->user(), $data);

        return back()->with('success', 'Rate baru diajukan. Menunggu persetujuan admin lain (maker-checker).');
    }

    public function approve(Request $request, TokenRate $rate): RedirectResponse
    {
        $this->rates->approve($rate, $request->user());

        return back()->with('success', 'Rate disetujui dan mulai berlaku.');
    }

    public function reject(Request $request, TokenRate $rate): RedirectResponse
    {
        $this->rates->reject($rate, $request->user());

        return back()->with('success', 'Rate ditolak.');
    }
}
