<?php
// Database configuration
$host = 'localhost';
$dbname = 'peacepro_db';
$username = 'root';
$password = '';

// Create connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create tables if they don't exist
    $sql = "
    CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_name VARCHAR(100) NOT NULL,
        booking_date DATE NOT NULL,
        service_type VARCHAR(50) NOT NULL,
        booking_status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'confirmed',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_booking (booking_date)
    )";
    $pdo->exec($sql);
    
    // Create gallery table
    $sql = "
    CREATE TABLE IF NOT EXISTS gallery (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_type VARCHAR(50) NOT NULL,
        image_url VARCHAR(255) NOT NULL,
        image_title VARCHAR(100),
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle booking submission
$booking_message = '';
$message_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_now'])) {
    $client_name = trim($_POST['client_name']);
    $booking_date = $_POST['booking_date'];
    $service_type = $_POST['service_type'];
    
    if (empty($client_name) || empty($booking_date)) {
        $booking_message = "⚠️ Please fill in all fields";
        $message_class = "warning";
    } else {
        try {
            // Check if date is already booked
            $stmt = $pdo->prepare("SELECT id FROM bookings WHERE booking_date = ?");
            $stmt->execute([$booking_date]);
            
            if ($stmt->rowCount() > 0) {
                $booking_message = "❌ This date is already booked!";
                $message_class = "error";
            } else {
                // Insert new booking
                $stmt = $pdo->prepare("INSERT INTO bookings (client_name, booking_date, service_type) VALUES (?, ?, ?)");
                $stmt->execute([$client_name, $booking_date, $service_type]);
                
                $booking_message = "✅ Booking successful, $client_name!";
                $message_class = "success";
            }
        } catch(PDOException $e) {
            $booking_message = "❌ Database error: " . $e->getMessage();
            $message_class = "error";
        }
    }
}

