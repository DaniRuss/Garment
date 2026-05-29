<?php
require_once __DIR__ . '/session.php';
start_app_session();

const APP_LANGUAGES = [
    'en' => 'English',
    'am' => 'አማርኛ',
];

if (isset($_GET['lang']) && isset(APP_LANGUAGES[$_GET['lang']])) {
    $_SESSION['lang'] = $_GET['lang'];
}

function current_lang()
{
    return $_SESSION['lang'] ?? 'en';
}

function is_amharic()
{
    return current_lang() === 'am';
}

function translations()
{
    static $translations = null;

    if ($translations !== null) {
        return $translations;
    }

    $translations = [
        'Kenan Garment ERP' => 'ከነዓን ጋርመንት ERP',
        'Kenan ERP' => 'ከነዓን ERP',
        'Kenan Garment' => 'ከነዓን ጋርመንት',
        'Kenan Garment Design Gallery' => 'የከነዓን ጋርመንት ዲዛይን ጋለሪ',
        'Sign in to manage orders, designs, and production flow.' => 'ትዕዛዞችን፣ ዲዛይኖችን እና የምርት ሂደትን ለመቆጣጠር ይግቡ።',
        'Please enter username and password.' => 'እባክዎ የተጠቃሚ ስም እና የይለፍ ቃል ያስገቡ።',
        'Invalid username or password.' => 'የተጠቃሚ ስም ወይም የይለፍ ቃል ትክክል አይደለም።',
        'Username' => 'የተጠቃሚ ስም',
        'Password' => 'የይለፍ ቃል',
        'Login' => 'ግባ',
        'Sign out' => 'ውጣ',
        'Logged in as' => 'የገቡት በ',
        'Language' => 'ቋንቋ',
        'English' => 'እንግሊዝኛ',
        'Amharic' => 'አማርኛ',
        'Access denied' => 'መዳረሻ ተከልክሏል',
        'Your account cannot open this page.' => 'መለያዎ ይህን ገጽ መክፈት አይችልም።',

        'Dashboard' => 'ዳሽቦርድ',
        'New customer order' => 'አዲስ የደንበኛ ትዕዛዝ',
        'Active orders' => 'ንቁ ትዕዛዞች',
        'Shipped orders' => 'የተላኩ ትዕዛዞች',
        'Cut queue' => 'የቁረጥ ሰልፍ',
        'Printing queue' => 'የህትመት ሰልፍ',
        'Heat press queue' => 'የሙቀት ፕሬስ ሰልፍ',
        'Heat press resolver' => 'የሙቀት ፕሬስ ማስተካከያ',
        'Sewing queue' => 'የስፌት ሰልፍ',
        'Sewing report' => 'የስፌት ሪፖርት',
        'Remark resolver' => 'የማስታወሻ ማስተካከያ',
        'Printing remarks' => 'የህትመት ማስታወሻዎች',
        'Production remarks' => 'የምርት ማስታወሻዎች',
        'Order updates' => 'የትዕዛዝ ዝማኔዎች',
        'Requests' => 'ጥያቄዎች',
        'Design gallery' => 'የዲዛይን ጋለሪ',
        'Design Gallery' => 'የዲዛይን ጋለሪ',
        'Upload design' => 'ዲዛይን ጫን',
        'Ad hoc report' => 'ልዩ ሪፖርት',
        'Financial report' => 'የፋይናንስ ሪፖርት',
        'Log report' => 'የመዝገብ ሪፖርት',
        'User registration' => 'የተጠቃሚ ምዝገባ',
        'Staff Login' => 'የሰራተኞች መግቢያ',
        'Cut Queue' => 'የቁረጥ ሰልፍ',
        'Printing Queue' => 'የህትመት ሰልፍ',
        'Heat Press Queue' => 'የሙቀት ፕሬስ ሰልፍ',
        'Heat Press Resolver' => 'የሙቀት ፕሬስ ማስተካከያ',
        'Sewing Queue' => 'የስፌት ሰልፍ',
        'System Log Report' => 'የሲስተም መዝገብ ሪፖርት',
        'Financial Report' => 'የፋይናንስ ሪፖርት',
        'Customer Order Registration' => 'የደንበኛ ትዕዛዝ ምዝገባ',
        'Upload Graphics Design' => 'የግራፊክስ ዲዛይን ጫን',
        'Active Orders' => 'ንቁ ትዕዛዞች',
        'Pinned VIP Orders' => 'የተለዩ VIP ትዕዛዞች',
        'ERP overview' => 'የERP አጠቃላይ እይታ',
        'Order Status Report' => 'የትዕዛዝ ሁኔታ ሪፖርት',
        'By Order Type' => 'በትዕዛዝ አይነት',
        'By Status' => 'በሁኔታ',
        'Monthly Financial Trend' => 'ወርሃዊ የፋይናንስ አቅጣጫ',
        'Order Ledger' => 'የትዕዛዝ መዝገብ',
        'Selected designs' => 'የተመረጡ ዲዛይኖች',

        'Customer and Order Detail' => 'የደንበኛ እና የትዕዛዝ ዝርዝር',
        'Order item table' => 'የትዕዛዝ እቃዎች ሰንጠረዥ',
        'Order #' => 'ትዕዛዝ #',
        'Team' => 'ቡድን',
        'Customer' => 'ደንበኛ',
        'Customer type' => 'የደንበኛ አይነት',
        'Team name' => 'የቡድን ስም',
        'Customer name' => 'የደንበኛ ስም',
        'Phone' => 'ስልክ',
        'Optional phone' => 'ተጨማሪ ስልክ',
        'Category' => 'ምድብ',
        'Fabric quality' => 'የጨርቅ ጥራት',
        'Order type' => 'የትዕዛዝ አይነት',
        'Neck type' => 'የአንገት አይነት',
        'Quantity' => 'ብዛት',
        'Coach count' => 'የኮች ብዛት',
        'Status' => 'ሁኔታ',
        'Delivery date' => 'የመላኪያ ቀን',
        'Registered by' => 'የመዘገበው',
        'Registered at' => 'የተመዘገበበት ጊዜ',
        'Prepayment' => 'ቅድመ ክፍያ',
        'Outstanding' => 'ቀሪ ክፍያ',
        'Description' => 'መግለጫ',
        'Description ' => 'መግለጫ ',
        '(optional)' => '(አማራጭ)',
        'Selected designs' => 'የተመረጡ ዲዛይኖች',
        'Code number' => 'የኮድ ቁጥር',
        'Best for' => 'ለሚመች',
        'Dominating color' => 'ዋና ቀለም',
        'Main color' => 'ዋና ቀለም',
        'Second color' => 'ሁለተኛ ቀለም',
        'Designed image' => 'የዲዛይን ምስል',
        'Back text' => 'የጀርባ ጽሁፍ',
        'Size' => 'መጠን',
        'Type' => 'አይነት',
        'Remark' => 'ማስታወሻ',
        'Print remark' => 'የህትመት ማስታወሻ',
        'Print status' => 'የህትመት ሁኔታ',
        'Heat remark' => 'የሙቀት ማስታወሻ',
        'Heat status' => 'የሙቀት ሁኔታ',
        'Sewing remark' => 'የስፌት ማስታወሻ',
        'Sewing status' => 'የስፌት ሁኔታ',
        'Sewing action' => 'የስፌት እርምጃ',
        'Size Summary' => 'የመጠን ማጠቃለያ',
        'Total' => 'ጠቅላላ',
        'Qty' => 'ብዛት',
        'Quality' => 'ጥራት',
        'Design' => 'ዲዛይን',
        'Delivery' => 'መላኪያ',
        'Action' => 'እርምጃ',
        'Actor' => 'ፈጻሚ',
        'Detail' => 'ዝርዝር',
        'Orders' => 'ትዕዛዞች',
        'Value' => 'ዋጋ',
        'Collected' => 'የተሰበሰበ',
        'Month' => 'ወር',
        'Created' => 'የተፈጠረበት',
        'Date' => 'ቀን',
        'User' => 'ተጠቃሚ',
        'Entity' => 'አካል',
        'Details' => 'ዝርዝሮች',
        'IP' => 'IP',
        'Period' => 'ጊዜ',
        'From' => 'ከ',
        'To' => 'እስከ',
        'Payment' => 'ክፍያ',
        'Generate' => 'አመንጭ',
        'Print report' => 'ሪፖርት አትም',
        'Register order' => 'ትዕዛዝ መዝግብ',
        'Save changes' => 'ለውጦችን አስቀምጥ',
        'Filter' => 'አጣራ',
        'Reset' => 'ዳግም አስጀምር',
        'Search' => 'ፈልግ',
        'All sizes' => 'ሁሉም መጠኖች',
        'All types' => 'ሁሉም አይነቶች',
        'Printed' => 'ታትሟል',
        'Heat Press Done' => 'ሙቀት ፕሬስ ተጠናቋል',
        'Done All' => 'ሁሉንም ጨርስ',
        'Design Done' => 'ዲዛይን ተጠናቋል',
        'Done' => 'ተጠናቋል',
        'Noted' => 'ተመዝግቧል',
        'Waiting heat' => 'ሙቀት እየጠበቀ',
        'Back' => 'ተመለስ',
        'Edit' => 'አስተካክል',
        'Pay' => 'ክፈል',
        'Cut (Done)' => 'ቁረጥ (ተጠናቋል)',

        'new' => 'አዲስ',
        'in progress' => 'በሂደት ላይ',
        'in_progress' => 'በሂደት ላይ',
        'cut' => 'ተቆርጧል',
        'done' => 'ተጠናቋል',
        'payed' => 'ተከፍሏል',
        'shipped' => 'ተልኳል',
        'cancelled' => 'ተሰርዟል',
        'pending' => 'በመጠባበቅ ላይ',
        'printed' => 'ታትሟል',
        'remark' => 'ማስታወሻ',
        'noted' => 'ተመዝግቧል',
        'owner' => 'ባለቤት',
        'admin' => 'አስተዳዳሪ',
        'front desk' => 'ፊት ዴስክ',
        'front_desk' => 'ፊት ዴስክ',
        'graphics design' => 'ግራፊክስ ዲዛይን',
        'graphics_design' => 'ግራፊክስ ዲዛይን',
        'sublimation printing' => 'ሰብሊሜሽን ህትመት',
        'sublimation_printing' => 'ሰብሊሜሽን ህትመት',
        'heat press' => 'ሙቀት ፕሬስ',
        'heat_press' => 'ሙቀት ፕሬስ',
        'sewing' => 'ስፌት',
        'players' => 'ተጫዋቾች',
        'goal keeper' => 'ግብ ጠባቂ',
        'goal_keeper' => 'ግብ ጠባቂ',
        'coach' => 'ኮች',
    ];

    return $translations;
}

function t($text)
{
    if (!is_amharic()) {
        return $text;
    }

    $translations = translations();
    return $translations[$text] ?? $text;
}

function te($text)
{
    return htmlspecialchars(t($text), ENT_QUOTES, 'UTF-8');
}

function lang_switch_url($lang)
{
    $query = $_GET;
    $query['lang'] = $lang;
    $path = $_SERVER['PHP_SELF'] ?? '';
    $qs = http_build_query($query);

    return htmlspecialchars($path . ($qs !== '' ? '?' . $qs : ''), ENT_QUOTES, 'UTF-8');
}

function translate_html($html)
{
    if (!is_amharic()) {
        return $html;
    }

    $translations = translations();
    foreach (array_keys($translations) as $key) {
        if (preg_match('/^[a-z_ ]+$/', $key)) {
            unset($translations[$key]);
        }
    }
    uksort($translations, function ($a, $b) {
        return strlen($b) <=> strlen($a);
    });

    return strtr($html, $translations);
}

function begin_translation_buffer()
{
    if (!defined('APP_TRANSLATION_BUFFER_STARTED')) {
        define('APP_TRANSLATION_BUFFER_STARTED', true);
        ob_start('translate_html');
    }
}
?>
