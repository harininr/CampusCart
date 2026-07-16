<?php
require 'c:/wamp64/www/CampusCart/config/constants.php';
require 'c:/wamp64/www/CampusCart/classes/Database.php';
require 'c:/wamp64/www/CampusCart/classes/Listing.php';
$l = new Listing();
print_r($l->findById(1));
print_r($l->getListings([], 1, 1));
