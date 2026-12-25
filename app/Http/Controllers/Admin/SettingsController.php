<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Sirajganj\CmsAddons\Services\CmsAddonSettings;
use Sirajganj\CmsAddons\Services\SslCommerzGateway;

class SettingsController extends Controller
{
    public function edit(CmsAddonSettings $settings, SslCommerzGateway $gateway): View
    {
        return view('admin.settings', [
            'settings' => [
                'site_name' => $settings->get('site_name', config('app.name')),
                'site_tagline' => $settings->get('site_tagline', ''),
                'contact_email' => $settings->get('contact_email', ''),
                'contact_phone' => $settings->get('contact_phone', ''),
                'whatsapp' => $settings->get('whatsapp', ''),
                'payment_bkash' => $settings->get('payment_bkash', config('cms-addons.payments.bkash')),
                'payment_nagad' => $settings->get('payment_nagad', config('cms-addons.payments.nagad')),
                'payment_rocket' => $settings->get('payment_rocket', config('cms-addons.payments.rocket')),
                'payment_bank' => $settings->get('payment_bank', config('cms-addons.payments.bank')),
                'website_services' => $settings->enabled('website_services'),
                'software_store' => $settings->enabled('software_store'),
                'sslcommerz' => $settings->enabled('sslcommerz'),
            ],
            'sslCommerzConfigured' => $gateway->configured(),
            'sslCommerzMode' => config('cms-addons.sslcommerz.mode'),
        ]);
    }

    public function update(Request $request, CmsAddonSettings $settings): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:300'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'payment_bkash' => ['nullable', 'string', 'max:255'],
            'payment_nagad' => ['nullable', 'string', 'max:255'],
            'payment_rocket' => ['nullable', 'string', 'max:255'],
            'payment_bank' => ['nullable', 'string', 'max:2000'],
            'website_services' => ['nullable', 'boolean'],
            'software_store' => ['nullable', 'boolean'],
            'sslcommerz' => ['nullable', 'boolean'],
        ]);

        foreach (['website_services', 'software_store', 'sslcommerz'] as $module) {
            $data['module_'.$module] = $request->boolean($module);
            unset($data[$module]);
        }

        $settings->update($data);

        return back()->with('success', 'Site, module ও payment settings save হয়েছে।');
    }
}
