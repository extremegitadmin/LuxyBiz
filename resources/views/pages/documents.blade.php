@extends('layouts.plain')

@section('meta')
<title>Documents | LuxyBiz Tours &amp; Wellness</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#F6F9F5">
@endsection
@section('portal')
documents
@endsection
@section('body_attr')
data-page="documents"
@endsection

@push('head_scripts')
@include('partials.auth-guard')
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/portal.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-wellness.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/portal.js') }}" defer></script>
@endpush

@section('content')
@include('partials.portal-sidebar')
  <main class="main" id="main" aria-busy="false">
    <div class="phead">
      <div><h1>Documents</h1><p class="sub">Your booking documents and anything you upload for your planner. Only you can see these.</p></div>
    </div>
    <div id="notice" aria-live="polite"></div>
    <ol class="steps4" id="steps4" aria-label="Upload steps"><li class="on" aria-current="step"><span>1</span>Select file</li><li><span>2</span>Review</li><li><span>3</span>Upload</li><li><span>4</span>Done</li></ol>
    <div class="drop" id="drop">
      <b>Drag a file here, or choose a file</b>
      <p>PDF, JPG, PNG or DOCX. Up to 5 MB each. Health information is never shown on this page.</p>
      <div class="upl">
        <input type="file" id="file" accept=".pdf,.jpg,.jpeg,.png,.docx" multiple>
        <label class="btn solid" for="file">Choose files</label>
        <span><label for="attach">Attach to booking</label> <select id="attach"><option value="">None (general document)</option></select></span>
      </div>
      <div class="prog" id="prog" hidden><div class="pn"><span id="pn-name"></span><span id="pn-pct">0%</span></div><div class="pb" role="progressbar" aria-label="Upload progress"><i id="pb"></i></div></div>
    </div>
      <section class="card" id="review" aria-labelledby="rv-h" style="margin-top:18px" hidden>
        <h2 id="rv-h">Review before uploading</h2>
        <ul class="rvl" id="rv-list"></ul>
        <div class="acts" style="margin-top:16px"><button class="btn solid" type="button" id="up-go">Upload</button><button class="btn" type="button" id="up-cancel">Cancel</button></div>
      </section>
    <div class="card tcard" id="dtable" style="margin-top:24px">
      <table class="dt">
        <thead><tr><th scope="col">Type</th><th scope="col">File name</th><th scope="col">Uploaded</th><th scope="col"><span class="sr">Actions</span></th></tr></thead>
        <tbody id="drows"></tbody>
      </table>
    </div>
    <div class="card empty-in" id="dnone" hidden style="margin-top:24px"><b>No documents available.</b>Documents for your bookings and anything you upload will appear here.</div>
  </main>
  <nav class="mbot" aria-label="Customer portal"><a href="{{ route('dashboard') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-home"/></svg><span>Dashboard</span></a><a href="{{ route('my-bookings') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-book"/></svg><span>Bookings</span></a><!-- HIDDEN FOR NOW (customizable package menu): <a href="{{ route('customize') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-route"/></svg><span>Customize</span></a> --><a href="{{ route('documents') }}" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-doc"/></svg><span>Documents</span></a><a href="{{ route('account') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-user"/></svg><span>Account</span></a></nav>
</div>
@endsection
