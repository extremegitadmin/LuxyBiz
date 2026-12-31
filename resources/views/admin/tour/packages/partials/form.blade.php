@push('css')
<style>
.tour-form-shell{background:#fff;border:1px solid #e8edf3;border-radius:16px;padding:22px;box-shadow:0 5px 22px rgba(30,55,90,.04)}
.tour-form-tabs{gap:7px;border:0!important;flex-wrap:wrap}.tour-form-tabs .nav-link{border:1px solid #e7edf3!important;border-radius:9px!important;color:#66758b;font-size:13px;font-weight:600;padding:10px 13px;background:#f8fafc}.tour-form-tabs .nav-link.active{background:#1e5874!important;color:#fff!important;border-color:#1e5874!important;box-shadow:0 4px 10px rgba(30,88,116,.15)}
.tour-form-shell .tab-content{padding-top:12px}.tour-form-shell .form-label{font-size:12px;font-weight:700;color:#46566d;margin-bottom:7px}.tour-form-shell .form-control,.tour-form-shell .form-select{border-color:#dfe6ee;border-radius:9px;min-height:42px}.tour-form-shell textarea.form-control{min-height:auto}.tour-form-shell .form-control:focus,.tour-form-shell .form-select:focus{border-color:#6babc1;box-shadow:0 0 0 .2rem rgba(55,135,164,.12)}.tour-code-field{background:#f0f6fa!important;color:#245878!important;font-weight:700;letter-spacing:.06em}.tour-section-note{background:#f5f9fc;border:1px solid #e6eff5;border-radius:10px;padding:12px 14px;color:#64758a;font-size:12px;margin-bottom:16px}.tour-submitbar{background:#f7f9fb;border:1px solid #e9eef4;border-radius:12px;padding:14px 16px}.tour-submitbar .btn{border-radius:9px;padding:9px 18px;font-weight:600}
@media(max-width:767px){.tour-form-shell{padding:14px}.tour-form-tabs{flex-wrap:nowrap;overflow-x:auto;padding-bottom:8px}.tour-form-tabs .nav-link{white-space:nowrap}}
</style>
@endpush

@php
    // Existing data (edit) or old input (after a validation error)
    $seasonsData = old('seasons', $package->exists
        ? $package->seasons->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'start_date' => $s->start_date->toDateString(),
            'end_date' => $s->end_date->toDateString(),
            'price' => $s->price,
        ])->all()
        : []);

    $tiersData = old('tiers', $package->exists
        ? $package->tiers->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'price' => $t->price,
            'description' => $t->description,
            'highlights' => $t->highlights ?? [],
            'itineraries' => $t->itineraries->map(fn ($i) => [
                'day_number' => $i->day_number,
                'title' => $i->title,
                'description' => $i->description,
            ])->all(),
            'included' => $t->inclusions->pluck('item')->all(),
            'excluded' => $t->exclusions->pluck('item')->all(),
        ])->all()
        : []);

    $newTier = [
        'name' => '', 'price' => '', 'description' => '',
        'highlights' => ['', '', ''], 'itineraries' => [], 'included' => [''], 'excluded' => [''],
    ];

    if (empty($tiersData)) {
        $tiersData = [$newTier];
    }

    // Packages without tiers
    $itinerariesData = old('itineraries', $package->exists
        ? $package->itineraries->map(fn ($i) => [
            'day_number' => $i->day_number,
            'title' => $i->title,
            'description' => $i->description,
        ])->all()
        : []);
    $includedData = old('included', $package->exists ? $package->inclusions->pluck('item')->all() : []) ?: [''];
    $excludedData = old('excluded', $package->exists ? $package->exclusions->pluck('item')->all() : []) ?: [''];

    $selectedCategory = $categories->firstWhere('id', (int) old('tour_category_id', $package->tour_category_id));
    $usesTiers = $selectedCategory?->usesTiers() ?? true;

    // Overview key facts. New packages start with the usual labels.
    $defaultFacts = array_map(fn ($label) => ['label' => $label, 'value' => ''],
        ['Starts and ends', 'Best months', 'Pace', 'Where you stay', 'Travelling as']);

    $factsData = old('facts', $package->exists
        ? $package->facts->map(fn ($f) => ['label' => $f->label, 'value' => $f->value])->all()
        : $defaultFacts);

    // Until first saved, "Good to know" starts from the old Personal information text.
    $legacy = collect(preg_split('/<\/p>|<br\s*\/?>|\R+/i', (string) $package->personal_information))
        ->map(fn ($p) => trim(html_entity_decode(strip_tags($p))))->filter()
        ->map(fn ($p) => ['title' => 'Before you travel', 'text' => $p])->values()->all();
    $pairs = [
        'good_to_know' => old('good_to_know', $package->good_to_know ?? $legacy),
    ];
