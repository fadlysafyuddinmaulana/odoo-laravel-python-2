<?php

return [
    'url' => env('ODOO_URL', 'http://localhost:8069'),
    'db' => env('ODOO_DATABASE', env('ODOO_DB', 'odoo_inventory_demo')),
    'username' => env('ODOO_USERNAME', 'openpg'),
    'password' => env('ODOO_API_KEY', env('ODOO_PASSWORD', 'openpgpwd')),
];