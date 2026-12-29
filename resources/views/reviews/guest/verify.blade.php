@extends('master')

@section('title', 'Verify Your Review')

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-md p-8">
            <div class="text-center mb-6">
                <i class="fas fa-shield-alt text-primary-600 text-4xl mb-3"></i>
                <h1 class="text-2xl font-bold text-gray-900 mb-2">Verify Your Review</h1>
                <p class="text-gray-600">
                    Confirm your email to publish your review for Dr. {{ $review->doctor?->user?->name ?? 'your doctor' }}.
                </p>
            </div>

            @if(session('success'))
                <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 mb-6">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                </div>
            @endif

            @if($review->is_approved || $review->is_verified)
                <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 mb-6">
                    <i class="fas fa-check-circle mr-2"></i>
                    This review is already verified and published.
                </div>
                <div class="text-center">
                    <a href="{{ route('doctors.show', $review->doctor_id) }}"
                       class="inline-block bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 transition-colors font-medium">
                        View Doctor Profile
                    </a>
                </div>
            @else
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-semibold text-gray-900">Rating</span>
                        <span class="text-yellow-500">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fas fa-star {{ $i <= (int) $review->rating ? '' : 'opacity-30' }}"></i>
                            @endfor
                        </span>
                    </div>
                    @if($review->comment)
                        <p class="text-gray-700 mb-0">"{{ $review->comment }}"</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('reviews.guest.verify.token', $review->id) }}">
                    @csrf
                    <input type="hidden" name="email" value="{{ old('email', request('email', $review->guest_email)) }}">

                    <div class="mb-4">
                        <label for="token" class="block text-sm font-medium text-gray-700 mb-2">
                            Verification Token
                        </label>
                        <input type="text" name="token" id="token" value="{{ old('token') }}" required
                               class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary-500"
                               placeholder="Enter the verification token from your email">
                        @error('token')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        @error('email')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="w-full bg-primary-600 text-white py-3 px-6 rounded-lg hover:bg-primary-700 transition-colors font-medium">
                        <i class="fas fa-check mr-2"></i>
                        Verify &amp; Publish Review
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
