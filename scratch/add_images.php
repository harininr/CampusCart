<?php
require 'c:/wamp64/www/CampusCart/config/constants.php';
require 'c:/wamp64/www/CampusCart/classes/Database.php';

$images = [
    1 => 'engineering_math_book_1784219642526.png',
    2 => 'dell_laptop_1784219654809.png',
    3 => 'casio_calculator_1784219666608.png',
    4 => 'canon_camera_1784219677976.png',
    5 => 'lab_coat_1784219690785.png',
    6 => 'drawing_set_1784219716488.png',
    7 => 'arduino_kit_1784219731129.png',
    8 => 'clrs_book_1784219747713.png',
    9 => 'mechanical_keyboard_1784219760629.png',
    10 => 'cricket_bat_1784219772206.png',
    11 => 'raspberry_pi_1784219796047.png',
    12 => 'acoustic_guitar_1784219807930.png',
    13 => 'oscilloscope_1784219822132.png'
];

$sourceDir = 'C:/Users/harin/.gemini/antigravity-ide/brain/e5c1b1a8-5e4a-4c8d-acfc-9fe3cf2bc7c1/';
$destDir = 'C:/wamp64/www/CampusCart/uploads/listings/';

if (!is_dir($destDir)) {
    mkdir($destDir, 0777, true);
}

$db = Database::getInstance();

foreach ($images as $listingId => $filename) {
    $sourcePath = $sourceDir . $filename;
    $destPath = $destDir . $filename;
    
    if (file_exists($sourcePath)) {
        copy($sourcePath, $destPath);
        
        // Check if listing has primary image already
        $exists = $db->fetchValue("SELECT COUNT(*) FROM listing_images WHERE listing_id=? AND is_primary=1", "i", [$listingId]);
        
        if ($exists == 0) {
            $db->insert("INSERT INTO listing_images (listing_id, filename, is_primary, sort_order) VALUES (?,?,?,?)", "isii", [$listingId, $filename, 1, 0]);
            echo "Added image for listing $listingId\n";
        } else {
            // Update existing primary image
            $db->execute("UPDATE listing_images SET filename=? WHERE listing_id=? AND is_primary=1", "si", [$filename, $listingId]);
            echo "Updated image for listing $listingId\n";
        }
    } else {
        echo "Source file not found: $sourcePath\n";
    }
}
echo "Done.\n";
