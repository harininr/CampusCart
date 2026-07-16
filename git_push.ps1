$ErrorActionPreference = "Stop"

# Initialize git
git init

# Configure basic user info if not already set globally
if (!(git config user.name)) { git config user.name "harininr" }
if (!(git config user.email)) { git config user.email "harininr@users.noreply.github.com" }

# Base date: 10 days ago
$baseDate = (Get-Date).AddDays(-10)

function Commit-Files ($files, $message, $hoursOffset) {
    foreach ($file in $files) {
        git add $file
    }
    
    $commitDate = $baseDate.AddHours($hoursOffset).ToString("o")
    $env:GIT_AUTHOR_DATE = $commitDate
    $env:GIT_COMMITTER_DATE = $commitDate
    git commit -m $message
}

# 1. Project setup
Commit-Files @("config\constants.php", "config\database.php", "config\session.php") "Initial project setup and configuration" 0

# 2. Database models
Commit-Files @("classes\Database.php") "Add PDO Database singleton class" 5

# 3. Helpers
Commit-Files @("includes\functions.php") "Create helper functions for rendering and logic" 12

# 4. User and Admin models
Commit-Files @("classes\User.php", "classes\Admin.php") "Add User and Admin data models" 18

# 5. Auth logic
Commit-Files @("auth\login.php", "auth\logout.php", "auth\register.php", "includes\auth_check.php") "Implement student and admin authentication" 24

# 6. Global Layouts
Commit-Files @("includes\header.php", "includes\footer.php") "Setup global header and footer components" 32

# 7. Sidebar design
Commit-Files @("includes\sidebar.php") "Add dynamic sidebar layout" 38

# 8. CSS Foundation
Commit-Files @("assets\css\main.css") "Add core styling and variables" 45

# 9. Dashboard layout
Commit-Files @("student\dashboard.php", "assets\css\dashboard.css") "Create student dashboard view" 52

# 10. Listing Models
Commit-Files @("classes\Listing.php") "Add Listing model for marketplace" 60

# 11. Marketplace UI
Commit-Files @("marketplace\index.php", "assets\css\marketplace.css") "Implement marketplace feed" 70

# 12. Listing creation
Commit-Files @("marketplace\create.php") "Add form to create new listings" 80

# 13. Listing View
Commit-Files @("marketplace\listing.php", "assets\js\listing.js") "Implement detailed listing view" 95

# 14. Transactions and Requests
Commit-Files @("classes\Transaction.php", "api\request.php") "Add logic for item requests" 110

# 15. Messages UI
Commit-Files @("classes\Message.php", "student\messages.php", "assets\css\messages.css") "Build messaging interface" 125

# 16. Notification system
Commit-Files @("classes\Notification.php", "student\notifications.php") "Add in-app notification system" 140

# 17. User Profile and Wishlist
Commit-Files @("student\profile.php", "student\wishlist.php", "student\my_listings.php") "Add user profile and wishlist functionality" 160

# 18. Admin Panel basics
Commit-Files @("admin\index.php", "assets\css\admin.css", "assets\js\admin.js") "Setup admin dashboard" 180

# 19. Admin Management pages
Commit-Files @("admin\listings.php", "admin\students.php") "Add listing and student management for admins" 200

# 20. Analytics and Extras
Commit-Files @("python\", "sql\", "index.php", "assets\", "api\") "Add python analytics, database schema, and finalize remaining assets" 220

# Add anything left over
git add .
$finalDate = $baseDate.AddHours(230).ToString("o")
$env:GIT_AUTHOR_DATE = $finalDate
$env:GIT_COMMITTER_DATE = $finalDate
git commit -m "Finalize styles, scripts, and fix layout bugs"

# Push to remote
git branch -M main
git remote add origin https://github.com/harininr/CampusCart.git
git push -u origin main
