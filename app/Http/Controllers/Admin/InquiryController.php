<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Sirajganj\CmsAddons\Models\ServiceInquiry;

class InquiryController extends Controller
{
    public function update(Request $request, ServiceInquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['new', 'contacted', 'closed'])],
        ]);

        $inquiry->update($data);

        return back()->with('success', 'Request status update হয়েছে।');
    }
}
