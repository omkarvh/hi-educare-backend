<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CommsRateCard;
use Illuminate\Http\Request;

/**
 * Superadmin management of per-(channel, category, destination country) comms
 * pricing. category = null → any category; country = null → any destination.
 * Most-specific active row wins. Drives CommsWalletService::rateFor().
 */
class CommsRateCardController extends Controller
{
    private const CATEGORIES = [
        'whatsapp' => ['utility', 'marketing', 'authentication'],
        'sms'      => ['transactional', 'promotional'],
    ];

    public function index()
    {
        $rates = CommsRateCard::orderBy('channel')->orderBy('country')->orderBy('category')->get();
        $categories = self::CATEGORIES;

        return view('superadmin.comms.rates', compact('rates', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'channel'  => 'required|in:whatsapp,sms',
            'category' => 'nullable|string|max:30',
            'country'  => 'nullable|alpha|size:2',
            'rate'     => 'required|numeric|min:0',
            'cost'     => 'nullable|numeric|min:0',
        ]);

        $category = $validated['category'] ?: null;
        $country = isset($validated['country']) && $validated['country'] !== ''
            ? strtoupper($validated['country'])
            : null;

        // One row per (channel, category, country).
        $exists = CommsRateCard::where('channel', $validated['channel'])
            ->when($category === null, fn($q) => $q->whereNull('category'), fn($q) => $q->where('category', $category))
            ->when($country === null, fn($q) => $q->whereNull('country'), fn($q) => $q->where('country', $country))
            ->exists();

        if ($exists) {
            return back()->with('error', 'A rate for that channel/category/country already exists. Edit it instead.');
        }

        CommsRateCard::create([
            'channel'        => $validated['channel'],
            'category'       => $category,
            'country'        => $country,
            'rate'           => $validated['rate'],
            'cost'           => $validated['cost'] ?? null,
            'is_active'      => true,
            'effective_from' => now()->toDateString(),
        ]);

        return back()->with('success', 'Rate added.');
    }

    public function update(Request $request, CommsRateCard $rateCard)
    {
        $validated = $request->validate([
            'rate'      => 'required|numeric|min:0',
            'cost'      => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $rateCard->update([
            'rate'      => $validated['rate'],
            'cost'      => $validated['cost'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Rate updated.');
    }

    public function destroy(CommsRateCard $rateCard)
    {
        $rateCard->delete();

        return back()->with('success', 'Rate removed.');
    }
}