// Fetch all booked dates for display/validation
$booked_dates = [];
$stmt = $pdo->query("SELECT booking_date FROM bookings WHERE booking_status = 'confirmed'");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $booked_dates[] = $row['booking_date'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peace Production Company LTD</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Your existing CSS styles - preserved exactly */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #faf9f6;
            color: #1e2a2f;
            line-height: 1.5;
        }

        nav {
            background: #0b2d35;
            color: white;
            padding: 1rem 5%;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 6px 12px rgba(0,0,0,0.08);
        }

        nav h1 {
            font-weight: 600;
            font-size: 1.6rem;
            letter-spacing: 0.5px;
        }

        nav ul {
            display: flex;
            gap: 2rem;
            list-style: none;
        }

        nav ul li {
            cursor: pointer;
            font-weight: 400;
            transition: 0.2s;
            padding: 0.4rem 0;
            border-bottom: 2px solid transparent;
        }

        nav ul li:hover {
            border-bottom-color: #deb887;
            color: #f5e6d3;
        }

        .hero {
            min-height: 80vh;
            background: linear-gradient(rgba(10, 40, 45, 0.75), rgba(10, 40, 45, 0.7)),
                        url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJhIiB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGFZSgzMCkiPjxwYXRoIGQ9Ik0wIDBMNjAgNjBNNjAgMEwwIDYwIiBzdHJva2U9IiMyZTU0NWIiIHN0cm9rZS13aWR0aD0iMS41Ii8+PC9wYXR0ZXJuPjwvZGVmcz48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMTYzYzQ0Ii8+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNhKSIgb3BhY2l0eT0iMC4yIi8+PC9zdmc+');
            background-size: cover;
            background-position: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding: 2rem;
        }

        .hero h1 {
            font-size: clamp(2.2rem, 8vw, 4rem);
            font-weight: 600;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.3);
            margin-bottom: 2rem;
        }

        .hero button {
            background: #deb887;
            border: none;
            padding: 1rem 2.8rem;
            font-size: 1.4rem;
            font-weight: 600;
            color: #0b2d35;
            border-radius: 50px;
            cursor: pointer;
            box-shadow: 0 8px 18px rgba(0,0,0,0.3);
            transition: transform 0.2s, background 0.2s;
            border: 2px solid #f5e6d3;
        }

        .hero button:hover {
            background: #c9a87c;
            transform: scale(1.04);
        }

        .section {
            padding: 4rem 5%;
            max-width: 1400px;
            margin: 0 auto;
        }

        .section h2 {
            font-size: 2.5rem;
            font-weight: 600;
            color: #0b2d35;
            position: relative;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .section h2::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 70px;
            height: 4px;
            background: #deb887;
            border-radius: 4px;
        }

        .cards {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .card {
            background: white;
            border-radius: 24px;
            padding: 2rem 2.5rem;
            box-shadow: 0 12px 28px rgba(0,0,0,0.08);
            font-weight: 600;
            font-size: 1.3rem;
            color: #0b2d35;
            flex: 1 1 160px;
            text-align: center;
            border: 1px solid #e0dcd3;
            transition: all 0.2s;
            background: linear-gradient(145deg, #ffffff, #f8f6f0);
            cursor: pointer;
        }

        .card:hover {
            transform: translateY(-6px);
            border-color: #deb887;
            box-shadow: 0 20px 30px rgba(0,0,0,0.12);
        }

        /* Gallery Styles */
        .gallery-container {
            padding: 2rem 0;
        }

        .gallery-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .back-btn {
            background: #0b2d35;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 40px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            transition: 0.2s;
        }

        .back-btn:hover {
            background: #154c57;
            transform: translateX(-5px);
        }

        .gallery-title {
            font-size: 2rem;
            color: #0b2d35;
            font-weight: 600;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .gallery-item {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0,0,0,0.08);
            transition: 0.3s;
            cursor: pointer;
        }

        .gallery-item:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 30px rgba(0,0,0,0.15);
        }

        .gallery-item img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            display: block;
        }

        .gallery-item-info {
            padding: 1.5rem;
            background: white;
        }

        .gallery-item-info h3 {
            color: #0b2d35;
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .gallery-item-info p {
            color: #5e6a6f;
            font-size: 0.9rem;
        }

        /* Modal for image preview */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            max-width: 90%;
            max-height: 90%;
        }

        .modal-content img {
            width: 100%;
            height: auto;
            border-radius: 10px;
        }

        .close-modal {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            cursor: pointer;
            transition: 0.2s;
        }

        .close-modal:hover {
            color: #deb887;
        }

        .modal-caption {
            color: white;
            text-align: center;
            margin-top: 1rem;
            font-size: 1.2rem;
        }

        .booking-box {
            background: white;
            max-width: 600px;
            margin: 1rem auto 0;
            padding: 2.5rem;
            border-radius: 40px;
            box-shadow: 0 20px 30px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
            border: 1px solid #e8e2d5;
            
        }

        .booking-box input, .booking-box select, .booking-box button {
            padding: 1rem 1.2rem;
            font-size: 1rem;
            border-radius: 60px;
            border: 1.5px solid #d6cfc0;
            outline: none;
            font-weight: 400;
            width:23rem;
            margin-left:10px;
        }

        .booking-box input:focus, .booking-box select:focus {
            border-color: #0b2d35;
        }

        .booking-box button {
            background: #0b2d35;
            color: white;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: 0.2s;
            letter-spacing: 0.7px;
        }

        .booking-box button:hover {
            background: #154c57;
        }

        #bookingMessage {
            text-align: center;
            font-weight: 500;
            min-height: 2rem;
        }

        /* Message styles */
        .success {
            color: #2e7d5e;
        }
        .error {
            color: #d44b4b;
        }
        .warning {
            color: #ffa500;
        }

        .shop {
            display: flex;
            flex-wrap: wrap;
            gap: 2.5rem;
            margin-top: 2rem;
        }

        .products {
            flex: 2;
            min-width: 280px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 1.5rem;
            align-content: start;
        }

        .product {
            background: white;
            padding: 1.5rem 1rem;
            border-radius: 28px;
            text-align: center;
            box-shadow: 0 10px 18px rgba(0,0,0,0.04);
            border: 1px solid #e2dbcd;
            cursor: pointer;
            transition: 0.15s;
        }

        .product:hover {
            background: #fcf9f2;
            border-color: #b89e7a;
            transform: scale(1.02);
        }

        .product h4 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #0b2d35;
        }

        .product p {
            font-weight: 500;
            color: #5e6a6f;
            margin-top: 0.5rem;
        }

        .cart {
            flex: 1;
            min-width: 260px;
            background: #ffffffdd;
            backdrop-filter: blur(4px);
            background: #fefcf8;
            padding: 2rem 1.6rem;
            border-radius: 40px;
            border: 1px solid #dad3c4;
            box-shadow: 0 12px 28px rgba(0,0,0,0.06);
            height: fit-content;
        }

        .cart h3 {
            font-size: 1.9rem;
            font-weight: 600;
            color: #0b2d35;
            border-bottom: 3px solid #deb887;
            display: inline-block;
            padding-bottom: 0.3rem;
            margin-bottom: 1.5rem;
        }

        .cart ul {
            list-style: none;
            margin: 1.2rem 0;
        }

        .cart li {
            padding: 0.6rem 0;
            border-bottom: 1px dashed #c9bbaa;
            display: flex;
            justify-content: space-between;
            font-weight: 400;
        }

        .cart h4 {
            font-size: 1.6rem;
            font-weight: 600;
            color: #0b2d35;
            margin-top: 1.5rem;
        }

        footer {
            background: #0b2d35;
            color: #e0dccd;
            text-align: center;
            padding: 2rem;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
        }
       

        @media (max-width: 700px) {
            nav {
                flex-direction: column;
                gap: 0.5rem;
            }
            nav ul {
                gap: 1.2rem;
                flex-wrap: wrap;
                justify-content: center;
            }
            .hero h1 {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>


<nav>
    <h1>Peace Production Company LTD</h1>
    <ul>
        <li onclick="scrollToSection('home')">Home</li>
        <li onclick="scrollToSection('services')">Services</li>
        <li onclick="scrollToSection('booking')">Booking</li>
        <li onclick="scrollToSection('shop')">Shop</li>
        <li onclick="window.location.href='login.php'">Login</li>
    </ul>
</nav>

<!-- HERO -->
<section class="hero" id="home">
    <h1>Capturing Moments. Creating Memories.</h1>
    <button onclick="scrollToSection('booking')">Book Photographer</button>
</section>

<!-- SERVICES -->
<section class="section" id="services">
    <h2>Our Services</h2><br>
    <div class="cards">
        <div class="card" onclick="scrollToSection('wedding-gallery')">Wedding Photography</div>
        <div class="card" onclick="scrollToSection('event-gallery')">Event Coverage</div>
        <div class="card" onclick="scrollToSection('videography-gallery')">Videography</div>
        <div class="card" onclick="scrollToSection('printing-gallery')">Printing & Papeterie</div>
    </div>
</section>

<!-- WEDDING GALLERY SECTION - 6 ITEMS -->
<section class="section" id="wedding-gallery">
    <div class="gallery-header">
        <h1 class="gallery-title">Wedding Photography Gallery</h1>
    </div>
    
    <div class="gallery-grid">
        <div class="gallery-item" onclick="openModal('j.jpeg', 'Elegant Wedding Ceremony')">
            <img src="j.jpeg" alt="Wedding Ceremony">
            <div class="gallery-item-info">
                <h3>Elegant Wedding Ceremony</h3>
                <p>Beautiful moments captured at sunset</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('a.jpeg', 'Bride and Groom Portrait')">
            <img src="a.jpeg" alt="Bride and Groom">
            <div class="gallery-item-info">
                <h3>Bride and Groom Portrait</h3>
                <p>Romantic couple photography</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('b.jpeg', 'Wedding Reception')">
            <img src="b.jpeg" alt="Wedding Reception">
            <div class="gallery-item-info">
                <h3>Wedding Reception</h3>
                <p>Celebration and joy captured</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('c.jpeg', 'Wedding Details')">
            <img src="c.jpeg" alt="Wedding Details">
            <div class="gallery-item-info">
                <h3>Wedding Details</h3>
                <p>Every little moment matters</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('j.jpeg', 'Wedding Cake')">
            <img src="j.jpeg" alt="Wedding Cake">
            <div class="gallery-item-info">
                <h3>Wedding Cake</h3>
                <p>Beautiful wedding cake details</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('a.jpeg', 'Bridal Party')">
            <img src="a.jpeg" alt="Bridal Party">
            <div class="gallery-item-info">
                <h3>Bridal Party</h3>
                <p>Fun moments with bridesmaids</p>
            </div>
        </div>
    </div>
</section>

<!-- EVENT COVERAGE GALLERY SECTION - 6 ITEMS -->
<section class="section" id="event-gallery">
    <div class="gallery-header">
        <h1 class="gallery-title">Event Coverage Gallery</h1>
    </div>
    
    <div class="gallery-grid">
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1505373877841-8d25f7d46678?w=500', 'Corporate Event')">
            <img src="https://images.unsplash.com/photo-1505373877841-8d25f7d46678?w=500" alt="Corporate Event">
            <div class="gallery-item-info">
                <h3>Corporate Event</h3>
                <p>Professional business gatherings</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1531058020387-3be344556be6?w=500', 'Live Concert')">
            <img src="https://images.unsplash.com/photo-1531058020387-3be344556be6?w=500" alt="Concert">
            <div class="gallery-item-info">
                <h3>Live Concert</h3>
                <p>Energy and excitement</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=500', 'Business Conference')">
            <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=500" alt="Conference">
            <div class="gallery-item-info">
                <h3>Business Conference</h3>
                <p>Professional coverage</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=500', 'Birthday Party')">
            <img src="https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=500" alt="Birthday Party">
            <div class="gallery-item-info">
                <h3>Birthday Celebration</h3>
                <p>Fun and memorable moments</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1511795409834-ef04bbd61622?w=500', 'Gala Dinner')">
            <img src="https://images.unsplash.com/photo-1511795409834-ef04bbd61622?w=500" alt="Gala Dinner">
            <div class="gallery-item-info">
                <h3>Gala Dinner</h3>
                <p>Elegant evening events</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?w=500', 'Wedding Fair')">
            <img src="https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?w=500" alt="Wedding Fair">
            <div class="gallery-item-info">
                <h3>Wedding Fair</h3>
                <p>Exhibition and networking</p>
            </div>
        </div>
    </div>
</section>

<!-- VIDEOGRAPHY GALLERY SECTION - 6 ITEMS -->
<section class="section" id="videography-gallery">
    <div class="gallery-header">
        <h1 class="gallery-title">Videography Gallery</h1>
    </div>
    
    <div class="gallery-grid">
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1492619375914-88005aa9e8fb?w=500', 'Cinematic Wedding Video')">
            <img src="https://images.unsplash.com/photo-1492619375914-88005aa9e8fb?w=500" alt="Cinematic Video">
            <div class="gallery-item-info">
                <h3>Cinematic Wedding Video</h3>
                <p>Storytelling through film</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1578022761797-b8636ac1773c?w=500', 'Music Video Production')">
            <img src="https://images.unsplash.com/photo-1578022761797-b8636ac1773c?w=500" alt="Music Video">
            <div class="gallery-item-info">
                <h3>Music Video Production</h3>
                <p>Creative visual content</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1485846234645-a62644f84728?w=500', 'Corporate Video')">
            <img src="https://images.unsplash.com/photo-1485846234645-a62644f84728?w=500" alt="Corporate Video">
            <div class="gallery-item-info">
                <h3>Corporate Video</h3>
                <p>Professional video production</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1493238792000-8113da705763?w=500', 'Event Highlights')">
            <img src="https://images.unsplash.com/photo-1493238792000-8113da705763?w=500" alt="Event Highlights">
            <div class="gallery-item-info">
                <h3>Event Highlights</h3>
                <p>Capturing the best moments</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=500', 'Documentary Style')">
            <img src="https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=500" alt="Documentary">
            <div class="gallery-item-info">
                <h3>Documentary Style</h3>
                <p>Authentic storytelling</p>
            </div>
        </div>
        <div class="gallery-item" onclick="openModal('https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?w=500', 'Aerial Videography')">
            <img src="https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?w=500" alt="Aerial">
            <div class="gallery-item-info">
                <h3>Aerial Videography</h3>
                <p>Stunning drone footage</p>
            </div>
        </div>
    </div>
</section>



<!-- BOOKING -->
<section class="section" id="booking">
    <h2>Book a Photographer</h2><br>
    <div class="booking-box">
        <form method="POST" action="" id="bookingForm">
            <input type="text" name="client_name" id="clientName" placeholder="Full Name" required><br><br> 
            <input type="date" name="booking_date" id="bookingDate" required 
                   min="<?php echo date('Y-m-d'); ?>" 
                   value="<?php echo isset($_POST['booking_date']) ? $_POST['booking_date'] : ''; ?>"><br><br>
            <select name="service_type" id="serviceType" required>
                <option value="Wedding">Wedding</option>
                <option value="Event">Event</option>
                <option value="Videography">Videography</option>
            </select><br><br>
            <button type="submit" name="book_now">Check & Book</button>
        </form>
        <?php if ($booking_message): ?>
            <p id="bookingMessage" class="<?php echo $message_class; ?>"><?php echo $booking_message; ?></p>
        <?php else: ?>
            <p id="bookingMessage"></p>
        <?php endif; ?>
    </div>
</section>

<!-- SHOP -->
<section class="section" id="shop">
    <h2>Papeterie Shop</h2><br>
    <div class="shop">
        <div class="products" id="productList"></div>
        <div class="cart">
            <h3>Cart</h3>
            <ul id="cartItems"></ul>
            <h4>Total: <span id="total">0</span> RWF</h4>
        </div>
    </div>
</section>

<!-- Image Modal -->
<div class="modal" id="imageModal" onclick="closeModal()">
    <span class="close-modal" onclick="closeModal()">&times;</span>
    <div class="modal-content">
        <img id="modalImage" src="" alt="">
        <div class="modal-caption" id="modalCaption"></div>
    </div>
</div>

<footer>
    <div class="phone">
      <h1>  ☎️0781465972</h1>
    </div>
    © 2026 Peace Production Company LTD - Ruhango District
</footer>

<script>
// Smooth Scroll
function scrollToSection(id){
    document.getElementById(id).scrollIntoView({behavior:"smooth"});
}

// Client-side booking validation using PHP booked dates
const bookedDates = <?php echo json_encode($booked_dates); ?>;

// Add client-side validation
const bookingForm = document.getElementById('bookingForm');
if (bookingForm) {
    bookingForm.addEventListener('submit', function(e) {
        const date = document.getElementById('bookingDate').value;
        const message = document.getElementById('bookingMessage');
        
        if (bookedDates.includes(date)) {
            e.preventDefault();
            message.innerHTML = "❌ This date is already booked!";
            message.className = "error";
        }
    });
}

// Gallery Modal Functions
function openModal(imageSrc, caption) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    const modalCaption = document.getElementById('modalCaption');
    
    if (modal && modalImg) {
        modalImg.src = imageSrc;
        if (modalCaption) {
            modalCaption.textContent = caption;
        }
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal() {
    const modal = document.getElementById('imageModal');
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
}

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
});

// SHOP SYSTEM (unchanged)
let products = [
    {name:"Notebook", price:1000},
    {name:"Pen", price:500},
    {name:"Printing Paper", price:2000},
    {name:"Marker", price:800},
    {name:"Photo Album",price:8000},
    {name:"Book",price:500},
    {name:"Book",price:500},
    {name:"Book",price:500},
];

let cart = [];

function loadProducts(){
    let productList = document.getElementById("productList");
    if (productList) {
        productList.innerHTML = "";
        products.forEach((product, index)=>{
            productList.innerHTML += `
                <div class="product" onclick="addToCart(${index})">
                    <h4>${product.name}</h4>
                    <p>${product.price} RWF</p>
                </div>
            `;
        });
    }
}

function addToCart(index){
    cart.push(products[index]);
    displayCart();
}

function displayCart(){
    let cartItems = document.getElementById("cartItems");
    let total = 0;
    if (cartItems) {
        cartItems.innerHTML = "";
        cart.forEach(item=>{
            total += item.price;
            cartItems.innerHTML += `<li>${item.name} - ${item.price} RWF</li>`;
        });
    }
    document.getElementById("total").innerText = total;
}

// Load products when page loads
document.addEventListener('DOMContentLoaded', function() {
    loadProducts();
});
</script>

</body>
</html>