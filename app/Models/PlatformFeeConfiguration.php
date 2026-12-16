<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformFeeConfiguration extends Model
{
    protected $table = 'platform_fee_configurations';

    protected $fillable = [
        'fee_bps',
        'fee_recipient',
        'is_enabled',
        'effective_from',
        'changed_by_admin_id',
        'reason',
    ];

    protected $casts = [
        'fee_bps' => 'integer',
        'is_enabled' => 'boolean',
        'effective_from' => 'datetime',
    ];

    public function changedByAdmin()
    {
        return $this->belongsTo(AdminUser::class, 'changed_by_admin_id');
    }

    /**
     * Get the currently active platform fee configuration.
     */
    public static function getActive(): ?self
    {
        return self::where('is_enabled', true)
            ->where(function ($query) {
                $query->whereNull('effective_from')
                    ->orWhere('effective_from', '<=', now());
            })
            ->latest('id')
            ->first();
    }

    /**
     * Fee shown on public pages (bps). Same source the providers use: active admin setting,
     * else the NEAR_INTENTS_PARTNER_FEE_BPS env value. Cached for 10 minutes.
     */
    public static function publicFeeBps(): int
    {
        try {
            return (int) \Illuminate\Support\Facades\Cache::remember('platform-fee:public-bps', 600, function () {
                $active = self::getActive();
                if ($active) {
                    return (int) $active->fee_bps;
                }

                return max(0, (int) config('services.near_intents.partner_fee_bps', 0));
            });
        } catch (\Throwable) {
            return max(0, (int) config('services.near_intents.partner_fee_bps', 0));
        }
    }

    /** "1%", "0.5%", "0%" */
    public static function publicFeeLabel(): string
    {
        $pct = rtrim(rtrim(number_format(self::publicFeeBps() / 100, 2, '.', ''), '0'), '.');

        return ($pct === '' ? '0' : $pct) . '%';
    }
}
