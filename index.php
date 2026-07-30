<?php
// Enable during development only
// ini_set("display_errors", 1);
// ini_set("display_startup_errors", 1);
// error_reporting(E_ALL);

class Item {
    public $ID = '';
    public $Amount = 0;
    public $Price = 0;
    public $Description = '';
    public $Name = '';
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function getNodeValue($node, $tagName, $default = '') {
    $elements = $node->getElementsByTagName($tagName);

    if ($elements->length === 0 || $elements->item(0) === null) {
        return $default;
    }

    return trim($elements->item(0)->nodeValue);
}

function getInitials($name) {
    $name = trim((string)$name);

    if ($name === '') {
        return 'NA';
    }

    $parts = preg_split('/\s+/', $name);
    $initials = '';

    foreach ($parts as $part) {
        if ($part !== '') {
            $initials .= strtoupper(substr($part, 0, 1));
        }

        if (strlen($initials) >= 2) {
            break;
        }
    }

    return $initials ?: 'NA';
}

function genericAvatar($name) {
    $initials = getInitials($name);

    $colors = [
        '#ee2737',
        '#0f766e',
        '#2563eb',
        '#7c3aed',
        '#db2777',
        '#ea580c',
        '#0891b2',
        '#4f46e5'
    ];

    $index = abs(crc32((string)$name)) % count($colors);
    $bg = $colors[$index];

    $svg = '
    <svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">
        <rect width="160" height="160" rx="36" fill="' . $bg . '"/>
        <text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle"
              font-family="Arial, Helvetica, sans-serif" font-size="56" font-weight="700" fill="#ffffff">'
            . h($initials) .
        '</text>
    </svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function avatarUrl($name, $avatar) {
    $avatar = trim((string)$avatar);

    if ($avatar !== '') {
        return $avatar;
    }

    return genericAvatar($name);
}

function productPlaceholder($id = '') {
    $label = trim((string)$id) !== '' ? '#' . h($id) : 'Product';

    $svg = '
    <svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">
        <rect width="160" height="160" rx="28" fill="#f1f5f9"/>
        <rect x="42" y="46" width="76" height="68" rx="12" fill="#dbe1ea"/>
        <path d="M58 58h44M58 72h44M58 86h28" stroke="#64748b" stroke-width="7" stroke-linecap="round"/>
        <text x="50%" y="134" dominant-baseline="middle" text-anchor="middle"
              font-family="Arial, Helvetica, sans-serif" font-size="14" font-weight="700" fill="#64748b">'
            . $label .
        '</text>
    </svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function formatMoney($amount) {
    return number_format((float)$amount, 2, '.', ',');
}

function normalizePhone($number) {
    return preg_replace('/\D+/', '', (string)$number);
}

function buildWhatsAppUrl($number, $message) {
    $number = normalizePhone($number);

    if ($number === '') {
        return '#';
    }

    return 'https://wa.me/' . $number . '?' . http_build_query([
        'text' => $message
    ]);
}

function mapStaffRow($row, $key) {
    $row = array_pad($row, 8, '');

    return [
        'id' => trim($row[0]),
        'name' => trim($row[1]),
        'number' => trim($row[2]),
        'email' => trim($row[3]),
        'avatar' => trim($row[4]),
        'area' => trim($row[5]),
        'city' => trim($row[6]),
        'status' => strtolower(trim($row[7])) ?: 'offline',
        'key' => $key
    ];
}

function searchByValue($id, $staffList) {
    foreach ($staffList as $key => $row) {
        $staff = mapStaffRow($row, $key);

        if ($staff['id'] === (string)$id) {
            return $staff;
        }
    }

    return null;
}

function buildOrderMessage($staffName, $orderId, $orderDate, $flipbookcompleteurl, $resultMsg, $total, $shipping, $currencySymbol, $currencyCode) {
    return
        "Order details\n" .
        "Order ID: " . $orderId . "\n" .
        "Order Date: " . $orderDate . "\n" .
        "Representative: " . $staffName . "\n" .
        "Flipbook: " . $flipbookcompleteurl . "\n\n" .
        $resultMsg .
        "Subtotal: " . $currencySymbol . formatMoney($total) . "\n" .
        "Shipping: " . $currencySymbol . formatMoney($shipping) . "\n" .
        "Total: " . $currencySymbol . formatMoney($total + $shipping) . ' ' . $currencyCode;
}

$items = [];
$total = 0;
$totalAmount = 0;

$paper = '';
$flipbookcompleteurl = '';
$exportorigin = '';
$orderId = '';
$orderDate = date('Y-m-d');
$currencySymbol = '$';
$currencyCode = 'USD';
$shipping = 20.00;

if (empty($_POST['basket'])) {
    echo '
    <!DOCTYPE html>
    <html lang="en">
    <head>
	
	 		 <!-- Favicon (icon in browser tab) -->
    <link rel="icon" href="https://3472184593-files.gitbook.io/~/files/v0/b/gitbook-x-prod.appspot.com/o/spaces%2FW0UCgeNLp5UrqOZTjvsN%2Ficon%2F3RickOhM7deo2RIVF0J8%2FFavicon_Imperial_256x256.svg?alt=media&token=934723c8-a59c-4240-bdb3-ba72a9eff0b6" id="__link-icon" />
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Loading checkout</title>

        <style>
            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #091722;
                font-family: Arial, sans-serif;
                color: #fff;
            }

            .loader-card {
                text-align: center;
                padding: 32px;
                animation: fadeUp .6s ease both;
            }

            .loader {
                width: 54px;
                height: 54px;
                border: 5px solid rgba(255,255,255,.2);
                border-top-color: #ee2737;
                border-radius: 50%;
                animation: spin 1s linear infinite;
                margin: 0 auto 18px;
            }

            @keyframes spin {
                to { transform: rotate(360deg); }
            }

            @keyframes fadeUp {
                from {
                    opacity: 0;
                    transform: translateY(16px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        </style>
    </head>
    <body>
        <div class="loader-card">
            <div class="loader"></div>
            <h2>Preparing checkout...</h2>
        </div>
    </body>
    </html>';

    exit();
}

libxml_use_internal_errors(true);

$xmlDoc = new DOMDocument();
$xmlDoc->resolveExternals = false;
$xmlDoc->substituteEntities = false;

if (!$xmlDoc->loadXML($_POST['basket'], LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
    echo 'Invalid basket XML.';
    exit();
}

foreach ($xmlDoc->getElementsByTagName('item') as $xn) {
    $item = new Item();

    $item->Amount = (int)getNodeValue($xn, 'amount', 0);
    $item->ID = (string)getNodeValue($xn, 'productid');
    $item->Price = (float)getNodeValue($xn, 'price', 0);
    $item->Description = (string)getNodeValue($xn, 'description');
    $item->Name = (string)getNodeValue($xn, 'name', 'Unnamed product');

    $items[] = $item;

    $total += $item->Price * $item->Amount;
    $totalAmount += $item->Amount;
}

$shopElements = $xmlDoc->getElementsByTagName('shop');

foreach ($shopElements as $attribute) {
    $paper = $attribute->getAttribute('paper');
    $flipbookcompleteurl = $attribute->getAttribute('flipbookcompleteurl');
    $exportorigin = $attribute->getAttribute('exportorigin');
    $orderId = strtoupper($attribute->getAttribute('orderId')) ?: strtoupper(substr(md5(uniqid('', true)), 0, 8));

    $rawOrderDate = $attribute->getAttribute('orderDate');

    if (!empty($rawOrderDate)) {
        $orderDateParts = explode('T', $rawOrderDate);
        $orderDate = $orderDateParts[0] ?: date('Y-m-d');
    }
}

$queryParams = [];
$urlParts = parse_url($exportorigin);

if (!empty($urlParts['query'])) {
    parse_str($urlParts['query'], $queryParams);
}

$repId = $queryParams['rep_id'] ?? $queryParams['rep'] ?? null;

$repListLocation = 'clientlist.csv';
$staffList = [];

if (file_exists($repListLocation)) {
    $staffList = array_filter(array_map('str_getcsv', file($repListLocation)), function ($row) {
        return !empty(array_filter($row));
    });
}

$searchValue = $repId ? searchByValue($repId, $staffList) : null;

$resultMsg = '';

foreach ($items as $item) {
    $resultMsg .= $item->Amount . ' x (' . $item->ID . ') ' . $item->Name . ' ' . $item->Description . "\n";
    $resultMsg .= 'Price: ' . $currencySymbol . formatMoney($item->Price) . "\n\n";
}

$selectedRepWhatsAppUrl = '#';

if ($searchValue) {
    $selectedRepMessage = buildOrderMessage(
        $searchValue['name'],
        $orderId,
        $orderDate,
        $flipbookcompleteurl,
        $resultMsg,
        $total,
        $shipping,
        $currencySymbol,
        $currencyCode
    );

    $selectedRepWhatsAppUrl = buildWhatsAppUrl($searchValue['number'], $selectedRepMessage);
}

$grandTotal = $total + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>

		 <!-- Favicon (icon in browser tab) -->
    <link rel="icon" href="https://3472184593-files.gitbook.io/~/files/v0/b/gitbook-x-prod.appspot.com/o/spaces%2FW0UCgeNLp5UrqOZTjvsN%2Ficon%2F3RickOhM7deo2RIVF0J8%2FFavicon_Imperial_256x256.svg?alt=media&token=934723c8-a59c-4240-bdb3-ba72a9eff0b6" id="__link-icon" />
	
	
    <meta charset="UTF-8" />

    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta http-equiv="x-ua-compatible" content="ie=edge" />

    <title>Checkout form</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.0.1/mdb.min.css" />

    <style>
        :root {
            --ipaper-dark: #091722;
            --ipaper-red: #ee2737;
            --card-bg: rgba(255, 255, 255, .94);
            --muted: #64748b;
            --soft-border: rgba(148, 163, 184, .28);
            --whatsapp: #25d366;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Inter", "Roboto", Arial, sans-serif;
            color: #0f172a;
            background:
                radial-gradient(circle at 8% 8%, rgba(238, 39, 55, .26), transparent 31%),
                radial-gradient(circle at 88% 72%, rgba(37, 99, 235, .22), transparent 30%),
                linear-gradient(135deg, #07111c 0%, #091722 48%, #111827 100%);
            background-attachment: fixed;
            overflow-x: hidden;
        }

        body::before,
        body::after {
            content: "";
            position: fixed;
            inset: auto;
            pointer-events: none;
            z-index: -1;
            width: 520px;
            height: 520px;
            border-radius: 999px;
            filter: blur(28px);
            opacity: .36;
            animation: auroraMove 12s ease-in-out infinite alternate;
        }

        body::before {
            top: 80px;
            left: -180px;
            background: rgba(238, 39, 55, .42);
        }

        body::after {
            right: -180px;
            bottom: 100px;
            background: rgba(37, 99, 235, .34);
            animation-delay: -4s;
        }

        .top-nav {
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(14px);
            background: rgba(9, 23, 34, .88);
            border-bottom: 1px solid rgba(255,255,255,.08);
            animation: navDrop .55s ease both;
        }

        .top-nav img {
            height: 38px;
        }

        .page-shell {
            padding: 54px 0 72px;
        }

        .hero-card {
            border-radius: 30px;
            padding: 34px;
            color: #fff;
            background:
                radial-gradient(circle at 88% 20%, rgba(255,255,255,.24), transparent 0 130px, transparent 131px),
                radial-gradient(circle at 12% 110%, rgba(255,255,255,.16), transparent 0 180px, transparent 181px),
                linear-gradient(135deg, #ee2737 0%, #d80d3f 48%, #9f1239 100%);
            box-shadow: 0 28px 80px rgba(0, 0, 0, .28);
            overflow: hidden;
            position: relative;
            margin-bottom: 32px;
            animation: heroEntrance .8s cubic-bezier(.16, 1, .3, 1) both;
            transform-origin: center top;
        }

        .hero-card::before {
            content: "";
            position: absolute;
            inset: 1px;
            border-radius: 29px;
            border: 1px solid rgba(255,255,255,.22);
            pointer-events: none;
        }

        .hero-card::after {
            content: "";
            position: absolute;
            width: 330px;
            height: 330px;
            right: -100px;
            top: -135px;
            border-radius: 999px;
            background: rgba(255,255,255,.16);
            animation: softFloat 7s ease-in-out infinite alternate;
        }

        .hero-shine {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: linear-gradient(
                110deg,
                transparent 0%,
                transparent 35%,
                rgba(255,255,255,.18) 47%,
                transparent 60%,
                transparent 100%
            );
            transform: translateX(-120%);
            animation: heroShine 4.8s ease-in-out 1.2s infinite;
        }

        .hero-inner {
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 28px;
            align-items: center;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            text-transform: uppercase;
            letter-spacing: .14em;
            font-size: .74rem;
            font-weight: 900;
            opacity: .92;
            margin-bottom: 12px;
            animation: fadeUp .7s ease .12s both;
        }

        .hero-eyebrow::before {
            content: "";
            width: 9px;
            height: 9px;
            border-radius: 999px;
            background: #fff;
            box-shadow: 0 0 0 6px rgba(255,255,255,.16);
            animation: pulseDot 1.8s ease-in-out infinite;
        }

        .hero-card h1 {
            font-size: clamp(2rem, 4vw, 3.35rem);
            line-height: .95;
            font-weight: 900;
            letter-spacing: -.06em;
            margin: 0 0 14px;
            animation: fadeUp .7s ease .2s both;
        }

        .hero-card p {
            max-width: 660px;
            font-size: 1.02rem;
            color: rgba(255,255,255,.9);
            animation: fadeUp .7s ease .28s both;
        }

        .hero-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 10px 14px;
            border-radius: 999px;
            background: rgba(255,255,255,.16);
            border: 1px solid rgba(255,255,255,.18);
            color: #fff;
            font-size: .88rem;
            font-weight: 800;
            backdrop-filter: blur(12px);
            animation: pillPop .55s cubic-bezier(.16, 1, .3, 1) both;
        }

        .hero-pill:nth-child(1) {
            animation-delay: .36s;
        }

        .hero-pill:nth-child(2) {
            animation-delay: .44s;
        }

        .hero-pill:nth-child(3) {
            animation-delay: .52s;
        }

        .hero-side-card {
            min-width: 245px;
            padding: 18px;
            border-radius: 24px;
            background: rgba(9, 23, 34, .24);
            border: 1px solid rgba(255,255,255,.18);
            backdrop-filter: blur(14px);
            box-shadow: 0 18px 44px rgba(0,0,0,.16);
            animation: sideCardIn .72s cubic-bezier(.16, 1, .3, 1) .34s both;
        }

        .hero-side-label {
            font-size: .74rem;
            text-transform: uppercase;
            letter-spacing: .12em;
            font-weight: 900;
            color: rgba(255,255,255,.68);
            margin-bottom: 5px;
        }

        .hero-side-total {
            font-size: 2rem;
            line-height: 1;
            font-weight: 900;
            letter-spacing: -.04em;
        }

        .hero-side-note {
            margin-top: 8px;
            font-size: .86rem;
            color: rgba(255,255,255,.72);
        }

        .checkout-card {
            margin-top: 0;
            position: relative;
            z-index: 5;
            border: 1px solid var(--soft-border);
            border-radius: 30px;
            background: var(--card-bg);
            backdrop-filter: blur(18px);
            box-shadow: 0 24px 80px rgba(0, 0, 0, .22);
            overflow: hidden;
            animation: fadeUp .75s cubic-bezier(.16, 1, .3, 1) .18s both;
        }

        .section-title {
            font-weight: 900;
            letter-spacing: -.04em;
        }

        .muted {
            color: var(--muted);
        }

        .cart-item {
            border: 1px solid rgba(148, 163, 184, .22);
            border-radius: 22px;
            padding: 16px;
            background: #fff;
            box-shadow: 0 14px 34px rgba(15, 23, 42, .05);
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
            animation: cardStagger .58s cubic-bezier(.16, 1, .3, 1) both;
        }

        .cart-item:hover {
            transform: translateY(-3px) scale(1.006);
            box-shadow: 0 20px 46px rgba(15, 23, 42, .1);
            border-color: rgba(238, 39, 55, .22);
        }

        .product-img {
            width: 76px;
            height: 76px;
            object-fit: cover;
            border-radius: 18px;
            border: 1px solid rgba(148, 163, 184, .26);
            background: #f8fafc;
            transition: transform .22s ease;
        }

        .cart-item:hover .product-img {
            transform: rotate(-2deg) scale(1.04);
        }

        .qty-pill {
            min-width: 44px;
            height: 34px;
            padding: 0 12px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            background: #f1f5f9;
            color: #0f172a;
        }

        .summary-card {
            border: 0;
            border-radius: 28px;
            background:
                radial-gradient(circle at top right, rgba(238, 39, 55, .24), transparent 35%),
                linear-gradient(160deg, #101d2b 0%, #091722 100%);
            color: #fff;
            box-shadow: 0 22px 55px rgba(9, 23, 34, .28);
            overflow: hidden;
            position: relative;
            animation: summaryIn .8s cubic-bezier(.16, 1, .3, 1) .34s both;
        }

        .summary-card::before {
            content: "";
            position: absolute;
            inset: -1px;
            background:
                radial-gradient(circle at 28% 100%, rgba(37, 211, 102, .22), transparent 36%),
                radial-gradient(circle at 85% 0%, rgba(238, 39, 55, .22), transparent 34%);
            pointer-events: none;
        }

        .summary-card::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 28px;
            border: 1px solid rgba(255,255,255,.08);
            pointer-events: none;
        }

        .summary-card .card-body {
            position: relative;
            z-index: 2;
        }

        .rep-avatar-lg {
            width: 92px;
            height: 92px;
            border-radius: 26px;
            object-fit: cover;
            border: 3px solid rgba(255,255,255,.22);
            box-shadow: 0 12px 26px rgba(0,0,0,.18);
            animation: avatarPop .65s cubic-bezier(.16, 1, .3, 1) .6s both;
        }

        .rep-avatar-sm {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            object-fit: cover;
            border: 1px solid rgba(148, 163, 184, .24);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 12px;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 800;
            text-transform: capitalize;
        }

        .status-badge::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
        }

        .status-online {
            color: #16a34a;
            background: rgba(34, 197, 94, .13);
        }

        .status-online::before {
            animation: onlinePulse 1.6s ease-in-out infinite;
        }

        .status-offline,
        .status-away {
            color: #f59e0b;
            background: rgba(245, 158, 11, .16);
        }

        .summary-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 12px;
        }

        .summary-line span:first-child {
            color: rgba(255,255,255,.72);
        }

        .summary-line span:last-child {
            font-weight: 800;
        }

        .checkout-btn {
            border: 0;
            border-radius: 18px;
            padding: 16px 18px;
            width: 100%;
            color: #052e16;
            background: linear-gradient(135deg, #7bed9f, var(--whatsapp));
            font-weight: 900;
            box-shadow: 0 16px 35px rgba(37, 211, 102, .28);
            transition: transform .18s ease, box-shadow .18s ease;
            position: relative;
            overflow: hidden;
        }

        .checkout-btn::before {
            content: "";
            position: absolute;
            top: 0;
            left: -75%;
            width: 50%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.45), transparent);
            transform: skewX(-18deg);
            animation: buttonShine 3.4s ease-in-out 1.5s infinite;
        }

        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 42px rgba(37, 211, 102, .38);
            color: #052e16;
        }

        .checkout-btn:active,
        .whatsapp-circle:active {
            transform: translateY(0) scale(.98);
        }

        .checkout-btn.disabled {
            pointer-events: none;
            opacity: .55;
            filter: grayscale(1);
        }

        .search-card {
            margin-top: 34px;
            padding: 22px;
            border-radius: 26px;
            background: rgba(255,255,255,.94);
            box-shadow: 0 18px 50px rgba(0,0,0,.16);
            border: 1px solid var(--soft-border);
            animation: fadeUp .75s cubic-bezier(.16, 1, .3, 1) .34s both;
        }

        .search-input {
            border-radius: 18px;
            border: 1px solid rgba(148, 163, 184, .38);
            padding: 15px 18px 15px 46px;
            font-weight: 600;
            transition: box-shadow .18s ease, border-color .18s ease, transform .18s ease;
        }

        .search-input:focus {
            border-color: rgba(238, 39, 55, .42);
            box-shadow: 0 0 0 5px rgba(238, 39, 55, .08);
            transform: translateY(-1px);
        }

        .search-wrap {
            position: relative;
        }

        .search-wrap i {
            position: absolute;
            left: 17px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            z-index: 2;
        }

        .staff-table {
            overflow: hidden;
            border-radius: 22px;
            border: 1px solid rgba(148, 163, 184, .22);
        }

        .staff-table table {
            margin: 0;
        }

        .staff-table thead th {
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #64748b;
            background: #f8fafc;
            border-bottom: 1px solid rgba(148, 163, 184, .22);
        }

        .staff-table tbody tr {
            transition: background .18s ease, transform .18s ease;
            animation: rowIn .44s cubic-bezier(.16, 1, .3, 1) both;
        }

        .staff-table tbody tr:hover {
            background: #f8fafc;
        }

        .rep-select-row {
            cursor: pointer;
        }

        .rep-select-row.selected-rep {
            background: #fef2f2;
            box-shadow: inset 4px 0 0 var(--ipaper-red);
        }

        .rep-select-row.selected-rep .select-rep-btn {
            transform: scale(1.06);
        }

        .rep-select-row:focus-visible {
            outline: 3px solid rgba(238, 39, 55, .28);
            outline-offset: -3px;
        }

        .rep-card-refresh {
            animation: repCardRefresh .32s cubic-bezier(.16, 1, .3, 1);
        }

        .whatsapp-circle {
            width: 48px;
            height: 48px;
            border: 0;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--whatsapp);
            color: #fff;
            box-shadow: 0 10px 24px rgba(37, 211, 102, .28);
            transition: transform .18s ease, box-shadow .18s ease;
            position: relative;
            overflow: hidden;
        }

        .whatsapp-circle::after {
            content: "";
            position: absolute;
            inset: -10px;
            border-radius: inherit;
            background: radial-gradient(circle, rgba(255,255,255,.36), transparent 58%);
            transform: scale(0);
            opacity: 0;
            transition: transform .28s ease, opacity .28s ease;
        }

        .whatsapp-circle:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 16px 32px rgba(37, 211, 102, .36);
        }

