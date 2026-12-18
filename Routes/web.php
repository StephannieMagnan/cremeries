<?php

/**
 * Liste des routes de l'application.
 * GET affiche une page, POST traite un formulaire ou une action qui modifie des données.
 */

use App\Routes\Route;

// Accueil
Route::get('/', 'AccueilController@index');

// Utilisateurs : création de compte
Route::get('/register', 'UserController@create');
Route::post('/register', 'UserController@store');

// Login : connexion et déconnexion
Route::get('/login', 'AuthController@create');
Route::post('/login', 'AuthController@store');
Route::post('/logout', 'AuthController@delete');

// Gestion client : profil
Route::get('/account', 'AccountController@show');
Route::get('/account/edit', 'AccountController@edit');
Route::post('/account/edit', 'AccountController@update');
Route::get('/account/orders', 'AccountController@orders');
Route::get('/account/orders/{id}', 'AccountController@order');

// Crèmeries : pages publiques
Route::get('/shops/{id}', 'ShopController@show');

// Favoris (formulaire sans JavaScript ; avec JavaScript)
Route::get('/shops/favorites', 'FavoriteController@index');
Route::post('/shops/{id}/favorite', 'FavoriteController@toggle');

// Avis (formulaire sans JavaScript ; avec JavaScript)
Route::post('/shops/{id}/reviews', 'ReviewController@store');

// Commande à partir du menu de la fiche (client connecté, paiement simulé)
Route::post('/shops/{id}/orders', 'OrderController@store');

// Crèmeries : gestion par le propriétaire (administrateur)
Route::get('/shops/owned', 'ShopController@owned');
Route::get('/shops/create', 'ShopController@create');
Route::post('/shops/create', 'ShopController@store');
Route::get('/shops/{id}/edit', 'ShopController@edit');
Route::post('/shops/{id}/edit', 'ShopController@update');
Route::post('/shops/{id}/delete', 'ShopController@delete');

// Produits d'une crèmerie (propriétaire seulement)
Route::get('/shops/{id}/products', 'ProductController@index');
Route::post('/shops/{id}/products', 'ProductController@store');
Route::get('/products/{id}/edit', 'ProductController@edit');
Route::post('/products/{id}/edit', 'ProductController@update');
Route::post('/products/{id}/delete', 'ProductController@delete');

// Gestion des comptes
Route::get('/admin/users', 'AdminUserController@index');
Route::get('/admin/users/create', 'AdminUserController@create');
Route::post('/admin/users', 'AdminUserController@store');
Route::post('/admin/users/{id}/role', 'AdminUserController@updateRole');
Route::post('/admin/users/{id}/delete', 'AdminUserController@delete');

// API JSON
Route::get('/api/stores', 'ApiController@stores');
Route::post('/api/cities', 'ApiController@cities');
Route::post('/api/account/password/validate', 'ApiController@validatePassword');
Route::post('/api/favorites', 'FavoriteController@updateApi');
Route::post('/api/shops/{id}/reviews', 'ReviewController@storeApi');
