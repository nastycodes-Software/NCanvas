<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

/**
 * The few things analytics needs from a user agent string: browser family,
 * operating system, device class, and whether it is a robot. Coarse on
 * purpose — a version number identifies a person better than a family
 * does and answers no question an operator has.
 */
final class UserAgent
{
    private const BOTS = [
        'bot', 'crawler', 'spider', 'crawling', 'slurp', 'facebookexternalhit', 'facebot', 'ia_archiver', 'mediapartners', 'adsbot',
        'headlesschrome', 'phantomjs', 'lighthouse', 'pagespeed', 'gtmetrix', 'pingdom', 'uptimerobot', 'statuscake', 'wget', 'curl/',
        'python-requests', 'python-urllib', 'go-http-client', 'java/', 'okhttp', 'libwww', 'httpclient', 'scrapy', 'apache-httpclient',
        'semrush', 'ahrefs', 'mj12', 'dotbot', 'petalbot', 'bytespider', 'yandex', 'baiduspider', 'bingpreview', 'duckduckbot', 'applebot',
        'twitterbot', 'linkedinbot', 'whatsapp', 'telegrambot', 'discordbot', 'slackbot', 'embedly', 'quora link preview', 'pinterest',
        'screaming frog', 'sitebulb', 'netcraft', 'archive.org', 'censys', 'shodan', 'masscan', 'zgrab', 'nuclei', 'nmap',
    ];

    /**
     * @return array{browser: string, os: string, device: string, bot: bool}
     */
    public static function parse(string $userAgent, ?string $clientHintMobile = null): array
    {
        $ua = trim($userAgent);
        $lower = strtolower($ua);
        $bot = $ua === '';
        foreach (self::BOTS as $needle) {
            if (str_contains($lower, $needle)) {
                $bot = true;
                break;
            }
        }

        $browser = 'Other';
        if (preg_match('/\b(?:Edg|EdgA|EdgiOS)\//', $ua)) {
            $browser = 'Edge';
        } elseif (preg_match('/\bOPR\/|\bOpera\b/', $ua)) {
            $browser = 'Opera';
        } elseif (preg_match('/\bSamsungBrowser\//', $ua)) {
            $browser = 'Samsung Internet';
        } elseif (preg_match('/\b(?:CriOS|Chrome)\//', $ua)) {
            $browser = 'Chrome';
        } elseif (preg_match('/\b(?:FxiOS|Firefox)\//', $ua)) {
            $browser = 'Firefox';
        } elseif (preg_match('/\bSafari\//', $ua) && preg_match('/\bVersion\//', $ua)) {
            $browser = 'Safari';
        } elseif (preg_match('/\bMSIE |\bTrident\//', $ua)) {
            $browser = 'Internet Explorer';
        }

        $os = 'Other';
        if (preg_match('/\b(?:iPhone|iPad|iPod)\b/', $ua)) {
            $os = 'iOS';
        } elseif (preg_match('/\bAndroid\b/', $ua)) {
            $os = 'Android';
        } elseif (preg_match('/\bWindows\b/', $ua)) {
            $os = 'Windows';
        } elseif (preg_match('/\bMac OS X\b|\bMacintosh\b/', $ua)) {
            $os = 'macOS';
        } elseif (preg_match('/\bCrOS\b/', $ua)) {
            $os = 'ChromeOS';
        } elseif (preg_match('/\bLinux\b/', $ua)) {
            $os = 'Linux';
        }

        $device = 'desktop';
        if (preg_match('/\biPad\b/', $ua) || (preg_match('/\bAndroid\b/', $ua) && !preg_match('/\bMobile\b/', $ua)) || preg_match('/\bTablet\b/i', $ua)) {
            $device = 'tablet';
        } elseif (preg_match('/\bMobile\b|\biPhone\b|\biPod\b|\bAndroid\b/', $ua) || $clientHintMobile === '?1') {
            $device = 'mobile';
        }

        return ['browser' => $browser, 'os' => $os, 'device' => $device, 'bot' => $bot];
    }
}