@endphp

<ul class="nav nav-tabs tour-form-tabs mb-3" role="tablist">
    @foreach (['basic' => 'Basic details', 'overview' => 'Overview', 'gallery' => 'Gallery', 'seasons' => 'Seasons', 'tiers' => 'Tiers', 'details' => 'Itinerary & inclusions'] as $id => $label)
        <li class="nav-item {{ ($id === 'tiers' && ! $usesTiers) || ($id === 'details' && $usesTiers) ? 'd-none' : '' }}" data-nav="{{ $id }}" role="presentation">
            <button class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-{{ $id }}" type="button" role="tab">{{ $label }}</button>
        </li>
    @endforeach
</ul>

<div class="tab-content">

    {{-- BASIC DETAILS --}}
    <div class="tab-pane fade show active" id="tab-basic" role="tabpanel">
        <div class="row g-3">
            <div class="col-md-4" style="display:none;">
                <label class="form-label">Tour code</label>
                <input type="text" class="form-control tour-code-field" value="{{ $package->tour_code ?: 'Generated automatically on save' }}" readonly>
                <div class="form-text">Unique reference generated for this tour.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="tour_category_id" id="tour_category_id" class="form-select" required>
                    <option value="">Select category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" data-uses-tiers="{{ $category->usesTiers() ? 1 : 0 }}" data-layout="{{ \App\Support\TourCatalog::type($category) }}" @selected((string) old('tour_category_id', $package->tour_category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Subcategory</label>
                <select name="tour_subcategory_id" id="tour_subcategory_id" class="form-select" required>
                    <option value="">Select subcategory</option>
                    @foreach ($subcategories as $sub)
                        <option value="{{ $sub->id }}" @selected((string) old('tour_subcategory_id', $package->tour_subcategory_id) === (string) $sub->id)>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Package title</label>
                <input type="text" id="package_title" name="title" maxlength="255" class="form-control" value="{{ old('title', $package->title) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Slug</label>
                <input type="text"
                    name="slug"
                    id="package_slug"
                    class="form-control"
                    value="{{ old('slug', $package->slug) }}"
                    required>
                <small class="text-muted">Auto-generated from title. You can edit it manually.</small>
            </div>
            <div class="col-md-3">
                <label for="objective_id" class="form-label">Objective</label>
                <select name="objective_id" id="objective_id" class="form-select @error('objective_id') is-invalid @enderror">
                    <option value="">Select Objective</option>
                    @foreach($objectives as $objective)
                        <option value="{{ $objective->id }}" {{ old('objective_id', $package->objective_id) == $objective->id ? 'selected' : '' }}>{{ $objective->name }}
                        </option>
                    @endforeach
                </select>
                @error('objective_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Location</label>
                <input type="text" name="location" maxlength="400" class="form-control" value="{{ old('location', $package->location) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Days</label>
                <input type="number" min="1" name="days" class="form-control" value="{{ old('days', $package->days ?? 1) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Nights</label>
                <input type="number" min="0" name="nights" class="form-control" value="{{ old('nights', $package->nights ?? 0) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Default price per traveller</label>
                <input type="number" step="0.01" min="0" name="default_price" class="form-control" value="{{ old('default_price', $package->default_price) }}">
                <small class="text-muted">Fallback price. Filled automatically if left empty.</small>
            </div>
            <div class="col-md-12">
                <label class="form-label">Short description</label>
                <textarea name="short_description" rows="3" maxlength="1000" class="form-control">{{ old('short_description', $package->short_description) }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Cover image (listing card)</label>
                <input type="file" name="cover_image" class="form-control" accept="image/*">
                @if ($package->exists && $package->cover_image)
                    <img src="{{ asset($package->cover_image) }}" alt="" class="img-thumbnail mt-2" style="max-height:120px">
                @endif
            </div>
            <div class="col-md-6">
                <input type="hidden" name="is_senior_friendly" value="0">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_senior_friendly" value="1" id="is_senior_friendly" @checked(old('is_senior_friendly', $package->is_senior_friendly))>
                    <label class="form-check-label" for="is_senior_friendly">Senior / Elderly-Friendly</label>
                </div>
                <input type="hidden" name="is_featured" value="0">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured" @checked(old('is_featured', $package->is_featured))>
                    <label class="form-check-label" for="is_featured">Featured journey (homepage)</label>
                </div>
            </div>
            
        </div>
    </div>

    {{-- OVERVIEW --}}
    <div class="tab-pane fade" id="tab-overview" role="tabpanel">
        <label class="form-label">Headline</label>
        <input type="text" name="tagline" class="form-control mb-3" maxlength="500" value="{{ old('tagline', $package->tagline) }}"
               placeholder="Cool air, slow mornings and a landscape that rewards unhurried travel.">

        <label class="form-label">Overview text</label>
        <textarea name="overview" rows="8" class="form-control mb-1">{{ old('overview', $package->overview) }}</textarea>
        <p class="text-muted small mb-4">Leave a blank line between paragraphs.</p>

        <h6 data-text="factsTitle">Key facts</h6>
        <p class="text-muted small mb-2" data-text="factsHelp">Shown as a table under the overview. Duration is added automatically from days and nights.</p>
        <div id="facts-wrap">
            @foreach ($factsData as $i => $fact)
                @include('admin.tour.packages.partials.fact_row', ['i' => $i, 'fact' => $fact])
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" data-add="fact">Add fact</button>

        @foreach (['good_to_know' => ['Good to know', 'Shown in the "Good to know" section of the travel page.']] as $field => [$heading, $help])
            <h6 class="mt-4">{{ $heading }}</h6>
            <p class="text-muted small mb-2"><span data-text="knowHelp">{{ $help }}</span> Maximum 3.</p>
            <div id="{{ $field }}-wrap">
                @foreach ($pairs[$field] as $k => $row)
                    @include('admin.tour.packages.partials.pair_row', compact('field', 'k', 'row'))
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-pair="{{ $field }}">Add item</button>
            <template id="tpl-{{ $field }}">@include('admin.tour.packages.partials.pair_row', ['field' => $field, 'k' => '__K__', 'row' => []])</template>
        @endforeach

        <div data-only="wellness combo">
            <label class="form-label mt-4" data-text="noteTitle">Treatment note</label>
            <p class="text-muted small mb-2">Shown under the programme on the website. Leave empty to show the standard note.</p>
            <textarea name="treatment_note" rows="3" maxlength="1500" class="form-control">{{ old('treatment_note', $package->treatment_note) }}</textarea>
        </div>
    </div>

    {{-- GALLERY --}}
    <div class="tab-pane fade" id="tab-gallery" role="tabpanel">
        <label class="form-label">Add images (maximum 3)</label>
        <input type="file" name="gallery[]" class="form-control mb-1" accept="image/*" multiple>
        <p class="small text-muted mb-3" id="gallery-count"></p>

        @if ($package->exists && $package->images->isNotEmpty())
            <p class="mb-2">Current images. Tick one to delete it when you save.</p>
            <div class="row g-3">
                @foreach ($package->images as $image)
                    <div class="col-6 col-md-3 col-lg-2">
                        <div class="border rounded p-1 h-100">
                            <img src="{{ $image->url }}" alt="" class="img-fluid rounded mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="delete_images[]" value="{{ $image->id }}" id="img-{{ $image->id }}">
                                <label class="form-check-label" for="img-{{ $image->id }}">Delete</label>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- SEASONS --}}
    <div class="tab-pane fade" id="tab-seasons" role="tabpanel">
        <p class="text-muted {{ $usesTiers ? 'd-none' : '' }}" data-note="flat">
            The season price is the price per traveller for travel dates inside the range.
            Other dates use the default price. Seasons must not overlap.
        </p>
        <p class="text-muted {{ $usesTiers ? '' : 'd-none' }}" data-note="tiered">
            The season price is added to every tier price for travel dates inside the range.
            Seasons must not overlap.
        </p>
        <div id="seasons-wrap">
            @foreach ($seasonsData as $i => $season)
                @include('admin.tour.packages.partials.season_row', ['i' => $i, 'season' => $season])
            @endforeach
        </div>
        <button type="button" class="btn btn-outline-primary" data-add="season">Add season</button>
    </div>

    {{-- TIERS --}}
    <div class="tab-pane fade" id="tab-tiers" role="tabpanel">
        <fieldset id="tiers-fields" @disabled(! $usesTiers)>
        <div id="tiers-wrap">
            @foreach ($tiersData as $t => $tier)
                @include('admin.tour.packages.partials.tier_card', ['t' => $t, 'tier' => $tier])
            @endforeach
        </div>
        <button type="button" class="btn btn-outline-primary" data-add="tier">Add tier</button>
        </fieldset>
    </div>

    {{-- ITINERARY / INCLUDES / EXCLUDES (categories without tiers) --}}
    <div class="tab-pane fade" id="tab-details" role="tabpanel">
        <fieldset id="details-fields" @disabled($usesTiers)>
            <h6 data-text="daysTitle">Itinerary</h6>
            <p class="text-muted small mb-2" data-text="daysHelp"></p>
            <div id="pkg-itinerary-wrap">
                @foreach ($itinerariesData as $k => $day)
                    @include('admin.tour.packages.partials.itinerary_row', ['inputBase' => 'itineraries', 'k' => $k, 'day' => $day])
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary mb-4" data-add="pkg-itinerary">Add day</button>

            <div class="row">
                @foreach (['included' => $includedData, 'excluded' => $excludedData] as $field => $items)
                    <div class="col-md-6">
                        <h6>{{ ucfirst($field) }}</h6>
                        <div id="pkg-{{ $field }}-wrap">
                            @foreach ($items as $k => $value)
                                @include('admin.tour.packages.partials.item_row', ['inputBase' => $field, 'k' => $k, 'value' => $value])
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-add="pkg-{{ $field }}">Add {{ $field }} item</button>
                    </div>
                @endforeach
            </div>
        </fieldset>
    </div>
