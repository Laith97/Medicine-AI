@extends('layouts.app')

@section('page-title', 'Claim Details')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <a href="{{ route('hospital-admin.claims.index') }}" class="text-decoration-none small text-muted d-inline-block mb-1">
                        <i class="fas fa-arrow-left me-1"></i> Back to Claims
                    </a>
                    <h1 class="h3 mb-0">Claim {{ $claim->claim_id ?? ('#' . $claim->id) }}</h1>
                    <p class="text-muted mb-0">Claim details and clearinghouse status</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hospital-admin.claims.edit', $claim) }}" class="btn btn-outline-secondary">
                        <i class="fas fa-edit me-1"></i> Edit
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Clinical &amp; Coding Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <small class="text-muted d-block text-uppercase fw-semibold">Payer</small>
                                    <span>{{ $claim->payer ?? 'N/A' }}</span>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted d-block text-uppercase fw-semibold">Claim Status</small>
                                    @php
                                        $status = $claim->claim_status ?? $claim->status ?? 'pending';
                                        $statusColor = match($status) {
                                            'approved', 'paid' => 'success',
                                            'denied' => 'danger',
                                            'partially_paid' => 'warning',
                                            'pending' => 'warning',
                                            default => 'secondary',
                                        };
                                    @endphp
                                    <span class="badge bg-{{ $statusColor }} text-capitalize">{{ str_replace('_', ' ', $status) }}</span>
                                </div>
                                <div class="col-12">
                                    <small class="text-muted d-block text-uppercase fw-semibold">Diagnosis</small>
                                    <p class="mb-0">{{ $claim->diagnosis_text ?: 'N/A' }}</p>
                                </div>
                                <div class="col-12">
                                    <small class="text-muted d-block text-uppercase fw-semibold">Procedure</small>
                                    <p class="mb-0">{{ $claim->procedure_text ?: 'N/A' }}</p>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted d-block text-uppercase fw-semibold">ICD-10 Codes</small>
                                    @if(!empty($claim->icd10_codes) && is_array($claim->icd10_codes))
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            @foreach($claim->icd10_codes as $code)
                                                <span class="badge bg-light text-dark border">{{ is_array($code) ? ($code['code'] ?? json_encode($code)) : $code }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted d-block text-uppercase fw-semibold">CPT Codes</small>
                                    @if(!empty($claim->cpt_codes) && is_array($claim->cpt_codes))
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            @foreach($claim->cpt_codes as $code)
                                                <span class="badge bg-light text-dark border">{{ is_array($code) ? ($code['code'] ?? json_encode($code)) : $code }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </div>
                                @if($claim->eligibility_warning)
                                    <div class="col-12">
                                        <div class="alert alert-warning mb-0">
                                            <i class="fas fa-exclamation-triangle me-1"></i>{{ $claim->eligibility_warning }}
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($claim->denial_reason || $claim->raw_denial_code || $claim->normalized_denial_category)
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Denial Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    @if($claim->raw_denial_code)
                                        <div class="col-md-4">
                                            <small class="text-muted d-block text-uppercase fw-semibold">Raw Denial Code</small>
                                            <span>{{ $claim->raw_denial_code }}</span>
                                        </div>
                                    @endif
                                    @if($claim->normalized_denial_category)
                                        <div class="col-md-4">
                                            <small class="text-muted d-block text-uppercase fw-semibold">Category</small>
                                            <span class="text-capitalize">{{ str_replace('_', ' ', $claim->normalized_denial_category) }}</span>
                                        </div>
                                    @endif
                                    @if($claim->denial_reason)
                                        <div class="col-12">
                                            <small class="text-muted d-block text-uppercase fw-semibold">Denial Reason</small>
                                            <p class="mb-0">{{ $claim->denial_reason }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-lg-4">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Financial Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Expected Amount</span>
                                <strong>${{ number_format((float) ($claim->expected_amount ?? 0), 2) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Paid Amount</span>
                                <strong>${{ number_format((float) ($claim->paid_amount ?? 0), 2) }}</strong>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Payment Difference</span>
                                <strong>${{ number_format((float) ($claim->payment_difference ?? 0), 2) }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Dates &amp; Tracking</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <small class="text-muted d-block text-uppercase fw-semibold">Service Date</small>
                                <span>{{ $claim->service_date ? $claim->service_date->format('M j, Y') : 'N/A' }}</span>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted d-block text-uppercase fw-semibold">Submission Date</small>
                                <span>{{ $claim->submission_date ? $claim->submission_date->format('M j, Y') : 'Not submitted' }}</span>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted d-block text-uppercase fw-semibold">Payment Date</small>
                                <span>{{ $claim->payment_date ? $claim->payment_date->format('M j, Y') : 'N/A' }}</span>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted d-block text-uppercase fw-semibold">Version</small>
                                <span>{{ $claim->version ?? 1 }}</span>
                            </div>
                            @if($claim->clearinghouse_submission_id)
                                <div>
                                    <small class="text-muted d-block text-uppercase fw-semibold">Clearinghouse Submission</small>
                                    <span>#{{ $claim->clearinghouse_submission_id }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
