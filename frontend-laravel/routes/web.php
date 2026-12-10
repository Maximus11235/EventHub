<?php

use App\Livewire\AccountSettings;
use App\Livewire\AdvertiserDashboard;
use App\Livewire\AuthLogin;
use App\Livewire\AuthRegister;
use App\Livewire\CartPage;
use App\Livewire\CheckoutPage;
use App\Livewire\EventCatalog;
use App\Livewire\EventDetails;
use App\Livewire\MyTickets;
use App\Livewire\TicketPass;
use App\Livewire\ValidatorScanner;
use Illuminate\Support\Facades\Route;

Route::get('/', EventCatalog::class)->name('home');
Route::get('/eventos/{id}', EventDetails::class)->whereNumber('id')->name('events.show');
Route::get('/anunciante', AdvertiserDashboard::class)->name('advertiser.dashboard');

Route::get('/carrinho', CartPage::class)->name('cart');
Route::get('/checkout', CheckoutPage::class)->name('checkout');
Route::get('/meus-ingressos', MyTickets::class)->name('tickets.index');
Route::get('/meus-ingressos/{id}', TicketPass::class)->whereNumber('id')->name('tickets.show');
Route::get('/portaria', ValidatorScanner::class)->name('validator.scanner');

Route::get('/login', AuthLogin::class)->name('login');
Route::get('/cadastro', AuthRegister::class)->name('register');
Route::get('/conta', AccountSettings::class)->name('account');
