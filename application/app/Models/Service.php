<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'allocated_credits',
        'name',
        'link',
        'platform',
        'status',
        'user_id',
        'category_id'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function socialChecks()
    {
        return $this->hasMany(SocialCheck::class);
    }

    public function statusBadge($status)
    {
        $html = '';
        if ($this->status == 1) {
            $html = '<span class="badge badge--success">'.trans('Active').'</span>';
        } elseif ($this->status == 0) {
            $html = '<span class="badge badge--warning">'.trans('Inactive').'</span>';
        } else {
            $html = '<span class="badge badge--danger">'.trans('Ban').'</span>';
        }
        return $html;
    }

    /**
     * تحديد المنصة من الرابط تلقائيًا
     */
    public static function detectPlatformFromLink(string $url): ?string
    {
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');

        if (str_contains($host, 'facebook.com') || str_contains($host, 'fb.com')) {
            return 'facebook';
        }
        if (str_contains($host, 'instagram.com')) {
            return 'instagram';
        }
        if (str_contains($host, 'tiktok.com')) {
            return 'tiktok';
        }

        return null;
    }
}
