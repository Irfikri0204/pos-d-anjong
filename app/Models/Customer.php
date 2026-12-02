<?php

namespace App\Models;

use App\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Customer extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = ['name', 'phone', 'address', 'points'];

    protected $attributes = [
        'points' => 0,
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Tambahkan kolom virtual "total_spent" = total belanja bersih (tanpa void, dikurangi retur).
     */
    public function scopeWithTotalSpent(Builder $query): void
    {
        $query->withSum(
            ['sales as total_spent' => fn (Builder $q) => $q->where('status', '!=', SaleStatus::Voided->value)],
            DB::raw('total - returned_amount'),
        );
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term !== '') {
            $query->where(fn (Builder $q) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
        }
    }

    /**
     * Seragamkan nomor telepon: buang spasi/tanda baca, ubah +62/62 menjadi 0.
     * Contoh: "+62 812-3456-7890" => "081234567890".
     */
    public static function normalizePhone(mixed $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('pelanggan')->logOnly(['name', 'phone', 'address'])->logOnlyDirty()->dontLogEmptyChanges();
    }
}
