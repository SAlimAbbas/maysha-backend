<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\SiteSetting;
use App\Services\CatalogCacheService;
use Illuminate\Http\JsonResponse;

class StoreInfoController extends Controller
{
    use ApiResponse;

    /**
     * Get storefront configuration and operational parameters.
     */
    public function show(): JsonResponse
    {
        $info = CatalogCacheService::remember('store:info', ['settings', 'home'], 3600, function () {
            return [
                'brand' => 'Maysha Skincare',
                'tagline' => 'Clean Beauty for Real Skin',
                'currency' => 'INR',
                'symbol' => '₹',
                'freeShippingThreshold' => (int) SiteSetting::get('free_shipping_threshold', env('FREE_SHIPPING_THRESHOLD', 999)),
                'shippingFee' => (int) SiteSetting::get('shipping_fee', env('SHIPPING_FEE', 99)),
                'codEnabled' => (bool) SiteSetting::get('cod_enabled', true),
                'codFee' => (int) SiteSetting::get('cod_fee', 50),
                'codMaxRupees' => (int) SiteSetting::get('cod_max_rupees', 5000),
                'emailVerificationRequired' => (bool) SiteSetting::get('checkout_email_verification_enabled', true),
                'announcementMessages' => SiteSetting::get('announcement_messages', [
                    'Free Express Shipping on Orders Above ₹999',
                    'Get 10% Off on Your First Order with Code MAYSHA10',
                ]),
                'supportEmail' => (string) SiteSetting::get('support_email', 'care@mayshaskincare.com'),
                'supportPhone' => (string) SiteSetting::get('support_phone', '+91 98765 43210'),
                'supportWhatsapp' => (string) SiteSetting::get('support_whatsapp', '+91 98765 43210'),
                'supportHours' => (string) SiteSetting::get('support_hours', 'Mon - Sat: 9:30 AM to 6:30 PM IST'),
                'storeAddress' => (string) SiteSetting::get('store_address', 'Maysha Organics Lab, Mumbai, MH, India'),
                'socialLinks' => [
                    'instagram' => (string) SiteSetting::get('social_instagram', 'https://instagram.com/mayshaskincare'),
                    'facebook' => (string) SiteSetting::get('social_facebook', 'https://facebook.com/mayshaskincare'),
                ],
                'gstin' => (string) SiteSetting::get('gstin', '29ABCDE1234F1Z5'),
                'admin2faEnabled' => (bool) filter_var(SiteSetting::get('admin_2fa_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'status' => 'operational',
                'about' => [
                    'heroTitle' => (string) SiteSetting::get('about_hero_title', 'Clean Botanical Science for Resilient, Real Skin'),
                    'heroSubtitle' => (string) SiteSetting::get('about_hero_subtitle', "Maysha was founded on an unwavering truth: skincare should support your skin's natural biology, never wage war against it. We formulate restorative, biocompatible skincare using pure botanical extracts balanced with clinically proven actives."),
                    'heroImage' => (string) SiteSetting::get('about_hero_image', 'https://images.unsplash.com/photo-1556228720-195a672e8a03?auto=format&fit=crop&w=1200&q=85'),
                    'philosophyImage' => (string) SiteSetting::get('about_philosophy_image', 'https://images.unsplash.com/photo-1518531933037-91b2f5f229cc?auto=format&fit=crop&w=1200&q=85'),
                    'storyTitle' => (string) SiteSetting::get('about_story_title', 'Born from a need for honest, barrier-conscious skincare.'),
                    'storyContent' => (string) SiteSetting::get('about_story_content', ''),
                ],
                'seo' => [
                    'homeTitle' => (string) SiteSetting::get('seo_home_title', 'Maysha India | Botanical Skincare & Haircare Products'),
                    'homeDescription' => (string) SiteSetting::get('seo_home_description', 'Discover botanical skincare and haircare by Maysha India. Shop gentle cleansers, serums, moisturizers and more for your everyday beauty and skincare routine.'),
                    'homeKeywords' => (string) SiteSetting::get('seo_home_keywords', 'Botanical Skincare Products, Natural Skincare Products, Skincare Products Online India, Botanical Haircare Products, Clean Beauty Products'),
                    'aboutTitle' => (string) SiteSetting::get('seo_about_title', 'About Maysha | Botanical Skincare Brand in India'),
                    'aboutDescription' => (string) SiteSetting::get('seo_about_description', 'Learn about Maysha, a botanical skincare brand combining plant extracts and proven actives to support healthy skin through thoughtful formulations.'),
                    'aboutKeywords' => (string) SiteSetting::get('seo_about_keywords', 'About Maysha India, Botanical Skincare Brand, Clean Beauty Brand India, Science Backed Skincare, Natural Skincare Philosophy'),
                    'shopTitle' => (string) SiteSetting::get('seo_shop_title', 'Shop Skincare & Haircare Products Online | Maysha'),
                    'shopDescription' => (string) SiteSetting::get('seo_shop_description', "Explore Maysha's skincare and haircare collection online. Find botanical cleansers, serums, rose water, moisturizers and daily beauty essentials."),
                    'shopKeywords' => (string) SiteSetting::get('seo_shop_keywords', 'Skincare Products Online, Haircare Products Online, Beauty Products India, Botanical Beauty Products, Natural Beauty Products'),
                    'journalTitle' => (string) SiteSetting::get('seo_journal_title', 'Maysha Journal | Skincare Tips & Ingredient Guides'),
                    'journalDescription' => (string) SiteSetting::get('seo_journal_description', 'Read the Maysha Journal for skincare tips, ingredient insights and daily beauty rituals. Explore practical guides to botanical ingredients and skin health.'),
                    'journalKeywords' => (string) SiteSetting::get('seo_journal_keywords', 'Skincare Tips, Skincare Blog India, Beauty Tips, Skincare Ingredient Guide, Daily Skincare Routine'),
                    'contactTitle' => (string) SiteSetting::get('seo_contact_title', 'Contact Maysha India | Customer Support & Assistance'),
                    'contactDescription' => (string) SiteSetting::get('seo_contact_description', 'Contact Maysha for product guidance, skincare routine advice or order support. Reach our customer care team for assistance with your queries.'),
                    'contactKeywords' => (string) SiteSetting::get('seo_contact_keywords', 'Contact Maysha India, Maysha Customer Support, Skincare Consultation, Beauty Product Assistance, Maysha Contact Details'),
                    'privacyTitle' => (string) SiteSetting::get('seo_privacy_title', 'Maysha Privacy Policy | Personal Data Protection'),
                    'privacyDescription' => (string) SiteSetting::get('seo_privacy_description', 'Read the Maysha privacy policy to understand how personal information is collected, used and protected when you browse or shop on our website.'),
                    'privacyKeywords' => (string) SiteSetting::get('seo_privacy_keywords', 'Maysha Privacy Policy, Website Privacy Policy, Personal Data Protection, Customer Information Policy, Online Shopping Privacy'),
                    'termsTitle' => (string) SiteSetting::get('seo_terms_title', 'Maysha Terms & Conditions | Online Shopping Policy'),
                    'termsDescription' => (string) SiteSetting::get('seo_terms_description', "Review Maysha's terms and conditions for website access, product purchases, payments and customer responsibilities before placing an online order."),
                    'termsKeywords' => (string) SiteSetting::get('seo_terms_keywords', 'Maysha Terms and Conditions, Online Shopping Terms, Website Usage Policy, Purchase Terms, E-commerce Terms'),
                    'shippingTitle' => (string) SiteSetting::get('seo_shipping_title', 'Maysha Shipping Policy | Delivery Information India'),
                    'shippingDescription' => (string) SiteSetting::get('seo_shipping_description', 'Find Maysha shipping and delivery information, including order dispatch, delivery timelines and shipping details for skincare purchases across India.'),
                    'shippingKeywords' => (string) SiteSetting::get('seo_shipping_keywords', 'Maysha Shipping Policy, Skincare Product Delivery, Online Shopping Delivery, Shipping Information India, Maysha Order Delivery'),
                    'refundTitle' => (string) SiteSetting::get('seo_refund_title', 'Maysha Refund Policy | Returns & Replacement Support'),
                    'refundDescription' => (string) SiteSetting::get('seo_refund_description', "Read Maysha's refund and replacement policy for damaged, defective or incorrect orders. Learn about eligibility, cancellations and refund processing."),
                    'refundKeywords' => (string) SiteSetting::get('seo_refund_keywords', 'Maysha Refund Policy, Product Replacement Policy, Online Shopping Refunds, Return and Refund Policy, Damaged Product Replacement'),
                ],
            ];
        });

        return $this->success($info, 'Store info retrieved successfully.');
    }
}