</div>

{{-- Row templates. Content of <template> is inert, so these inputs are never submitted. --}}
<template id="tpl-season">
    @include('admin.tour.packages.partials.season_row', ['i' => '__S__', 'season' => []])
</template>
<template id="tpl-fact">
    @include('admin.tour.packages.partials.fact_row', ['i' => '__F2__', 'fact' => []])
</template>
<template id="tpl-tier">
    @include('admin.tour.packages.partials.tier_card', ['t' => '__T__', 'tier' => $newTier])
</template>
<template id="tpl-pkg-itinerary">
    @include('admin.tour.packages.partials.itinerary_row', ['inputBase' => 'itineraries', 'k' => '__K__', 'day' => []])
</template>
<template id="tpl-pkg-included">
    @include('admin.tour.packages.partials.item_row', ['inputBase' => 'included', 'k' => '__K__', 'value' => ''])
</template>
<template id="tpl-pkg-excluded">
    @include('admin.tour.packages.partials.item_row', ['inputBase' => 'excluded', 'k' => '__K__', 'value' => ''])
</template>
<template id="tpl-itinerary">
    @include('admin.tour.packages.partials.itinerary_row', ['t' => '__T__', 'k' => '__K__', 'day' => []])
</template>
<template id="tpl-item">
    @include('admin.tour.packages.partials.item_row', ['t' => '__T__', 'field' => '__F__', 'k' => '__K__', 'value' => ''])
