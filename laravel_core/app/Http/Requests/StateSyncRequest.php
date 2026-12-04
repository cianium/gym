<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StateSyncRequest extends FormRequest
{
    public const SUPPORTED_KEYS = [
        'coach',
        'brandConfig',
        'siteModules',
        'themeColors',
        'sectionConfigs',
        'products',
        'posts',
        'orders',
        'consultations',
        'discounts',
        'discountCodes',
        'deletedProductIds',
        'deletedPostIds',
        'deletedSectionIds',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'coach' => ['sometimes', 'array', 'max:80'],
            'brandConfig' => ['sometimes', 'array', 'max:80'],
            'siteModules' => ['sometimes', 'array', 'max:80'],
            'themeColors' => ['sometimes', 'array', 'max:80'],
            'sectionConfigs' => ['sometimes', 'array', 'max:200'],
            'products' => ['sometimes', 'array', 'max:500'],
            'posts' => ['sometimes', 'array', 'max:500'],
            'orders' => ['sometimes', 'array', 'max:500'],
            'consultations' => ['sometimes', 'array', 'max:500'],
            'discounts' => ['sometimes', 'array', 'max:500'],
            'discountCodes' => ['sometimes', 'array', 'max:500'],
            'deletedProductIds' => ['sometimes', 'array', 'max:500'],
            'deletedProductIds.*' => ['string', 'max:64'],
            'deletedPostIds' => ['sometimes', 'array', 'max:500'],
            'deletedPostIds.*' => ['string', 'max:64'],
            'deletedSectionIds' => ['sometimes', 'array', 'max:500'],
            'deletedSectionIds.*' => ['string', 'max:64'],
        ];
    }

    private function containsDataUrl(mixed $value): bool
    {
        if (is_string($value)) {
            $trimmed = strtolower(trim($value));

            return str_starts_with($trimmed, 'data:image/') || str_starts_with($trimmed, 'data:application/');
        }
        if (is_array($value)) {
            foreach ($value as $child) {
                if ($this->containsDataUrl($child)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function exceedsStructuralLimits(mixed $value, int $depth = 0): bool
    {
        if ($depth > 12) {
            return true;
        }

        if (is_string($value)) {
            return mb_strlen($value) > 100_000;
        }

        if (is_array($value)) {
            if (count($value) > 1_000) {
                return true;
            }
            foreach ($value as $child) {
                if ($this->exceedsStructuralLimits($child, $depth + 1)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $allInput = $this->all();
            $inputKeys = array_keys($allInput);
            if (empty($inputKeys)) {
                $validator->errors()->add('payload', 'هیچ داده معتبری برای ذخیره‌سازی ارسال نشده است.');

                return;
            }

            $unsupported = array_diff($inputKeys, self::SUPPORTED_KEYS);
            if (! empty($unsupported)) {
                $validator->errors()->add(
                    'unsupported_fields',
                    'فیلدهای ناشناخته یا پشتیبانی‌نشده ارسال شده‌اند: ' . implode(', ', $unsupported)
                );
            }

            // Validate nested records before any model write; top-level arrays remain
            // intact for the legacy white-label client.
            $nestedRules = [
                'coach.name' => ['sometimes', 'required', 'string', 'max:255'],
                'coach.title' => ['sometimes', 'nullable', 'string', 'max:255'],
                'coach.phone' => ['sometimes', 'nullable', 'string', 'max:30'],
                'coach.bio' => ['sometimes', 'nullable', 'string', 'max:20000'],
                'coach.specialties' => ['sometimes', 'array', 'max:50'],
                'coach.specialties.*' => ['string', 'max:255'],
                'coach.certifications' => ['sometimes', 'array', 'max:100'],
                'coach.experienceYears' => ['sometimes', 'integer', 'min:0', 'max:100'],
                'coach.activeAthletes' => ['sometimes', 'integer', 'min:0', 'max:100000000'],
                'coach.programsDelivered' => ['sometimes', 'integer', 'min:0', 'max:100000000'],
                'brandConfig.brandName' => ['sometimes', 'required', 'string', 'max:255'],
                'brandConfig.brandSubtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
                'brandConfig.seoTitle' => ['sometimes', 'nullable', 'string', 'max:255'],
                'brandConfig.seoDescription' => ['sometimes', 'nullable', 'string', 'max:10000'],
                'brandConfig.canonicalDomain' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:~^https?://[^\s]+$~i'],
                'brandConfig.shippingFlatRateToman' => ['sometimes', 'integer', 'min:0', 'max:1000000000000'],
                'brandConfig.freeShippingThresholdToman' => ['sometimes', 'integer', 'min:0', 'max:1000000000000'],
                'brandConfig.ogImage' => ['sometimes', 'nullable', 'string', 'max:500'],
                'brandConfig.shareImageUrl' => ['sometimes', 'nullable', 'string', 'max:500'],
                'themeColors.primaryColor' => ['sometimes', 'required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
                'themeColors.secondaryColor' => ['sometimes', 'required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
                'sectionConfigs.*' => ['required', 'array'],
                'sectionConfigs.*.id' => ['required', 'string', 'max:80', 'distinct:strict'],
                'sectionConfigs.*.pageTarget' => ['required', 'in:home,shop,explore,global'],
                'sectionConfigs.*.blockType' => ['required', 'string', 'max:40'],
                'sectionConfigs.*.label' => ['required', 'string', 'max:255'],
                'sectionConfigs.*.title' => ['nullable', 'string', 'max:255'],
                'sectionConfigs.*.subtitle' => ['nullable', 'string', 'max:20000'],
                'sectionConfigs.*.kicker' => ['nullable', 'string', 'max:255'],
                'sectionConfigs.*.ctaText' => ['nullable', 'string', 'max:255'],
                'sectionConfigs.*.ctaRoute' => ['nullable', 'string', 'max:40'],
                'sectionConfigs.*.enabled' => ['sometimes', 'boolean'],
                'sectionConfigs.*.order' => ['sometimes', 'integer', 'min:1', 'max:65535'],
                'sectionConfigs.*.bgType' => ['sometimes', 'in:solid,gradient,image,image-overlay'],
                'sectionConfigs.*.solidColor' => ['sometimes', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
                'sectionConfigs.*.overlayOpacity' => ['sometimes', 'integer', 'min:0', 'max:100'],
                'sectionConfigs.*.isCustomBlock' => ['sometimes', 'boolean'],
                'products.*' => ['required', 'array'],
                'products.*.id' => ['required', 'string', 'max:80', 'distinct:strict'],
                'products.*.type' => ['required', 'in:digital,physical'],
                'products.*.title' => ['required', 'string', 'max:255'],
                'products.*.subtitle' => ['nullable', 'string', 'max:255'],
                'products.*.price' => ['required', 'integer', 'min:0', 'max:1000000000000'],
                'products.*.discountPrice' => ['nullable', 'integer', 'min:0', 'lte:products.*.price'],
                'products.*.description' => ['nullable', 'string', 'max:20000'],
                'products.*.features' => ['nullable', 'array', 'max:100'],
                'products.*.features.*' => ['string', 'max:1000'],
                'products.*.customImageUrl' => ['nullable', 'string', 'max:500'],
                'products.*.status' => ['nullable', 'in:published,draft,archived'],
                'products.*.stock' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
                'products.*.sku' => ['nullable', 'string', 'max:60'],
                'posts.*' => ['required', 'array'],
                'posts.*.id' => ['required', 'string', 'max:80', 'distinct:strict'],
                'posts.*.mediaType' => ['sometimes', 'in:video,carousel,image,infographic'],
                'posts.*.title' => ['sometimes', 'string', 'max:255'],
                'posts.*.caption' => ['nullable', 'string', 'max:20000'],
                'posts.*.comments' => ['sometimes', 'array', 'max:1000'],
                'posts.*.comments.*' => ['required', 'array'],
                'posts.*.comments.*.id' => ['required', 'string', 'max:80'],
                'posts.*.comments.*.text' => ['sometimes', 'string', 'max:4000'],
                'posts.*.comments.*.approved' => ['sometimes', 'boolean'],
                'orders.*' => ['required', 'array'],
                'orders.*.id' => ['required', 'string', 'max:80', 'distinct:strict'],
                'orders.*.fulfillmentStatus' => ['sometimes', 'in:pending,packed,shipped,delivered,reconciliation_required,refund_required'],
                'consultations.*' => ['required', 'array'],
                'consultations.*.id' => ['required', 'string', 'max:80'],
                'consultations.*.status' => ['sometimes', 'in:new,contacted,archived'],
                'consultations.*.coachNotes' => ['nullable', 'string', 'max:10000'],
            ];
            foreach (['discounts', 'discountCodes'] as $key) {
                $nestedRules[$key . '.*'] = ['required', 'array'];
                $nestedRules[$key . '.*.code'] = ['required', 'string', 'max:40'];
                $nestedRules[$key . '.*.percentOff'] = ['sometimes', 'integer', 'min:1', 'max:100'];
                $nestedRules[$key . '.*.maxUses'] = ['sometimes', 'integer', 'min:1', 'max:100000000'];
                $nestedRules[$key . '.*.expiresAt'] = ['nullable', 'date'];
                $nestedRules[$key . '.*.active'] = ['sometimes', 'boolean'];
            }
            $nested = \Illuminate\Support\Facades\Validator::make($allInput, $nestedRules);
            foreach ($nested->errors()->messages() as $field => $messages) {
                foreach ($messages as $message) {
                    $validator->errors()->add($field, $message);
                }
            }

            if ($this->containsDataUrl($allInput)) {
                $validator->errors()->add(
                    'base64_media',
                    'ذخیره مستقیم تصاویر Base64 (Data URL) در دیتابیس مجاز نیست. لطفاً فایل تصویر را از طریق API رسانه (/api/v1/admin/media) آپلود کنید.'
                );
            }

            if ($this->exceedsStructuralLimits($allInput)) {
                $validator->errors()->add(
                    'payload_limits',
                    'ساختار داده بیش از حد بزرگ یا تو در تو است. داده‌ها را در درخواست‌های کوچک‌تر ارسال کنید.'
                );
            }
        });
    }
}


