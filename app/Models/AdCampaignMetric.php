<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdCampaignMetric extends Model
{
    public const PLATFORM_META = 'meta_ads';
    public const PLATFORM_GOOGLE = 'google_ads';

    protected $fillable = [
        'platform',
        'account_id',
        'campaign_id',
        'campaign_name',
        'utm_campaign',
        'date',
        'impressions',
        'clicks',
        'spend',
        'currency',
        'conversions',
        'raw_metrics',
    ];

    protected $casts = [
        'date' => 'date',
        'impressions' => 'integer',
        'clicks' => 'integer',
        'spend' => 'float',
        'conversions' => 'integer',
        'raw_metrics' => 'array',
    ];
}