</template>


<script>
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // 1. DYNAMIC ROW ID
    // ==========================================

    let uid = 1000;

    const tpl = function (id) {
        const template = document.getElementById(id);
        return template ? template.innerHTML : '';
    };


    // ==========================================
    // 2. CATEGORY -> SUBCATEGORY DROPDOWN
    // ==========================================

    const categorySelect = document.getElementById('tour_category_id');
    const subSelect = document.getElementById('tour_subcategory_id');

    const subUrl = @json(
        route('admin.tour-categories.subcategories', ['category' => '__C__'])
    );

    const selectedSubcategoryId = @json(
        old('tour_subcategory_id', $package->tour_subcategory_id)
    );

    async function loadSubcategories(categoryId, selectedId = '') {

        if (!subSelect) return;

        subSelect.innerHTML =
            '<option value="">Loading subcategories...</option>';

        subSelect.disabled = true;

        if (!categoryId) {
            subSelect.innerHTML =
                '<option value="">Select category first</option>';

            return;
        }

        try {

            const url = subUrl.replace(
                '__C__',
                encodeURIComponent(categoryId)
            );

            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Unable to load subcategories');
            }

            const subcategories = await response.json();

            subSelect.innerHTML =
                '<option value="">Select subcategory</option>';

            if (!Array.isArray(subcategories) ||
                subcategories.length === 0) {

                subSelect.innerHTML =
                    '<option value="">No subcategories available</option>';

                return;
            }

            subcategories.forEach(function (sub) {

                const option = new Option(sub.name, sub.id);

                if (String(sub.id) === String(selectedId)) {
                    option.selected = true;
                }

                subSelect.add(option);

            });

        } catch (error) {

            console.error(error);

            subSelect.innerHTML =
                '<option value="">Unable to load subcategories</option>';

        } finally {

            subSelect.disabled = false;

        }
    }

    // Category changed
    if (categorySelect && subSelect) {

        categorySelect.addEventListener('change', function () {

            loadSubcategories(this.value);

        });

        // Load subcategories automatically on page load
        loadSubcategories(
            categorySelect.value,
            selectedSubcategoryId
        );

    }


    // ==========================================
    // 3. PACKAGE TITLE -> SLUG GENERATION
    // ==========================================

    const titleInput = document.getElementById('package_title');
    const slugInput = document.getElementById('package_slug');

    // A saved slug is a live URL: do not rewrite it when the title changes.
    let manuallyEdited = Boolean(slugInput && slugInput.value);

    function generateSlug(value) {

        return value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');

    }

    if (titleInput && slugInput) {

        slugInput.addEventListener('input', function () {

            manuallyEdited = true;

        });

        titleInput.addEventListener('input', function () {

            if (!manuallyEdited) {

                slugInput.value = generateSlug(
                    titleInput.value
                );

            }

        });

    }


    // ==========================================
    // 4. REMOVE DYNAMIC ROWS
    // ==========================================

    document.addEventListener('click', function (e) {

        const remove = e.target.closest('.remove-row');

        if (remove) {

            const target = remove.closest(
                '.season-row, .fact-row, .itinerary-row, .item-row, .tier-card'
            );

            if (
                target &&
                target.classList.contains('tier-card') &&
                document.querySelectorAll('.tier-card').length === 1
            ) {

                alert('A package needs at least one tier.');

                return;

            }

            if (target) {
                target.remove();
            }

            return;

        }


        // ==========================================
        // 5. ADD DYNAMIC ROWS
        // ==========================================

        const add = e.target.closest('[data-add]');

        if (!add) return;

        const type = add.dataset.add;


        // Add season
        if (type === 'season') {

            document.getElementById('seasons-wrap')
                .insertAdjacentHTML(
                    'beforeend',
                    tpl('tpl-season').replaceAll('__S__', uid++)
                );

            return;

        }


        // Add fact
        if (type === 'fact') {

            document.getElementById('facts-wrap')
                .insertAdjacentHTML(
                    'beforeend',
                    tpl('tpl-fact').replaceAll('__F2__', uid++)
                );

            return;

        }


        // Add tier
        if (type === 'tier') {

            document.getElementById('tiers-wrap')
                .insertAdjacentHTML(
                    'beforeend',
                    tpl('tpl-tier').replaceAll('__T__', uid++)
                );

            return;

        }


        // Itinerary / included / excluded of packages without tiers
        if (type.startsWith('pkg-')) {

            const wrap = document.getElementById(type + '-wrap');

            wrap.insertAdjacentHTML(
                'beforeend',
                tpl('tpl-' + type).replaceAll('__K__', uid++)
            );

            if (type === 'pkg-itinerary') {
                wrap.lastElementChild.querySelector('input[type="number"]').value = wrap.children.length;
            }

            return;

        }


        // ==========================================
        // 6. TIER CHILD ELEMENTS
        // ==========================================

        const card = add.closest('.tier-card');

        if (!card) return;

        const t = card.dataset.index;


        // Add itinerary
        if (type === 'itinerary') {

            const wrap = card.querySelector('.itinerary-wrap');

            wrap.insertAdjacentHTML(
                'beforeend',
                tpl('tpl-itinerary')
                    .replaceAll('__T__', t)
                    .replaceAll('__K__', uid++)
            );

            const lastRow = wrap.lastElementChild;

            const dayInput = lastRow.querySelector(
                'input[type="number"]'
            );

            if (dayInput) {
                dayInput.value = wrap.children.length;
            }

            return;

        }


        // Add included / excluded / highlights
        if (
            type === 'included' ||
            type === 'excluded' ||
            type === 'highlights'
        ) {

            const wrap = card.querySelector('.' + type + '-wrap');

            if (!wrap) return;

            wrap.insertAdjacentHTML(
                'beforeend',
                tpl('tpl-item')
                    .replaceAll('__T__', t)
                    .replaceAll('__F__', type)
                    .replaceAll('__K__', uid++)
            );

            return;

        }

    });


    // ==========================================
    // 7. CATEGORY -> TIERS OR ITINERARY TABS
    // ==========================================

    const tabButton = (id) => document.querySelector('.tour-form-tabs [data-bs-target="#tab-' + id + '"]');

    function applyCategoryLayout() {

        const option = categorySelect.selectedOptions[0];
        const tiered = !option || option.dataset.usesTiers !== '0';

        document.querySelector('[data-nav="tiers"]').classList.toggle('d-none', !tiered);
        document.querySelector('[data-nav="details"]').classList.toggle('d-none', tiered);
        document.querySelector('[data-note="tiered"]').classList.toggle('d-none', !tiered);
        document.querySelector('[data-note="flat"]').classList.toggle('d-none', tiered);

        // Disabled fields are not submitted
        document.getElementById('tiers-fields').disabled = !tiered;
        document.getElementById('details-fields').disabled = tiered;

        const label = tiered ? 'Season price (added)' : 'Season price';
        document.querySelectorAll('.season-price-label').forEach((el) => el.textContent = label);
        document.getElementById('tpl-season').content
            .querySelectorAll('.season-price-label').forEach((el) => el.textContent = label);

        const active = document.querySelector('.tour-form-tabs .nav-link.active');
        if (active && active.closest('.nav-item').classList.contains('d-none')) {
            tabButton('basic').click();
        }

    }

    categorySelect.addEventListener('change', applyCategoryLayout);
    applyCategoryLayout();


    // ==========================================
    // 8. URL HASH <-> ACTIVE TAB
    // ==========================================

    // Accepts both #gallery and #tab-gallery
    function openTabFromHash() {

        let id = window.location.hash.replace('#', '').replace(/^tab-/, '');

        if (!/^[a-z]+$/.test(id)) return;

        let button = tabButton(id);

        if (!button) return;

        // A Tiers link on a package without tiers (and the reverse)
        if (button.closest('.nav-item').classList.contains('d-none')) {
            button = tabButton(id === 'tiers' ? 'details' : 'tiers');
        }

        button.click();

    }

    document.querySelectorAll('.tour-form-tabs .nav-link').forEach(function (button) {
        button.addEventListener('shown.bs.tab', function () {
            history.replaceState(null, '', button.dataset.bsTarget.replace('#tab-', '#'));
        });
    });

    window.addEventListener('hashchange', openTabFromHash);
    openTabFromHash();


    // ==========================================
    // 9. END
    // ==========================================

});
</script>

@include('admin.tour.packages.partials.form_extras')
@include('admin.tour.packages.partials.category_layout')
