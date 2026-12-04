<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogService;
use App\Services\Sales\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApplicationSettingsController extends Controller
{
    public function index(QuotationService $quotations): View
    {
        return view('admin.settings', ['rate' => $quotations->quotationTaxRate()]);
    }

    public function update(Request $request, AuditLogService $audit): RedirectResponse
    {
        $rate = $request->validate(['tax_rate' => ['required', 'numeric', 'decimal:0,4', 'between:0,100']])['tax_rate'];
        DB::transaction(function () use ($rate, $request, $audit) {
            $setting = DB::table('company_document_settings')->where('document_type', 'quotation')->lockForUpdate()->first();
            $values = ['default_tax_rate' => $rate, 'default_tax_label' => "PPN ($rate%)", 'updated_by' => $request->user()->getKey(), 'updated_at' => now(), 'is_active' => true];
            if ($setting) {
                DB::table('company_document_settings')->where('setting_id', $setting->setting_id)->update($values);
            } else {
                DB::table('company_document_settings')->insert($values + ['document_type' => 'quotation', 'company_name' => 'PT Meditech Cipta Inovasi',
                    'company_phone' => '', 'company_email' => '', 'company_tax_number' => '', 'logo_path' => 'images/meditech-logo.jpg',
                    'quotation_title' => 'PENAWARAN', 'sales_order_title' => 'SALES ORDER', 'invoice_title' => 'INVOICE', 'default_payment_terms' => '', 'signature_label' => 'Bagian Penjualan', 'created_at' => now()]);
            }
            $audit->record($request->user(), 'UPDATE_TAX', 'APP_SETTINGS', 'quotation', 'Tarif PPN quotation diperbarui.',
                ['tax_rate' => $setting?->default_tax_rate ?? 12], ['tax_rate' => $rate]);
        }, 3);

        return back()->with('success', 'Tarif PPN telah disimpan.');
    }
}
