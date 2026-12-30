<?php

namespace App\Models;

use App\Models\Concerns\HasMedicineDirections;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderLine extends Model
{
    use HasFactory, HasMedicineDirections;

    protected $fillable = [
        'order_id',
        'medicine_id',
        'medical_test_id',
        'quantity',
        'unit',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    /** Units as the reader says them. */
    public static function unitLabel(?string $unit): string
    {
        return (app()->getLocale() === 'ar' ? [
            'box' => 'علبة', 'strip' => 'شريط', 'strips' => 'شريط', 'tablet' => 'قرص', 'capsule' => 'كبسولة', 'bottle' => 'زجاجة',
            'pack' => 'عبوة', 'piece' => 'قطعة', 'tube' => 'أنبوبة', 'vial' => 'فيال', 'ampoule' => 'أمبول', 'sachet' => 'كيس',
        ][$unit] ?? null : null) ?? (string) $unit;
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function medicalTest()
    {
        return $this->belongsTo(MedicalTest::class);
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }
}





