        .whatsapp-circle:hover::after {
            transform: scale(1);
            opacity: 1;
        }

        .empty-state {
            border: 1px dashed rgba(148, 163, 184, .44);
            border-radius: 22px;
            padding: 28px;
            text-align: center;
            color: #64748b;
            background: #f8fafc;
        }

        @keyframes navDrop {
            from {
                opacity: 0;
                transform: translateY(-12px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes heroEntrance {
            from {
                opacity: 0;
                transform: translateY(22px) scale(.985);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes cardStagger {
            from {
                opacity: 0;
                transform: translateY(18px) scale(.985);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes rowIn {
            from {
                opacity: 0;
                transform: translateX(-10px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes sideCardIn {
            from {
                opacity: 0;
                transform: translateX(18px) scale(.96);
            }

            to {
                opacity: 1;
                transform: translateX(0) scale(1);
            }
        }

        @keyframes summaryIn {
            from {
                opacity: 0;
                transform: translateY(18px) scale(.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes avatarPop {
            from {
                opacity: 0;
                transform: scale(.72) rotate(-5deg);
            }

            to {
                opacity: 1;
                transform: scale(1) rotate(0);
            }
        }

        @keyframes pillPop {
            from {
                opacity: 0;
                transform: translateY(8px) scale(.92);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes softFloat {
            from {
                transform: translate3d(0, 0, 0) scale(1);
            }

            to {
                transform: translate3d(-20px, 18px, 0) scale(1.08);
            }
        }

        @keyframes auroraMove {
            from {
                transform: translate3d(0, 0, 0) scale(1);
            }

            to {
                transform: translate3d(40px, -30px, 0) scale(1.08);
            }
        }

        @keyframes heroShine {
            0% {
                transform: translateX(-120%);
            }

            42% {
                transform: translateX(120%);
            }

            100% {
                transform: translateX(120%);
            }
        }

        @keyframes buttonShine {
            0% {
                left: -75%;
            }

            38% {
                left: 125%;
            }

            100% {
                left: 125%;
            }
        }

        @keyframes pulseDot {
            0%, 100% {
                box-shadow: 0 0 0 6px rgba(255,255,255,.16);
            }

            50% {
                box-shadow: 0 0 0 10px rgba(255,255,255,.08);
            }
        }

        @keyframes onlinePulse {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(22, 163, 74, .26);
            }

            50% {
                box-shadow: 0 0 0 6px rgba(22, 163, 74, 0);
            }
        }


        @keyframes repCardRefresh {
            from {
                opacity: .55;
                transform: translateY(5px) scale(.985);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @media (max-width: 991px) {
            .page-shell {
                padding: 32px 0 54px;
            }

            .hero-card {
                padding: 26px;
                margin-bottom: 22px;
            }

            .hero-inner {
                grid-template-columns: 1fr;
            }

            .hero-side-card {
                min-width: 0;
            }

            .checkout-card {
                margin-top: 0;
            }

            .product-img {
                width: 62px;
                height: 62px;
            }
        }

        @media (max-width: 575px) {
            .hero-card {
                border-radius: 24px;
                padding: 24px;
            }

            .checkout-card,
            .search-card {
                border-radius: 24px;
            }

            .cart-item .d-flex.justify-content-between {
                align-items: flex-start !important;
            }

            .product-img {
                width: 58px;
                height: 58px;
            }

            .rep-avatar-lg {
                width: 76px;
                height: 76px;
                border-radius: 22px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: .001ms !important;
                animation-iteration-count: 1 !important;
                scroll-behavior: auto !important;
                transition-duration: .001ms !important;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar top-nav">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="#">
                <img
                    src="https://3472184593-files.gitbook.io/~/files/v0/b/gitbook-x-prod.appspot.com/o/spaces%2FW0UCgeNLp5UrqOZTjvsN%2Flogo%2FoWgZBPBgtqoknbm1rgdk%2FLogo_Horizontal_RW.svg?alt=media&token=c61d0b9f-4088-4622-8860-6155d7a256da"
                    alt="iPaper"
                    loading="lazy"
                />
            </a>
        </div>
    </nav>

    <main class="page-shell">
        <div class="container">
            <section class="hero-card">
                <div class="hero-shine"></div>

                <div class="hero-inner">
                    <div>
                        <div class="hero-eyebrow">Checkout preview</div>

                        <h1>Almost there</h1>

                        <p class="mb-0">
                            Review the order, confirm the details, and send it directly to the right representative on WhatsApp.
                        </p>

                        <div class="hero-pills">
                            <span class="hero-pill">
                                <i class="fa-solid fa-receipt"></i>
                                Order #<?php echo h($orderId); ?>
                            </span>

                            <span class="hero-pill">
                                <i class="fa-solid fa-basket-shopping"></i>
                                <?php echo h($totalAmount); ?> item<?php echo $totalAmount === 1 ? '' : 's'; ?>
                            </span>

                            <span class="hero-pill">
                                <i class="fa-brands fa-whatsapp"></i>
                                WhatsApp checkout
                            </span>
                        </div>
                    </div>

                    <div class="hero-side-card">
                        <div class="hero-side-label">Order total</div>

                        <div class="hero-side-total">
                            <?php echo h($currencySymbol); ?><?php echo h(formatMoney($grandTotal)); ?>
                        </div>

                        <div class="hero-side-note">
                            Includes shipping and taxes
                        </div>
                    </div>
                </div>
            </section>

            <section class="checkout-card">
                <div class="p-4 p-lg-5">
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="d-flex justify-content-between align-items-start mb-4">
                                <div>
                                    <h2 class="section-title h3 mb-1">Shopping cart</h2>
                                    <p class="muted mb-0">
                                        You have <strong><?php echo h($totalAmount); ?></strong> item<?php echo $totalAmount === 1 ? '' : 's'; ?> in your cart.
                                    </p>
                                </div>

                                <span class="badge rounded-pill text-bg-light px-3 py-2">
                                    Order #<?php echo h($orderId); ?>
                                </span>
                            </div>

                            <?php if (!empty($items)): ?>
                                <div class="d-grid gap-3">
                                    <?php foreach ($items as $index => $item): ?>
                                        <?php
                                            $productImage = 'https://viewer.ipaper.io/ViewFile' . rawurlencode($item->ID) . '.png';
                                            $fallbackImage = productPlaceholder($item->ID);
                                            $delay = 0.42 + min($index * 0.08, 0.7);
                                        ?>

                                        <article class="cart-item" style="animation-delay: <?php echo h($delay); ?>s;">
                                            <div class="d-flex align-items-center justify-content-between gap-3">
                                                <div class="d-flex align-items-center gap-3">
                                                    <img
                                                        src="<?php echo h($productImage); ?>"
                                                        class="product-img"
                                                        alt="<?php echo h($item->Name); ?>"
                                                        onerror="this.onerror=null;this.src='<?php echo h($fallbackImage); ?>';"
                                                    />

                                                    <div>
                                                        <h5 class="mb-1 fw-bold"><?php echo h($item->Name); ?></h5>

                                                        <?php if (!empty($item->Description)): ?>
                                                            <p class="small muted mb-0"><?php echo h($item->Description); ?></p>
                                                        <?php endif; ?>

                                                        <?php if (!empty($item->ID)): ?>
                                                            <p class="small muted mb-0">Product ID: <?php echo h($item->ID); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <div class="text-end">
                                                    <div class="qty-pill mb-2">
                                                        x<?php echo h($item->Amount); ?>
                                                    </div>

                                                    <div class="fw-bold">
                                                        <?php echo h($currencySymbol); ?><?php echo h(formatMoney($item->Price)); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fa-solid fa-basket-shopping fa-2x mb-3"></i>
                                    <p class="mb-0">No products were found in the basket.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-lg-5">
                            <aside class="summary-card h-100">
                                <div class="card-body p-4 p-lg-5">
                                    <?php
                                        $initialRepName = $searchValue
                                            ? $searchValue['name']
                                            : 'No representative selected';

                                        $initialRepAvatar = $searchValue
                                            ? avatarUrl($searchValue['name'], $searchValue['avatar'])
                                            : genericAvatar('Representative');

                                        $initialRepLocation = $searchValue
                                            ? trim($searchValue['area'] . ' · ' . $searchValue['city'], ' ·')
                                            : 'Select a representative below to send the order by WhatsApp.';

                                        $initialRepStatus = $searchValue
                                            ? $searchValue['status']
                                            : '';

                                        $initialStatusClass = $initialRepStatus === 'online'
                                            ? 'status-online'
                                            : 'status-away';

                                        $initialHasWhatsApp = $searchValue && $selectedRepWhatsAppUrl !== '#';
                                    ?>

                                    <div id="selectedRepCard">
                                        <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                                            <div>
                                                <h3 class="h4 fw-bold mb-1">Order details</h3>
                                                <p class="mb-0" style="color: rgba(255,255,255,.72);">
                                                    <?php echo h($orderDate); ?>
                                                </p>
                                            </div>

                                            <img
                                                id="selectedRepAvatar"
                                                src="<?php echo h($initialRepAvatar); ?>"
                                                class="rep-avatar-lg"
                                                alt="<?php echo h($initialRepName); ?>"
                                            />
                                        </div>

                                        <div class="mb-4">
                                            <div id="selectedRepName" class="fw-bold fs-5">
                                                <?php echo h($initialRepName); ?>
                                            </div>

                                            <div
                                                id="selectedRepLocation"
                                                style="color: rgba(255,255,255,.72);"
                                            >
                                                <?php echo h($initialRepLocation); ?>
                                            </div>

                                            <div
                                                id="selectedRepStatusWrap"
                                                class="mt-3"
                                                <?php echo $searchValue ? '' : 'hidden'; ?>
                                            >
                                                <span
                                                    id="selectedRepStatus"
                                                    class="status-badge <?php echo h($initialStatusClass); ?>"
                                                >
                                                    <?php echo h($initialRepStatus); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <hr style="border-color: rgba(255,255,255,.16);" />

                                    <div class="summary-line">
                                        <span>Subtotal</span>
                                        <span><?php echo h($currencySymbol); ?><?php echo h(formatMoney($total)); ?></span>
                                    </div>

                                    <div class="summary-line">
                                        <span>Shipping</span>
                                        <span><?php echo h($currencySymbol); ?><?php echo h(formatMoney($shipping)); ?></span>
                                    </div>

                                    <div class="summary-line mb-4">
                                        <span>Total incl. taxes</span>
                                        <span class="fs-4"><?php echo h($currencySymbol); ?><?php echo h(formatMoney($grandTotal)); ?></span>
                                    </div>

                                    <a
                                        id="selectedRepCheckout"
                                        href="<?php echo h($selectedRepWhatsAppUrl); ?>"
                                        class="checkout-btn d-flex align-items-center justify-content-between <?php echo $initialHasWhatsApp ? '' : 'disabled'; ?>"
                                        aria-disabled="<?php echo $initialHasWhatsApp ? 'false' : 'true'; ?>"
                                    >
                                        <span><?php echo h($currencySymbol); ?><?php echo h(formatMoney($grandTotal)); ?></span>
                                        <span>
                                            Checkout
                                            <i class="fa-brands fa-whatsapp ms-2"></i>
                                        </span>
                                    </a>
                                </div>
                            </aside>
                        </div>
                    </div>
                </div>
            </section>

            <section class="search-card">
                <div class="row align-items-center g-3 mb-4">
                    <div class="col-lg-6">
                        <h2 class="section-title h4 mb-1">Choose another representative</h2>
                        <p class="muted mb-0">
                            Search by name, email, city, area, or status.
                        </p>
                    </div>

                    <div class="col-lg-6">
                        <div class="search-wrap">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input
                                type="text"
                                id="search"
                                class="form-control search-input"
                                placeholder="Search representatives..."
                                autocomplete="off"
                            />
                        </div>
                    </div>
                </div>

                <?php if (!empty($staffList)): ?>
                    <div class="staff-table table-responsive">
                        <table class="table align-middle table-hover bg-white">
                            <thead>
                                <tr>
                                    <th>Representative</th>
                                    <th>Area</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>

                            <tbody id="mainsearch">
                                <?php foreach ($staffList as $key => $row): ?>
                                    <?php
                                        $staff = mapStaffRow($row, $key);

                                        $statusClass = $staff['status'] === 'online'
                                            ? 'status-online'
                                            : 'status-away';

                                        $staffMessage = buildOrderMessage(
                                            $staff['name'],
                                            $orderId,
                                            $orderDate,
                                            $flipbookcompleteurl,
                                            $resultMsg,
                                            $total,
                                            $shipping,
                                            $currencySymbol,
                                            $currencyCode
                                        );

                                        $redirectURL = buildWhatsAppUrl($staff['number'], $staffMessage);
                                        $rowDelay = 0.48 + min($key * 0.045, 0.8);
                                    ?>

                                    <tr
                                        class="rep-select-row<?php echo $searchValue && $searchValue['id'] === $staff['id'] ? ' selected-rep' : ''; ?>"
                                        style="animation-delay: <?php echo h($rowDelay); ?>s;"
                                        data-id="<?php echo h($staff['id']); ?>"
                                        data-name="<?php echo h($staff['name']); ?>"
                                        data-avatar="<?php echo h(avatarUrl($staff['name'], $staff['avatar'])); ?>"
                                        data-area="<?php echo h($staff['area']); ?>"
                                        data-city="<?php echo h($staff['city']); ?>"
                                        data-status="<?php echo h($staff['status']); ?>"
                                        data-whatsapp="<?php echo h($redirectURL); ?>"
                                        tabindex="0"
                                        role="button"
                                        aria-selected="<?php echo $searchValue && $searchValue['id'] === $staff['id'] ? 'true' : 'false'; ?>"
                                    >
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img
                                                    src="<?php echo h(avatarUrl($staff['name'], $staff['avatar'])); ?>"
                                                    alt="<?php echo h($staff['name']); ?>"
                                                    class="rep-avatar-sm"
                                                />

                                                <div class="ms-3">
                                                    <p class="fw-bold mb-0"><?php echo h($staff['name']); ?></p>

                                                    <?php if (!empty($staff['email'])): ?>
                                                        <p class="text-muted mb-0 small"><?php echo h($staff['email']); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <p class="fw-normal mb-1"><?php echo h($staff['city']); ?></p>
                                            <p class="text-muted mb-0 small"><?php echo h($staff['area']); ?></p>
                                        </td>

                                        <td>
                                            <span class="status-badge <?php echo h($statusClass); ?>">
                                                <?php echo h($staff['status']); ?>
                                            </span>
                                        </td>

                                        <td class="text-end">
                                            <button
                                                type="button"
                                                class="whatsapp-circle select-rep-btn"
                                                aria-label="Select <?php echo h($staff['name']); ?>"
                                                title="Select representative"
                                            >
                                                <i class="fa-solid fa-check fa-lg"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-users-slash fa-2x mb-3"></i>
                        <p class="mb-0">
                            No representatives were found. Please check that <strong>clientlist.csv</strong> exists and has data.
                        </p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.0.1/mdb.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const searchInput = document.getElementById("search");
            const rows = document.querySelectorAll("#mainsearch .rep-select-row");

            const selectedRepCard = document.getElementById("selectedRepCard");
            const selectedRepAvatar = document.getElementById("selectedRepAvatar");
            const selectedRepName = document.getElementById("selectedRepName");
            const selectedRepLocation = document.getElementById("selectedRepLocation");
            const selectedRepStatus = document.getElementById("selectedRepStatus");
            const selectedRepStatusWrap = document.getElementById("selectedRepStatusWrap");
            const selectedRepCheckout = document.getElementById("selectedRepCheckout");

            function refreshRepresentativeCard() {
                if (!selectedRepCard) {
                    return;
                }

                selectedRepCard.classList.remove("rep-card-refresh");
                void selectedRepCard.offsetWidth;
                selectedRepCard.classList.add("rep-card-refresh");
            }

            function selectRepresentative(row) {
                if (!row) {
                    return;
                }

                const name = row.dataset.name || "Representative";
                const avatar = row.dataset.avatar || "";
                const area = row.dataset.area || "";
                const city = row.dataset.city || "";
                const status = (row.dataset.status || "offline").toLowerCase();
                const whatsapp = row.dataset.whatsapp || "#";
                const location = [area, city].filter(Boolean).join(" · ");
                const hasWhatsApp = whatsapp !== "#";

                if (selectedRepAvatar) {
                    selectedRepAvatar.src = avatar;
                    selectedRepAvatar.alt = name;
                }

                if (selectedRepName) {
                    selectedRepName.textContent = name;
                }

                if (selectedRepLocation) {
                    selectedRepLocation.textContent = location || "Representative";
                }

                if (selectedRepStatus) {
                    selectedRepStatus.textContent = status;
                    selectedRepStatus.className = "status-badge " +
                        (status === "online" ? "status-online" : "status-away");
                }

                if (selectedRepStatusWrap) {
                    selectedRepStatusWrap.hidden = false;
                }

                if (selectedRepCheckout) {
                    selectedRepCheckout.href = whatsapp;
                    selectedRepCheckout.classList.toggle("disabled", !hasWhatsApp);
                    selectedRepCheckout.setAttribute(
                        "aria-disabled",
                        hasWhatsApp ? "false" : "true"
                    );
                }

                rows.forEach(function (currentRow) {
                    const isSelected = currentRow === row;
                    currentRow.classList.toggle("selected-rep", isSelected);
                    currentRow.setAttribute("aria-selected", isSelected ? "true" : "false");
                });

                refreshRepresentativeCard();
            }

            rows.forEach(function (row) {
                row.addEventListener("click", function () {
                    selectRepresentative(row);
                });

                row.addEventListener("keydown", function (event) {
                    if (event.key === "Enter" || event.key === " ") {
                        event.preventDefault();
                        selectRepresentative(row);
                    }
                });

                const selectButton = row.querySelector(".select-rep-btn");

                if (selectButton) {
                    selectButton.addEventListener("click", function (event) {
                        event.stopPropagation();
                        selectRepresentative(row);
                    });
                }
            });

            if (selectedRepCheckout) {
                selectedRepCheckout.addEventListener("click", function (event) {
                    if (selectedRepCheckout.classList.contains("disabled")) {
                        event.preventDefault();
                    }
                });
            }

            if (searchInput) {
                searchInput.addEventListener("input", function () {
                    const value = this.value.toLowerCase().trim();

                    rows.forEach(function (row) {
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(value) ? "" : "none";
                    });
                });
            }
        });
    </script>
</body>
</html>