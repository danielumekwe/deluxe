<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParcelStatus;
use App\Http\Controllers\Controller;
use App\Models\ParcelEvent;
use App\Models\TrackingStatus;
use Illuminate\Http\Request;

class TrackingStatusController extends Controller
{
    public function index()
    {
        return view('admin.tracking-statuses', [
            'statuses' => TrackingStatus::orderBy('sort_order')->orderBy('name')->get(),
            'usage' => ParcelEvent::selectRaw('title, COUNT(*) c')->groupBy('title')->pluck('c', 'title'),
            'core' => ParcelStatus::cases(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] = (int) TrackingStatus::max('sort_order') + 1;
        TrackingStatus::create($data);

        return back()->with('success', "Tracking status \"{$data['name']}\" added.");
    }

    public function update(Request $request, TrackingStatus $trackingStatus)
    {
        $trackingStatus->update($this->validated($request, $trackingStatus));

        return back()->with('success', 'Tracking status updated.');
    }

    public function destroy(TrackingStatus $trackingStatus)
    {
        // Past events keep their text; removing the status only takes it out of the menus.
        $trackingStatus->delete();

        return back()->with('success', 'Tracking status removed. Updates already recorded stay on each parcel.');
    }

    private function validated(Request $request, ?TrackingStatus $status = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:tracking_statuses,name'.($status ? ','.$status->id : '')],
            'description' => ['nullable', 'string', 'max:255'],
            'is_public' => ['boolean'],
            'notify_customer' => ['boolean'],
            'rider_can_use' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
