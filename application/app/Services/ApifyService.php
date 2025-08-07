<?php

namespace App\Services;

use App\Lib\CurlRequest;
use App\Models\ApifyActor;
use App\Models\GeneralSetting;

class ApifyService
{
    protected ?string $token = null;

    public function __construct(?string $token = null)
    {
        if ($token) {
            $this->token = $token;
        } else {
            $this->token = optional(GeneralSetting::first())->apify_token;
        }
    }

    /**
     * تنسيق الرابط أو اسم المستخدم حسب المنصة
     */
    private function normalizeInput(string $platform, string $input): string
    {
        $input = trim($input);

        // فيسبوك أو تيك توك → لازم رابط كامل
        if (in_array($platform, ['facebook', 'tiktok'])) {
            if (!preg_match('~^https?://~i', $input)) {
                if ($platform === 'facebook') {
                    $input = "https://www.facebook.com/" . ltrim($input, '/');
                } elseif ($platform === 'tiktok') {
                    $input = "https://www.tiktok.com/@" . ltrim($input, '@/');
                }
            }
        }

        // إنستغرام → نأخذ فقط اسم المستخدم
        if ($platform === 'instagram') {
            if (preg_match('~instagram\.com/([^/?#]+)~i', $input, $matches)) {
                $input = $matches[1];
            }
            $input = ltrim($input, '@/');
        }

        return $input;
    }

    /**
     * جلب عدد المتابعين من Apify
     */
    public function getFollowers(string $platform, string $input): ?int
    {
        // جلب الـ actor_id من قاعدة البيانات
        $slug = ApifyActor::where('name', $platform)->value('actor_id');
        if (!$slug) {
            \Log::error("Apify actor_id غير موجود للمنصة: {$platform}");
            return null;
        }

        // تنسيق الإدخال
        $input = $this->normalizeInput($platform, $input);

        // رابط API
        $url = "https://api.apify.com/v2/acts/{$slug}/run-sync-get-dataset-items?token={$this->token}";

        // تجهيز بيانات الإدخال
        $postData = match ($platform) {
            'facebook'  => ['startUrls' => [['url' => $input]]],
            'tiktok'    => ['urls' => [$input]],
            'instagram' => ['usernames' => [$input]],
            default     => ['username'  => $input],
        };

        // إرسال الطلب
       
        $response = CurlRequest::curlPostJson($url, json_encode($postData));
        

        // تحويل الاستجابة إلى مصفوفة
        $data = json_decode($response, true);
        if (!is_array($data) || empty($data)) {
            return null;
        }

        // محاولة استخراج عدد المتابعين من أكثر من صيغة
        $followers = null;
        if (isset($data[0]['followers'])) {
            $followers = (int) $data[0]['followers'];
        } elseif (isset($data[0]['followersCount'])) {
            $followers = (int) $data[0]['followersCount'];
        } elseif (isset($data['followers'])) {
            $followers = (int) $data['followers'];
        } elseif (isset($data['followersCount'])) {
            $followers = (int) $data['followersCount'];
        } elseif (isset($data[0]['data']['followerCount'])) { // خاص بتيك توك
            $followers = (int) $data[0]['data']['followerCount'];
        }

        return $followers;
    }
}
