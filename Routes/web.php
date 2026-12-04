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

// Pages à venir (onglets déjà présents dans la navigation)
Route::get('/shops/favorites', 'ShopController@favorites');
Route::get('/shops/owned', 'ShopController@owned');

// API JSON
Route::post('/api/cities', 'ApiController@cities');
Route::post('/api/account/password/validate', 'ApiController@validatePassword');
