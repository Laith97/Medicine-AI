@extends('layouts.public')

@php
    $rawDocName = trim((string) $doctor->user->name);
    $doctorName = \Illuminate\Support\Str::startsWith(strtolower($rawDocName), ['dr.', 'dr ']) ? $rawDocName : 'Dr. ' . $rawDocName;
@endphp

@section('title', 'Reviews for ' . $doctorName . ' - MedCura AI')

@section('content')
@php
    $hasImg = $doctor->profile_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($doctor->profile_image);
    $avgRating = (float) ($ratingStats['average'] ?? 0);
    $totalReviews = (int) ($ratingStats['total'] ?? 0);
@endphp

<div class="gp-page">
    {{-- ==================== DARK HERO ==================== --}}
    <section class="gp-hero" aria-labelledby="reviewsHeading">
        <div class="gp-container">
            <a href="{{ route('doctors.show', $doctor) }}" class="gp-breadcrumb">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to Doctor Profile
            </a>

            <div class="gp-profile-hero">
                <div class="gp-profile-avatar" style="width:92px;height:92px;font-size:2rem;">
                    @if($hasImg)
                        <img src="{{ asset('storage/' . $doctor->profile_image) }}"
                             alt="{{ $doctor->user->name }}"
                             onerror="this.style.display='none'">
                    @else
                        <i class="fas fa-user-md"></i>
                    @endif
                </div>

                <div class="gp-profile-meta">
                    <span class="gp-pill gp-pill-dark" style="margin-bottom:10px;">
                        <i class="fas fa-stethoscope" style="color:#7DD3FC;"></i>
                        {{ $doctor->specialty->name ?? 'General Practice' }}
                    </span>
                    <h1 id="reviewsHeading">Patient Reviews &mdash; {{ $doctorName }}</h1>
                    <div class="gp-profile-tags">
                        <span class="gp-stars" aria-label="Rated {{ number_format($avgRating, 1) }} out of 5">
                            @for($i = 1; $i <= 5; $i++)
                                @if($i <= floor($avgRating))
                                    <i class="fas fa-star"></i>
                                @elseif($i - 0.5 <= $avgRating)
                                    <i class="fas fa-star-half-alt"></i>
                                @else
                                    <i class="far fa-star" style="color:#475569;"></i>
                                @endif
                            @endfor
                        </span>
                        <strong style="color:#FFFFFF;">{{ number_format($avgRating, 1) }} / 5</strong>
                        <span>&middot;</span>
                        <span>{{ $totalReviews }} {{ \Illuminate\Support\Str::plural('review', $totalReviews) }}</span>
                    </div>
                </div>

                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <a href="{{ route('appointments.create', $doctor) }}" class="lp-btn-rose lp-btn-lg">Book appointment</a>
                    <a href="{{ route('doctors.show', $doctor) }}" class="lp-btn-glass lp-btn-lg">View profile</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== CONTENT GRID ==================== --}}
    <section class="gp-section gp-section-soft">
        <div class="gp-container">
            <div class="gp-split">
                {{-- Left: Stats, Filters, Sort --}}
                <aside class="gp-sticky" style="display:flex;flex-direction:column;gap:18px;">
                    <div class="gp-card gp-card-pad">
                        <h2 class="gp-card-title" style="margin-bottom:16px;">Rating Breakdown</h2>

                        @if($totalReviews > 0)
                            <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:20px;">
                                @for($i = 5; $i >= 1; $i--)
                                    @php
                                        $count = $ratingStats['breakdown'][$i]['count'] ?? 0;
                                        $pct = $ratingStats['breakdown'][$i]['percentage'] ?? 0;
                                    @endphp
                                    <div class="gp-rating-bar-row">
                                        <span style="width:14px;font-weight:600;color:var(--lp-ink);">{{ $i }}</span>
                                        <i class="fas fa-star" style="color:#F59E0B;font-size:0.78rem;"></i>
                                        <div class="gp-rating-bar-track">
                                            <div class="gp-rating-bar-fill" style="width: {{ $pct }}%;"></div>
                                        </div>
                                        <span style="width:24px;text-align:right;font-weight:600;">{{ $count }}</span>
                                    </div>
                                @endfor
                            </div>

                            <div style="padding-top:16px;border-top:1px solid var(--lp-border-light);margin-bottom:18px;">
                                <h3 style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:var(--lp-muted);margin-bottom:10px;font-family:var(--lp-font-body);">Filter Reviews</h3>
                                <button type="button" onclick="filterReviews('all', this)" class="gp-filter-btn is-active">
                                    <span>All Reviews</span>
                                    <span>{{ $totalReviews }}</span>
                                </button>
                                @for($i = 5; $i >= 1; $i--)
                                    @if(($ratingStats['breakdown'][$i]['count'] ?? 0) > 0)
                                        <button type="button" onclick="filterReviews({{ $i }}, this)" class="gp-filter-btn">
                                            <span>{{ $i }} Stars</span>
                                            <span>{{ $ratingStats['breakdown'][$i]['count'] }}</span>
                                        </button>
                                    @endif
                                @endfor
                            </div>

                            <div style="padding-top:16px;border-top:1px solid var(--lp-border-light);">
                                <label for="sortBy" class="gp-label" style="margin-bottom:6px;">Sort By</label>
                                <select id="sortBy" onchange="sortReviews()" class="gp-select">
                                    <option value="latest">Most Recent</option>
                                    <option value="oldest">Oldest First</option>
                                    <option value="highest_rating">Highest Rating</option>
                                    <option value="lowest_rating">Lowest Rating</option>
                                </select>
                            </div>
                        @else
                            <p style="font-size:0.88rem;color:var(--lp-muted);text-align:center;padding:16px 0;">No reviews yet.</p>
                        @endif
                    </div>
                </aside>

                {{-- Right: Reviews List --}}
                <div class="gp-card gp-card-pad">
                    <div class="gp-card-head">
                        <h2 class="gp-card-title">Patient Feedback</h2>
                        <span class="gp-pill gp-pill-rose">{{ $totalReviews }} {{ \Illuminate\Support\Str::plural('Review', $totalReviews) }}</span>
                    </div>

                    <div id="reviews-container">
                        @if($reviews->count() > 0)
                            @foreach($reviews as $review)
                                <article class="gp-review-card review-item" data-rating="{{ $review->rating }}">
                                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
                                        <div>
                                            <div class="gp-stars" aria-label="Rated {{ $review->rating }} out of 5">
                                                @for($i = 1; $i <= 5; $i++)
                                                    @if($i <= $review->rating)
                                                        <i class="fas fa-star"></i>
                                                    @else
                                                        <i class="far fa-star star-off"></i>
                                                    @endif
                                                @endfor
                                            </div>
                                            <strong style="display:block;margin-top:6px;font-size:0.92rem;color:var(--lp-ink);">
                                                @if($review->is_anonymous)
                                                    Anonymous Patient
                                                @elseif($review->patient)
                                                    {{ $review->patient->name }}
                                                @else
                                                    {{ $review->guest_name ?? 'Guest Patient' }}
                                                @endif
                                            </strong>
                                            <span style="font-size:0.78rem;color:var(--lp-muted);">
                                                {{ $review->created_at->format('M j, Y') }} &middot; {{ $review->created_at->diffForHumans() }}
                                            </span>
                                        </div>

                                        @if($review->source === 'google')
                                            <span class="gp-pill gp-pill-cyan"><i class="fab fa-google"></i> Google</span>
                                        @else
                                            <span class="gp-pill gp-pill-rose"><i class="fas fa-hospital"></i> MedCura</span>
                                        @endif
                                    </div>

                                    @if($review->comment)
                                        <p style="font-size:0.92rem;color:#334155;line-height:1.65;margin-top:8px;">{{ $review->comment }}</p>
                                    @endif

                                    @if($review->appointment)
                                        <div style="margin-top:12px;padding-top:10px;border-top:1px solid #E2E8F0;font-size:0.79rem;color:var(--lp-muted);">
                                            <i class="fas fa-calendar-check" style="margin-right:5px;"></i>
                                            Appointment: {{ $review->appointment->appointment_date?->format('M j, Y g:i A') }}
                                        </div>
                                    @endif
                                </article>
                            @endforeach

                            @if($reviews->hasPages())
                                <div class="gp-pagination" style="margin-top:20px;">
                                    {{ $reviews->links('pagination::bootstrap-5') }}
                                </div>
                            @endif
                        @else
                            <div class="gp-empty-state" style="box-shadow:none;border:none;background:#F8FAFC;">
                                <div class="gp-empty-icon"><i class="fas fa-star"></i></div>
                                <h3>No Reviews Yet</h3>
                                <p>This doctor hasn't received any patient reviews yet.</p>
                                <a href="{{ route('doctors.show', $doctor) }}" class="gp-btn gp-btn-rose gp-btn-sm">View Doctor Profile</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
