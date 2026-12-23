<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactEnquiry;

class ContactEnquiryController extends Controller
{
    public function index()
    {
        return view('admin.contact-enquiries.index', ['enquiries' => ContactEnquiry::latest()->paginate(20)]);
    }

    public function show(ContactEnquiry $enquiry)
    {
        return view('admin.contact-enquiries.show', ['enquiry' => $enquiry]);
    }
}
