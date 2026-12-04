
@extends('admin.layouts.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <h5 class="mb-3">Add Package Option</h5>

        <div class="card">
            <div class="card-body">

                <form action="{{ route('admin.tours.package-options.store', $tour->id) }}" method="POST">
                    @csrf

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Package Type</label>
                            <select name="package_type" id="package_type" class="form-select" required>
                                <option value="">Select Type</option>
                                <option value="travel">Travel Package</option>
                                <option value="wellness">Wellness Package</option>
                                <option value="combined">Travel + Wellness Package</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Package Name</label>
                            <input type="text" name="package_name" class="form-control"
                                   value="{{ old('package_name') }}"
                                   placeholder="Silver / Gold / Platinum / Ayurveda Wellness" required>
                        </div>
                    </div>

                    <div class="mb-3" id="duration_field">
                        <label class="form-label">Duration</label>
                        <input type="text" name="duration_label" class="form-control"
                               value="{{ old('duration_label') }}"
                               placeholder="Example: 2 Days / 3 Days / 5 Days">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Price Per Person (INR)</label>
                        <input type="number" name="price_inr" class="form-control"
                               min="0" step="0.01" value="{{ old('price_inr', 0) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Highlights</label>
                        <textarea name="highlights" class="form-control" rows="3">{{ old('highlights') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Inclusions</label>
                        <textarea name="inclusions" class="form-control" rows="4"
                                  placeholder="Enter each inclusion on a new line">{{ old('inclusions') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Exclusions</label>
                        <textarea name="exclusions" class="form-control" rows="4"
                                  placeholder="Enter each exclusion on a new line">{{ old('exclusions') }}</textarea>
                    </div>

                    <hr>
                    <h6>Itinerary</h6>

                    <div id="days-wrapper">
                        <div class="border rounded p-3 mb-3 day-item">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <label>Day Number</label>
                                    <input type="number" name="days[0][day_number]"
                                           class="form-control" value="1" min="1">
                                </div>
                                <div class="col-md-9 mb-2">
                                    <label>Day Title</label>
                                    <input type="text" name="days[0][title]"
                                           class="form-control" placeholder="Arrival and Welcome">
                                </div>
                                <div class="col-md-12 mb-2">
                                    <label>Description</label>
                                    <textarea name="days[0][description]" class="form-control"></textarea>
                                </div>
                                <div class="col-md-12 mb-2">
                                    <label>Activities</label>
                                    <textarea name="days[0][activities]" class="form-control"></textarea>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label>Meals</label>
                                    <input type="text" name="days[0][meals]" class="form-control">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label>Stay</label>
                                    <input type="text" name="days[0][stay]" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-primary mb-3" id="add-day">
                        + Add Day
                    </button>

                    <hr>
                    <h6>Seasonal Pricing</h6>

                    <div id="seasons-wrapper">
                        <div class="row border rounded p-3 mb-3 season-item">
                            <div class="col-md-3 mb-2">
                                <label>Season Name</label>
                                <input type="text" name="seasons[0][season_name]" class="form-control"
                                       placeholder="Peak Season">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label>Start Date</label>
                                <input type="date" name="seasons[0][start_date]" class="form-control">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label>End Date</label>
                                <input type="date" name="seasons[0][end_date]" class="form-control">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label>Price (INR)</label>
                                <input type="number" step="0.01" min="0"
                                       name="seasons[0][price_inr]" class="form-control">
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-primary mb-3" id="add-season">
                        + Add Season
                    </button>

                    <div class="form-check mb-3">
                        <input type="checkbox" name="is_active" value="1"
                               class="form-check-input" id="is_active" checked>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Package Option</button>
                    <a href="{{ route('admin.tours.package-options.index', $tour->id) }}"
                       class="btn btn-secondary">Cancel</a>

                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let dayIndex = 1;
    let seasonIndex = 1;

    document.getElementById('add-day').addEventListener('click', function () {
        const wrapper = document.getElementById('days-wrapper');

        wrapper.insertAdjacentHTML('beforeend', `
            <div class="border rounded p-3 mb-3 day-item">
                <div class="d-flex justify-content-between mb-2">
                    <strong>Itinerary Day</strong>
                    <button type="button" class="btn btn-sm btn-danger remove-item">Remove</button>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <label>Day Number</label>
                        <input type="number" name="days[${dayIndex}][day_number]" class="form-control" value="${dayIndex + 1}" min="1">
                    </div>
                    <div class="col-md-9 mb-2">
                        <label>Day Title</label>
                        <input type="text" name="days[${dayIndex}][title]" class="form-control">
                    </div>
                    <div class="col-md-12 mb-2">
                        <label>Description</label>
                        <textarea name="days[${dayIndex}][description]" class="form-control"></textarea>
                    </div>
                    <div class="col-md-12 mb-2">
                        <label>Activities</label>
                        <textarea name="days[${dayIndex}][activities]" class="form-control"></textarea>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label>Meals</label>
                        <input type="text" name="days[${dayIndex}][meals]" class="form-control">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label>Stay</label>
                        <input type="text" name="days[${dayIndex}][stay]" class="form-control">
                    </div>
                </div>
            </div>
        `);

        dayIndex++;
    });

    document.getElementById('add-season').addEventListener('click', function () {
        const wrapper = document.getElementById('seasons-wrapper');

        wrapper.insertAdjacentHTML('beforeend', `
            <div class="row border rounded p-3 mb-3 season-item">
                <div class="col-md-3 mb-2">
                    <label>Season Name</label>
                    <input type="text" name="seasons[${seasonIndex}][season_name]" class="form-control">
                </div>
                <div class="col-md-3 mb-2">
                    <label>Start Date</label>
                    <input type="date" name="seasons[${seasonIndex}][start_date]" class="form-control">
                </div>
                <div class="col-md-3 mb-2">
                    <label>End Date</label>
                    <input type="date" name="seasons[${seasonIndex}][end_date]" class="form-control">
                </div>
                <div class="col-md-3 mb-2">
                    <label>Price (INR)</label>
                    <input type="number" step="0.01" min="0" name="seasons[${seasonIndex}][price_inr]" class="form-control">
                </div>
                <div class="col-12">
                    <button type="button" class="btn btn-sm btn-danger remove-item">Remove Season</button>
                </div>
            </div>
        `);

        seasonIndex++;
    });

    document.addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-item')) {
            event.target.closest('.day-item, .season-item').remove();
        }
    });
});
</script>
@endsection