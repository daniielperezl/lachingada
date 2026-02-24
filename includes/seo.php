<?php
/**
 * La Chingada - Inyección de SEO y Scripts de Terceros
 * Genera meta tags, JSON-LD, Open Graph y snippets de tracking
 */

/**
 * Obtener configuración SEO de una página
 */
function getSeoPage(string $page): array {
    $defaults = [
        'title'               => getSetting('site_name', 'La Chingada') . ' - Restaurante Mexicano en Cartagena',
        'description'         => getSetting('site_description', 'Auténtica cocina mexicana en Cartagena, Colombia. Sabores tradicionales, ambiente vibrante y los mejores tacos de la ciudad.'),
        'keywords'            => 'restaurante mexicano cartagena, tacos cartagena, comida mexicana colombia, la chingada restaurante',
        'og_title'            => '',
        'og_description'      => '',
        'og_image'            => SITE_URL . '/assets/images/og-default.jpg',
        'twitter_title'       => '',
        'twitter_description' => '',
        'canonical'           => SITE_URL . '/' . ($page === 'home' ? '' : $page),
    ];

    try {
        $row = dbQueryOne(
            "SELECT * FROM " . DB_PREFIX . "seo_pages WHERE page = ?",
            [$page]
        );
        if ($row) {
            foreach ($defaults as $key => $default) {
                if (!empty($row[$key])) {
                    $defaults[$key] = $row[$key];
                }
            }
        }
    } catch (Exception $e) {
        // Si la BD no está lista, usar defaults
    }

    return $defaults;
}

/**
 * Renderizar todos los meta tags SEO para el <head>
 */
function renderSeoHead(string $page): void {
    $seo      = getSeoPage($page);
    $siteName = getSetting('site_name', 'La Chingada');
    $title    = !empty($seo['title']) ? $seo['title'] : $siteName;

    echo "\n    <!-- SEO Meta Tags -->\n";
    echo '    <title>' . e($title) . '</title>' . "\n";
    echo '    <meta name="description" content="' . attr($seo['description']) . '">' . "\n";
    if (!empty($seo['keywords'])) {
        echo '    <meta name="keywords" content="' . attr($seo['keywords']) . '">' . "\n";
    }
    echo '    <link rel="canonical" href="' . attr($seo['canonical']) . '">' . "\n";

    // Open Graph
    echo "\n    <!-- Open Graph -->\n";
    echo '    <meta property="og:type" content="restaurant">' . "\n";
    echo '    <meta property="og:site_name" content="' . attr($siteName) . '">' . "\n";
    echo '    <meta property="og:title" content="' . attr(!empty($seo['og_title']) ? $seo['og_title'] : $title) . '">' . "\n";
    echo '    <meta property="og:description" content="' . attr(!empty($seo['og_description']) ? $seo['og_description'] : $seo['description']) . '">' . "\n";
    echo '    <meta property="og:url" content="' . attr($seo['canonical']) . '">' . "\n";
    if (!empty($seo['og_image'])) {
        echo '    <meta property="og:image" content="' . attr($seo['og_image']) . '">' . "\n";
    }

    // Twitter Card
    echo "\n    <!-- Twitter Card -->\n";
    echo '    <meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '    <meta name="twitter:title" content="' . attr(!empty($seo['twitter_title']) ? $seo['twitter_title'] : $title) . '">' . "\n";
    echo '    <meta name="twitter:description" content="' . attr(!empty($seo['twitter_description']) ? $seo['twitter_description'] : $seo['description']) . '">' . "\n";
    if (!empty($seo['og_image'])) {
        echo '    <meta name="twitter:image" content="' . attr($seo['og_image']) . '">' . "\n";
    }

    // Google Search Console verificación
    $gscTag = getSetting('gsc_verification', '');
    if (!empty($gscTag)) {
        echo '    <meta name="google-site-verification" content="' . attr($gscTag) . '">' . "\n";
    }

    // JSON-LD Schema.org Restaurant
    renderSchemaOrg();

    // Scripts de terceros en <head>
    renderHeadScripts();
}

/**
 * Renderizar Schema.org JSON-LD para restaurante
 */
