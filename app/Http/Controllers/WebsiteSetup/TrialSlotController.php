<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Http\Requests\WebsiteSetup\TrialSlot\TrialSlotRequest;
use App\Repositories\WebsiteSetup\TrialSlotRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TrialSlotController extends Controller
{
    private $repo;

    public function __construct(TrialSlotRepository $repo)
    {
        if (!Schema::hasTable('settings') && !Schema::hasTable('users')) {
            abort(400);
        }
        $this->repo = $repo;
    }

    public function index()
    {
        $data['slots'] = $this->repo->getAll();
        $data['title'] = ___('settings.free_trial_slots');
        return view('website-setup.trial-slot.index', compact('data'));
    }

    public function create()
    {
        $data['title'] = ___('settings.add_free_trial_slot');
        return view('website-setup.trial-slot.create', compact('data'));
    }

    public function store(TrialSlotRequest $request)
    {
        $result = $this->repo->store($request);
        if ($result['status']) {
            return redirect()->route('trial-slot.index')->with('success', $result['message']);
        }
        return back()->withInput()->with('danger', $result['message']);
    }

    public function edit($id)
    {
        $data['slot'] = $this->repo->show($id);
        if (!$data['slot']) {
            return redirect()->route('trial-slot.index')->with('danger', ___('alert.not_found'));
        }
        $data['title'] = ___('settings.edit_free_trial_slot');
        return view('website-setup.trial-slot.edit', compact('data'));
    }

    public function update(TrialSlotRequest $request, $id)
    {
        $result = $this->repo->update($request, $id);
        if ($result['status']) {
            return redirect()->route('trial-slot.index')->with('success', $result['message']);
        }
        return back()->withInput()->with('danger', $result['message']);
    }

    public function delete($id)
    {
        $result = $this->repo->destroy($id);
        if ($result['status']) {
            return response()->json([$result['message'], 'success', ___('alert.deleted'), ___('alert.OK')]);
        }
        return response()->json([$result['message'], 'error', ___('alert.oops'), ___('alert.OK')]);
    }

    public function bulkDelete(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));
        if (empty($ids)) {
            return response()->json([___('alert.select_at_least_one_row'), 'warning', ___('alert.attention'), ___('alert.OK')]);
        }
        $result = $this->repo->bulkDestroy($ids);
        if ($result['status']) {
            return response()->json([$result['message'], 'success', ___('alert.deleted'), ___('alert.OK')]);
        }
        return response()->json([$result['message'], 'error', ___('alert.oops'), ___('alert.OK')]);
    }

    public function bulkStatus(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));
        if (empty($ids)) {
            return response()->json([___('alert.select_at_least_one_row'), 'warning', ___('alert.attention'), ___('alert.OK')]);
        }
        $result = $this->repo->bulkStatus($ids, (int) $request->input('status', 1));
        if ($result['status']) {
            return response()->json([$result['message'], 'success', ___('alert.updated'), ___('alert.OK')]);
        }
        return response()->json([$result['message'], 'error', ___('alert.oops'), ___('alert.OK')]);
    }

    // Which form the public "/demo-class" page shows: the slot-based
    // Trial Class form, the simpler Demo Class form, or Off (hidden entirely).
    public function updatePageMode(Request $request)
    {
        $input = $request->input('free_trial_page_mode');
        $mode  = in_array($input, ['demo', 'off'], true) ? $input : 'trial';
        $setting = \App\Models\Setting::where('name', 'free_trial_page_mode')->first();
        if ($setting) {
            $setting->value = $mode;
        } else {
            $setting        = new \App\Models\Setting();
            $setting->name  = 'free_trial_page_mode';
            $setting->value = $mode;
        }
        $setting->save();

        return redirect()->route('trial-slot.index')->with('success', ___('alert.updated_successfully'));
    }

    // The public page's own title/heading/subtext - same simple
    // Setting-row pattern as updatePageMode(), one row per field, blank
    // clears it back to the page's built-in default text.
    public function updatePageText(Request $request)
    {
        $request->validate([
            'free_trial_page_title'   => 'nullable|string|max:150',
            'free_trial_form_heading' => 'nullable|string|max:150',
            'free_trial_form_subtext' => 'nullable|string|max:500',
        ]);

        foreach (['free_trial_page_title', 'free_trial_form_heading', 'free_trial_form_subtext'] as $name) {
            $setting = \App\Models\Setting::where('name', $name)->first() ?: new \App\Models\Setting(['name' => $name]);
            $setting->value = $request->input($name);
            $setting->save();
        }

        return redirect()->route('trial-slot.index')->with('success', ___('alert.updated_successfully'));
    }
}
