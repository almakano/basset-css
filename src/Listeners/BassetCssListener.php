<?php

namespace Almakano\BassetCss\Listeners;

use Backpack\Basset\Events\BassetCachedEvent;
use Backpack\Basset\Facades\Basset;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Almakano\BassetCss\UrlResolver;

class BassetCssListener {
    protected static array $processed = []; // prevent infinite loops.
    public function handle(BassetCachedEvent $event): void {
        $asset = $event->asset;

        // Prevent duplicate processing
        if (isset(self::$processed[$asset])) return;

        self::$processed[$asset] = true;

        // Process only CSS assets
        $cleanPath = Str::before($asset, '?');
        $cleanPath = Str::before($cleanPath, '#');
        $extension = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));

        if ($extension !== 'css') return;

        try {
            $cacheEntry = Basset::buildCacheEntry($asset);
            $disk = Storage::disk(config('backpack.basset.disk', 'public'));
            $diskPath = $cacheEntry->getAssetDiskPath();

            if (!$disk->exists($diskPath)) return;

            $content = $disk->get($diskPath);

            // Match url(...) content, capturing the URL inside single/double/no quotes
            $pattern = '/url\(\s*[\'"]?([^\'")\s]+)[\'"]?\s*\)/i';

            $updatedContent = preg_replace_callback($pattern, function ($matches) use ($asset) {
                $originalUrl = $matches[1];

                // Skip data URIs or fragment-only links
                if (preg_match('/^data:/i', $originalUrl) || str_starts_with($originalUrl, '#'))
                    return $matches[0];

                // Resolve the original URL relative to the CSS file path
                $resolvedUrl = UrlResolver::resolve($asset, $originalUrl);

                // Call basset to download and cache the resolved asset, and return its local cached path
                if (function_exists('basset')) $cachedLocalUrl = basset($resolvedUrl);
                else $cachedLocalUrl = $resolvedUrl;

                return "url('" . $cachedLocalUrl . "')";
            }, $content);

            // If changes were made, write the updated content back to Basset's disk
            // if ($updatedContent !== $content)
            //     $disk->put($diskPath, $updatedContent);
        } catch (\Throwable $e) {
            // Silently log potential issues to avoid disrupting the main request execution
            logger()->error("[BassetCss] Error processing assets in CSS file: {$asset}. Message: " . $e->getMessage());
        }
    }
}
