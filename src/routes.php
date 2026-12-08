<?php
declare(strict_types=1);

/**
 * [method, pattern, handler, roles]
 * roles: null = public (guests), ['*'] = any signed-in user, or a list of roles.
 */
$S = STAFF;
$A = ['admin'];
$C = ['client'];
$ALL = ['*'];

return [
    // Auth
    ['GET',  '/login',    'login_form',     null],
    ['POST', '/login',    'login_submit',   null],
    ['GET',  '/register', 'register_form',  null],
    ['POST', '/register', 'register_submit', null],
    ['POST', '/logout',   'logout_submit',  $ALL],
    ['GET',  '/',         'home',           $ALL],
    ['GET',  '/profile',  'profile_form',   $ALL],
    ['POST', '/profile',  'profile_submit', $ALL],

    // Shared: catalogue & book details
    ['GET',  '/catalog',        'catalog_index', $ALL],
    ['GET',  '/books/{id}',     'book_show',     $ALL],

    // Client
    ['GET',  '/client',               'dashboard_client', $C],
    ['GET',  '/my-loans',             'my_loans',         $C],
    ['POST', '/books/{id}/borrow',    'borrow_submit',    $C],

    // Return (client: own loans; staff: any)
    ['POST', '/loans/{id}/return',    'return_submit',    $ALL],

    // Librarian (and admin)
    ['GET',  '/librarian',            'dashboard_librarian', ['librarian']],
    ['GET',  '/books',                'books_index',      $S],
    ['GET',  '/books/new',            'book_new',         $S],
    ['POST', '/books',                'book_store',       $S],
    ['GET',  '/books/{id}/edit',      'book_edit',        $S],
    ['POST', '/books/{id}',           'book_update',      $S],
    ['POST', '/books/{id}/toggle',    'book_toggle',      $S],
    ['POST', '/books/{id}/delete',    'book_delete',      $S],
    ['GET',  '/categories',           'categories_index', $S],
    ['POST', '/categories',           'category_store',   $S],
    ['POST', '/categories/{id}/delete', 'category_delete', $S],
    ['GET',  '/lend',                 'lend_form',        $S],
    ['POST', '/lend',                 'lend_submit',      $S],
    ['GET',  '/transactions',         'transactions_index', $S],
    ['POST', '/loans/{id}/fine-paid', 'fine_paid_submit', $S],
    ['GET',  '/clients',              'clients_index',    $S],

    // Admin
    ['GET',  '/admin',                    'dashboard_admin',  $A],
    ['GET',  '/admin/users',              'users_index',      $A],
    ['GET',  '/admin/users/new',          'user_new',         $A],
    ['POST', '/admin/users',              'user_store',       $A],
    ['GET',  '/admin/users/{id}/edit',    'user_edit',        $A],
    ['POST', '/admin/users/{id}',         'user_update',      $A],
    ['POST', '/admin/users/{id}/toggle',  'user_toggle',      $A],
    ['GET',  '/admin/settings',           'settings_form',    $A],
    ['POST', '/admin/settings',           'settings_submit',  $A],
    ['GET',  '/admin/activity',           'activity_index',   $A],
];
