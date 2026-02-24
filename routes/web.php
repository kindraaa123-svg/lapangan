<?php

use Illuminate\Support\Facades\Route;

Route::fallback('App\Http\Controllers\Ctrl@notfound');


Route::get('/home', 'App\Http\Controllers\Ctrl@home');
Route::post('/track-location', 'App\Http\Controllers\Ctrl@trackLocation');

Route::get('/login', 'App\Http\Controllers\Ctrl@login');
Route::post('/login/proses', 'App\Http\Controllers\Ctrl@loginact');
Route::get('/logout', 'App\Http\Controllers\Ctrl@logout');

Route::get('/register', 'App\Http\Controllers\Ctrl@regis');
Route::post('/register/proses', 'App\Http\Controllers\Ctrl@registact');
Route::get('/register/sent', 'App\Http\Controllers\Ctrl@activationSent');
Route::get('/aktivasi/{token}', 'App\Http\Controllers\Ctrl@activateAccount');

Route::get('/lupa-password', 'App\Http\Controllers\Ctrl@forgotPasswordEmail');
Route::post('/lupa-password', 'App\Http\Controllers\Ctrl@forgotPasswordEmailPost');
Route::get('/lupa-password/telepon', 'App\Http\Controllers\Ctrl@forgotPasswordPhone');
Route::post('/lupa-password/telepon', 'App\Http\Controllers\Ctrl@forgotPasswordPhonePost');
Route::get('/reset-password/telepon', 'App\Http\Controllers\Ctrl@resetPasswordPhoneForm');
Route::post('/reset-password/telepon', 'App\Http\Controllers\Ctrl@resetPasswordPhonePost');
Route::get('/reset-password/{token}', 'App\Http\Controllers\Ctrl@resetPasswordEmailForm');
Route::post('/reset-password/{token}', 'App\Http\Controllers\Ctrl@resetPasswordEmailPost');

Route::get('/profil', 'App\Http\Controllers\Ctrl@profile');
Route::post('/profil/update', 'App\Http\Controllers\Ctrl@profileUpdate');
Route::post('/profil/password', 'App\Http\Controllers\Ctrl@profilePasswordUpdate');
Route::get('/profil/email/confirm', 'App\Http\Controllers\Ctrl@confirmEmailChange');

Route::get('/pengaturan', 'App\Http\Controllers\Ctrl@setting');
Route::post('/pengaturan/update', 'App\Http\Controllers\Ctrl@websiteupdate');

Route::get('/lapangan', 'App\Http\Controllers\Ctrl@lapangan');
Route::post('/lapangan/create', 'App\Http\Controllers\Ctrl@createField');
Route::post('/lapangan/{id}/update', 'App\Http\Controllers\Ctrl@updateField');
Route::post('/lapangan/{id}/delete', 'App\Http\Controllers\Ctrl@deleteField');
Route::post('/lapangan/{id}/booking', 'App\Http\Controllers\Ctrl@createBooking');
Route::get('/lapangan/export', 'App\Http\Controllers\Ctrl@exportLapangan');
Route::post('/lapangan/import', 'App\Http\Controllers\Ctrl@importLapangan');

Route::get('/pembayaran', 'App\Http\Controllers\Ctrl@paymentList');
Route::get('/pembayaran/{bookingId}', 'App\Http\Controllers\Ctrl@paymentDetail');
Route::post('/pembayaran/{bookingId}/bayar', 'App\Http\Controllers\Ctrl@paymentSubmit');
Route::post('/pembayaran/{bookingId}/cancel', 'App\Http\Controllers\Ctrl@cancelBooking');

Route::get('/riwayat', 'App\Http\Controllers\Ctrl@bookingHistory');

Route::get('/datauser', 'App\Http\Controllers\Ctrl@userdata');
Route::get('/datauser/export', 'App\Http\Controllers\Ctrl@exportUser');
Route::post('/datauser/import', 'App\Http\Controllers\Ctrl@importUser');

Route::get('/hakakses', 'App\Http\Controllers\Ctrl@aksesIndex');
Route::post('/hakakses', 'App\Http\Controllers\Ctrl@aksesUpdate');

Route::get('/activity-logs', 'App\Http\Controllers\Ctrl@activityLogs');
Route::post('/datauser/{userid}/reset', 'App\Http\Controllers\Ctrl@resetUserPassword');
Route::post('/datauser/{userid}/delete', 'App\Http\Controllers\Ctrl@deleteUser');
Route::get('/backup-data', 'App\Http\Controllers\Ctrl@backupData');
Route::post('/backup-data/download', 'App\Http\Controllers\Ctrl@backupDataDownload');
Route::get('/restore-data', 'App\Http\Controllers\Ctrl@restoreData');
Route::post('/restore-data/{id}/restore', 'App\Http\Controllers\Ctrl@restoreDataAction');
Route::post('/restore-data/{id}/delete', 'App\Http\Controllers\Ctrl@restoreDataDelete');
Route::get('/laporan-keuangan', 'App\Http\Controllers\Ctrl@laporanKeuangan');
Route::get('/laporan-keuangan/cetak', 'App\Http\Controllers\Ctrl@laporanKeuanganCetak');
