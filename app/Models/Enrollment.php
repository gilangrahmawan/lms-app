<?php

namespace App\Models;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'status',
        'payment_status',
        'price',
        'enrolled_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'enrolled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function getProgressPercent(): int
    {
        // Get all material IDs in this course
        $materialIds = Material::whereHas('module', function($q) {
            $q->where('course_id', $this->course_id);
        })->pluck('id');
        
        $totalMaterials = $materialIds->count();
        if ($totalMaterials === 0) {
            return 0;
        }
        
        $completedMaterials = CompletedMaterial::where('user_id', $this->user_id)
            ->whereIn('material_id', $materialIds)
            ->count();
            
        return round(($completedMaterials / $totalMaterials) * 100);
    }
}
