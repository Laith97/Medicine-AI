<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Hospital extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'address',
        'city',
        'state',
        'zip_code',
        'phone',
        'email',
        'website',
        'logo_path',
        'is_active',
        'sms_provider',
        'clinic_type',
        'google_review_url',
        'whatsapp_phone',
        'currency',
        'tax_rate',
        'recall_interval_months',
        'auto_reminders_enabled',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'tax_rate' => 'decimal:2',
        'recall_interval_months' => 'integer',
        'auto_reminders_enabled' => 'boolean',
    ];

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($hospital) {
            if (empty($hospital->slug)) {
                $hospital->slug = Str::slug($hospital->name);
            }
        });

        static::updating(function ($hospital) {
            if ($hospital->isDirty('name') && empty($hospital->slug)) {
                $hospital->slug = Str::slug($hospital->name);
            }
        });

        static::created(function ($hospital) {
            $hospital->createDefaultDepartments();
        });
    }

    /**
     * Hospital admin relationship
     */
    public function admin()
    {
        return $this->hasOne(User::class, 'hospital_id')->where('role', 'hospital_admin');
    }

    /**
     * All hospital admins for this hospital
     */
    public function hospitalAdmins()
    {
        return $this->hasMany(User::class, 'hospital_id')->where('role', 'hospital_admin');
    }

    /**
     * All users associated with this hospital
     */
    public function users()
    {
        return $this->hasMany(User::class, 'hospital_id');
    }

    /**
     * Doctors associated with this hospital
     */
    public function doctors()
    {
        return $this->hasMany(User::class, 'hospital_id')->where('role', 'doctor');
    }

    /**
     * Departments associated with this hospital
     */
    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    /**
     * Active doctors associated with this hospital
     */
    public function activeDoctors()
    {
        return $this->doctors()->whereHas('doctor', function ($query) {
            $query->where('is_active', true);
        });
    }

    /**
     * Get hospital statistics
     */
    public function getStatistics()
    {
        $doctors = $this->doctors()->with('doctor')->get();
        $activeDoctors = $doctors->filter(function ($doctor) {
            return $doctor->doctor && $doctor->doctor->is_active;
        });

        $totalAppointments = 0;
        $totalReviews = 0;
        $totalRevenue = 0;

        foreach ($activeDoctors as $doctor) {
            if ($doctor->doctor) {
                $totalAppointments += $doctor->doctor->appointments()->count();
                $totalReviews += $doctor->doctor->reviews()->count();
                // Add revenue calculation if needed
            }
        }

        return [
            'total_doctors' => $doctors->count(),
            'active_doctors' => $activeDoctors->count(),
            'inactive_doctors' => $doctors->count() - $activeDoctors->count(),
            'total_appointments' => $totalAppointments,
            'total_reviews' => $totalReviews,
            'average_rating' => $totalReviews > 0 ? $activeDoctors->avg(function ($doctor) {
                return $doctor->doctor ? $doctor->doctor->reviews()->avg('rating') : 0;
            }) : 0,
        ];
    }

    /**
     * Get full address
     */
    public function getFullAddressAttribute()
    {
        $parts = array_filter([
            $this->address,
            $this->city,
            $this->state,
            $this->zip_code
        ]);

        return implode(', ', $parts);
    }

    /**
     * Scope for active hospitals
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for dental clinics
     */
    public function scopeDental($query)
    {
        return $query->where('clinic_type', 'dental');
    }

    /**
     * Determine whether this hospital operates in Dental Clinic Mode.
     */
    public function isDental(): bool
    {
        return $this->clinic_type === 'dental';
    }

    public function dentalProcedures()
    {
        return $this->hasMany(\App\Models\Dental\DentalProcedure::class, 'hospital_id')->orderBy('sort_order')->orderBy('id');
    }

    public function dentalCharts()
    {
        return $this->hasMany(\App\Models\Dental\DentalChart::class, 'hospital_id');
    }

    public function dentalTreatmentPlans()
    {
        return $this->hasMany(\App\Models\Dental\DentalTreatmentPlan::class, 'hospital_id');
    }

    public function dentalInstallments()
    {
        return $this->hasMany(\App\Models\Dental\DentalInstallment::class, 'hospital_id');
    }

    public function dentalLabOrders()
    {
        return $this->hasMany(\App\Models\Dental\DentalLabOrder::class, 'hospital_id');
    }

    public function dentalInstallmentPayments()
    {
        return $this->hasMany(\App\Models\Dental\DentalInstallmentPayment::class, 'hospital_id');
    }

    /**
     * Seed default bilingual dental procedure price list for a dental clinic.
     */
    public function seedDefaultDentalProcedures(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('dental_procedures')) {
            return;
        }

        if ($this->dentalProcedures()->exists()) {
            return;
        }

        $defaults = [
            ['name_en' => 'Consultation & Exam', 'name_ar' => 'كشف وفحص', 'category' => 'diagnostic', 'default_price' => 30.00, 'color_code' => '#0ea5e9', 'sort_order' => 1],
            ['name_en' => 'Composite Filling', 'name_ar' => 'حشوة تجميلية (كمبوزيت)', 'category' => 'restorative', 'default_price' => 80.00, 'color_code' => '#3b82f6', 'sort_order' => 2],
            ['name_en' => 'Root Canal Treatment', 'name_ar' => 'علاج عصب', 'category' => 'endodontics', 'default_price' => 180.00, 'color_code' => '#ef4444', 'sort_order' => 3],
            ['name_en' => 'Zirconia Crown', 'name_ar' => 'تاج زيركونيا', 'category' => 'prosthodontics', 'default_price' => 350.00, 'color_code' => '#8b5cf6', 'sort_order' => 4],
            ['name_en' => 'E-Max Veneer', 'name_ar' => 'فينير إيماكس', 'category' => 'cosmetic', 'default_price' => 400.00, 'color_code' => '#ec4899', 'sort_order' => 5],
            ['name_en' => 'Simple Extraction', 'name_ar' => 'خلع بسيط', 'category' => 'surgery', 'default_price' => 60.00, 'color_code' => '#64748b', 'sort_order' => 6],
            ['name_en' => 'Scaling & Polishing', 'name_ar' => 'تنظيف وتلميع أسنان', 'category' => 'preventive', 'default_price' => 55.00, 'color_code' => '#10b981', 'sort_order' => 7],
            ['name_en' => 'Dental Implant', 'name_ar' => 'زراعة سن', 'category' => 'implant', 'default_price' => 850.00, 'color_code' => '#f59e0b', 'sort_order' => 8],
        ];

        foreach ($defaults as $item) {
            $this->dentalProcedures()->create($item);
        }
    }

    /**
     * Create default departments for the hospital
     */
    public function createDefaultDepartments()
    {
        if ($this->isDental()) {
            $this->departments()->create([
                'name' => 'Dentistry',
                'description' => 'General and cosmetic dental care',
                'is_active' => true,
            ]);
            $this->seedDefaultDentalProcedures();
            return;
        }

        $defaultDepartments = [
            [
                'name' => 'Emergency Department',
                'description' => 'Emergency medical care and trauma services',
                'is_active' => true,
            ],
            [
                'name' => 'Internal Medicine',
                'description' => 'General internal medicine and primary care',
                'is_active' => true,
            ],
            [
                'name' => 'Surgery',
                'description' => 'Surgical procedures and perioperative care',
                'is_active' => true,
            ],
            [
                'name' => 'Pediatrics',
                'description' => 'Medical care for infants, children, and adolescents',
                'is_active' => true,
            ],
            [
                'name' => 'Obstetrics & Gynecology',
                'description' => 'Women\'s health, pregnancy, and childbirth',
                'is_active' => true,
            ],
            [
                'name' => 'Cardiology',
                'description' => 'Heart and cardiovascular system care',
                'is_active' => true,
            ],
            [
                'name' => 'Radiology',
                'description' => 'Medical imaging and diagnostic services',
                'is_active' => true,
            ],
            [
                'name' => 'Laboratory Services',
                'description' => 'Clinical laboratory testing and pathology',
                'is_active' => true,
            ],
        ];

        foreach ($defaultDepartments as $departmentData) {
            $this->departments()->create($departmentData);
        }
    }

    /**
     * Get the route key for the model
     */
    public function getRouteKeyName()
    {
        return 'slug';
    }
}
