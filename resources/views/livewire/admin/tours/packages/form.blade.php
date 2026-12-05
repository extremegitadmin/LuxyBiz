<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">{{ $package ? 'Edit Package' : 'Add Package' }}</h4>
            <div class="text-muted">Tour: {{ $tour->title }}</div>
        </div>
        <a href="{{ route('admin.tours.packages.index', $tour->id) }}" class="btn btn-outline-secondary">Back to Packages</a>
    </div>

    @if (session()->has('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @error('days') <div class="alert alert-danger">{{ $message }}</div> @enderror

    <form wire:submit="save">
        <div class="card mb-3"><div class="card-header"><strong>Package Configuration</strong></div><div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Tour Package Type</label>
                    <div class="form-control bg-light">{{ ['travel' => 'Travel Package', 'wellness' => 'Wellness Package', 'combined' => 'Combined Travel + Wellness'][$tour->package_type ?? 'travel'] }}</div>
                    <input type="hidden" wire:model="package_type">
                </div>
                @if(in_array($package_type, ['travel','combined']))
                <div class="col-md-4"><label class="form-label">Travel Tier *</label>
                    <select class="form-select" wire:model="travel_tier"><option>Silver</option><option>Gold</option><option>Platinum</option></select>
                    @error('travel_tier') <small class="text-danger">{{ $message }}</small> @enderror
                </div>
                @endif
                @if(in_array($package_type, ['wellness', 'combined']))
    <div class="col-md-4">
        <label class="form-label">Wellness Duration *</label>

        <select class="form-select" wire:model.live="wellness_duration_id">
            <option value="">Select Duration</option>

            @foreach($wellnessDurations as $duration)
                <option value="{{ $duration->id }}">
                    {{ $duration->duration_label }} - {{ $duration->name }}
                </option>
            @endforeach
        </select>

        @error('wellness_duration_id')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>
@endif
                <div class="col-md-4"><label class="form-label">Price (INR) *</label><input type="number" step="0.01" min="0" class="form-control" wire:model="price">@error('price') <small class="text-danger">{{ $message }}</small> @enderror</div>
                <div class="col-md-4"><label class="form-label">Sort Order</label><input type="number" min="0" class="form-control" wire:model="sort_order"></div>
                <div class="col-md-4 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" wire:model="is_active" id="is_active"><label class="form-check-label" for="is_active">Active / Available</label></div></div>
                <div class="col-12"><label class="form-label">Package Description</label><textarea rows="3" class="form-control" wire:model="description"></textarea></div>
            </div>
        </div></div>

        <div class="card mb-3"><div class="card-header"><strong>Package Details and Inheritance</strong></div><div class="card-body">
            <p class="text-muted">When an override is disabled, this package uses the common information saved on the Tour.</p>
            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" wire:model.live="override_itinerary" id="override_itinerary"><label class="form-check-label" for="override_itinerary">Use a package-specific itinerary instead of the tour itinerary</label></div>
            @if($override_itinerary)
                @foreach($days as $i => $day)
                <div class="border rounded p-3 mb-3" wire:key="pkg-day-{{ $i }}">
                    <div class="d-flex justify-content-between"><strong>Day {{ $i + 1 }}</strong><button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeDay({{ $i }})">Remove</button></div>
                    <input type="hidden" wire:model="days.{{ $i }}.day_number">
                    <div class="row g-2 mt-1"><div class="col-md-6"><label class="form-label">Title *</label><input class="form-control" wire:model="days.{{ $i }}.title"></div><div class="col-md-6"><label class="form-label">Meals</label><input class="form-control" wire:model="days.{{ $i }}.meals"></div><div class="col-12"><label class="form-label">Description</label><textarea class="form-control" rows="2" wire:model="days.{{ $i }}.description"></textarea></div><div class="col-md-6"><label class="form-label">Activities</label><textarea class="form-control" rows="2" wire:model="days.{{ $i }}.activities"></textarea></div><div class="col-md-6"><label class="form-label">Stay</label><input class="form-control" wire:model="days.{{ $i }}.stay"></div></div>
                    @foreach(['title','description','activities','meals','stay'] as $field) @error("days.$i.$field") <small class="text-danger">{{ $message }}</small> @enderror @endforeach
                </div>
                @endforeach
                <button type="button" class="btn btn-outline-primary btn-sm" wire:click="addDay">+ Add Itinerary Day</button>
            @else <div class="alert alert-light border">This package inherits the tour's {{ $tour->days->count() }} default itinerary day(s).</div> @endif
            <hr>
            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" wire:model="override_inclusions" id="override_inclusions"><label class="form-check-label" for="override_inclusions">Override tour inclusions for this package</label></div>
            @if($override_inclusions)<label class="form-label">Package Inclusions (one per line)</label><textarea rows="4" class="form-control mb-3" wire:model="inclusions"></textarea>@else<div class="text-muted small mb-3">Inherits tour inclusions.</div>@endif
            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" wire:model="override_exclusions" id="override_exclusions"><label class="form-check-label" for="override_exclusions">Override tour exclusions for this package</label></div>
            @if($override_exclusions)<label class="form-label">Package Exclusions (one per line)</label><textarea rows="4" class="form-control" wire:model="exclusions"></textarea>@else<div class="text-muted small">Inherits tour exclusions.</div>@endif
        </div></div>

        <div class="card mb-3"><div class="card-header d-flex justify-content-between align-items-center"><strong>Seasonal Pricing</strong><button type="button" class="btn btn-sm btn-outline-primary" wire:click="addSeason">+ Add Season</button></div><div class="card-body">
            <p class="text-muted small">Optional. If a booking date falls within a season, the seasonal price can be used instead of the base package price.</p>
            @forelse($seasons as $i => $season)
            <div class="row g-2 align-items-end mb-3" wire:key="season-{{ $i }}">
                <div class="col-md-3"><label class="form-label">Season Name</label><input class="form-control" wire:model="seasons.{{ $i }}.season_name">@error("seasons.$i.season_name") <small class="text-danger">{{ $message }}</small> @enderror</div>
                <div class="col-md-2"><label class="form-label">Start Date</label><input type="date" class="form-control" wire:model="seasons.{{ $i }}.start_date">@error("seasons.$i.start_date") <small class="text-danger">{{ $message }}</small> @enderror</div>
                <div class="col-md-2"><label class="form-label">End Date</label><input type="date" class="form-control" wire:model="seasons.{{ $i }}.end_date">@error("seasons.$i.end_date") <small class="text-danger">{{ $message }}</small> @enderror</div>
                <div class="col-md-3"><label class="form-label">Season Price (INR)</label><input type="number" step="0.01" min="0" class="form-control" wire:model="seasons.{{ $i }}.price">@error("seasons.$i.price") <small class="text-danger">{{ $message }}</small> @enderror</div>
                <div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100" wire:click="removeSeason({{ $i }})">Remove</button></div>
            </div>
            @empty <div class="text-muted">No seasonal prices added. Base package price will apply.</div> @endforelse
        </div></div>
        <div class="d-flex gap-2"><button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Save Package</button><a href="{{ route('admin.tours.packages.index', $tour->id) }}" class="btn btn-light">Cancel</a></div>
    </form>
</div>