function renderSchemaOrg(): void {
    $siteName   = getSetting('site_name', 'La Chingada');
    $address    = getSetting('address', 'Cartagena de Indias, Colombia');
    $phone      = getSetting('phone', '');
    $email      = getSetting('contact_email', '');
    $siteUrl    = defined('SITE_URL') ? SITE_URL : '';
    $lat        = getSetting('latitude', '10.3910');
    $lng        = getSetting('longitude', '-75.4794');
    $openHours  = getSetting('schema_hours', 'Mo-Fr 12:00-22:00, Sa-Su 12:00-23:00');
    $priceRange = getSetting('price_range', '$$');
    $cuisine    = getSetting('cuisine_type', 'Mexican');
    $logoUrl    = getSetting('logo', '') ? uploadUrl(getSetting('logo')) : $siteUrl . '/assets/images/logo.svg';

    $schema = [
        '@context'        => 'https://schema.org',
        '@type'           => 'Restaurant',
        'name'            => $siteName,
        'url'             => $siteUrl,
        'logo'            => $logoUrl,
        'telephone'       => $phone,
        'email'           => $email,
        'servesCuisine'   => $cuisine,
        'priceRange'      => $priceRange,
        'currenciesAccepted' => 'COP',
        'address'         => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => $address,
            'addressLocality' => 'Cartagena de Indias',
            'addressRegion'   => 'Bolívar',
            'addressCountry'  => 'CO',
        ],
        'geo'             => [
            '@type'     => 'GeoCoordinates',
            'latitude'  => $lat,
            'longitude' => $lng,
        ],
        'openingHours'    => $openHours,
        'hasMenu'         => $siteUrl . '/menu',
        'acceptsReservations' => 'True',
    ];

    echo "\n    <!-- Schema.org JSON-LD -->\n";
    echo '    <script type="application/ld+json">' . "\n";
    echo '    ' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
    echo '    </script>' . "\n";
}

/**
 * Renderizar scripts de terceros en el <head>
 */
function renderHeadScripts(): void {
    // Google Tag Manager
    $gtmId = getSetting('gtm_id', '');
    if (!empty($gtmId)) {
        echo <<<HTML
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','{$gtmId}');</script>
    <!-- End Google Tag Manager -->

HTML;
    }

    // Google Analytics 4
    $ga4Id = getSetting('ga4_id', '');
    if (!empty($ga4Id)) {
        echo <<<HTML
    <!-- Google Analytics 4 -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={$ga4Id}"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '{$ga4Id}');
    </script>
    <!-- End Google Analytics 4 -->

HTML;
    }

    // Meta Pixel (Facebook/Instagram)
    $metaPixelId = getSetting('meta_pixel_id', '');
    if (!empty($metaPixelId)) {
        echo <<<HTML
    <!-- Meta Pixel -->
    <script>
    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '{$metaPixelId}');
    fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none"
    src="https://www.facebook.com/tr?id={$metaPixelId}&ev=PageView&noscript=1"/></noscript>
    <!-- End Meta Pixel -->

HTML;
    }

    // TikTok Pixel
    $tiktokId = getSetting('tiktok_pixel_id', '');
    if (!empty($tiktokId)) {
        echo <<<HTML
    <!-- TikTok Pixel -->
    <script>
    !function (w, d, t) {
      w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];
      ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];
      ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};
      for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);
      ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};
      ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";
      ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};
      var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;
      var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
      ttq.load('{$tiktokId}');ttq.page();
    }(window, document, 'ttq');
    </script>
    <!-- End TikTok Pixel -->

HTML;
    }

    // Código personalizado en <head>
    $customHead = getSetting('custom_head_code', '');
    if (!empty($customHead)) {
        echo "\n    <!-- Código personalizado -->\n";
        echo $customHead . "\n";
    }
}

/**
 * Renderizar scripts de terceros antes del </body>
 */
function renderBodyScripts(): void {
    // Google Tag Manager noscript
    $gtmId = getSetting('gtm_id', '');
    if (!empty($gtmId)) {
        echo <<<HTML

    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$gtmId}"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->

HTML;
    }

    // Google Ads
    $googleAdsCode = getSetting('google_ads_code', '');
    if (!empty($googleAdsCode)) {
        echo "\n    <!-- Google Ads -->\n";
        echo $googleAdsCode . "\n";
    }

    // Código personalizado antes de </body>
    $customBody = getSetting('custom_body_code', '');
    if (!empty($customBody)) {
        echo "\n    <!-- Código personalizado -->\n";
        echo $customBody . "\n";
    }
}
