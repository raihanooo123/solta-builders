<?php

/*
| Interface wording for the public site (labels, accessible names, fixed
| phrases). Content such as menu labels, company details and page copy comes
| from the database and settings, not from here.
*/

return [

    'skip_to_content' => 'Skip to main content',
    'opens_in_new_tab' => '(opens in a new tab)',

    'header' => [
        'home' => ':name, home page',
        'main_navigation' => 'Main',
        'open_menu' => 'Menu',
        'open_menu_label' => 'Open menu',
        'close_menu' => 'Close menu',
        'call_us' => 'Call us on :phone',
        'all_services' => 'View all services',
    ],

    'mobile_menu' => [
        'title' => 'Menu',
        'show_submenu' => 'Show :label',
        'contact' => 'Get in touch',
    ],

    'action_bar' => [
        'label' => 'Contact',
        'call' => 'Call',
        'whatsapp' => 'WhatsApp',
        'whatsapp_label' => 'Message us on WhatsApp',
    ],

    'footer' => [
        'label' => 'Footer',
        'contact' => 'Contact',
        'phone' => 'Phone',
        'email' => 'Email',
        'whatsapp' => 'WhatsApp',
        'opening_hours' => 'Opening hours',
        'follow' => 'Follow us',
        'covering' => 'Covering :area',
        'registration' => ':name is a private limited company registered in :place, company number :number.',
        'registered_office' => 'Registered office: :address.',
        'vat' => 'VAT number: :number.',
        'copyright' => '© :year :name',
        'cookie_settings' => 'Cookie settings',
    ],

    'days' => [
        'monday' => 'Monday',
        'tuesday' => 'Tuesday',
        'wednesday' => 'Wednesday',
        'thursday' => 'Thursday',
        'friday' => 'Friday',
        'saturday' => 'Saturday',
        'sunday' => 'Sunday',
    ],

    'hours' => [
        'day_range' => ':first to :last',
        'day_pair' => ':first and :second',
        'period' => ':opens to :closes',
        'closed' => 'Closed',
    ],

    'socials' => [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'linkedin' => 'LinkedIn',
        'x' => 'X',
        'twitter' => 'X',
        'youtube' => 'YouTube',
        'tiktok' => 'TikTok',
        'houzz' => 'Houzz',
        'checkatrade' => 'Checkatrade',
        'trustpilot' => 'Trustpilot',
        'google' => 'Google',
    ],

    'home' => [
        'call' => 'Call :phone',
        'postcode_label' => 'Your postcode',
        'postcode_hint' => 'For example, LU1 1AA',
        'postcode_submit' => 'Check',
        'check_postcode' => 'Check your postcode',
        'step' => 'Step :number',
        'all_services' => 'View all services',
        'all_projects' => 'View all projects',
        'review_source' => 'Review on :source',
        'reviewed' => 'Reviewed :date',
    ],

    'trust' => [
        'reviews_one' => 'from :count review',
        'reviews_many' => 'from :count reviews',
        'insurance' => ':type insurance',
        'verify' => '(verify membership, opens in a new tab)',
        'rating' => 'Rated :rating out of :max',
    ],

    'breadcrumbs' => [
        'label' => 'Breadcrumb',
        'home' => 'Home',
    ],

    'page_titles' => [
        'services' => 'Services',
        'contact' => 'Contact us',
        'areas' => 'Areas we cover',
    ],

    'meta' => [
        'title' => ':page | :company',
        'share_image_alt' => ':company logo',
    ],

    'contact' => [
        'details_heading' => 'Get in touch',
        'based_in' => 'Based in :town',
        'covering' => 'Covering :area',
        'meta_description' => 'Contact :company, building contractors based in :town: phone, WhatsApp, email and opening hours.',
        'ways' => 'Ways to contact us',
        'location_label' => 'Location',
        'quote_heading' => 'Get a free quote',
        'quote_body' => 'The quickest way to get a price: tell us about your project and we will come back to you.',
        'checker_heading' => 'Check we cover your area',
        'checker_label' => 'Your postcode',
    ],

    'portfolio' => [
        'breadcrumb' => 'Projects',
        'heading' => 'Recent projects',
        'examples_heading' => 'Project types we deliver',
        'all_services' => 'All services',
        'all_areas' => 'All areas',
        'filter_service' => 'Service',
        'filter_area' => 'Area',
        'clear' => 'Clear filters',
        'results' => '{0} No projects|{1} :count project|[2,*] :count projects',
        'none' => 'No projects match these filters yet.',
        'view' => 'View project',
        'gallery' => 'Photos',
        'open_photo' => 'Open photo :number of :total',
        'compare' => 'Before and after',
        'compare_label' => 'Before and after comparison: slide to compare',
        'compare_value' => ':percent% after shown',
        'before' => 'Before',
        'after' => 'After',
        'reviews' => 'What the customer said',
        'weeks' => '{1} :count week|[2,*] :count weeks',
        'facts' => [
            'service' => 'Service',
            'location' => 'Location',
            'completed' => 'Completed',
            'duration' => 'Duration',
            'budget' => 'Budget',
        ],
        'story' => [
            'brief' => 'The brief',
            'challenge' => 'The challenge',
            'solution' => 'What was done',
            'approach' => 'How it is usually done',
            'outcome' => 'The outcome',
        ],
    ],

    'lightbox' => [
        'Previous' => 'Previous photo',
        'Next' => 'Next photo',
        'Close' => 'Close',
        'Lightbox' => 'Photo viewer',
        'Photo gallery' => 'Photos',
        'Carousel' => 'carousel',
        'Slide' => 'photo',
        'counter' => '{index} of {total}',
    ],

    'inspiration' => [
        'notice' => 'Inspiration only: these photos show other people’s projects, not Solta Builders’ work.',
        'credit' => 'Photo: :credit',
        'previous' => 'Previous photos',
        'next' => 'Next photos',
    ],

    'pages' => [
        'last_reviewed' => 'Last reviewed :date',
        'contents' => 'On this page',
        'empty' => 'This page has no content yet.',
    ],

    'errors' => [
        '403' => [
            'title' => 'Access denied',
            'body' => 'You do not have permission to view this page.',
        ],
        '404' => [
            'title' => 'Page not found',
            'body' => 'The page you were looking for does not exist or has moved.',
        ],
        '410' => [
            'title' => 'Page removed',
            'body' => 'This page has been removed and is no longer available.',
        ],
        '429' => [
            'title' => 'Too many requests',
            'body' => 'You have made too many requests in a short time. Please wait a minute and try again.',
        ],
        '500' => [
            'title' => 'Something went wrong',
            'body' => 'Sorry, there is a problem on our side. Please try again in a few minutes.',
        ],
        '503' => [
            'title' => 'Back shortly',
            'body' => 'The website is being updated. Please try again in a few minutes.',
        ],
        'code' => 'Error :status',
        'home' => 'Go to the home page',
        'services' => 'See our services',
        'call' => 'Call :phone',
    ],

    'consent' => [
        'heading' => 'Cookie choices',
        'body' => 'We use essential cookies to make this website work. With your permission we would also like to use the optional cookies below. Nothing optional is set unless you accept it.',
        'policy' => 'Read our cookie policy',
        'accept_all' => 'Accept all',
        'reject_all' => 'Reject all',
        'manage' => 'Manage preferences',
        'preferences_title' => 'Cookie preferences',
        'preferences_intro' => 'Choose which optional cookies we may use. You can change this at any time from "Cookie settings" at the bottom of every page.',
        'essential' => 'Essential',
        'essential_description' => 'Needed for the website to work, for example to keep the quote form secure.',
        'always_on' => 'Always on',
        'save' => 'Save preferences',
        'saved' => 'Your cookie choices have been saved.',
        'categories' => [
            'attribution' => [
                'label' => 'Campaign tracking',
                'description' => 'Remembers which advert or campaign link brought you here (for up to 30 days), so it is included if you later ask for a quote.',
            ],
        ],
    ],

    'services' => [
        'jump_to' => 'Jump to a category',
    ],

    'areas' => [
        'meta_title' => 'Builders in :area | :company',
        'meta_description' => 'Building work in :area by :company.',
    ],

    'validation' => [
        'postcode_format' => 'Enter a full UK postcode, for example LU1 1AA.',
        'postcode_unknown' => 'We could not find that postcode. Please check it and try again.',
        'phone' => 'Enter a UK phone number, for example 01632 960123.',
        'phone_required' => 'Enter a phone number so we can call or message you.',
        'turnstile' => 'The spam check did not complete. Please try again.',
        'too_fast' => 'That was quicker than we expected. Please check your details and send again.',
        'spam' => 'This request could not be sent.',
        'contact_consent' => 'Tick the box to let us contact you about your request.',
        'file_type' => 'Files must be photos (JPEG, PNG, WebP or HEIC) or PDFs.',
        'file_size' => 'Each file must be :max MB or smaller.',
        'file_count' => 'You can add up to :max files.',
        'files_total' => 'Files must add up to :max MB or less.',
    ],

    'quote' => [
        'title' => 'Get a free quote',
        'meta_description' => 'Tell :company about your building project and get a free, no-obligation quote.',
        'intro' => 'Four short steps. We only use your details to respond to your request.',
        'step' => 'Step :current of :total',
        'steps' => [
            'postcode' => 'Your postcode',
            'project' => 'Your project',
            'contact' => 'Your details',
            'review' => 'Check and send',
        ],
        'next' => 'Continue',
        'back' => 'Back',
        'submit' => 'Send my request',
        'sending' => 'Sending…',
        'check' => 'Check postcode',
        'checking' => 'Checking…',
        'edit' => 'Change',
        'optional' => 'optional',
        'error_summary' => 'There is a problem',
        'no_js' => 'This form needs JavaScript for its spam check. You can also call or email us instead.',
        'fields' => [
            'postcode' => 'Postcode of the property',
            'service' => 'Type of work',
            'service_any' => 'Not sure yet',
            'description' => 'Tell us about the project',
            'description_hint' => 'What would you like done? Include sizes, rooms or anything we should know.',
            'timeframe' => 'When would you like to start?',
            'budget' => 'Rough budget',
            'budget_any' => 'Prefer not to say',
            'attachments' => 'Photos or plans',
            'attachments_hint' => 'Up to :count files, :size MB each and :total MB in total. JPEG, PNG, WebP, HEIC or PDF.',
            'remove_file' => 'Remove :name',
            'name' => 'Your name',
            'email' => 'Email address',
            'phone' => 'Phone number',
            'contact_method' => 'How should we contact you?',
            'customer_type' => 'You are a',
            'contact_consent' => 'I agree to :company contacting me about this request.',
            'contact_consent_privacy' => 'How we use your information is explained in our privacy notice.',
            'marketing_consent' => 'Send me occasional news and offers. You can unsubscribe at any time.',
        ],
        'attributes' => [
            'postcode' => 'postcode',
            'service_id' => 'type of work',
            'description' => 'project description',
            'timeframe' => 'start date',
            'budget_band' => 'budget',
            'attachments' => 'files',
            'attachments.*' => 'file',
            'name' => 'name',
            'email' => 'email address',
            'phone' => 'phone number',
            'preferred_contact_method' => 'contact method',
            'customer_type' => 'customer type',
        ],
        'contact_methods' => [
            'phone' => 'Phone call',
            'email' => 'Email',
            'whatsapp' => 'WhatsApp',
        ],
        'thanks' => [
            'title' => 'Thank you',
            'heading' => 'We have received your request',
            'reference' => 'Your reference',
            'body' => 'We have sent a confirmation to your email address. Please quote your reference if you contact us.',
            'home' => 'Back to the home page',
        ],
    ],

    'coverage' => [
        'label' => 'Postcode',
        'result' => 'Result for :postcode',
        'continue' => 'Continue to your quote',
    ],

    'mail' => [
        'no' => 'No',
        'lead_received' => [
            'subject' => 'New quote request :reference (:postcode)',
            'heading' => 'New quote request :reference',
            'files' => 'Files (:count)',
            'files_note' => 'File links need an admin sign-in and expire on :date.',
        ],
        'fields' => [
            'reference' => 'Reference',
            'received' => 'Received',
            'name' => 'Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'preferred_contact' => 'Preferred contact',
            'customer_type' => 'Customer type',
            'postcode' => 'Postcode',
            'coverage' => 'Coverage',
            'service' => 'Type of work',
            'timeframe' => 'Start',
            'budget' => 'Budget',
            'contact_consent' => 'Contact consent',
            'marketing_consent' => 'Marketing consent',
            'privacy_version' => 'Privacy notice version',
            'utm' => 'Campaign (UTM)',
            'ip' => 'IP address',
            'user_agent' => 'Browser',
            'description' => 'Project description',
            'estimate' => 'Estimate shown',
        ],
    ],

    'estimate' => [
        'title' => 'Cost estimator',
        'heading' => 'How much will it cost?',
        'meta_description' => 'Get a rough price range for your building project in a few clicks.',
        'intro' => 'Choose the type of work and a few details for a rough price range. It is a guide, not a quote.',
        'range' => ':low to :high',
        'vat_registered' => 'Including VAT at 20%.',
        'vat_not_registered' => 'No VAT is charged.',
        'service' => 'Type of work',
        'quantity' => 'Size',
        'finish' => 'Finish',
        'extras' => 'Extras',
        'calculate' => 'Show my estimate',
        'calculating' => 'Calculating…',
        'result' => 'Estimated price',
        'assumptions' => 'What this assumes',
        'get_quote' => 'Get an exact quote',
        'no_rule' => 'We cannot estimate this type of work online. Ask us for a quote instead.',
        'from_estimator' => 'Your estimate',
        'units' => [
            'sqm' => 'm²',
            'linear_m' => 'metres',
            'item' => 'items',
            'room' => 'rooms',
            'project' => '',
        ],
        'attributes' => [
            'service_id' => 'type of work',
            'quantity' => 'size',
            'finish' => 'finish',
            'extras' => 'extras',
            'extras.*' => 'extra',
        ],
    ],

];
