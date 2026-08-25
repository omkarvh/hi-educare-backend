<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Services\Compliance\FieldLayerService;
use App\Services\Compliance\PackRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Install / uninstall / set-primary Compliance Packs for a school. Installing a
 * pack lights up its fields, document categories, validators and reports; field
 * VALUES are never destroyed on uninstall (see FieldLayerService).
 */
class CompliancePackController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:compliance.view')->only('index');
        $this->middleware('permission:compliance.manage')->only(['install', 'uninstall', 'setPrimary']);
    }

    public function index(PackRegistry $registry, FieldLayerService $fields)
    {
        $school = Auth::user()->school;

        $installedKeys = array_keys($fields->installedPacks($school));
        $primary = $fields->primaryPack($school);

        // Suggest the best pack for this school's country (School.country_code) if
        // nothing is installed yet — the onboarding auto-suggest, surfaced here too.
        $suggested = empty($installedKeys)
            ? $registry->suggestFor($school->country_code ?? null, null)
            : null;

        return view('school.compliance.packs.index', [
            'packs'         => $registry->all(),
            'installedKeys' => $installedKeys,
            'primaryKey'    => $primary?->key(),
            'suggested'     => $suggested,
        ]);
    }

    public function install(Request $request, FieldLayerService $fields, PackRegistry $registry)
    {
        $data = $request->validate([
            'pack_key' => 'required|string',
            'primary'  => 'nullable|boolean',
        ]);

        if (!$registry->exists($data['pack_key'])) {
            return back()->with('error', 'Unknown compliance pack.');
        }

        $fields->install(
            Auth::user()->school,
            $data['pack_key'],
            Auth::id(),
            $request->boolean('primary') ?: null
        );

        // A pack install changes which fields, documents and reports exist, so
        // every derived surface (action queue included) must be recomputed.
        app(\App\Services\Compliance\ComplianceActionService::class)->forget(Auth::user()->school);

        return back()->with('success', $registry->find($data['pack_key'])->label() . ' installed.');
    }

    public function uninstall(Request $request, FieldLayerService $fields, PackRegistry $registry)
    {
        $data = $request->validate(['pack_key' => 'required|string']);

        $fields->uninstall(Auth::user()->school, $data['pack_key']);
        app(\App\Services\Compliance\ComplianceActionService::class)->forget(Auth::user()->school);

        $label = $registry->find($data['pack_key'])?->label() ?? 'Pack';
        return back()->with('success', $label . ' uninstalled. Saved field values are retained.');
    }

    public function setPrimary(Request $request, FieldLayerService $fields, PackRegistry $registry)
    {
        $data = $request->validate(['pack_key' => 'required|string']);
        $school = Auth::user()->school;

        if (!$fields->isInstalled($school, $data['pack_key'])) {
            return back()->with('error', 'Install the pack before making it primary.');
        }

        // Re-installing with primary=true flips the primary flag atomically.
        $fields->install($school, $data['pack_key'], Auth::id(), true);
        app(\App\Services\Compliance\ComplianceActionService::class)->forget($school);

        return back()->with('success', 'Primary pack updated.');
    }
}
