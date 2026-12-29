@extends('layouts.public')

@section('title', 'Find a Doctor - MedCura AI')

@section('content')
<div class="gp-page">
    {{-- ==================== DARK HERO WITH SEARCH & FILTERS ==================== --}}
    <section class="gp-hero" aria-labelledby="doctorsHeroHeading">
        <div class="gp-container">
            <div class="gp-hero-centered" style="max-width:860px;">
                <div class="gp-hero-badge">
                    <span class="gp-hero-badge-dot" aria-hidden="true"></span>
                    Verified Doctors &middot; Instant Online Booking
                </div>
                <h1 id="doctorsHeroHeading">
                    Find your <span class="gp-gradient-text">doctor.</span>
                </h1>
                <p class="gp-hero-sub">
                    Verified healthcare professionals, transparent profiles, live availability, and effortless online booking.
                </p>
            </div>

            <div class="gp-search-shell" style="max-width:900px;margin-inline:auto;">
                <form id="doctorFilterForm" method="GET" action="{{ route('doctors.index') }}">
                    <div class="gp-search-row">
                        <span class="gp-search-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        </span>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Search by doctor name, specialty, or condition..."
                               aria-label="Search doctors">
                        <button type="submit" class="gp-btn gp-btn-rose" style="padding:10px 20px;">
                            Search
                        </button>
                    </div>

                    <div class="gp-filter-bar">
                        <select name="specialty" class="gp-filter-select" onchange="this.form.submit()" aria-label="Filter by specialty">
                            <option value="">All specialties</option>
                            @foreach($specialties as $s)
                                <option value="{{ $s->id }}" {{ request('specialty') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>

                        <select name="city" class="gp-filter-select" onchange="this.form.submit()" aria-label="Filter by city">
                            <option value="">All cities</option>
                            @foreach($cities as $c)
                                <option value="{{ $c }}" {{ request('city') == $c ? 'selected' : '' }}>{{ $c }}</option>
                            @endforeach
                        </select>

                        <select name="language" class="gp-filter-select" onchange="this.form.submit()" aria-label="Filter by language">
                            <option value="">Any language</option>
                            @foreach($languages as $l)
                                <option value="{{ $l }}" {{ request('language') == $l ? 'selected' : '' }}>{{ $l }}</option>
                            @endforeach
                        </select>

                        <select name="min_rating" class="gp-filter-select" onchange="this.form.submit()" aria-label="Filter by rating">
                            <option value="">Any rating</option>
                            <option value="4" {{ request('min_rating') == '4' ? 'selected' : '' }}>4+ &#9733;</option>
                            <option value="4.5" {{ request('min_rating') == '4.5' ? 'selected' : '' }}>4.5+ &#9733;</option>
                        </select>

                        @if(request()->hasAny(['search', 'specialty', 'city', 'language', 'min_rating']))
                            <a href="{{ route('doctors.index') }}" class="gp-filter-clear">
                                &times; Clear filters
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </section>

    {{-- ==================== DOCTOR CARDS GRID ==================== --}}
    <section class="gp-section gp-section-soft" aria-label="Doctors directory results">
        <div class="gp-container">
            <div class="gp-toolbar">
                <span>
                    Showing <strong>{{ $doctors->firstItem() ?? 0 }}&ndash;{{ $doctors->lastItem() ?? 0 }}</strong>
                    of <strong>{{ $doctors->total() }}</strong> {{ \Illuminate\Support\Str::plural('doctor', $doctors->total()) }}
                </span>

                <div style="display:flex;align-items:center;gap:8px;">
                    <label for="sort_by" style="font-size:0.82rem;font-weight:600;color:var(--lp-muted);">Sort by:</label>
                    <select id="sort_by"
                            name="sort_by"
                            form="doctorFilterForm"
                            class="gp-select"
                            style="padding:8px 34px 8px 12px;font-size:0.83rem;width:auto;"
                            onchange="document.getElementById('doctorFilterForm').submit()">
                        <option value="average_rating" {{ request('sort_by', 'average_rating') == 'average_rating' ? 'selected' : '' }}>Top rated</option>
                        <option value="rating" {{ request('sort_by') == 'rating' ? 'selected' : '' }}>Highest rating</option>
                        <option value="name" {{ request('sort_by') == 'name' ? 'selected' : '' }}>Name (A&ndash;Z)</option>
                        <option value="reviews" {{ request('sort_by') == 'reviews' ? 'selected' : '' }}>Most reviews</option>
                    </select>
                </div>
            </div>

            @if($doctors->count() > 0)
                <div class="gp-grid gp-grid-3">
                    @foreach($doctors as $doctor)
                        @php
                            $hasImg = $doctor->profile_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($doctor->profile_image);
                            $avgRating = (float) ($doctor->average_rating ?? 0);
                            $reviewCount = (int) ($doctor->total_reviews ?? 0);
                            $rawDocName = trim((string) $doctor->user->name);
                            $doctorName = \Illuminate\Support\Str::startsWith(strtolower($rawDocName), ['dr.', 'dr ']) ? $rawDocName : 'Dr. ' . $rawDocName;
                        @endphp
                        <article class="gp-doc-card">
                            <div class="gp-doc-card-top">
                                <div class="gp-doc-avatar">
                                    @if($hasImg)
                                        <img src="{{ asset('storage/' . $doctor->profile_image) }}"
                                             alt="{{ $doctor->user->name }}"
                                             onerror="this.style.display='none';document.getElementById('fallback-{{ $doctor->id }}').style.display='inline-flex'">
                                        <span id="fallback-{{ $doctor->id }}" style="display:none;align-items:center;justify-content:center;width:100%;height:100%;">
                                            <i class="fas fa-user-md"></i>
                                        </span>
                                    @else
                                        <i class="fas fa-user-md"></i>
                                    @endif
                                </div>
                                @if($doctor->is_verified)
                                    <span class="gp-pill gp-pill-emerald" style="margin-bottom:10px;">
                                        <i class="fas fa-check-circle"></i> Verified
                                    </span>
                                @endif
                            </div>

                            <div class="gp-doc-card-body">
                                <h2 class="gp-doc-name">{{ $doctorName }}</h2>
                                <p class="gp-doc-spec">{{ $doctor->specialty->name ?? 'General Practice' }}</p>

                                <div style="margin-top:8px;display:flex;align-items:center;justify-content:center;gap:6px;font-size:0.79rem;color:var(--lp-muted);">
                                    <span class="gp-stars" aria-label="Rated {{ number_format($avgRating, 1) }} out of 5">
                                        @for($i = 1; $i <= 5; $i++)
                                            @if($i <= floor($avgRating))
                                                <i class="fas fa-star"></i>
                                            @elseif($i - 0.5 <= $avgRating)
                                                <i class="fas fa-star-half-alt"></i>
                                            @else
                                                <i class="far fa-star star-off"></i>
                                            @endif
                                        @endfor
                                    </span>
                                    <span>{{ number_format($avgRating, 1) }} &middot; {{ $reviewCount }} {{ \Illuminate\Support\Str::plural('review', $reviewCount) }}</span>
                                </div>

                                <div class="gp-doc-meta-list">
                                    @if($doctor->city || $doctor->state)
                                        <div style="display:inline-flex;align-items:center;gap:6px;">
                                            <i class="fas fa-map-marker-alt" style="color:#94A3B8;"></i>
                                            {{ trim(($doctor->city ?? '') . ', ' . ($doctor->state ?? ''), ', ') }}
                                        </div>
                                    @endif
                                    @if($doctor->appointment_duration)
                                        <div style="display:inline-flex;align-items:center;gap:6px;">
                                            <i class="far fa-clock" style="color:#94A3B8;"></i>
                                            {{ $doctor->appointment_duration }} min visits
                                        </div>
                                    @endif
                                </div>

                                @if($doctor->languages && count($doctor->languages))
                                    <div class="gp-doc-langs">
                                        @foreach(array_slice($doctor->languages, 0, 3) as $lang)
                                            <span class="gp-pill gp-pill-slate">{{ $lang }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="gp-doc-card-foot">
                                <a href="{{ route('doctors.show', $doctor) }}" class="gp-btn gp-btn-dark gp-btn-sm gp-btn-block">
                                    View profile
                                </a>
                                <a href="{{ route('appointments.create', $doctor) }}" class="gp-btn gp-btn-rose gp-btn-sm gp-btn-block">
                                    Book now
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($doctors->hasPages())
                    <div class="gp-pagination">
                        {{ $doctors->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @else
                <div class="gp-empty-state">
                    <div class="gp-empty-icon"><i class="fas fa-user-md"></i></div>
                    <h3>No doctors match your filters</h3>
                    <p>Try broadening your search or clearing active filters to see more verified professionals.</p>
                    <a href="{{ route('doctors.index') }}" class="gp-btn gp-btn-rose">Reset filters</a>
                </div>
            @endif

            {{-- Patient Portal Prompt --}}
            <div class="gp-card-dark" style="margin-top:40px;padding:26px 28px;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;">
                <div>
                    <h3 style="font-size:1.1rem;color:#FFFFFF;margin-bottom:4px;">Already booked an appointment as a guest?</h3>
                    <p style="font-size:0.86rem;color:#94A3B8;">Look up your booking with your email address to view details, cancel, or leave a review.</p>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <a href="{{ route('appointments.guest.lookup') }}" class="gp-btn gp-btn-glass gp-btn-sm">Manage my booking</a>
                    <a href="{{ route('login') }}" class="gp-btn gp-btn-rose gp-btn-sm">Patient sign in</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
