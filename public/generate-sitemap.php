<?php
// require_once('./includes/common.php');
$WEBSITE_URL = "https://new.pmg-goa.com/";
$static_urls = [];

$static_pages = [
    ['file' => '/var/www/html/new.pmg-goa.com/', 'url' => $WEBSITE_URL . 'index.php', 'priority' => '1.0'],
    ['file' => '/var/www/html/new.pmg-goa.com/about_us.php', 'url' => $WEBSITE_URL . 'about_us.php', 'priority' => '1.0'],
    ['file' => '/var/www/html/new.pmg-goa.com/testimonials.php', 'url' => $WEBSITE_URL . 'testimonials.php', 'priority' => '1.0'],
    ['file' => '/var/www/html/new.pmg-goa.com/past-deals.php', 'url' => $WEBSITE_URL . 'past-deals.php', 'priority' => '1.0'],
    ['file' => '/var/www/html/new.pmg-goa.com/contact.php', 'url' => $WEBSITE_URL . 'contact.php', 'priority' => '1.0'],
    ['file' => '/var/www/html/new.pmg-goa.com/list-property-goa-sale.php', 'url' => $WEBSITE_URL . 'list-property-goa-sale.php', 'priority' => '1.0']
];

foreach ($static_pages as $page) {
    $lastmod = file_exists($page['file']) ? date('Y-m-d', filemtime($page['file'])) : date('Y-m-d');

    $static_urls[] = [
        'loc' => $page['url'],
        'lastmod' => $lastmod,
        'priority' => $page['priority']
    ];
}


$category_arr = sql_query("SELECT iPropClassID, vUrl FROM gen_propclass WHERE cStatus = 'A' and cWebsiteDisplay='Y'");
while ($row = sql_fetch_assoc($category_arr)) {
    $category_urls[] = [
        'loc' => 'https://www.new.pmg-goa.com/' . $row['vUrl'],
        'lastmod' => date('Y-m-d\TH:i:sP'),
        'priority' => '1.0'
    ];
}
$property_arr = sql_query("SELECT p.iPropertyID, pw.vUrl FROM property p LEFT JOIN property_website_details pw ON p.iPropertyID=pw.iPropertyID WHERE p.cStatus = 'A' and p.cWebsiteDisplay='Y'");
while ($row = sql_fetch_assoc($property_arr)) {
    $property_urls[] = [
        'loc' => 'https://www.new.pmg-goa.com/' . $row['vUrl'].'.html',
        'lastmod' => date('Y-m-d\TH:i:sP'),
        'priority' => '1.0'
    ];
}


// --- Step 3: Merge & Build XML ---
$all_urls = array_merge($static_urls, $category_urls, $property_urls);
$sitemap = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
$sitemap .= "<urlset xmlns=\"https://www.sitemaps.org/schemas/sitemap/0.9\">\n";

foreach ($all_urls as $url) {
    $sitemap .= "  <url>\n";
    $sitemap .= "    <loc>{$url['loc']}</loc>\n";
    $sitemap .= "    <lastmod>{$url['lastmod']}</lastmod>\n";
    $sitemap .= "    <priority>{$url['priority']}</priority>\n";
    $sitemap .= "  </url>\n";
}

$sitemap .= "</urlset>";

// --- Step 4: Save File ---
$save_path = '/var/www/html/new.pmg-goa.com/pmg-sitemap.xml';
$result = file_put_contents($save_path, $sitemap);
if ($result === false) {
    $sitemap_status = ['success' => false, 'error' => 'Failed to write sitemap file at ' . $save_path];
} else {
    $sitemap_status = ['success' => true];
}
?>