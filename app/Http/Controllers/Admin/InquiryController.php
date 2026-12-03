<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $resolved = $request->query('show') === 'resolved';

        return view('admin.inquiries.index', [
            'inquiries' => Inquiry::where('is_resolved', $resolved)->latest()->paginate(20)->withQueryString(),
            'openCount' => Inquiry::where('is_resolved', false)->count(),
        ]);
    }

    public function toggle(Inquiry $inquiry)
    {
        $inquiry->update(['is_resolved' => ! $inquiry->is_resolved]);

        return back()->with('success', $inquiry->is_resolved ? 'Marked as resolved.' : 'Reopened.');
    }

    public function destroy(Inquiry $inquiry)
    {
        $inquiry->delete();

        return back()->with('success', 'Inquiry deleted.');
    }
}
