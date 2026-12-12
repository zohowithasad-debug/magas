<?php

// Public static pages and service pages. Slugs match the live site's URLs.
return [
    'brand_color' => '#465acd',

    // The products MAGAS promotes in the "Pick a product to advertise" section on the home page. Names must match tiles there.
    'featured_product' => ['SMEs', "PRO's"],

    // Main menu, same grouping as the live site.
    'menu' => [
        ['label' => 'SMEs', 'href' => 'sme'],
        ['label' => "PRO's", 'items' => [['PRO Premium', 'pro-premium'], ['PRO Standard', 'pro-standard', 'Free']]],
        ['label' => 'Opportunities', 'items' => [['Opportunities', 'opportunities'], ['Classifieds', 'classifieds-general', 'Free'], ['Job posts', 'classifieds-jobs']]],
        ['label' => 'Insights', 'items' => [['Whitepapers and PR', 'whitepaper-and-pr'], ['Videos', 'magasvideos'], ['Blogs', 'blog', 'Free']]],
        ['label' => 'Services', 'items' => [["API's and tools", 'solutions'], ['Advertising solutions', 'advertising-products'], ['Services à la carte', 'services-ala-cart'], ['Service packages', 'services-packages']]],
        ['label' => 'Network', 'items' => [['MAGAS Network', 'magas-network'], ['Become an Elite member', 'advertising-products']]],
    ],

    'sections' => [
        'about-us' => 'About MAGAS',
        'contact-us' => 'Contact Us',
        'Faq' => 'FAQ',
        'classifieds-general' => 'Classifieds',
        'classifieds-jobs' => 'Jobs',
        'opportunities' => 'Business Opportunities',
        'blog' => 'Blog',
        'magasvideos' => 'MAGAS Videos',
        'magas-network' => 'MAGAS Network',
        'pro-standard' => 'PRO Standard',
        'pro-premium' => 'PRO Premium',
        'advertising-products' => 'Advertising Products',
        'services-ala-cart' => 'Services A La Carte',
        'media' => 'Media',
        'terms-of-use' => 'Terms of use',
        'solutions' => 'API\'s and tools',
        'services-packages' => 'Service packages',
    ],

    'services' => [
        'accounting', 'auditing', 'business-advisory', 'business-liquidation',
        'business-plan-writing', 'business-setup', 'content-development',
        'crisis-management', 'education', 'feasibility-studies', 'healthcare',
        'insurance', 'intellectual-property', 'kyc-credit-check',
        'management-consultancy', 'manpower-supply', 'media-and-pr',
        'multilingual-translation', 'oil-gas', 'real-estate', 'advertising', 'trading', 'travel-tourism',
    ],
];
