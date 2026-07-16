<?php

$content = file_get_contents('c:/wamp64/www/CampusCart/marketplace/create.php');

// 1. Initial setup
$search = <<<EOD
\$errors  = [];
\$success = false;
\$data    = [];
EOD;
$replace = <<<EOD
\$errors  = [];
\$success = false;

\$listingId = (int)(\$_GET['id'] ?? 0);
\$listing = \$listingModel->findById(\$listingId);

if (!\$listing || \$listing['student_id'] != \$studentId) {
    set_flash('error', 'Unauthorized or listing not found.');
    redirect(APP_URL . '/student/my_listings.php');
}

\$data = \$listing;
EOD;
$content = str_replace($search, $replace, $content);

// 2. DB Update instead of insert
$search = <<<EOD
        if (empty(\$errors)) {
            \$listingId = \$listingModel->create(\$data, \$studentId);
            if (\$listingId > 0) {
                foreach (\$uploadedImages as \$index => \$img) {
                    \$listingModel->addImage(\$listingId, \$img, \$index === 0, \$index);
                }
                set_flash('success', 'Listing created successfully!');
                redirect(APP_URL . '/marketplace/listing.php?id=' . \$listingId);
            } else {
                \$errors[] = 'Failed to create listing. Please try again.';
            }
        }
EOD;
$replace = <<<EOD
        if (empty(\$errors)) {
            \$updated = \$listingModel->update(\$listingId, \$studentId, \$data);
            if (\$updated) {
                foreach (\$uploadedImages as \$index => \$img) {
                    // For now, just add new images, ideally we should handle deletion too but this is a quick fix
                    \$listingModel->addImage(\$listingId, \$img, false, \$index); 
                }
                set_flash('success', 'Listing updated successfully!');
                redirect(APP_URL . '/marketplace/listing.php?id=' . \$listingId);
            } else {
                \$errors[] = 'Failed to update listing. Please try again.';
            }
        }
EOD;
$content = str_replace($search, $replace, $content);

// 3. UI Text Updates
$content = str_replace("\$pageTitle = 'Create New Listing';", "\$pageTitle = 'Edit Listing';", $content);
$content = str_replace("Create New Listing</h1>", "Edit Listing</h1>", $content);
$content = str_replace(">Create New Listing<", ">Edit Listing<", $content);
$content = str_replace("fa-circle-plus", "fa-pen", $content);
$content = str_replace("Post an item to sell, rent out, or lend to fellow students.", "Update your listing details.", $content);
$content = str_replace("Create Listing", "Update Listing", $content);
$content = str_replace("marketplace/create.php", "marketplace/edit.php", $content);

file_put_contents('c:/wamp64/www/CampusCart/marketplace/edit.php', $content);
echo "Successfully created edit.php\n";
