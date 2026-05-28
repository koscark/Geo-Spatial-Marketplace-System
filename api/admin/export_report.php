<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    http_response_code(403); die('Access denied.');
}

$section = $_GET['section'] ?? '';
$pdo     = getDB();

$validSections = ['users','listings','geodist','sellers','searches','prices','timeline'];
if (!in_array($section, $validSections, true)) {
    http_response_code(400); die('Invalid section.');
}

$filename = 'GMS_Report_' . ucfirst($section) . '_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');

switch ($section) {

    case 'users':
        fputcsv($out, [
            '#','Full Name','Email','Phone','Role',
            'Status','Email Verified','Location','Joined','Last Login',
        ]);
        $rows = $pdo->query('
            SELECT user_id, full_name, email, phone, role, status,
                   email_verified, location_name, last_login, created_at
            FROM users ORDER BY role, created_at DESC
        ')->fetchAll();
        foreach ($rows as $i => $r) {
            fputcsv($out, [
                $i + 1,
                $r['full_name'], $r['email'], $r['phone'],
                ucfirst($r['role']), ucfirst($r['status']),
                $r['email_verified'] ? 'Yes' : 'No',
                $r['location_name'] ?? '',
                date('d M Y', strtotime($r['created_at'])),
                $r['last_login'] ? date('d M Y', strtotime($r['last_login'])) : '',
            ]);
        }
        break;

    case 'listings':
        fputcsv($out, [
            '#','Title','Category','Price (KES)','Seller','Seller Email',
            'Location','Views','Status','Posted','Last Updated',
        ]);
        $rows = $pdo->query('
            SELECT l.listing_id, l.title, l.price, l.status, l.views,
                   l.location_name, l.created_at, l.updated_at,
                   c.name AS category,
                   u.full_name AS seller_name, u.email AS seller_email
            FROM listings l
            JOIN categories c ON l.category_id = c.category_id
            JOIN users u ON l.seller_id = u.user_id
            ORDER BY l.created_at DESC
        ')->fetchAll();
        foreach ($rows as $i => $r) {
            fputcsv($out, [
                $i + 1, $r['title'], $r['category'],
                number_format($r['price'], 2),
                $r['seller_name'], $r['seller_email'],
                $r['location_name'], $r['views'],
                ucfirst($r['status']),
                date('d M Y', strtotime($r['created_at'])),
                date('d M Y', strtotime($r['updated_at'])),
            ]);
        }
        break;

    case 'geodist':
        fputcsv($out, [
            '#','Title','Category','Seller','Seller Area',
            'Listing Location','Latitude','Longitude','Status',
        ]);
        $rows = $pdo->query('
            SELECT l.title, l.location_name, l.listing_lat, l.listing_lon, l.status,
                   c.name AS category,
                   u.full_name AS seller_name,
                   u.location_name AS seller_area
            FROM listings l
            JOIN categories c ON l.category_id = c.category_id
            JOIN users u ON l.seller_id = u.user_id
            ORDER BY l.location_name, l.title
        ')->fetchAll();
        foreach ($rows as $i => $r) {
            fputcsv($out, [
                $i + 1, $r['title'], $r['category'],
                $r['seller_name'], $r['seller_area'] ?? '',
                $r['location_name'], $r['listing_lat'], $r['listing_lon'],
                ucfirst($r['status']),
            ]);
        }
        break;

    case 'sellers':
        fputcsv($out, [
            '#','Seller Name','Email','Phone','Location',
            'Status','Listing #','Listing Title','Category',
            'Price (KES)','Views','Listing Status','Posted',
        ]);
        $sellers = $pdo->query('
            SELECT u.user_id, u.full_name, u.email, u.phone,
                   u.location_name, u.status
            FROM users u WHERE u.role = \'seller\'
            ORDER BY u.full_name
        ')->fetchAll();
        $row = 1;
        foreach ($sellers as $s) {
            $lStmt = $pdo->prepare('
                SELECT l.title, l.price, l.views, l.status, l.created_at,
                       c.name AS category
                FROM listings l
                JOIN categories c ON l.category_id = c.category_id
                WHERE l.seller_id = ?
                ORDER BY l.created_at DESC
            ');
            $lStmt->execute([$s['user_id']]);
            $lRows = $lStmt->fetchAll();

            if (empty($lRows)) {
                fputcsv($out, [
                    $row++, $s['full_name'], $s['email'], $s['phone'],
                    $s['location_name'] ?? '', ucfirst($s['status']),
                    0, 'No listings', '', '', '', '', '',
                ]);
            } else {
                foreach ($lRows as $i => $l) {
                    fputcsv($out, [
                        $i === 0 ? $row++ : '',
                        $i === 0 ? $s['full_name'] : '',
                        $i === 0 ? $s['email'] : '',
                        $i === 0 ? $s['phone'] : '',
                        $i === 0 ? ($s['location_name'] ?? '') : '',
                        $i === 0 ? ucfirst($s['status']) : '',
                        $i + 1,
                        $l['title'], $l['category'],
                        number_format($l['price'], 2),
                        $l['views'], ucfirst($l['status']),
                        date('d M Y', strtotime($l['created_at'])),
                    ]);
                }
            }
        }
        break;

    case 'searches':
        fputcsv($out, [
            '#','User','Role','Radius (km)','Keyword',
            'Category Filter','Results Returned','Date & Time',
        ]);
        $rows = $pdo->query('
            SELECT sl.radius_km, sl.keyword, sl.results_count, sl.searched_at,
                   u.full_name AS user_name, u.role AS user_role,
                   c.name AS category_name
            FROM search_logs sl
            LEFT JOIN users u ON sl.user_id = u.user_id
            LEFT JOIN categories c ON sl.category_id = c.category_id
            ORDER BY sl.searched_at DESC
        ')->fetchAll();
        foreach ($rows as $i => $r) {
            fputcsv($out, [
                $i + 1,
                $r['user_name'] ?? 'Guest',
                $r['user_role'] ? ucfirst($r['user_role']) : 'Guest',
                $r['radius_km'] > 0 ? $r['radius_km'] . ' km' : 'All distances',
                $r['keyword'] ?? '',
                $r['category_name'] ?? 'All',
                $r['results_count'],
                date('d M Y H:i', strtotime($r['searched_at'])),
            ]);
        }
        break;

    case 'prices':
        fputcsv($out, [
            '#','Title','Category','Seller','Location',
            'Price (KES)','Price Range','Status',
        ]);
        $rows = $pdo->query('
            SELECT l.title, l.price, l.status, l.location_name,
                   c.name AS category,
                   u.full_name AS seller_name,
                   CASE
                       WHEN l.price < 5000                THEN \'Under KES 5,000\'
                       WHEN l.price BETWEEN 5000 AND 19999  THEN \'KES 5,000 - 19,999\'
                       WHEN l.price BETWEEN 20000 AND 99999 THEN \'KES 20,000 - 99,999\'
                       ELSE \'KES 100,000 and above\'
                   END AS price_range
            FROM listings l
            JOIN categories c ON l.category_id = c.category_id
            JOIN users u ON l.seller_id = u.user_id
            ORDER BY l.price ASC
        ')->fetchAll();
        foreach ($rows as $i => $r) {
            fputcsv($out, [
                $i + 1, $r['title'], $r['category'],
                $r['seller_name'], $r['location_name'],
                number_format($r['price'], 2),
                $r['price_range'], ucfirst($r['status']),
            ]);
        }
        break;

    case 'timeline':
        fputcsv($out, [
            'Date','New Registrations','Who Registered',
            'New Listings','Searches','Total Activity',
        ]);
        $rows = $pdo->query('
            SELECT
                d.date_val,
                COALESCE(r.registrations, 0) AS registrations,
                COALESCE(r.reg_names, \'\')   AS reg_names,
                COALESCE(l.new_listings, 0)  AS new_listings,
                COALESCE(s.searches, 0)      AS searches
            FROM (
                SELECT CURDATE() - INTERVAL n DAY AS date_val
                FROM (
                    SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3
                    UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7
                    UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11
                    UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15
                    UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19
                    UNION SELECT 20 UNION SELECT 21 UNION SELECT 22 UNION SELECT 23
                    UNION SELECT 24 UNION SELECT 25 UNION SELECT 26 UNION SELECT 27
                    UNION SELECT 28 UNION SELECT 29
                ) nums
            ) d
            LEFT JOIN (
                SELECT DATE(created_at) AS reg_date, COUNT(*) AS registrations,
                       GROUP_CONCAT(full_name SEPARATOR \', \') AS reg_names
                FROM users WHERE role != \'admin\'
                GROUP BY DATE(created_at)
            ) r ON r.reg_date = d.date_val
            LEFT JOIN (
                SELECT DATE(created_at) AS list_date, COUNT(*) AS new_listings
                FROM listings GROUP BY DATE(created_at)
            ) l ON l.list_date = d.date_val
            LEFT JOIN (
                SELECT DATE(searched_at) AS search_date, COUNT(*) AS searches
                FROM search_logs GROUP BY DATE(searched_at)
            ) s ON s.search_date = d.date_val
            ORDER BY d.date_val DESC
        ')->fetchAll();
        foreach ($rows as $r) {
            $total = $r['registrations'] + $r['new_listings'] + $r['searches'];
            fputcsv($out, [
                date('d M Y', strtotime($r['date_val'])),
                $r['registrations'], $r['reg_names'],
                $r['new_listings'], $r['searches'], $total,
            ]);
        }
        break;
}

fclose($out);
exit;