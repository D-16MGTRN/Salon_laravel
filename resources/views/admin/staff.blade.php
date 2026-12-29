@extends('layouts.admin')

@section('title', 'Staff')
@section('topbar', 'Staff')
@section('content')
<div class="staff-page">
    <x-page-heading title="Our team" subtitle="Add staff, update their details, or archive people who are no longer available.">
        <button class="btn btn-salon" data-bs-toggle="modal" data-bs-target="#addStaffModal"><i class="bi bi-person-plus"></i> Add staff member</button>
    </x-page-heading>
    <nav class="page-tabs" aria-label="Staff list">
        <a href="{{ route('admin.staff') }}" @class(['choice-filter', 'is-active' => ! $showArchived]) @if (! $showArchived) aria-current="page" @endif>Active</a>
        <a href="{{ route('admin.staff', ['tab' => 'archived']) }}" @class(['choice-filter', 'is-active' => $showArchived]) @if ($showArchived) aria-current="page" @endif>Archived</a>
    </nav>
    <section class="content-card">
        @forelse ($staff as $member)
            <article class="staff-row">
                <div class="staff-person">
                    @if ($member->image_path)
                        <img class="staff-photo" src="{{ asset('storage/'.$member->image_path) }}" alt="">
                    @else
                        <span class="staff-photo">{{ strtoupper(substr($member->name, 0, 1)) }}</span>
                    @endif
                    <div><h2>{{ $member->name }}</h2><small>Joined {{ $member->created_at->format('M j, Y') }}</small>
                        <div class="staff-specialties">
                            @forelse ($member->staffRoles as $specialty)
                                <span class="category-pill">{{ $specialty->role_name }}</span>
                            @empty
                                <small><i class="bi bi-exclamation-triangle"></i> No specialty yet. Click Edit to add one.</small>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="staff-contact">
                    <span><i class="bi bi-envelope" aria-hidden="true"></i> {{ $member->email }}</span>
                    <span><i class="bi bi-telephone" aria-hidden="true"></i> {{ $member->phone ?: 'No phone number' }}</span>
                </div>
                <div class="staff-actions">
                    @if ($showArchived)
                        <form method="POST" action="{{ route('admin.staff.restore', $member) }}">@csrf
                            <button type="submit" class="btn btn-outline-salon"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                        </form>
                    @else
                        <a href="{{ route('admin.schedules') }}#staff-schedule-{{ $member->id }}" class="btn btn-outline-salon"><i class="bi bi-calendar3"></i> Schedule</a>
                        <button type="button" class="btn btn-outline-salon" data-bs-toggle="modal" data-bs-target="#editStaffModal-{{ $member->id }}"><i class="bi bi-pencil"></i> Edit</button>
                        <form method="POST" action="{{ route('admin.staff.archive', $member) }}" data-confirm="Archive {{ $member->name }}? They can no longer sign in or be booked.{{ $upcomingCounts[$member->id] ? ' They still have '.$upcomingCounts[$member->id].' upcoming '.Str::plural('booking', $upcomingCounts[$member->id]).', which you should check.' : '' }}" data-confirm-label="Archive">@csrf
                            <button type="submit" class="btn btn-outline-muted" data-danger><i class="bi bi-archive"></i> Archive</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            @if ($showArchived)
                <x-empty-state icon="bi-archive" title="No archived staff" message="People you archive are kept here, and you can restore them." />
            @else
                <x-empty-state icon="bi-people" title="No team members yet" message="Create a staff account to start assigning appointments." />
            @endif
        @endforelse
        @if ($staff->hasPages())
            <div class="pagination-wrap">{{ $staff->links() }}</div>
        @endif
    </section>

    @foreach ($staff as $member)
        @php $isRetry = old('form') === 'edit-'.$member->id; @endphp
        <div class="modal fade" id="editStaffModal-{{ $member->id }}" tabindex="-1" aria-labelledby="editStaffTitle-{{ $member->id }}" aria-hidden="true" @if ($isRetry && $errors->any()) data-open-on-load @endif>
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content salon-modal">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title" id="editStaffTitle-{{ $member->id }}">Edit {{ $member->name }}</h2>
                            <p>Update their photo, contact details, specialties or password.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if ($isRetry && $errors->any())
                            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                        @endif
                        <form class="staff-photo-form" method="POST" action="{{ route('admin.staff.image', $member) }}" enctype="multipart/form-data">@csrf
                            <input type="hidden" name="form" value="edit-{{ $member->id }}">
                            @if ($member->image_path)
                                <img class="staff-photo" src="{{ asset('storage/'.$member->image_path) }}" alt="{{ $member->name }}">
                            @else
                                <span class="staff-photo">{{ strtoupper(substr($member->name, 0, 1)) }}</span>
                            @endif
                            <div>
                                <div class="photo-actions">
                                    <label class="btn btn-outline-salon photo-picker"><i class="bi bi-camera"></i> {{ $member->image_path ? 'Change photo' : 'Add photo' }}
                                        <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="visually-hidden" data-photo-form>
                                    </label>
                                    @if ($member->image_path)
                                        <button type="button" class="btn btn-outline-muted" data-photo-remove data-remove-url="{{ route('admin.staff.image.remove', $member) }}" data-csrf="{{ csrf_token() }}">Remove photo</button>
                                    @endif
                                </div>
                                <small>A new photo is saved right away.</small>
                            </div>
                        </form>
                        <form id="editStaffForm-{{ $member->id }}" method="POST" action="{{ route('admin.staff.update', $member) }}">@csrf @method('PUT')
                            <input type="hidden" name="form" value="edit-{{ $member->id }}">
                            <label class="form-label" for="edit-name-{{ $member->id }}">Full name</label>
                            <input id="edit-name-{{ $member->id }}" class="form-control" name="name" value="{{ $isRetry ? old('name', $member->name) : $member->name }}" maxlength="120" required>
                            <label class="form-label mt-3" for="edit-email-{{ $member->id }}">Email address</label>
                            <input id="edit-email-{{ $member->id }}" class="form-control" type="email" name="email" value="{{ $isRetry ? old('email', $member->email) : $member->email }}" required>
                            <label class="form-label mt-3" for="edit-phone-{{ $member->id }}">Phone (optional)</label>
                            <input id="edit-phone-{{ $member->id }}" class="form-control" type="tel" name="phone" value="{{ $isRetry ? old('phone', $member->phone) : $member->phone }}" maxlength="30">
                            <x-specialty-picker :specialties="$specialties" :selected="$isRetry ? old('specialties', []) : $member->staffRoles->modelKeys()" />
                            <label class="form-label mt-3" for="edit-password-{{ $member->id }}">New password (leave blank to keep the current one)</label>
                            <x-password-input name="password" id="edit-password-{{ $member->id }}" autocomplete="new-password" minlength="8" />
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" form="editStaffForm-{{ $member->id }}" class="btn btn-salon">Save changes</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    @php $isAddRetry = old('form') === 'add'; @endphp
    <div class="modal fade" id="addStaffModal" tabindex="-1" aria-labelledby="addStaffTitle" aria-hidden="true" @if ($isAddRetry && $errors->any()) data-open-on-load @endif>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content salon-modal" method="POST" action="{{ route('admin.staff.store') }}" enctype="multipart/form-data">@csrf
                <input type="hidden" name="form" value="add">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title" id="addStaffTitle">Add a team member</h2>
                        <p>They can log in with this email and password. Their hours start as Monday to Friday during salon hours.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if ($isAddRetry && $errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif
                    <label class="form-label" for="staff-name">Full name</label>
                    <input id="staff-name" class="form-control" name="name" value="{{ $isAddRetry ? old('name') : '' }}" maxlength="120" required>
                    <label class="form-label mt-3" for="staff-email">Email address</label>
                    <input id="staff-email" class="form-control" type="email" name="email" value="{{ $isAddRetry ? old('email') : '' }}" required>
                    <label class="form-label mt-3" for="staff-phone">Phone (optional)</label>
                    <input id="staff-phone" class="form-control" type="tel" name="phone" value="{{ $isAddRetry ? old('phone') : '' }}" maxlength="30">
                    <x-specialty-picker :specialties="$specialties" :selected="$isAddRetry ? old('specialties', []) : []" />
                    <label class="form-label mt-3" for="staff-password">Temporary password (at least 8 characters)</label>
                    <x-password-input name="password" id="staff-password" autocomplete="new-password" minlength="8" required />
                    <label class="form-label mt-3" for="staff-image">Photo (optional)</label>
                    <input id="staff-image" class="form-control" type="file" name="image" accept="image/png,image/jpeg,image/webp">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-salon">Create account</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('partials.photo-actions')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const reopen = document.querySelector('[data-open-on-load]');
            if (reopen) { bootstrap.Modal.getOrCreateInstance(reopen).show(); }
        });
    </script>
@endpush
