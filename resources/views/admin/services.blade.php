@extends('layouts.admin')

@section('title', 'Services')
@section('topbar', 'Services')
@section('content')
    <x-page-heading title="Services" subtitle="Manage the treatments and prices available at your salon.">
        <button class="btn btn-salon" data-bs-toggle="modal" data-bs-target="#addServiceModal"><i class="bi bi-plus-lg"></i> Add service</button>
    </x-page-heading>
    @if ($errors->any() && old('form') === null)
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <nav class="page-tabs" aria-label="Service views">
        @foreach (['active' => 'Services', 'archived' => 'Archived', 'prices' => 'Price record'] as $key => $label)
            <a href="{{ route('admin.services', $key === 'active' ? [] : ['tab' => $key]) }}" @class(['choice-filter', 'is-active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'prices')
        <form class="price-filter" method="GET" action="{{ route('admin.services') }}">
            <input type="hidden" name="tab" value="prices">
            <label class="form-label" for="price-service">Service</label>
            <select class="form-select" id="price-service" name="service" onchange="this.form.submit()">
                <option value="">All services</option>
                @foreach ($serviceOptions as $id => $name)
                    <option value="{{ $id }}" @selected(request()->integer('service') === $id)>{{ $name }}</option>
                @endforeach
            </select>
        </form>
        @forelse ($services as $service)
            <section class="content-card price-card">
                <div class="section-heading">
                    <div><h2>{{ $service->name }}</h2><p>{{ $service->category }}{{ $service->is_active ? '' : ' · Archived' }}</p></div>
                    <strong class="price-current">₱{{ number_format($service->price, 2) }}</strong>
                </div>
                <div class="table-responsive"><table class="table salon-table align-middle mb-0"><thead><tr><th>PRICE</th><th>CHANGE</th><th>FROM</th><th>UNTIL</th><th>CHANGED BY</th></tr></thead><tbody>
                    @foreach ($service->prices->reverse() as $index => $entry)
                        @php
                            $earlier = $service->prices->get($index - 1);
                            $later = $service->prices->get($index + 1);
                            $difference = $earlier ? (float) $entry->price - (float) $earlier->price : null;
                        @endphp
                        <tr>
                            <td class="fw-semibold">₱{{ number_format($entry->price, 2) }}</td>
                            <td>
                                @if ($difference === null)
                                    <span class="text-muted">First price</span>
                                @else
                                    <span class="price-change {{ $difference > 0 ? 'is-up' : 'is-down' }}"><i class="bi bi-arrow-{{ $difference > 0 ? 'up' : 'down' }}"></i> ₱{{ number_format(abs($difference), 2) }}</span>
                                @endif
                            </td>
                            <td>{{ $entry->created_at?->format('M j, Y · g:i A') ?? '—' }}</td>
                            <td>
                                @if ($later)
                                    {{ $later->created_at->format('M j, Y · g:i A') }}
                                @else
                                    <span class="status-badge status-confirmed">Current</span>
                                @endif
                            </td>
                            <td>{{ $entry->editor?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody></table></div>
            </section>
        @empty
            <section class="content-card"><x-empty-state icon="bi-cash-coin" title="No prices recorded" message="Each service's prices appear here." /></section>
        @endforelse
        <div class="pagination-wrap">{{ $services->links() }}</div>
    @else
        <section class="content-card" data-filterable>
            <div class="table-responsive"><table class="table salon-table align-middle mb-0"><thead><tr><th>SERVICE</th><th>CATEGORY</th><th>DURATION</th><th>PRICE</th><th>PHOTO</th><th>ACTION</th></tr></thead><tbody>
                @forelse ($services as $service)
                    <tr>
                        <td>
                            <div class="person-cell">
                                @if ($service->image_path)
                                    <img class="table-photo" src="{{ asset('storage/'.$service->image_path) }}" alt="{{ $service->name }}">
                                @else
                                    <span class="avatar avatar-soft"><i class="bi bi-scissors"></i></span>
                                @endif
                                <div>
                                    <div class="table-title">{{ $service->name }}</div>
                                    <div class="table-subtitle">{{ $service->description }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="category-pill">{{ $service->category }}</span></td>
                        <td>{{ $service->duration_minutes }} min</td>
                        <td class="fw-semibold">₱{{ number_format($service->price, 2) }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.services.image', $service) }}" enctype="multipart/form-data">@csrf
                                <div class="photo-actions">
                                    <label class="btn btn-sm btn-outline-salon">
                                        <i class="bi bi-camera me-1"></i> {{ $service->image_path ? 'Change' : 'Add photo' }}
                                        <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="photo-input" hidden data-photo-form>
                                    </label>
                                    @if ($service->image_path)
                                        <button type="button" class="btn btn-sm btn-outline-muted" data-photo-remove data-remove-url="{{ route('admin.services.image.remove', $service) }}" data-csrf="{{ csrf_token() }}" aria-label="Remove photo"><i class="bi bi-trash"></i></button>
                                    @endif
                                </div>
                            </form>
                        </td>
                        <td>
                            <div class="row-actions">
                                <button type="button" class="btn btn-icon is-view" data-bs-toggle="modal" data-bs-target="#editServiceModal-{{ $service->id }}" title="Edit" aria-label="Edit {{ $service->name }}"><i class="bi bi-pencil" aria-hidden="true"></i></button>
                                <a class="btn btn-icon is-view" href="{{ route('admin.services', ['tab' => 'prices', 'service' => $service->id]) }}" title="Past prices" aria-label="Past prices of {{ $service->name }}"><i class="bi bi-clock-history" aria-hidden="true"></i></a>
                                @if ($service->is_active)
                                    <form method="POST" action="{{ route('admin.services.archive', $service) }}" data-confirm="Archive {{ $service->name }}? Customers can no longer book it. Existing bookings stay." data-confirm-label="Archive">@csrf
                                        <button type="submit" class="btn btn-icon is-danger" title="Archive" aria-label="Archive {{ $service->name }}"><i class="bi bi-archive" aria-hidden="true"></i></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.services.restore', $service) }}">@csrf
                                        <button type="submit" class="btn btn-icon is-success" title="Restore" aria-label="Restore {{ $service->name }}"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">
                        @if ($tab === 'archived')
                            <x-empty-state icon="bi-archive" title="No archived services" message="Services you archive are kept here, and you can restore them." />
                        @else
                            <x-empty-state icon="bi-scissors" title="No services added" message="Add your first salon service to get started." />
                        @endif
                    </td></tr>
                @endforelse
            </tbody></table></div>
            <div class="pagination-wrap">{{ $services->links() }}</div>
        </section>

        @foreach ($services as $service)
            @php
                $isRetry = old('form') === 'edit-'.$service->id;
                $value = fn (string $field) => $isRetry ? old($field) : $service->{$field};
            @endphp
            <div class="modal fade" id="editServiceModal-{{ $service->id }}" tabindex="-1" aria-labelledby="editServiceTitle-{{ $service->id }}" aria-hidden="true" @if ($isRetry && $errors->any()) data-open-on-load @endif>
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <form class="modal-content salon-modal" method="POST" action="{{ route('admin.services.update', $service) }}">@csrf @method('PUT')
                        <input type="hidden" name="form" value="edit-{{ $service->id }}">
                        <div class="modal-header">
                            <div>
                                <h2 class="modal-title" id="editServiceTitle-{{ $service->id }}">Edit {{ $service->name }}</h2>
                                <p>A new price applies to new bookings. The old one is kept in the price record.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isRetry && $errors->any())
                                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                            @endif
                            <label class="form-label" for="edit-service-name-{{ $service->id }}">Service name</label>
                            <input id="edit-service-name-{{ $service->id }}" class="form-control" name="name" value="{{ $value('name') }}" required maxlength="120">
                            <div class="row">
                                <div class="col-sm-6">
                                    <label class="form-label mt-3" for="edit-service-category-{{ $service->id }}">Category</label>
                                    <select id="edit-service-category-{{ $service->id }}" class="form-select" name="category" required>
                                        @foreach ($categories as $category)
                                            <option @selected($value('category') === $category)>{{ $category }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label mt-3" for="edit-service-duration-{{ $service->id }}">Duration (minutes)</label>
                                    <input id="edit-service-duration-{{ $service->id }}" class="form-control" type="number" name="duration_minutes" min="10" max="480" value="{{ $value('duration_minutes') }}" required>
                                </div>
                            </div>
                            <label class="form-label mt-3" for="edit-service-price-{{ $service->id }}">Price (₱)</label>
                            <input id="edit-service-price-{{ $service->id }}" class="form-control" type="number" name="price" min="0" step="0.01" value="{{ $value('price') }}" required>
                            <label class="form-label mt-3" for="edit-service-description-{{ $service->id }}">Description <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea id="edit-service-description-{{ $service->id }}" class="form-control" name="description" rows="3" maxlength="1000">{{ $value('description') }}</textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-salon">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
    <div class="modal fade" id="addServiceModal" tabindex="-1" aria-labelledby="addServiceTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content salon-modal">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title" id="addServiceTitle">Add a service</h2>
                        <p>Enter the details for this salon treatment.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('admin.services.store') }}" enctype="multipart/form-data">@csrf
                    <input type="hidden" name="form" value="add">
                    <div class="modal-body">
                        <label class="form-label" for="service-name">Service name</label>
                        <input id="service-name" class="form-control" name="name" value="{{ old('name') }}" required maxlength="120">
                        <div class="row">
                            <div class="col-sm-6">
                                <label class="form-label mt-3" for="service-category">Category</label>
                                <select id="service-category" class="form-select" name="category" required>
                                    @foreach ($categories as $category)
                                        <option @selected(old('category') === $category)>{{ $category }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label mt-3" for="service-duration">Duration (minutes)</label>
                                <input id="service-duration" class="form-control" type="number" name="duration_minutes" min="10" max="480" value="{{ old('duration_minutes', 60) }}" required>
                            </div>
                        </div>
                        <label class="form-label mt-3" for="service-price">Price (₱)</label>
                        <input id="service-price" class="form-control" type="number" name="price" min="0" step="0.01" value="{{ old('price') }}" required>
                        <label class="form-label mt-3" for="service-description">Description <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea id="service-description" class="form-control" name="description" rows="3" maxlength="1000">{{ old('description') }}</textarea>
                        <label class="form-label mt-3" for="service-image">Photo <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="service-image" class="form-control @error('image') is-invalid @enderror" type="file" name="image" accept="image/png,image/jpeg,image/webp">
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if (old('form') === 'add' && $errors->any())<div class="form-error mt-3">{{ $errors->first() }}</div>@endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-salon">Save service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const reopen = {{ Js::from(old('form') === 'add' && $errors->any()) }} ? document.getElementById('addServiceModal') : document.querySelector('[data-open-on-load]');
            if (reopen) { bootstrap.Modal.getOrCreateInstance(reopen).show(); }
        });
    </script>
@endsection

@push('scripts')
    @include('partials.photo-actions')
@endpush
