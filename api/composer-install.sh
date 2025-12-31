#!/bin/sh
# Install PHPMailer into api/vendor using Composer.
# Run this in the project root (where composer.json is):
# If you have SSH access on cPanel: run these commands on the server.

if [ ! -f composer.json ]; then
  echo "composer.json not found in current directory. Run this from project root."; exit 1
fi

echo "Installing PHPMailer via Composer..."
composer require phpmailer/phpmailer

echo "Upload the generated vendor/ folder to the server's api/vendor/ (if run locally)."
echo "If run on the server, vendor/ will already be in place."
