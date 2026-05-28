<?php
// ============================================================
// GMS System — Database Seeder v2
//
// Usage:
//   First run : http://localhost/GMS-System/database/seed.php?key=gms2024seed
//   Reset+reseed: http://localhost/GMS-System/database/seed.php?key=gms2024seed&mode=reset
// ============================================================

date_default_timezone_set('Africa/Nairobi');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/config.php';

if (!isset($_GET['key']) || $_GET['key'] !== 'gms2024seed') {
    http_response_code(403); die('Forbidden.');
}

$pdo = getDB();

// Guard: prevent accidental re-run
if (!isset($_GET['mode']) || $_GET['mode'] !== 'reset') {
    $listingCount = $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn();
    if ($listingCount > 0) {
        die('<div style="font-family:sans-serif;padding:20px;background:#fff3cd;
             border-radius:8px;">
             <h3>⚠️ Seeder already ran</h3>
             <p>Data already exists. To wipe and reseed:</p>
             <p><a href="?key=gms2024seed&mode=reset">Reset and reseed</a></p>
             </div>');
    }
}

// Reset mode
if (isset($_GET['mode']) && $_GET['mode'] === 'reset') {
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $pdo->exec('TRUNCATE TABLE search_logs');
    $pdo->exec('TRUNCATE TABLE listings');
    $pdo->exec('TRUNCATE TABLE verification_codes');
    $pdo->exec('TRUNCATE TABLE categories');
    $pdo->exec('DELETE FROM users WHERE role != \'admin\'');
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    echo '<p style="color:orange;font-family:sans-serif;">🔄 Data cleared. Re-seeding...</p>';
}

// ============================================================
// 1. CATEGORIES (10)
// ============================================================
$categories = [
    'Electronics',
    'Vehicles',
    'Fashion & Clothing',
    'Furniture & Home',
    'Services',
    'Agriculture',
    'Real Estate',
    'Books & Education',
    'Sports & Fitness',
    'Health & Beauty',
];

$catStmt = $pdo->prepare('INSERT IGNORE INTO categories (name, status) VALUES (?, \'active\')');
foreach ($categories as $cat) { $catStmt->execute([trim($cat)]); }

$catIds  = [];
$allCats = $pdo->query('SELECT category_id, name FROM categories')->fetchAll();
foreach ($allCats as $row) { $catIds[trim($row['name'])] = (int) $row['category_id']; }

echo '<p style="font-family:sans-serif;">✅ ' . count($catIds) . ' categories seeded: '
     . implode(', ', array_keys($catIds)) . '</p>';

// ============================================================
// 2. ADMIN
// ============================================================
$adminExists = $pdo->query('SELECT COUNT(*) FROM users WHERE role = \'admin\'')->fetchColumn();
if (!$adminExists) {
    $pdo->prepare('
        INSERT INTO users (full_name, email, password_hash, phone, role, status, email_verified)
        VALUES (?, ?, ?, ?, \'admin\', \'active\', 1)
    ')->execute([
        'GMS Administrator', 'admin@gms.local',
        password_hash('Admin@GMS2024', PASSWORD_DEFAULT), '+254700000000',
    ]);
    echo '<p style="font-family:sans-serif;">✅ Admin created —
          <strong>admin@gms.local</strong> / <strong>Admin@GMS2024</strong></p>';
} else {
    echo '<p style="font-family:sans-serif;">ℹ️ Admin already exists — skipped.</p>';
}

// ============================================================
// 3. SELLERS (8)
// ============================================================
$sellers = [
    ['name'=>'James Mwangi',   'email'=>'james.mwangi@gms.local',   'phone'=>'+254711111001',
     'lat'=>-1.286389,'lon'=>36.817223,'location'=>'Nairobi CBD',
     'bio'=>'Electronics dealer with over 8 years of experience in Nairobi CBD.'],
    ['name'=>'Amina Hassan',   'email'=>'amina.hassan@gms.local',   'phone'=>'+254711111002',
     'lat'=>-1.268320,'lon'=>36.811550,'location'=>'Westlands',
     'bio'=>'Fashion retailer specialising in modern African wear based in Westlands.'],
    ['name'=>'Peter Kamau',    'email'=>'peter.kamau@gms.local',    'phone'=>'+254711111003',
     'lat'=>-1.293000,'lon'=>36.786000,'location'=>'Kilimani',
     'bio'=>'Furniture and home decor seller serving Kilimani and surrounding areas.'],
    ['name'=>'Grace Wanjiku',  'email'=>'grace.wanjiku@gms.local',  'phone'=>'+254711111004',
     'lat'=>-1.262000,'lon'=>36.819000,'location'=>'Parklands',
     'bio'=>'Agricultural produce and organic goods supplier in Parklands.'],
    ['name'=>'Mohamed Ali',    'email'=>'mohamed.ali@gms.local',    'phone'=>'+254711111005',
     'lat'=>-1.271000,'lon'=>36.847000,'location'=>'Eastleigh',
     'bio'=>'Vehicle parts and accessories dealer operating from Eastleigh.'],
    ['name'=>'Catherine Njeri','email'=>'catherine.njeri@gms.local','phone'=>'+254711111006',
     'lat'=>-1.222000,'lon'=>36.898000,'location'=>'Kasarani',
     'bio'=>'Books and educational materials seller based in Kasarani.'],
    ['name'=>'David Otieno',   'email'=>'david.otieno@gms.local',   'phone'=>'+254711111007',
     'lat'=>-1.336000,'lon'=>36.743000,'location'=>'Langata',
     'bio'=>'Real estate agent covering Langata, Karen, and South B areas.'],
    ['name'=>'Fatuma Abdalla', 'email'=>'fatuma.abdalla@gms.local', 'phone'=>'+254711111008',
     'lat'=>-1.305000,'lon'=>36.773000,'location'=>'Ngong Road',
     'bio'=>'Professional services provider offering cleaning and repairs on Ngong Road.'],
];

$sellerIds  = [];
$sellerPass = password_hash('Seller@GMS2024', PASSWORD_DEFAULT);
$sellerStmt = $pdo->prepare('
    INSERT IGNORE INTO users
        (full_name, email, password_hash, phone, role, status,
         email_verified, profile_lat, profile_lon, location_name, bio)
    VALUES (?, ?, ?, ?, \'seller\', \'active\', 1, ?, ?, ?, ?)
');

foreach ($sellers as $s) {
    $sellerStmt->execute([
        $s['name'],$s['email'],$sellerPass,$s['phone'],
        $s['lat'],$s['lon'],$s['location'],$s['bio'],
    ]);
    $st = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
    $st->execute([$s['email']]);
    $sellerIds[$s['email']] = (int) $st->fetchColumn();
}
echo '<p style="font-family:sans-serif;">✅ 8 sellers seeded — password: <strong>Seller@GMS2024</strong></p>';

// ============================================================
// 4. BUYERS (20)
// ============================================================
$buyers = [
    ['name'=>'Brian Kipchoge',  'email'=>'brian.k@gms.local',     'phone'=>'+254722001001','lat'=>-1.292066,'lon'=>36.821945,'location'=>'Upper Hill'],
    ['name'=>'Sandra Achieng',  'email'=>'sandra.a@gms.local',    'phone'=>'+254722001002','lat'=>-1.300000,'lon'=>36.825000,'location'=>'South B'],
    ['name'=>'Kevin Mutua',     'email'=>'kevin.m@gms.local',     'phone'=>'+254722001003','lat'=>-1.270000,'lon'=>36.830000,'location'=>'Pangani'],
    ['name'=>'Lydia Chebet',    'email'=>'lydia.c@gms.local',     'phone'=>'+254722001004','lat'=>-1.315000,'lon'=>36.830000,'location'=>'South C'],
    ['name'=>'Hassan Yusuf',    'email'=>'hassan.y@gms.local',    'phone'=>'+254722001005','lat'=>-1.255000,'lon'=>36.805000,'location'=>'Gigiri'],
    ['name'=>'Mercy Waweru',    'email'=>'mercy.w@gms.local',     'phone'=>'+254722001006','lat'=>-1.280000,'lon'=>36.845000,'location'=>'Pumwani'],
    ['name'=>'Joel Kirui',      'email'=>'joel.ki@gms.local',     'phone'=>'+254722001007','lat'=>-1.240000,'lon'=>36.860000,'location'=>'Roysambu'],
    ['name'=>'Priscilla Maina', 'email'=>'priscilla.m@gms.local', 'phone'=>'+254722001008','lat'=>-1.350000,'lon'=>36.760000,'location'=>'Karen'],
    ['name'=>'Samuel Ndungu',   'email'=>'samuel.n@gms.local',    'phone'=>'+254722001009','lat'=>-1.147000,'lon'=>36.960000,'location'=>'Ruiru'],
    ['name'=>'Alice Moraa',     'email'=>'alice.mo@gms.local',    'phone'=>'+254722001010','lat'=>-1.234000,'lon'=>36.878000,'location'=>'Thika Road'],
    ['name'=>'Tom Barasa',      'email'=>'tom.b@gms.local',       'phone'=>'+254722001011','lat'=>-1.310000,'lon'=>36.800000,'location'=>'Dagoretti'],
    ['name'=>'Irene Kamande',   'email'=>'irene.ka@gms.local',    'phone'=>'+254722001012','lat'=>-1.275000,'lon'=>36.798000,'location'=>'Lavington'],
    ['name'=>'Felix Omondi',    'email'=>'felix.o@gms.local',     'phone'=>'+254722001013','lat'=>-1.283000,'lon'=>36.835000,'location'=>'Mlango Kubwa'],
    ['name'=>'Winnie Njau',     'email'=>'winnie.nj@gms.local',   'phone'=>'+254722001014','lat'=>-1.265000,'lon'=>36.855000,'location'=>'Mathare'],
    ['name'=>'Patrick Limo',    'email'=>'patrick.l@gms.local',   'phone'=>'+254722001015','lat'=>-1.320000,'lon'=>36.850000,'location'=>'Embakasi'],
    ['name'=>'Diana Wangari',   'email'=>'diana.w@gms.local',     'phone'=>'+254722001016','lat'=>-1.245000,'lon'=>36.812000,'location'=>'Muthaiga'],
    ['name'=>'George Njoroge',  'email'=>'george.n@gms.local',    'phone'=>'+254722001017','lat'=>-1.298000,'lon'=>36.808000,'location'=>'Hurlingham'],
    ['name'=>'Esther Aoko',     'email'=>'esther.a@gms.local',    'phone'=>'+254722001018','lat'=>-1.259000,'lon'=>36.832000,'location'=>'Benson'],
    ['name'=>'Victor Koech',    'email'=>'victor.k@gms.local',    'phone'=>'+254722001019','lat'=>-1.330000,'lon'=>36.812000,'location'=>'Rongai'],
    ['name'=>'Lilian Muthoni',  'email'=>'lilian.m@gms.local',    'phone'=>'+254722001020','lat'=>-1.288000,'lon'=>36.800000,'location'=>'Nairobi West'],
];

$buyerPass = password_hash('Buyer@GMS2024', PASSWORD_DEFAULT);
$buyerStmt = $pdo->prepare('
    INSERT IGNORE INTO users
        (full_name, email, password_hash, phone, role, status,
         email_verified, profile_lat, profile_lon, location_name)
    VALUES (?, ?, ?, ?, \'buyer\', \'active\', 1, ?, ?, ?)
');
foreach ($buyers as $b) {
    $buyerStmt->execute([
        $b['name'],$b['email'],$buyerPass,$b['phone'],
        $b['lat'],$b['lon'],$b['location'],
    ]);
}
echo '<p style="font-family:sans-serif;">✅ 20 buyers seeded — password: <strong>Buyer@GMS2024</strong></p>';

// ============================================================
// 5. LISTINGS (52 total — 6-7 per seller)
// Rebuild catIds fresh right before listings
// ============================================================
$catIds  = [];
$allCats = $pdo->query('SELECT category_id, name FROM categories')->fetchAll();
foreach ($allCats as $row) { $catIds[trim($row['name'])] = (int) $row['category_id']; }

$listingsData = [

    // ── James Mwangi — CBD — Electronics (7) ─────────────────
    ['seller'=>'james.mwangi@gms.local','cat'=>'Electronics',
     'title'=>'Samsung Galaxy A54 128GB','price'=>45000,
     'desc'=>'Brand new sealed Samsung Galaxy A54. 128GB storage, original charger and earphones. Full warranty included.',
     'loc'=>'Nairobi CBD','lat'=>-1.286389,'lon'=>36.817223],

    ['seller'=>'james.mwangi@gms.local','cat'=>'Electronics',
     'title'=>'HP Laptop 15s Intel Core i5','price'=>62000,
     'desc'=>'Barely used HP laptop, Core i5, 8GB RAM, 512GB SSD. Excellent condition, perfect for students and professionals.',
     'loc'=>'Nairobi CBD','lat'=>-1.287000,'lon'=>36.818000],

    ['seller'=>'james.mwangi@gms.local','cat'=>'Electronics',
     'title'=>'Sony WH-1000XM4 Headphones','price'=>28000,
     'desc'=>'Genuine Sony noise-cancelling headphones. Used 2 months. Excellent condition with all original accessories.',
     'loc'=>'Nairobi CBD','lat'=>-1.285500,'lon'=>36.816800],

    ['seller'=>'james.mwangi@gms.local','cat'=>'Electronics',
     'title'=>'Canon EOS 200D DSLR Camera','price'=>75000,
     'desc'=>'Canon 200D with 18-55mm lens, 2 batteries, 32GB card and camera bag. Great for photography beginners.',
     'loc'=>'Nairobi CBD','lat'=>-1.286000,'lon'=>36.817500],

    ['seller'=>'james.mwangi@gms.local','cat'=>'Electronics',
     'title'=>'LG 43-inch 4K Smart TV','price'=>52000,
     'desc'=>'LG 43-inch 4K Smart TV, built-in WiFi, Netflix and YouTube ready. Remote and stand included.',
     'loc'=>'Nairobi CBD','lat'=>-1.286800,'lon'=>36.816500],

    ['seller'=>'james.mwangi@gms.local','cat'=>'Electronics',
     'title'=>'Apple iPad 9th Generation 64GB','price'=>55000,
     'desc'=>'Apple iPad 9th Gen, 64GB WiFi, space grey. Includes original charger and unused Apple Pencil. Like new.',
     'loc'=>'Nairobi CBD','lat'=>-1.285800,'lon'=>36.817800],

    ['seller'=>'james.mwangi@gms.local','cat'=>'Electronics',
     'title'=>'Xiaomi Redmi Note 12 Pro','price'=>32000,
     'desc'=>'Brand new Xiaomi Redmi Note 12 Pro, 256GB, 8GB RAM. Sealed box, dual SIM, 50MP camera.',
     'loc'=>'Nairobi CBD','lat'=>-1.286500,'lon'=>36.816200],

    // ── Amina Hassan — Westlands — Fashion (7) ───────────────
    ['seller'=>'amina.hassan@gms.local','cat'=>'Fashion & Clothing',
     'title'=>'Ankara Print Maxi Dress','price'=>3500,
     'desc'=>'Beautiful Ankara maxi dress, size M/L. Machine washable. Available in two colour patterns.',
     'loc'=>'Westlands','lat'=>-1.268320,'lon'=>36.811550],

    ['seller'=>'amina.hassan@gms.local','cat'=>'Fashion & Clothing',
     'title'=>'Mens Slim Fit Suit Navy Blue','price'=>8500,
     'desc'=>'Premium slim fit suit, navy blue, size 40. Ideal for interviews, weddings and formal events.',
     'loc'=>'Westlands','lat'=>-1.269000,'lon'=>36.812000],

    ['seller'=>'amina.hassan@gms.local','cat'=>'Fashion & Clothing',
     'title'=>'Ladies Leather Handbag Brown','price'=>4200,
     'desc'=>'Genuine leather handbag, multiple compartments, adjustable strap. Very spacious and durable.',
     'loc'=>'Westlands','lat'=>-1.268000,'lon'=>36.811000],

    ['seller'=>'amina.hassan@gms.local','cat'=>'Fashion & Clothing',
     'title'=>'Children School Shoes Size 34','price'=>1800,
     'desc'=>'Black leather school shoes, size 34. Durable sole, very comfortable. Brand new with box.',
     'loc'=>'Westlands','lat'=>-1.267800,'lon'=>36.810800],

    ['seller'=>'amina.hassan@gms.local','cat'=>'Fashion & Clothing',
     'title'=>'African Beaded Necklace Set','price'=>1200,
     'desc'=>'Handmade Maasai beaded necklace and bracelet set. Colourful, authentic, great gift item.',
     'loc'=>'Westlands','lat'=>-1.268500,'lon'=>36.812200],

    ['seller'=>'amina.hassan@gms.local','cat'=>'Fashion & Clothing',
     'title'=>'Ladies Floral Summer Dress','price'=>2800,
     'desc'=>'Light cotton floral dress, size S/M. Perfect for Nairobi weather. Machine washable, very comfortable.',
     'loc'=>'Westlands','lat'=>-1.268100,'lon'=>36.811300],

    ['seller'=>'amina.hassan@gms.local','cat'=>'Fashion & Clothing',
     'title'=>'Mens Running Sneakers Size 43','price'=>5500,
     'desc'=>'Brand new running sneakers, size 43. Lightweight, breathable mesh, excellent grip sole.',
     'loc'=>'Westlands','lat'=>-1.267500,'lon'=>36.810500],

    // ── Peter Kamau — Kilimani — Furniture (6) ───────────────
    ['seller'=>'peter.kamau@gms.local','cat'=>'Furniture & Home',
     'title'=>'6-Seater Dining Table Set','price'=>35000,
     'desc'=>'Solid mahogany 6-seater dining table with matching chairs. Minor scratch on one leg. Delivery available.',
     'loc'=>'Kilimani','lat'=>-1.293000,'lon'=>36.786000],

    ['seller'=>'peter.kamau@gms.local','cat'=>'Furniture & Home',
     'title'=>'3-Seater Fabric Sofa Grey','price'=>22000,
     'desc'=>'Modern 3-seater sofa in grey fabric. Very comfortable, used 1 year. Good condition throughout.',
     'loc'=>'Kilimani','lat'=>-1.292500,'lon'=>36.786500],

    ['seller'=>'peter.kamau@gms.local','cat'=>'Furniture & Home',
     'title'=>'Queen Size Bed Frame with Mattress','price'=>28000,
     'desc'=>'Wooden queen bed frame plus 8-inch foam mattress. Clean and in very good condition.',
     'loc'=>'Kilimani','lat'=>-1.293500,'lon'=>36.785500],

    ['seller'=>'peter.kamau@gms.local','cat'=>'Furniture & Home',
     'title'=>'Office Desk and Chair Set','price'=>12000,
     'desc'=>'L-shaped office desk with ergonomic chair. Perfect home office setup. Easy to assemble.',
     'loc'=>'Kilimani','lat'=>-1.294000,'lon'=>36.786200],

    ['seller'=>'peter.kamau@gms.local','cat'=>'Furniture & Home',
     'title'=>'Bathroom Cabinet White','price'=>6500,
     'desc'=>'Wall-mounted bathroom cabinet with mirror. White finish. 60cm wide. Brand new in box.',
     'loc'=>'Kilimani','lat'=>-1.292000,'lon'=>36.787000],

    ['seller'=>'peter.kamau@gms.local','cat'=>'Furniture & Home',
     'title'=>'4-Drawer Chest of Drawers','price'=>14000,
     'desc'=>'Solid wood chest of 4 drawers, white finish. Fits standard bedroom. Very sturdy and spacious.',
     'loc'=>'Kilimani','lat'=>-1.293200,'lon'=>36.785800],

    // ── Grace Wanjiku — Parklands — Agriculture (6) ──────────
    ['seller'=>'grace.wanjiku@gms.local','cat'=>'Agriculture',
     'title'=>'Fresh Organic Tomatoes 10kg Crate','price'=>850,
     'desc'=>'Freshly harvested organic tomatoes, no pesticides. Available Monday and Thursday. Min order 1 crate.',
     'loc'=>'Parklands','lat'=>-1.262000,'lon'=>36.819000],

    ['seller'=>'grace.wanjiku@gms.local','cat'=>'Agriculture',
     'title'=>'Farm Fresh Eggs 30-Piece Tray','price'=>480,
     'desc'=>'Free-range eggs from well-fed hens. Collected daily. Delivery for orders above 5 trays.',
     'loc'=>'Parklands','lat'=>-1.261500,'lon'=>36.819500],

    ['seller'=>'grace.wanjiku@gms.local','cat'=>'Agriculture',
     'title'=>'Sukuma Wiki Seedlings Bundle of 50','price'=>200,
     'desc'=>'Healthy kale seedlings ready for transplanting. Certified seeds. Suitable for kitchen gardens.',
     'loc'=>'Parklands','lat'=>-1.262500,'lon'=>36.818500],

    ['seller'=>'grace.wanjiku@gms.local','cat'=>'Agriculture',
     'title'=>'Organic Honey 1kg Jar','price'=>1200,
     'desc'=>'Pure raw organic honey from local beehives. No additives. Very thick and sweet. Limited stock.',
     'loc'=>'Parklands','lat'=>-1.262000,'lon'=>36.820000],

    ['seller'=>'grace.wanjiku@gms.local','cat'=>'Agriculture',
     'title'=>'Avocados 1kg Bag','price'=>150,
     'desc'=>'Fresh ripe Hass avocados from our Limuru farm. Delivered to Nairobi twice a week. Very creamy.',
     'loc'=>'Parklands','lat'=>-1.263000,'lon'=>36.819200],

    ['seller'=>'grace.wanjiku@gms.local','cat'=>'Agriculture',
     'title'=>'Kienyeji Chicken — Live Birds','price'=>800,
     'desc'=>'Healthy free-range kienyeji chicken, approximately 1.5kg each. Order minimum 5 birds.',
     'loc'=>'Parklands','lat'=>-1.261800,'lon'=>36.819800],

    // ── Mohamed Ali — Eastleigh — Vehicles (7) ───────────────
    ['seller'=>'mohamed.ali@gms.local','cat'=>'Vehicles',
     'title'=>'Toyota Premio 2010 1800cc','price'=>850000,
     'desc'=>'Well maintained Toyota Premio 2010, 1800cc, locally used, original paint. Automatic, low mileage.',
     'loc'=>'Eastleigh','lat'=>-1.271000,'lon'=>36.847000],

    ['seller'=>'mohamed.ali@gms.local','cat'=>'Vehicles',
     'title'=>'Motorcycle Helmet Full Face','price'=>4500,
     'desc'=>'Full face motorcycle helmet, size L. DOT certified. Used twice only. Black with silver visor.',
     'loc'=>'Eastleigh','lat'=>-1.271500,'lon'=>36.847500],

    ['seller'=>'mohamed.ali@gms.local','cat'=>'Vehicles',
     'title'=>'Car Seat Covers Toyota Fielder','price'=>3200,
     'desc'=>'Custom fit seat covers for Toyota Fielder. Black leather finish. Clean and easy to install.',
     'loc'=>'Eastleigh','lat'=>-1.270500,'lon'=>36.846500],

    ['seller'=>'mohamed.ali@gms.local','cat'=>'Vehicles',
     'title'=>'Nissan Note 2012 1200cc','price'=>680000,
     'desc'=>'Nissan Note 2012, 1200cc, automatic. Low fuel consumption. Good tyres and battery. Accident free.',
     'loc'=>'Eastleigh','lat'=>-1.272000,'lon'=>36.848000],

    ['seller'=>'mohamed.ali@gms.local','cat'=>'Vehicles',
     'title'=>'Car Dashboard Camera Full HD','price'=>5500,
     'desc'=>'Full HD 1080p dash cam, night vision, loop recording. Easy clip-on installation. No hardwiring needed.',
     'loc'=>'Eastleigh','lat'=>-1.271200,'lon'=>36.847200],

    ['seller'=>'mohamed.ali@gms.local','cat'=>'Vehicles',
     'title'=>'Suzuki Swift 2015 1200cc','price'=>780000,
     'desc'=>'Suzuki Swift 2015, 1200cc, manual. Very fuel efficient. Clean interior, well serviced throughout.',
     'loc'=>'Eastleigh','lat'=>-1.270800,'lon'=>36.846800],

    ['seller'=>'mohamed.ali@gms.local','cat'=>'Vehicles',
     'title'=>'Car Floor Mats Universal Fit','price'=>1800,
     'desc'=>'Heavy duty rubber floor mats, universal fit. Waterproof, easy to clean. Set of 4 pieces.',
     'loc'=>'Eastleigh','lat'=>-1.271300,'lon'=>36.847700],

    // ── Catherine Njeri — Kasarani — Books (6) ───────────────
    ['seller'=>'catherine.njeri@gms.local','cat'=>'Books & Education',
     'title'=>'KCSE Past Papers 2015 to 2023','price'=>800,
     'desc'=>'Complete KCSE past papers for all subjects 2015–2023 with marking schemes. Ideal for Form 4 candidates.',
     'loc'=>'Kasarani','lat'=>-1.222000,'lon'=>36.898000],

    ['seller'=>'catherine.njeri@gms.local','cat'=>'Books & Education',
     'title'=>'Accounting Principles Textbook','price'=>1500,
     'desc'=>'Kieso, Weygandt and Warfield Accounting Principles, 13th edition. Good condition, light notes inside.',
     'loc'=>'Kasarani','lat'=>-1.222500,'lon'=>36.898500],

    ['seller'=>'catherine.njeri@gms.local','cat'=>'Books & Education',
     'title'=>'CPA Section 1 and 2 Study Packs','price'=>2500,
     'desc'=>'Full CPA study packs for Sections 1 and 2. Strathmore revision kits included. Very helpful.',
     'loc'=>'Kasarani','lat'=>-1.221500,'lon'=>36.897500],

    ['seller'=>'catherine.njeri@gms.local','cat'=>'Books & Education',
     'title'=>'Children Story Books Set of 10','price'=>600,
     'desc'=>'Set of 10 illustrated children story books, age 4–8. Good moral stories. Clean pages.',
     'loc'=>'Kasarani','lat'=>-1.222800,'lon'=>36.899000],

    ['seller'=>'catherine.njeri@gms.local','cat'=>'Books & Education',
     'title'=>'Python Programming for Beginners','price'=>1200,
     'desc'=>'Python crash course, 2nd edition. Covers basics to intermediate projects. Light highlighting inside.',
     'loc'=>'Kasarani','lat'=>-1.221000,'lon'=>36.897000],

    ['seller'=>'catherine.njeri@gms.local','cat'=>'Books & Education',
     'title'=>'KCPE Revision Papers All Subjects','price'=>650,
     'desc'=>'Complete KCPE revision papers for all subjects. With answers. Ideal for Standard 8 candidates.',
     'loc'=>'Kasarani','lat'=>-1.222200,'lon'=>36.898200],

    // ── David Otieno — Langata — Real Estate (6) ─────────────
    ['seller'=>'david.otieno@gms.local','cat'=>'Real Estate',
     'title'=>'1 Bedroom Apartment Langata Road','price'=>18000,
     'desc'=>'Clean 1-bedroom apartment on Langata Road. Water and electricity included. Near bus stop.',
     'loc'=>'Langata','lat'=>-1.336000,'lon'=>36.743000],

    ['seller'=>'david.otieno@gms.local','cat'=>'Real Estate',
     'title'=>'Studio Bedsitter South B','price'=>11000,
     'desc'=>'Self-contained bedsitter in South B. Shared compound with CCTV. All utilities metered.',
     'loc'=>'South B','lat'=>-1.320000,'lon'=>36.820000],

    ['seller'=>'david.otieno@gms.local','cat'=>'Real Estate',
     'title'=>'3 Bedroom Bungalow Karen','price'=>85000,
     'desc'=>'Spacious 3-bedroom bungalow in Karen. Large compound, parking for 3 cars. DSQ included.',
     'loc'=>'Karen','lat'=>-1.355000,'lon'=>36.710000],

    ['seller'=>'david.otieno@gms.local','cat'=>'Real Estate',
     'title'=>'Commercial Shop Space CBD','price'=>45000,
     'desc'=>'Ground floor shop, 400 sqft, Nairobi CBD. High foot traffic. Ready to occupy.',
     'loc'=>'Nairobi CBD','lat'=>-1.285000,'lon'=>36.820000],

    ['seller'=>'david.otieno@gms.local','cat'=>'Real Estate',
     'title'=>'50x100ft Plot Rongai','price'=>1800000,
     'desc'=>'50x100ft plot near Rongai town. Title deed ready. Good road access. Ideal for residential construction.',
     'loc'=>'Rongai','lat'=>-1.398000,'lon'=>36.744000],

    ['seller'=>'david.otieno@gms.local','cat'=>'Real Estate',
     'title'=>'2 Bedroom Apartment Kilimani','price'=>35000,
     'desc'=>'Modern 2-bedroom apartment in Kilimani. Ensuite master, fitted kitchen, secure parking. Available now.',
     'loc'=>'Kilimani','lat'=>-1.291000,'lon'=>36.786000],

    // ── Fatuma Abdalla — Ngong Road — Services (7) ───────────
    ['seller'=>'fatuma.abdalla@gms.local','cat'=>'Services',
     'title'=>'Professional House Cleaning Service','price'=>2500,
     'desc'=>'Thorough house cleaning for 2–3 bedroom apartment. We bring equipment and supplies. Book 24hrs in advance.',
     'loc'=>'Ngong Road','lat'=>-1.305000,'lon'=>36.773000],

    ['seller'=>'fatuma.abdalla@gms.local','cat'=>'Services',
     'title'=>'Plumbing Repair Same Day','price'=>1500,
     'desc'=>'Professional plumber for same-day repairs. Leaking pipes, blocked drains, toilet repairs. Call for quote.',
     'loc'=>'Ngong Road','lat'=>-1.305500,'lon'=>36.773500],

    ['seller'=>'fatuma.abdalla@gms.local','cat'=>'Services',
     'title'=>'Graphic Design Logo and Branding','price'=>5000,
     'desc'=>'Professional logo design with full branding package. Business card, letterhead. Unlimited revisions.',
     'loc'=>'Ngong Road','lat'=>-1.304500,'lon'=>36.772500],

    ['seller'=>'fatuma.abdalla@gms.local','cat'=>'Services',
     'title'=>'Catering Service Events and Functions','price'=>35000,
     'desc'=>'Full catering for events up to 100 guests. Pilau, nyama choma, salads and soft drinks.',
     'loc'=>'Ngong Road','lat'=>-1.306000,'lon'=>36.774000],

    ['seller'=>'fatuma.abdalla@gms.local','cat'=>'Services',
     'title'=>'Tutoring Math and Sciences Form 1-4','price'=>3000,
     'desc'=>'Experienced teacher offering private tutoring in Maths, Physics and Chemistry. Per month rate.',
     'loc'=>'Ngong Road','lat'=>-1.305200,'lon'=>36.773200],

    ['seller'=>'fatuma.abdalla@gms.local','cat'=>'Services',
     'title'=>'Photography and Videography','price'=>8000,
     'desc'=>'Professional photography and videography for events, graduations, weddings and corporate functions.',
     'loc'=>'Ngong Road','lat'=>-1.304800,'lon'=>36.772800],

    ['seller'=>'fatuma.abdalla@gms.local','cat'=>'Services',
     'title'=>'Website Design and Development','price'=>15000,
     'desc'=>'Professional website design for businesses. Includes hosting setup, 5 pages, contact form and mobile-friendly design.',
     'loc'=>'Ngong Road','lat'=>-1.305800,'lon'=>36.773800],

    // ── New categories: Sports & Fitness / Health & Beauty ────
    // (Assigned to existing sellers to diversify category coverage)
    ['seller'=>'james.mwangi@gms.local','cat'=>'Health & Beauty',
     'title'=>'Oral B Electric Toothbrush','price'=>3500,
     'desc'=>'Oral B Pro 1000 electric toothbrush. Removes up to 300% more plaque. New, sealed in original box.',
     'loc'=>'Nairobi CBD','lat'=>-1.286200,'lon'=>36.817000],

    ['seller'=>'amina.hassan@gms.local','cat'=>'Health & Beauty',
     'title'=>'Shea Butter Moisturiser Set','price'=>1800,
     'desc'=>'Pure African shea butter moisturiser set — body lotion, face cream and lip balm. All natural ingredients.',
     'loc'=>'Westlands','lat'=>-1.268400,'lon'=>36.811700],

    ['seller'=>'peter.kamau@gms.local','cat'=>'Sports & Fitness',
     'title'=>'Adjustable Dumbbell Set 20kg','price'=>9500,
     'desc'=>'Adjustable dumbbell set, 2–20kg per dumbbell. Cast iron with rubber coating. Perfect for home gym.',
     'loc'=>'Kilimani','lat'=>-1.293100,'lon'=>36.786100],

    ['seller'=>'grace.wanjiku@gms.local','cat'=>'Sports & Fitness',
     'title'=>'Yoga Mat Non-Slip 6mm','price'=>2200,
     'desc'=>'Premium non-slip yoga mat, 6mm thick, 183x61cm. Includes carry strap. Available in 3 colours.',
     'loc'=>'Parklands','lat'=>-1.262300,'lon'=>36.819100],
];

$listStmt = $pdo->prepare('
    INSERT IGNORE INTO listings
        (seller_id, category_id, title, price, description,
         location_name, listing_lat, listing_lon, image_path, views, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'active\')
');

$inserted = 0;
$skipped  = 0;
$placeholder = 'uploads/listings/placeholder.jpg';

foreach ($listingsData as $l) {
    $sellerId   = $sellerIds[$l['seller']] ?? null;
    $categoryId = $catIds[$l['cat']]       ?? null;

    if (!$sellerId || !$categoryId) {
        $skipped++;
        echo '<p style="color:red;font-family:sans-serif;">⚠️ Skipped: '
             . htmlspecialchars($l['title'])
             . ' | seller=' . ($sellerId ?? 'NULL')
             . ' | cat=' . htmlspecialchars($l['cat'])
             . ' | cat_id=' . ($categoryId ?? 'NULL') . '</p>';
        continue;
    }

    // Spread creation dates over the last 60 days for richer timeline reports
    $daysAgo    = random_int(1, 60);
    $createdAt  = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days"));
    $views      = random_int(8, 420);

    // Insert with created_at override using direct query
    $pdo->prepare('
        INSERT IGNORE INTO listings
            (seller_id, category_id, title, price, description,
             location_name, listing_lat, listing_lon, image_path, views, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'active\', ?)
    ')->execute([
        $sellerId, $categoryId, $l['title'], $l['price'],
        $l['desc'], $l['loc'], $l['lat'], $l['lon'],
        $placeholder, $views, $createdAt,
    ]);
    $inserted++;
}

echo '<p style="font-family:sans-serif;">✅ ' . $inserted . ' listings seeded'
     . ($skipped > 0 ? ' (' . $skipped . ' skipped — see above)' : '') . '.</p>';

// ============================================================
// 6. SEARCH LOGS (150 entries over 60 days)
// ============================================================
$logCatIds = $pdo->query(
    'SELECT category_id FROM categories WHERE status = \'active\''
)->fetchAll(PDO::FETCH_COLUMN);

$allUserIds = $pdo->query(
    'SELECT user_id FROM users WHERE role != \'admin\''
)->fetchAll(PDO::FETCH_COLUMN);

$radii    = [5, 5, 10, 10, 20, 50];   // weighted: 5km and 10km more common
$keywords = [
    'laptop','phone','sofa','tomatoes','car','apartment','cleaning',
    'dress','eggs','books','tutoring','camera','plot','chicken',
    'yoga','gym','headphones','television','shoes','honey',
    null, null, null, null,             // some keyword-free searches
];

$logStmt = $pdo->prepare('
    INSERT INTO search_logs
        (user_id, radius_km, keyword, category_id, results_count, searched_at)
    VALUES (?, ?, ?, ?, ?, ?)
');

for ($i = 0; $i < 150; $i++) {
    $daysAgo   = random_int(0, 59);
    $hoursAgo  = random_int(0, 23);
    $logStmt->execute([
        $allUserIds[array_rand($allUserIds)],
        $radii[array_rand($radii)],
        $keywords[array_rand($keywords)],
        (random_int(0,1) && !empty($logCatIds)) ? $logCatIds[array_rand($logCatIds)] : null,
        random_int(0, 18),
        date('Y-m-d H:i:s', strtotime("-{$daysAgo} days -{$hoursAgo} hours")),
    ]);
}

echo '<p style="font-family:sans-serif;">✅ 150 search log entries seeded.</p>';

// ============================================================
// DONE
// ============================================================
echo '<hr>';
echo '<div style="font-family:sans-serif;background:#f0fff0;padding:20px;border-radius:8px;">';
echo '<h2>✅ Seeding Complete</h2>';
echo '<table border="1" cellpadding="8" style="border-collapse:collapse;">';
echo '<tr><th>Role</th><th>Example Email</th><th>Password</th></tr>';
echo '<tr><td>Admin</td><td>admin@gms.local</td><td>Admin@GMS2024</td></tr>';
echo '<tr><td>Seller (×8)</td><td>james.mwangi@gms.local</td><td>Seller@GMS2024</td></tr>';
echo '<tr><td>Buyer (×20)</td><td>brian.k@gms.local</td><td>Buyer@GMS2024</td></tr>';
echo '</table>';
echo '<p><a href="?key=gms2024seed&mode=reset">Reset and reseed</a></p>';
echo '</div>';