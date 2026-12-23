<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CustomizeEnquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class CustomizeEnquirySubmitController extends Controller
{
    private const SEND_TO = 'developer@extrememedia.in';

    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'required|string|max:20',
            'month' => 'nullable|date_format:Y-m',
            'notes' => 'nullable|string|max:2000',
            'summary' => 'required|array',
            'summary.package.name' => 'required|string|max:200',
            'summary.customDays' => 'required|integer|min:1|max:200',
            'summary.extraDays' => 'required|integer|min:0|max:30',
            'summary.extraDaysNote' => 'nullable|string|max:600',
            'summary.days' => 'required|array|max:60',
            'summary.days.*.day' => 'required|integer',
            'summary.days.*.title' => 'nullable|string|max:255',
            'summary.days.*.skipped' => 'required|boolean',
            'summary.days.*.daysToSpend' => 'required|integer|min:0|max:10',
            'summary.days.*.keep' => 'nullable|array|max:100',
            'summary.days.*.keep.*' => 'string|max:255',
            'summary.days.*.avoid' => 'nullable|array|max:100',
            'summary.days.*.avoid.*' => 'string|max:255',
        ]);

        // Saved first, so an email problem never loses an enquiry.
        $enquiry = CustomizeEnquiry::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'travel_month' => $data['month'] ?? null,
            'notes' => $data['notes'] ?? null,
            'package_name' => $data['summary']['package']['name'],
            'summary' => $data['summary'],
        ]);

        try {
            Mail::send('emails.customize-enquiry', ['enquiry' => $enquiry], function ($mail) use ($enquiry) {
                $mail->to(self::SEND_TO)
                    ->replyTo($enquiry->email, $enquiry->name)
                    ->subject('Customize enquiry ' . $enquiry->ref . ': ' . $enquiry->package_name);
            });
            $enquiry->update(['emailed_at' => now()]);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['ok' => true, 'ref' => $enquiry->ref], 201);
    }
}
