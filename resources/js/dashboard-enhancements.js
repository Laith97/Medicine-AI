// Dashboard Enhancements JavaScript

// 1. Loading State Management
document.addEventListener('DOMContentLoaded', function() {
    // Show loading overlay on page navigation
    const links = document.querySelectorAll('a[href^="/doctor"]');
    links.forEach(link => {
        link.addEventListener('click', function() {
            if (!this.target || this.target === '_self') {
                showLoadingOverlay();
            }
        });
    });
});

function showLoadingOverlay() {
    const overlay = document.createElement('div');
    overlay.className = 'loading-overlay show';
    overlay.innerHTML = '<div class="loading-spinner"></div>';
    document.body.appendChild(overlay);
}

// 2. Keyboard Shortcuts
document.addEventListener('keydown', function(e) {
    // Ignore shortcuts while typing in form fields
    const tag = (e.target && e.target.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable) {
        return;
    }

    // Alt + A: View appointments
    if (e.altKey && e.key === 'a') {
        e.preventDefault();
        window.location.href = '/doctor/appointments';
    }

    // Alt + N: Add note
    if (e.altKey && e.key === 'n') {
        e.preventDefault();
        window.location.href = '/doctor/notes/create';
    }

    // Alt + P: View profile
    if (e.altKey && e.key === 'p') {
        e.preventDefault();
        window.location.href = '/doctor/profile';
    }

    // Alt + H: Go to dashboard (home)
    if (e.altKey && e.key === 'h') {
        e.preventDefault();
        window.location.href = '/doctor/dashboard';
    }
});

// 3. Stats Card Animations
document.addEventListener('DOMContentLoaded', function() {
    const statsCards = document.querySelectorAll('.stats-card');
    statsCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';

        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
});

// 4. Smooth Scroll for Internal Links
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (!href || href === '#' || href.length < 2) {
                return; // Do not intercept bare "#" placeholder links
            }

            let target = null;
            try {
                target = document.querySelector(href);
            } catch (err) {
                return; // Ignore invalid selectors
            }

            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
});

// 5. Periodic Stats Pulse Animation
setInterval(function() {
    const statsNumbers = document.querySelectorAll('.stats-number');
    if (!statsNumbers.length) return;

    statsNumbers.forEach(stat => {
        stat.style.transition = 'transform 0.3s ease';
        stat.style.transform = 'scale(1.1)';
        setTimeout(() => {
            stat.style.transform = 'scale(1)';
        }, 300);
    });
}, 300000);

// 6. Notification Pulse Click Handler
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.notification-pulse').forEach(pulse => {
        const parent = pulse.parentElement;
        const statsLabel = parent?.querySelector('.stats-label');
        if (!parent || !statsLabel) return;

        parent.style.cursor = 'pointer';
        parent.addEventListener('click', function() {
            const label = statsLabel.textContent || '';
            if (label.includes('Pending')) {
                window.location.href = '/doctor/appointments?status=pending';
            } else if (label.includes('Today')) {
                window.location.href = '/doctor/appointments?date=today';
            }
        });
    });
});
