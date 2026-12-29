{{-- Shared light multi-column footer matching the MedCura AI landing page --}}
<footer class="lp-footer" role="contentinfo">
    <div class="gp-container">
        <div class="lp-footer-grid">
            <div>
                <a href="{{ url('/') }}" class="lp-footer-brand" aria-label="MedCura AI Home">
                    <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                         alt="MedCura AI"
                         class="lp-footer-logo"
                         width="95"
                         height="58"
                         loading="lazy"
                         decoding="async">
                </a>
                <p class="lp-footer-tagline">The modern clinic workspace.</p>
                <p class="lp-footer-desc">Patient care, scheduling, ambient AI documentation, prescriptions, telehealth, and billing in one secure practice platform.</p>
            </div>

            <div class="lp-footer-col">
                <h4>Platform</h4>
                <ul>
                    <li><a href="{{ url('/') }}#platform">Smart Scheduling</a></li>
                    <li><a href="{{ url('/') }}#ai-scribe">Ambient Transcription</a></li>
                    <li><a href="{{ url('/') }}#platform">Digital Prescriptions</a></li>
                    <li><a href="{{ url('/') }}#platform">Billing &amp; Invoicing</a></li>
                    <li><a href="{{ url('/') }}#metrics">Practice Analytics</a></li>
                </ul>
            </div>

            <div class="lp-footer-col">
                <h4>For Doctors</h4>
                <ul>
                    <li><a href="{{ route('register.doctor') }}">Start Free Trial</a></li>
                    <li><a href="{{ route('login') }}">Doctor Sign In</a></li>
                    <li><a href="{{ route('about') }}">About Platform</a></li>
                    <li><a href="{{ route('contact') }}">Book a Demo</a></li>
                    <li><a href="{{ route('contact') }}">Contact Support</a></li>
                </ul>
            </div>

            <div class="lp-footer-col">
                <h4>For Patients</h4>
                <ul>
                    <li><a href="{{ route('doctors.index') }}">Find a Doctor</a></li>
                    <li><a href="{{ route('appointments.guest.lookup') }}">Manage Booking</a></li>
                    <li><a href="{{ route('login') }}">Patient Portal</a></li>
                    <li><a href="{{ route('patient.register') }}">Create Account</a></li>
                </ul>
            </div>

            <div class="lp-footer-col">
                <h4>Guides &amp; Help</h4>
                <ul>
                    <li><a href="{{ url('/') }}#how-it-works">Getting Started</a></li>
                    <li><a href="{{ url('/') }}#faq">Quick Answers</a></li>
                    <li><a href="{{ route('about') }}">Security Overview</a></li>
                    <li><a href="{{ route('contact') }}">Help Center</a></li>
                </ul>
            </div>

            <div class="lp-footer-trust">
                <div class="lp-trust-row"><span class="lp-trust-icon" aria-hidden="true">&#10003;</span> HIPAA-Conscious Design</div>
                <div class="lp-trust-row"><span class="lp-trust-icon" aria-hidden="true">&#10003;</span> Encrypted Backups</div>
                <div class="lp-trust-row"><span class="lp-trust-icon" aria-hidden="true">&#10003;</span> Role-Based Access</div>
            </div>
        </div>

        <div class="lp-footer-bottom">
            <span>&copy; {{ date('Y') }} MedCura AI. All rights reserved.</span>
            <div class="lp-footer-socials" aria-label="MedCura AI social links">
                <a href="{{ route('contact') }}" aria-label="Contact MedCura AI">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                </a>
                <a href="{{ route('doctors.index') }}" aria-label="Find a doctor">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                    </svg>
                </a>
                <a href="{{ route('about') }}" aria-label="About MedCura AI">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</footer>