let currentFilter = 'all';
let currentSort = 'latest';

function filterReviews(rating, btn) {
    currentFilter = rating;
    loadReviews();

    document.querySelectorAll('.gp-filter-btn').forEach(function (b) {
        b.classList.remove('is-active');
    });
    if (btn) btn.classList.add('is-active');
}

function sortReviews() {
    currentSort = document.getElementById('sortBy').value;
    loadReviews();
}

function loadReviews() {
    var url = new URL('{{ route("doctors.reviews.ajax", $doctor) }}');
    if (currentFilter !== 'all') {
        url.searchParams.set('rating', currentFilter);
    }
    url.searchParams.set('sort_by', currentSort);

    fetch(url)
        .then(function (response) { return response.json(); })
        .then(function (data) {
            if (data.success) {
                updateReviewsContainer(data.reviews);
            }
        })
        .catch(function (error) { console.error('Error loading reviews:', error); });
}

function updateReviewsContainer(reviews) {
    var container = document.getElementById('reviews-container');
    if (!container) return;

    if (reviews.length === 0) {
        container.innerHTML = '<div class="gp-empty-state" style="box-shadow:none;border:none;background:#F8FAFC;">' +
            '<div class="gp-empty-icon"><i class="fas fa-star"></i></div>' +
            '<h3>No Reviews Found</h3>' +
            '<p>No reviews match your current filter.</p></div>';
        return;
    }

    var html = '';
    reviews.forEach(function (review) {
        var author = review.is_anonymous ? 'Anonymous Patient' : (review.patient ? review.patient.name : (review.guest_name || 'Guest Patient'));
        var sourcePill = review.source === 'google'
            ? '<span class="gp-pill gp-pill-cyan"><i class="fab fa-google"></i> Google</span>'
            : '<span class="gp-pill gp-pill-rose"><i class="fas fa-hospital"></i> MedCura</span>';
        var apptHtml = '';
        if (review.appointment) {
            var apptDate = review.appointment.appointment_date || review.appointment.appointment_time || '';
            apptHtml = '<div style="margin-top:12px;padding-top:10px;border-top:1px solid #E2E8F0;font-size:0.79rem;color:var(--lp-muted);">' +
                '<i class="fas fa-calendar-check" style="margin-right:5px;"></i> Appointment: ' + formatDate(apptDate) + '</div>';
        }
        html += '<article class="gp-review-card review-item" data-rating="' + review.rating + '">' +
            '<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:10px;">' +
            '<div><div class="gp-stars">' + generateStars(review.rating) + '</div>' +
            '<strong style="display:block;margin-top:6px;font-size:0.92rem;color:var(--lp-ink);">' + escapeHtml(author) + '</strong>' +
            '<span style="font-size:0.78rem;color:var(--lp-muted);">' + formatDate(review.created_at) + ' &middot; ' + formatRelativeTime(review.created_at) + '</span></div>' +
            sourcePill + '</div>' +
            (review.comment ? '<p style="font-size:0.92rem;color:#334155;line-height:1.65;margin-top:8px;">' + escapeHtml(review.comment) + '</p>' : '') +
            apptHtml + '</article>';
    });

    container.innerHTML = html;
}

function escapeHtml(str) {
    var div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}

function generateStars(rating) {
    var stars = '';
    for (var i = 1; i <= 5; i++) {
        stars += i <= rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star star-off"></i>';
    }
    return stars;
}

function formatDate(dateString) {
    if (!dateString) return '';
    var d = new Date(dateString);
    if (isNaN(d.getTime())) return dateString;
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function formatRelativeTime(dateString) {
    var date = new Date(dateString);
    var now = new Date();
    var diffInSeconds = Math.floor((now - date) / 1000);
    if (diffInSeconds < 60) return 'just now';
    if (diffInSeconds < 3600) return Math.floor(diffInSeconds / 60) + ' minutes ago';
    if (diffInSeconds < 86400) return Math.floor(diffInSeconds / 3600) + ' hours ago';
    if (diffInSeconds < 2592000) return Math.floor(diffInSeconds / 86400) + ' days ago';
    if (diffInSeconds < 31536000) return Math.floor(diffInSeconds / 2592000) + ' months ago';
    return Math.floor(diffInSeconds / 31536000) + ' years ago';
}
</script>
@endpush
