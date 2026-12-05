
<div class="card">
    <div class="card-body">
        <form action="{{ $action }}" method="POST">
            @csrf
            @if($method === 'PUT')
                @method('PUT')
            @endif

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Duration Label *</label>
                    <input type="text" name="duration_label"
                           class="form-control"
                           placeholder="Example: 3 Days or 14+ Days"
                           value="{{ old('duration_label', $duration?->duration_label) }}"
                           required>
                    @error('duration_label') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Display Name *</label>
                    <input type="text" name="name" class="form-control"
                           placeholder="Example: Short Reset"
                           value="{{ old('name', $duration?->name) }}"
                           required>
                    @error('name') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Minimum Days *</label>
                    <input type="number" name="min_days" min="1"
                           class="form-control"
                           value="{{ old('min_days', $duration?->min_days) }}"
                           required>
                    @error('min_days') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Maximum Days</label>
                    <input type="number" name="max_days" min="1"
                           class="form-control"
                           value="{{ old('max_days', $duration?->max_days) }}"
                           placeholder="Leave empty for 14+ days">
                    @error('max_days') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Display Order</label>
                    <input type="number" name="sort_order" min="0"
                           class="form-control"
                           value="{{ old('sort_order', $duration?->sort_order ?? 0) }}">
                </div>

                <div class="col-md-6 mb-3">
                    <div class="form-check mt-4">
                        <input type="checkbox" name="is_active" value="1"
                               class="form-check-input" id="is_active"
                               @checked(old('is_active', $duration?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">
                            Active
                        </label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Save Duration</button>
            <a href="{{ route('admin.wellness-durations.index') }}"
               class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>