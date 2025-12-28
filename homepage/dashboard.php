<?php
session_start();
// Point to root includes
require_once '../includes/db.php'; 

// Fetch Room Types
$room_types = [];
$type_result = $conn->query("SELECT DISTINCT type FROM rooms ORDER BY type ASC");
if ($type_result) { while ($row = $type_result->fetch_assoc()) $room_types[] = $row['type']; }

// Fetch Featured Rooms
$featured_rooms = [];
$sql = "SELECT r.*, (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as room_image FROM rooms r WHERE r.current_status = 'available' ORDER BY RAND() LIMIT 3";
$result = $conn->query($sql);
if ($result) { while ($row = $result->fetch_assoc()) { $featured_rooms[] = $row; } }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to AJR Majestic Suites</title>
    <link rel="icon" type="image/x-icon" href="../icon/2AJR_Logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php require_once 'includes/navbar.php'; ?>

    <header class="hero" id="home">
        <div class="hero-content">
            <h1>Experience Luxury & Comfort</h1>
            <p>A world of elegance at <span class="highlight">A</span>esthetic <span class="highlight">J</span>ourney <span class="highlight">R</span>esidences.</p>
            <a href="#rooms" class="btn-hero">Explore Rooms</a>
        </div>
    </header>

    <div class="booking-section">
        <div class="container">
            <div class="booking-wrapper">
                <?php 
                    // --- LOGIC: Search Bar ---
                    // Logged in -> Search Page
                    // Not Logged in -> Register Page
                    $search_action = isset($_SESSION['user_id']) ? "pages/searchroom/index.php" : "../auth/register.php";
                ?>
                <form action="<?php echo $search_action; ?>" method="GET" class="booking-bar">
                    <div class="input-group">
                        <label>Room Type</label>
                        <div class="custom-select-wrapper">
                            <select name="category">
                                <option value="all">All Room Types</option>
                                <?php foreach($room_types as $type): ?>
                                    <option value="<?php echo htmlspecialchars($type); ?>"><?php echo htmlspecialchars($type); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <i class="fas fa-chevron-down select-icon"></i>
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Check-in</label>
                        <input type="date" name="checkin" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="input-group">
                        <label>Check-out</label>
                        <input type="date" name="checkout" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                    </div>
                    <div class="input-group btn-group">
                        <button type="submit" class="btn-search">Check Availability</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <section id="about" class="section">
        <div class="container">
            <div class="about-layout">
                <div class="about-text">
                    <span class="section-subtitle">Our Story</span>
                    <h2 class="section-title">Redefining Hospitality</h2>
                    <p class="section-desc">
                        Located in the heart of the city, AJR Majestic Suites offers a blend of modern luxury and timeless elegance. 
                        Founded with a vision to provide an aesthetic journey for every guest, we pride ourselves on our attention to detail.
                        <br><br>
                        Whether you are traveling for business or leisure, our world-class amenities and dedicated staff ensure a memorable experience.
                    </p>
                    <a href="#rooms" class="btn-outline" style="margin-top: 30px;">Discover More</a>
                </div>
                <div class="about-img">
                    <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80" alt="Hotel Interior">
                </div>
            </div>
        </div>
    </section>

    <section id="amenities" class="section bg-light">
        <div class="container">
            <div style="text-align: center;">
                <span class="section-subtitle">Why Choose Us</span>
                <h2 class="section-title">Our Amenities</h2>
            </div>
            
            <div class="amenities-grid">
                <div class="amenity-card">
                    <div class="icon-box"><i class="fas fa-wifi"></i></div>
                    <h4>High-Speed Wifi</h4>
                    <p>Stay connected with complimentary high-speed internet.</p>
                </div>
                <div class="amenity-card">
                    <div class="icon-box"><i class="fas fa-swimming-pool"></i></div>
                    <h4>Infinity Pool</h4>
                    <p>Relax in our rooftop pool with stunning city views.</p>
                </div>
                <div class="amenity-card">
                    <div class="icon-box"><i class="fas fa-utensils"></i></div>
                    <h4>Fine Dining</h4>
                    <p>Experience culinary excellence at our 5-star restaurant.</p>
                </div>
                <div class="amenity-card">
                    <div class="icon-box"><i class="fas fa-spa"></i></div>
                    <h4>Luxury Spa</h4>
                    <p>Rejuvenate your senses with exclusive spa treatments.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="rooms" class="section">
        <div class="container">
            <div style="text-align: center;">
                <span class="section-subtitle">Accommodation</span>
                <h2 class="section-title">Featured Rooms</h2>
            </div>

            <div class="rooms-container">
                <?php foreach ($featured_rooms as $room): ?>
                    <?php 
                        $raw_img = $room['room_image'] ?? ''; 
                        $clean_img = str_replace('../', '', $raw_img); 
                        $display_img = "../" . $clean_img;

                        // --- LOGIC: Featured Rooms Button ---
                        if (isset($_SESSION['user_id'])) {
                            // Logged in -> Book Specific Room
                            $book_link = "pages/bookroom/index.php?room_id={$room['id']}&checkin=" . date('Y-m-d') . "&checkout=" . date('Y-m-d', strtotime('+1 day'));
                        } else {
                            // Not logged in -> Register
                            $book_link = "../auth/register.php";
                        }
                    ?>
                    <div class="room-card">
                        <div class="room-img-box">
                            <?php if (!empty($clean_img) && file_exists("../".$clean_img)): ?>
                                <img src="<?php echo htmlspecialchars($display_img); ?>" alt="Room">
                            <?php else: ?>
                                <div class="no-img"><i class="fas fa-bed"></i></div>
                            <?php endif; ?>
                            <div class="price-tag">₱<?php echo number_format($room['price']); ?> <span class="per-night">/night</span></div>
                        </div>
                        <div class="room-info">
                            <h3><?php echo htmlspecialchars($room['type']); ?></h3>
                            <div class="room-meta">
                                <span><i class="fas fa-user-friends"></i> <?php echo $room['capacity']; ?> Guests</span>
                                <span><i class="fas fa-wifi"></i> Free Wifi</span>
                            </div>
                            <p class="room-desc">
                                <?php echo htmlspecialchars(substr($room['description'] ?? '', 0, 90)); ?>...
                            </p>
                            
                            <a href="<?php echo $book_link; ?>" class="btn-card">Book Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div style="text-align:center; margin-top:50px;">
                <?php 
                    // --- LOGIC: "View All Rooms" Button ---
                    $view_all_link = isset($_SESSION['user_id']) ? "pages/searchroom/index.php?checkin=".date('Y-m-d')."&checkout=".date('Y-m-d', strtotime('+1 day')) : "../auth/register.php"; 
                ?>
                <a href="<?php echo $view_all_link; ?>" class="btn-outline">View All Rooms</a>
            </div>
        </div>
    </section>

    <section id="team" class="section bg-light">
        <div class="container">
            <div style="text-align: center;">
                <span class="section-subtitle">Meet The Minds</span>
                <h2 class="section-title">Our Dedicated Team</h2>
            </div>
            
            <div class="team-grid">
                <div class="team-card">
                    <div class="team-img-box">
                        <img src="../Profile.png" alt="Team">
                    </div>
                    <div class="team-info">
                        <h3><span style="color: goldenrod;">A</span>aron Gabriel D. Oliva</h3>
                        <span class="role">Founder & Lead Developer</span>
                        <div class="social-links-team">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fas fa-envelope"></i></a>
                        </div>
                    </div>
                </div>
                <div class="team-card">
                    <div class="team-img-box">
                        <img src="../Profile.png" alt="Team">
                    </div>
                    <div class="team-info">
                        <h3><span style="color: goldenrod;">J</span>ohn Mark Aparece</h3>
                        <span class="role">Head of Hospitality</span>
                        <div class="social-links-team">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fas fa-envelope"></i></a>
                        </div>
                    </div>
                </div>
                <div class="team-card">
                    <div class="team-img-box">
                        <img src="../Profile.png" alt="Team">
                    </div>
                    <div class="team-info">
                        <h3><span style="color: goldenrod;">R</span>obert Faller</h3>
                        <span class="role">Operations Manager</span>
                        <div class="social-links-team">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fas fa-envelope"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>AJR Majestic Suites</h4>
                    <p>Experience the best in hospitality. We are dedicated to providing you with the best stay possible.</p>
                </div>
                <div class="footer-col footer-links">
                    <h4>Quick Links</h4>
                    <a href="#home">Home</a>
                    <a href="#rooms">Rooms</a>
                    <a href="#about">About Us</a>
                    
                    <a href="<?php echo isset($_SESSION['user_id']) ? "pages/mybookings/index.php" : "../auth/login.php"; ?>">My Bookings</a>
                
                </div>
                <div class="footer-col">
                    <h4>Contact Us</h4>
                    <p><i class="fas fa-envelope"></i> info@mlghotel.com</p>
                    <p><i class="fas fa-phone"></i> +1 234 567 890</p>
                    <div class="socials">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
            <div class="copyright">
                &copy; <?php echo date('Y'); ?> AJR Majestic Suites. All rights reserved.
            </div>
        </div>
    </footer>
</body>
</html>