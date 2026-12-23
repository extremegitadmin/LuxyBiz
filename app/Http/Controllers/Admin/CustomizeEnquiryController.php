<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomizeEnquiry;

class CustomizeEnquiryController extends Controller
{
    public function index()
    {
        return view('admin.customize-enquiries.index', ['enquiries' => CustomizeEnquiry::latest()->paginate(20)]);
    }

    public function show(CustomizeEnquiry $enquiry)
    {
        return view('admin.customize-enquiries.show', ['enquiry' => $enquiry]);
    }
}
