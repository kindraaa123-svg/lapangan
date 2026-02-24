<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Table;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use session;
 
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

use Elibyy\TCPDF\Facades\TCPDF;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\UserTransactionExport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;

class Ctrl extends Controller
{
    private function ensureMenuAccessTable(){
        if (!Schema::hasTable('menu_access')) {
            Schema::create('menu_access', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->increments('id');
                $table->integer('roleid');
                $table->string('menu_key',50);
                $table->boolean('allowed')->default(true);
            });
        }
    }

    private function ensureActivityLogsTable(){
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->increments('id');
                $table->integer('userid')->nullable();
                $table->string('action',100);
                $table->text('description')->nullable();
                $table->string('ip',45)->nullable();
                $table->decimal('latitude',10,7)->nullable();
                $table->decimal('longitude',10,7)->nullable();
                $table->timestamps();
            });
        } else {
            $cols = Schema::getColumnListing('activity_logs');
            Schema::table('activity_logs', function (\Illuminate\Database\Schema\Blueprint $table) use ($cols) {
                if (!in_array('userid',$cols)) $table->integer('userid')->nullable();
                if (!in_array('action',$cols)) $table->string('action',100);
                if (!in_array('description',$cols)) $table->text('description')->nullable();
                if (!in_array('ip',$cols)) $table->string('ip',45)->nullable();
                if (!in_array('latitude',$cols)) $table->decimal('latitude',10,7)->nullable();
                if (!in_array('longitude',$cols)) $table->decimal('longitude',10,7)->nullable();
            });
        }
    }

    private function ensureRecycleBinTable(){
        if (!Schema::hasTable('recycle_bin')) {
            Schema::create('recycle_bin', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->increments('id');
                $table->string('type',50);
                $table->string('action',20)->nullable();
                $table->integer('original_id');
                $table->integer('deleted_by')->nullable();
                $table->string('deleted_ip',45)->nullable();
                $table->timestamp('deleted_at')->nullable();
                $table->text('summary')->nullable();
                $table->longText('payload')->nullable();
                $table->timestamps();
            });
        } else {
            $cols = Schema::getColumnListing('recycle_bin');
            Schema::table('recycle_bin', function (\Illuminate\Database\Schema\Blueprint $table) use ($cols) {
                if (!in_array('deleted_ip',$cols)) $table->string('deleted_ip',45)->nullable();
                if (!in_array('action',$cols)) $table->string('action',20)->nullable();
            });
        }
    }

    private function logActivity($action, $description = null){
        $this->ensureActivityLogsTable();
        $ip = null;
        $lat = null;
        $lng = null;
        try {
            $req = request();
            $ip = $req->ip();
            $latInput = $req->input('lat', $req->input('latitude'));
            $lngInput = $req->input('lng', $req->input('longitude'));
            if ($latInput !== null && $latInput !== '') {
                $lat = (float)$latInput;
                session()->put('last_latitude', $lat);
            } else {
                $lat = session('last_latitude');
            }
            if ($lngInput !== null && $lngInput !== '') {
                $lng = (float)$lngInput;
                session()->put('last_longitude', $lng);
            } else {
                $lng = session('last_longitude');
            }
        } catch (\Exception $e) {
        }
        DB::table('activity_logs')->insert([
            'userid' => session('userid'),
            'action' => $action,
            'description' => $description,
            'ip' => $ip,
            'latitude' => $lat,
            'longitude' => $lng,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    private function userDisplayName($userId){
        if (!$userId || !Schema::hasTable('user')) {
            return $userId ? 'User ID '.$userId : '-';
        }
        $user = DB::table('user')->where('userid',$userId)->first();
        if (!$user) {
            return 'User ID '.$userId;
        }
        $name = null;
        if (Schema::hasTable('guest')) {
            $guest = DB::table('guest')->where('userid',$userId)->first();
            if ($guest && isset($guest->name) && $guest->name) {
                $name = $guest->name;
            }
        }
        if (!$name && Schema::hasTable('employer')) {
            $emp = DB::table('employer')->where('userid',$userId)->first();
            if ($emp && isset($emp->name) && $emp->name) {
                $name = $emp->name;
            }
        }
        if (!$name && isset($user->email) && $user->email) {
            $name = $user->email;
        }
        if ($name) {
            return $name;
        }
        return 'User ID '.$userId;
    }
    private function notifyDiscord($title, $data = []){
        $url = env('DISCORD_WEBHOOK_URL');
        if (!$url) {
            return;
        }
        $status = is_array($data) && isset($data['status']) ? $data['status'] : null;
        $actionCode = is_array($data) && isset($data['action']) ? $data['action'] : null;
        $ip = is_array($data) && isset($data['ip']) ? $data['ip'] : null;
        $userId = null;
        if (is_array($data)) {
            if (isset($data['user_id'])) {
                $userId = $data['user_id'];
            } elseif (isset($data['actor_user_id'])) {
                $userId = $data['actor_user_id'];
            }
        }
        $actorName = $this->userDisplayName($userId);
        $statusTag = '';
        if ($status === 'success') {
            $statusTag = 'BERHASIL';
        } elseif ($status === 'failed') {
            $statusTag = 'GAGAL';
        }
        $idText = '';
        if (is_array($data) && isset($data['field_id'])) {
            $idText = (string)$data['field_id'];
        } elseif (is_array($data) && isset($data['target_user_id'])) {
            $idText = (string)$data['target_user_id'];
        }
        $titleLine = $title;
        if ($actionCode === 'field_update') {
            $titleLine = 'Edit Data Lapangan '.($idText !== '' ? $idText.' ' : '').$statusTag;
        } elseif ($actionCode === 'field_delete') {
            $titleLine = 'Hapus Data Lapangan '.($idText !== '' ? $idText.' ' : '').$statusTag;
        } elseif ($actionCode === 'user_delete') {
            $titleLine = 'Hapus Data User '.($idText !== '' ? $idText.' ' : '').$statusTag;
        }
        $changeText = '';
        if (is_array($data) && isset($data['summary']) && $data['summary']) {
            $changeText = str_replace('; ', "\n", $data['summary']);
        }
        $extraLines = [];
        if (is_array($data) && isset($data['error']) && $data['error']) {
            $extraLines[] = 'Error: '.$data['error'];
        }
        $appName = config('app.name','Lapangan');
        $now = now()->format('Y-m-d H:i:s');
        $content = $titleLine;
        if ($changeText !== '') {
            $content .= "\n".$changeText;
        }
        if (count($extraLines) > 0) {
            $content .= "\n".implode("\n",$extraLines);
        }
        $content .= "\n\nPelaku : ".$actorName.
            "\nIP Address : ".($ip ?: '-').
            "\nWaktu : ".$now.
            "\n\n".$appName;
        try {
            Http::post($url, ['content' => $content]);
        } catch (\Throwable $e) {
        }
    }
    private function currentRoleName(){
        $roleId = session('roleid');
        if (!$roleId || !Schema::hasTable('role')) {
            return null;
        }
        $row = DB::table('role')->where('roleid',$roleId)->first();
        if (!$row || !isset($row->rolename)) {
            return null;
        }
        return strtolower($row->rolename);
    }
    private function getAppKeyBytes(){
        $key = config('app.key');
        if (!$key) {
            return 'default-secret-key';
        }
        if (Str::startsWith($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false) {
                return $decoded;
            }
        }
        return $key;
    }
    private function generateEmailChangeToken($userId, $newEmail){
        $payload = json_encode([
            'uid' => (int)$userId,
            'email' => (string)$newEmail,
            'ts' => time(),
        ]);
        $secret = $this->getAppKeyBytes();
        $signature = hash_hmac('sha256', $payload, $secret);
        $base = base64_encode($payload);
        return $base.'.'.$signature;
    }
    private function parseEmailChangeToken($token){
        if (!$token || !is_string($token)) {
            return null;
        }
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return null;
        }
        $base = $parts[0];
        $signature = $parts[1];
        $payload = base64_decode($base, true);
        if ($payload === false) {
            return null;
        }
        $secret = $this->getAppKeyBytes();
        $expected = hash_hmac('sha256', $payload, $secret);
        if (!hash_equals($expected, $signature)) {
            return null;
        }
        $data = json_decode($payload, true);
        if (!is_array($data)) {
            return null;
        }
        if (!isset($data['uid'], $data['email'], $data['ts'])) {
            return null;
        }
        if (!is_numeric($data['uid']) || !is_string($data['email']) || !is_numeric($data['ts'])) {
            return null;
        }
        $timestamp = (int)$data['ts'];
        if ($timestamp < time() - 86400) {
            return null;
        }
        return [
            'uid' => (int)$data['uid'],
            'email' => (string)$data['email'],
            'ts' => $timestamp,
        ];
    }
        private function checkConnection(){
        $connected = @fsockopen("www.google.com", 80, $errno, $errstr, 2);
        if ($connected) {
            fclose($connected);
            return true;
        }
        return false;
    }

    private function prepareCaptcha($formName) {
        $isOnline = $this->checkConnection();
        
        session()->put('is_device_online', $isOnline);

        $a = null;
        $b = null;

        if (!$isOnline) {
            $a = random_int(1, 9);
            $b = random_int(1, 9);
            session()->put("captcha_answer_{$formName}", $a + $b);
            session()->put("captcha_type_{$formName}", 'math');
        }
        
        return [$a, $b];
    }

    private function validateCaptcha(Request $request, $formName) {
        $isOnline = $this->checkConnection();

        if ($isOnline) {
             $recaptcha_response = $request->input('g-recaptcha-response');
             if (empty($recaptcha_response)) {
                 $answer = session("captcha_answer_{$formName}");
                 if ($request->has('captcha') && $request->input('captcha') == $answer) {
                     return true;
                 }
                 return false;
             }
             
             $secret = config('services.recaptcha.secret_key');
             try {
                $verify = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret={$secret}&response={$recaptcha_response}");
                $captcha_success = json_decode($verify);
                return $captcha_success->success ?? false;
             } catch (\Exception $e) {
                 return false;
             }
        } else {
             $answer = session("captcha_answer_{$formName}");
             return $request->input('captcha') == $answer;
        }
    }

    public function notfound(){
        return response()->view('all.error', [], 404);
    }

//========================================================================================================================
    
    public function regis(){
        list($a, $b) = $this->prepareCaptcha('register');
        $system = DB::table('system')->first();
        echo view ('all.header');
        echo view('all.register', compact('a','b'));
    }


    public function registact(Request $request){
        if (!$this->validateCaptcha($request, 'register')) {
            return redirect('/register')->with('error', 'Captcha verification failed!');
        }

        $request->validate([
            'email' => 'required|email|unique:user,email',
            'password' => 'required',
            // 'password' => 'required|min:6',
            'name' => 'required',
            'phonenumber' => 'required'
        ]);

        DB::beginTransaction();
        try {
            $token = Str::random(64);
            $userid = DB::table('user')->insertGetId([
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'levelid' => 2,
                'token' => $token,
                'verified' => null,
                'created_at'=>now(),
                'updated_at'=>now()

            ]);

            DB::table('guest')->insert([
                'userid' => $userid,
                'name' => $request->name,
                'phonenumber' => $request->phonenumber
            ]);

            DB::commit();

            try {
                $system = DB::table('system')->first();
                $appName = $system && isset($system->sitename) ? $system->sitename : config('app.name','Lapangan');
                $activationLink = url('/aktivasi/'.$token);
                $message = "Halo ".$request->name.",\n\n".
                    "Terima kasih telah mendaftar di ".$appName.".\n".
                    "Silakan klik link berikut untuk mengaktifkan akun Anda:\n\n".
                    $activationLink."\n\n".
                    "Jika Anda tidak merasa mendaftar, abaikan email ini.\n\n".
                    "Salam,\n".$appName;
                Mail::raw($message, function($mail) use ($request, $appName) {
                    $mail->to($request->email)
                         ->subject('Aktivasi Akun - '.$appName);
                });
            } catch (\Exception $e) {
            }

            return redirect('/register/sent')->with('success', 'Link aktivasi telah dikirim ke email Anda');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Register gagal');
        }
    }

    public function activationSent(){
        $system = DB::table('system')->first();
        echo view('all.header');
        echo view('all.activation_sent');
        echo view('all.footer');
    }

    public function activateAccount($token){
        $user = DB::table('user')->where('token',$token)->first();
        if (!$user) {
            return redirect('/login')->with('error','Token aktivasi tidak valid');
        }
        DB::table('user')
            ->where('userid',$user->userid)
            ->update([
                'verified' => now(),
                'token' => null,
                'updated_at' => now(),
            ]);
        return redirect('/login')->with('success','Akun berhasil diaktivasi, silakan login');
    }

    public function forgotPasswordEmail(){
        echo view('all.header');
        echo view('all.forgot_password_email');
        echo view('all.footer');
    }

    public function forgotPasswordEmailPost(Request $request){
        $request->validate([
            'email' => 'required|email',
        ]);
        $email = $request->input('email');
        $user = DB::table('user')->where('email',$email)->first();
        if (!$user) {
            return redirect('/lupa-password')->with('error','Email tidak terdaftar');
        }
        $token = Str::random(64);
        DB::table('user')
            ->where('userid',$user->userid)
            ->update([
                'token' => $token,
                'updated_at' => now(),
            ]);
        try {
            $system = DB::table('system')->first();
            $appName = $system && isset($system->sitename) ? $system->sitename : config('app.name','Lapangan');
            $resetLink = url('/reset-password/'.$token);
            $message = "Halo,\n\n".
                "Anda meminta reset password untuk akun di ".$appName.".\n".
                "Silakan klik link berikut untuk mengatur ulang password Anda:\n\n".
                $resetLink."\n\n".
                "Jika Anda tidak merasa meminta reset password, abaikan email ini.\n\n".
                "Salam,\n".$appName;
            Mail::raw($message, function($mail) use ($email, $appName) {
                $mail->to($email)
                     ->subject('Reset Password - '.$appName);
            });
        } catch (\Exception $e) {
        }
        return redirect('/lupa-password')->with('success','Link reset password telah dikirim ke email Anda');
    }

    public function resetPasswordEmailForm($token){
        $user = DB::table('user')->where('token',$token)->first();
        if (!$user) {
            return redirect('/login')->with('error','Token reset password tidak valid');
        }
        $system = DB::table('system')->first();
        $tokenSafe = $token;
        echo view('all.header');
        echo view('all.reset_password_email',['token' => $tokenSafe]);
        echo view('all.footer');
    }

    public function resetPasswordEmailPost(Request $request, $token){
        $request->validate([
            'password' => 'required|confirmed',
        ]);
        $user = DB::table('user')->where('token',$token)->first();
        if (!$user) {
            return redirect('/login')->with('error','Token reset password tidak valid');
        }
        DB::table('user')
            ->where('userid',$user->userid)
            ->update([
                'password' => Hash::make($request->input('password')),
                'token' => null,
                'updated_at' => now(),
            ]);
        return redirect('/login')->with('success','Password berhasil direset, silakan login');
    }

    public function forgotPasswordPhone(){
        echo view('all.header');
        echo view('all.forgot_password_phone');
        echo view('all.footer');
    }

    public function forgotPasswordPhonePost(Request $request){
        $request->validate([
            'phonenumber' => 'required',
        ]);
        $phone = $request->input('phonenumber');
        $user = DB::table('user')
            ->leftJoin('guest','guest.userid','=','user.userid')
            ->leftJoin('employer','employer.userid','=','user.userid')
            ->select(
                'user.userid',
                DB::raw('COALESCE(guest.phonenumber, employer.phonenumber) as phone')
            )
            ->where(function($q) use ($phone){
                $q->where('guest.phonenumber',$phone)
                  ->orWhere('employer.phonenumber',$phone);
            })
            ->first();
        if (!$user) {
            return redirect('/lupa-password/telepon')->with('error','Nomor telepon tidak terdaftar');
        }
        $otp = random_int(100000,999999);
        DB::table('user')
            ->where('userid',$user->userid)
            ->update([
                'token' => (string)$otp,
                'updated_at' => now(),
            ]);
        $target = $phone;
        $target = preg_replace('/\D/','',$target);
        if (strpos($target,'0') === 0) {
            $target = '62'.substr($target,1);
        }
        $waToken = env('FONNTE_TOKEN');
        if ($waToken && $target) {
            try {
                Http::withHeaders([
                        'Authorization' => $waToken,
                    ])
                    ->asForm()
                    ->post('https://api.fonnte.com/send', [
                        'target' => $target,
                        'message' => 'Kode OTP reset password Anda: '.$otp,
                    ]);
            } catch (\Exception $e) {
            }
        }
        session(['reset_phone_userid' => $user->userid]);
        return redirect('/reset-password/telepon')->with('success','Kode OTP telah dikirim ke nomor telepon Anda');
    }

    public function resetPasswordPhoneForm(){
        if (!session('reset_phone_userid')) {
            return redirect('/lupa-password/telepon');
        }
        echo view('all.header');
        echo view('all.reset_password_phone');
        echo view('all.footer');
    }

    public function resetPasswordPhonePost(Request $request){
        $request->validate([
            'otp' => 'required',
            'password' => 'required|confirmed',
        ]);
        $userid = session('reset_phone_userid');
        if (!$userid) {
            return redirect('/lupa-password/telepon')->with('error','Sesi reset password telah berakhir');
        }
        $user = DB::table('user')->where('userid',$userid)->first();
        if (!$user || !isset($user->token) || $user->token !== $request->input('otp')) {
            return redirect('/reset-password/telepon')->with('error','Kode OTP tidak valid');
        }
        DB::table('user')
            ->where('userid',$userid)
            ->update([
                'password' => Hash::make($request->input('password')),
                'token' => null,
                'updated_at' => now(),
            ]);
        session()->forget('reset_phone_userid');
        return redirect('/login')->with('success','Password berhasil direset, silakan login');
    }

//========================================================================================================

    public function login(){
        $attempts = session('login_attempts', 0);
        $a = null;
        $b = null;

        if ($attempts >= 2) {
            list($a, $b) = $this->prepareCaptcha('login');
        }

        echo view ('all.header');
        echo view('all.login', compact('a', 'b', 'attempts'));
        echo view('all.footer');
    }

    public function loginact(Request $request){
        $attempts = session('login_attempts', 0);

        if ($attempts >= 2) {
            if (!$this->validateCaptcha($request, 'login')) {
                return redirect('/login')->with('error', 'Captcha verification failed!');
            }
        }

        $user = $request->input('email');
        $pass = $request->input('password');


        $data = DB::table('user')
                ->leftjoin('guest','guest.userid','=','user.userid')
                ->leftjoin('employer','employer.userid','=','user.userid')
                ->select(
                    'user.userid',
                    'user.email',
                    'user.email',
                    'user.password',
                    'user.levelid',
                    'employer.roleid',
                    DB::raw('COALESCE(guest.phonenumber, employer.phonenumber) as phonenumber'),
                    DB::raw('COALESCE(guest.name, employer.name) as name')
                )
                ->where('user.email',$user)
                ->first();

        if ($data && Hash::check($pass, $data->password)) {

            session()->forget('login_attempts'); 

            $request->session()->put('userid', $data->userid );
            $request->session()->put('name', $data->name );
            $request->session()->put('email', $data->email );
            $request->session()->put('levelid', $data->levelid );
            $request->session()->put('roleid', $data->roleid );

            $this->logActivity('login','User login: '.$data->email);

            // DB::table('user')
            // ->where('userid', session('userid'));

            return redirect('/home');

        } else {
            session()->put('login_attempts', $attempts + 1); // Increment attempts
            return redirect('/login')->with('error', 'Username or password wrong!');
        }
    }

    public function logout(Request $request){
        $uid = session('userid');
        $email = session('email');
        if ($uid) {
            $this->logActivity('logout','User logout: '.$email);
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect ('/home');
    }

    public function home(){
        $system = DB::table('system')->first();
        $userId = session('userid');
        $levelId = session('levelid');
        $roleId = session('roleid');
        $roleName = $this->currentRoleName();
        $levelName = null;
        if ($levelId && Schema::hasTable('level')) {
            $lvl = DB::table('level')->where('levelid',$levelId)->first();
            if ($lvl && isset($lvl->levelname)) $levelName = strtolower($lvl->levelname);
        }
        $canViewStats = $userId && in_array($roleName, ['superadmin','admin','manager']);
        $canBooking = $userId && $levelName === 'guest';
        $canManageField = $userId && in_array($roleName,['superadmin','admin']);

        $totalFieldAvailable = null;
        $topBookedField = null;
        $statsToday = 0;
        $statsYesterday = 0;
        $statsThisMonth = 0;
        $statsLastMonth = 0;
        $chartLabels = [];
        $chartData = [];
        $recentFields = collect();

        $fieldSchema = $this->resolveFieldSchema();
        $bookSchema = $this->resolveBookingSchema();
        $paySchema = $this->resolvePaymentSchema();

        if ($fieldSchema && $fieldSchema['table']) {
            $fieldTable = $fieldSchema['table'];
            $stockCol = $fieldSchema['stockCol'];
            if ($stockCol && Schema::hasColumn($fieldTable,$stockCol)) {
                $totalFieldAvailable = DB::table($fieldTable)
                    ->where($stockCol,'>',0)
                    ->count();
            } else {
                $totalFieldAvailable = DB::table($fieldTable)->count();
            }
        }

        if ($bookSchema && $bookSchema['table'] && $fieldSchema && $fieldSchema['table']) {
            $bookingTable = $bookSchema['table'];
            $bookingFieldCol = $bookSchema['fieldCol'] ?: 'fieldid';
            $fieldTable = $fieldSchema['table'];
            $fieldPk = $fieldSchema['pk'];
            $fieldNameCol = $fieldSchema['nameCol'] ?: 'fieldname';
            $topBookedField = DB::table($bookingTable)
                ->select(
                    $bookingFieldCol.' as fieldid',
                    DB::raw('COUNT(*) as total_bookings')
                )
                ->whereNotNull($bookingFieldCol)
                ->groupBy($bookingFieldCol)
                ->orderByDesc(DB::raw('COUNT(*)'))
                ->limit(1)
                ->first();
            if ($topBookedField) {
                $fieldRow = DB::table($fieldTable)
                    ->where($fieldPk,$topBookedField->fieldid)
                    ->first();
                if ($fieldRow) {
                    $topBookedField->fieldname = isset($fieldRow->{$fieldNameCol}) ? $fieldRow->{$fieldNameCol} : null;
                }
            }
        }

        if ($canViewStats && $paySchema && $paySchema['table']) {
            $paymentTable = $paySchema['table'];
            $amountCol = $paySchema['amountCol'] ?: 'amount';
            $statusCol = $paySchema['statusCol'] ?: 'status';
            $paidAtCol = $paySchema['paidAtCol'] ?: 'paid_at';

            $today = now()->startOfDay();
            $yesterday = (clone $today)->subDay();
            $tomorrow = (clone $today)->addDay();
            $monthStart = now()->copy()->startOfMonth();
            $monthEnd = now()->copy()->endOfMonth();
            $lastMonthStart = now()->copy()->subMonthNoOverflow()->startOfMonth();
            $lastMonthEnd = now()->copy()->subMonthNoOverflow()->endOfMonth();

            $statusPaidValues = ['paid','success','lunas','selesai'];

            $baseQuery = DB::table($paymentTable)
                ->whereNotNull($amountCol);
            if ($statusCol) {
                $baseQuery = $baseQuery->whereIn($statusCol,$statusPaidValues);
            }
            if ($paidAtCol) {
                $statsToday = (clone $baseQuery)
                    ->whereDate($paidAtCol,'>=',$today->toDateString())
                    ->whereDate($paidAtCol,'<',$tomorrow->toDateString())
                    ->sum($amountCol);
                $statsYesterday = (clone $baseQuery)
                    ->whereDate($paidAtCol,$yesterday->toDateString())
                    ->sum($amountCol);
                $statsThisMonth = (clone $baseQuery)
                    ->whereDate($paidAtCol,'>=',$monthStart->toDateString())
                    ->whereDate($paidAtCol,'<=',$monthEnd->toDateString())
                    ->sum($amountCol);
                $statsLastMonth = (clone $baseQuery)
                    ->whereDate($paidAtCol,'>=',$lastMonthStart->toDateString())
                    ->whereDate($paidAtCol,'<=',$lastMonthEnd->toDateString())
                    ->sum($amountCol);

                $hourly = (clone $baseQuery)
                    ->whereDate($paidAtCol,'>=',$today->toDateString())
                    ->whereDate($paidAtCol,'<',$tomorrow->toDateString())
                    ->select(
                        DB::raw('HOUR('.$paidAtCol.') as h'),
                        DB::raw('SUM('.$amountCol.') as total')
                    )
                    ->groupBy(DB::raw('HOUR('.$paidAtCol.')'))
                    ->orderBy(DB::raw('HOUR('.$paidAtCol.')'))
                    ->get();
                $hourMap = [];
                foreach ($hourly as $row) {
                    $hourMap[(int)$row->h] = (float)$row->total;
                }
                for ($h = 0; $h < 24; $h++) {
                    $label = str_pad((string)$h,2,'0',STR_PAD_LEFT).':00';
                    $chartLabels[] = $label;
                    $chartData[] = isset($hourMap[$h]) ? $hourMap[$h] : 0;
                }
            }
        }

        if ($fieldSchema && $fieldSchema['table']) {
            $fieldTable = $fieldSchema['table'];
            $catSchema = $this->resolveCategorySchema();
            $queryField = DB::table($fieldTable);
            if ($catSchema && $fieldSchema['categoryCol'] && $catSchema['idCol']) {
                $queryField = $queryField->leftJoin(
                    $catSchema['table'],
                    $catSchema['table'].'.'.$catSchema['idCol'],
                    '=',
                    $fieldTable.'.'.$fieldSchema['categoryCol']
                );
            }
            $selectField = [$fieldTable.'.*'];
            if ($fieldSchema['pk'] !== 'fieldid') {
                $selectField[] = DB::raw($fieldTable.'.'.$fieldSchema['pk'].' as fieldid');
            }
            if ($catSchema && $catSchema['nameCol']) {
                $selectField[] = DB::raw($catSchema['table'].'.'.$catSchema['nameCol'].' as categoryname');
            }
            if (!in_array('picture',$fieldSchema['cols']) && $fieldSchema['pictureCol']) {
                $selectField[] = DB::raw($fieldTable.'.'.$fieldSchema['pictureCol'].' as picture');
            }
            if ($fieldSchema['priceCol']) {
                $selectField[] = DB::raw($fieldTable.'.'.$fieldSchema['priceCol'].' as priceperhour');
            }
            $queryField = $queryField->select($selectField);
            if (Schema::hasColumn($fieldTable,'created_at')) {
                $queryField = $queryField->orderBy($fieldTable.'.created_at','desc');
            } elseif ($fieldSchema['pk'] && Schema::hasColumn($fieldTable,$fieldSchema['pk'])) {
                $queryField = $queryField->orderBy($fieldTable.'.'.$fieldSchema['pk'],'desc');
            }
            $recentFields = $queryField
                ->limit(6)
                ->get();
            if ($recentFields && count($recentFields) > 0) {
                $sch = $this->resolveScheduleSchema();
                if ($sch && $sch['table']) {
                    $scheduleTable = $sch['table'];
                    $fieldIds = collect($recentFields)->pluck('fieldid')->filter()->unique()->values();
                    if ($fieldIds->count() > 0) {
                        $schedules = DB::table($scheduleTable)
                            ->whereIn(DB::raw(($sch['fieldCol'] ?: 'fieldid')), $fieldIds)
                            ->get();
                        $priceCol = $sch['priceCol'];
                        $openCol = $sch['openCol'];
                        $closeCol = $sch['closeCol'];
                        $fieldKeyCol = $sch['fieldCol'] ?: 'fieldid';
                        $dayCol = $sch['dayCol'];
                        $grouped = collect($schedules)->groupBy($fieldKeyCol);
                        $todayW0 = (int) date('w');
                        $todayW1 = $todayW0 === 0 ? 7 : $todayW0;
                        $eng = ['sunday','monday','tuesday','wednesday','thursday','friday','saturday'];
                        $ind = ['minggu','senin','selasa','rabu','kamis','jumat','sabtu'];
                        $engShort = ['sun','mon','tue','wed','thu','fri','sat'];
                        foreach ($recentFields as $row) {
                            $sid = $row->fieldid ?? null;
                            $row->schedule_min_price = null;
                            $row->schedule_open = null;
                            $row->schedule_close = null;
                            $row->today_price = null;
                            $row->today_open = null;
                            $row->today_close = null;
                            $row->today_idx = $todayW0;
                            $row->schedule_lines = [];
                            if ($sid !== null && isset($grouped[$sid])) {
                                $items = $grouped[$sid];
                                if ($priceCol) {
                                    $row->schedule_min_price = $items->filter(function($it) use ($priceCol){ return isset($it->$priceCol); })
                                                                    ->min($priceCol);
                                }
                                if ($openCol) {
                                    $row->schedule_open = $items->filter(function($it) use ($openCol){ return isset($it->$openCol); })
                                                                ->min($openCol);
                                }
                                if ($closeCol) {
                                    $row->schedule_close = $items->filter(function($it) use ($closeCol){ return isset($it->$closeCol); })
                                                                 ->max($closeCol);
                                }
                                if ($dayCol) {
                                    $todayItems = $items->filter(function($it) use ($dayCol,$todayW0,$todayW1,$eng,$engShort,$ind){
                                        if (!isset($it->$dayCol)) return false;
                                        $v = $it->$dayCol;
                                        if (is_numeric($v)) {
                                            $vn = (int) $v;
                                            return $vn === $todayW0 || $vn === $todayW1;
                                        }
                                        $vs = strtolower(trim((string)$v));
                                        if ($vs === 'weekday') return $todayW0 >= 1 && $todayW0 <= 5;
                                        if ($vs === 'weekend') return $todayW0 === 0 || $todayW0 === 6;
                                        if (in_array($vs,$eng,true) || in_array($vs,$engShort,true) || in_array($vs,$ind,true)) {
                                            $idx = array_search($vs,$eng,true);
                                            if ($idx === false) $idx = array_search($vs,$engShort,true);
                                            if ($idx === false) $idx = array_search($vs,$ind,true);
                                            if ($idx === false) return false;
                                            return $idx === $todayW0;
                                        }
                                        return false;
                                    });
                                    if ($todayItems->count() > 0) {
                                        if ($priceCol) $row->today_price = $todayItems->min($priceCol);
                                        if ($openCol) $row->today_open = $todayItems->min($openCol);
                                        if ($closeCol) $row->today_close = $todayItems->max($closeCol);
                                    }
                                    $indDaysLabel = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
                                    for ($di = 0; $di < 7; $di++) {
                                        $dayItems = $items->filter(function($it) use ($dayCol,$di,$eng,$engShort,$ind){
                                            if (!isset($it->$dayCol)) return false;
                                            $v = $it->$dayCol;
                                            if (is_numeric($v)) {
                                                $vn = (int) $v;
                                                $norm = $vn === 7 ? 0 : $vn;
                                                return $norm === $di;
                                            }
                                            $vs = strtolower(trim((string)$v));
                                            if ($vs === 'weekday') return $di >= 1 && $di <= 5;
                                            if ($vs === 'weekend') return $di === 0 || $di === 6;
                                            $idx = array_search($vs,$eng,true);
                                            if ($idx === false) $idx = array_search($vs,$engShort,true);
                                            if ($idx === false) $idx = array_search($vs,$ind,true);
                                            if ($idx === false) return false;
                                            return $idx === $di;
                                        });
                                        if ($dayItems->count() > 0) {
                                            $op = $openCol ? $dayItems->min($openCol) : null;
                                            $cl = $closeCol ? $dayItems->max($closeCol) : null;
                                            $pr = $priceCol ? $dayItems->min($priceCol) : null;
                                            $row->schedule_lines[] = [
                                                'idx' => $di,
                                                'label' => $indDaysLabel[$di],
                                                'open' => $op,
                                                'close' => $cl,
                                                'price' => $pr,
                                                'is_today' => ($di === $todayW0)
                                            ];
                                        }
                                    }
                                    if (is_array($row->schedule_lines) && count($row->schedule_lines) > 0) {
                                        $unique = [];
                                        foreach ($row->schedule_lines as $ln) {
                                            $kOpen = isset($ln['open']) ? (string)$ln['open'] : '';
                                            $kClose = isset($ln['close']) ? (string)$ln['close'] : '';
                                            $kPrice = isset($ln['price']) ? (string)$ln['price'] : '';
                                            $keyCombo = $kOpen.'|'.$kClose.'|'.$kPrice;
                                            $unique[$keyCombo] = true;
                                        }
                                        if (count($unique) === 1 && count($row->schedule_lines) >= 7) {
                                            $row->schedule_lines = [];
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('all.home',compact(
            'totalFieldAvailable',
            'topBookedField',
            'canViewStats',
            'statsToday',
            'statsYesterday',
            'statsThisMonth',
            'statsLastMonth',
            'chartLabels',
            'chartData',
            'recentFields',
            'canBooking',
            'canManageField'
        ));
        echo view('all.footer');
    }

    public function profile(){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $system = DB::table('system')->first();
        $user = DB::table('user')
            ->leftJoin('guest','guest.userid','=','user.userid')
            ->leftJoin('employer','employer.userid','=','user.userid')
            ->select(
                'user.userid',
                'user.email',
                'user.levelid',
                DB::raw('COALESCE(guest.name, employer.name) as name'),
                DB::raw('COALESCE(guest.phonenumber, employer.phonenumber) as phonenumber')
            )
            ->where('user.userid',$userId)
            ->first();
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('all.profile',compact('user'));
        echo view('all.footer');
    }

    public function profileUpdate(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phonenumber' => 'nullable|string|max:50',
        ]);
        $userRow = DB::table('user')->where('userid',$userId)->first();
        if (!$userRow) {
            return redirect('/login')->with('error','User tidak ditemukan');
        }
        $name = trim($request->input('name'));
        $phone = trim((string)$request->input('phonenumber'));
        $newEmail = trim(strtolower($request->input('email')));
        $currentEmail = isset($userRow->email) ? strtolower(trim((string)$userRow->email)) : null;
        $hasGuest = Schema::hasTable('guest');
        $hasEmployer = Schema::hasTable('employer');
        $guest = $hasGuest ? DB::table('guest')->where('userid',$userId)->first() : null;
        $employer = $hasEmployer ? DB::table('employer')->where('userid',$userId)->first() : null;
        $now = now();
        if ($employer) {
            $payload = ['name' => $name];
            if ($phone !== '') {
                $payload['phonenumber'] = $phone;
            }
            if (Schema::hasColumn('employer','updated_at')) {
                $payload['updated_at'] = $now;
            }
            DB::table('employer')->where('userid',$userId)->update($payload);
        } elseif ($guest) {
            $payload = ['name' => $name];
            if ($phone !== '') {
                $payload['phonenumber'] = $phone;
            }
            if (Schema::hasColumn('guest','updated_at')) {
                $payload['updated_at'] = $now;
            }
            DB::table('guest')->where('userid',$userId)->update($payload);
        } else {
            if ($hasEmployer && session('roleid')) {
                $payload = [
                    'userid' => $userId,
                    'name' => $name,
                ];
                if ($phone !== '') {
                    $payload['phonenumber'] = $phone;
                }
                $roleId = session('roleid');
                if ($roleId) {
                    $payload['roleid'] = $roleId;
                }
                if (Schema::hasColumn('employer','created_at')) {
                    $payload['created_at'] = $now;
                }
                if (Schema::hasColumn('employer','updated_at')) {
                    $payload['updated_at'] = $now;
                }
                DB::table('employer')->insert($payload);
            } elseif ($hasGuest) {
                $payload = [
                    'userid' => $userId,
                    'name' => $name,
                ];
                if ($phone !== '') {
                    $payload['phonenumber'] = $phone;
                }
                if (Schema::hasColumn('guest','created_at')) {
                    $payload['created_at'] = $now;
                }
                if (Schema::hasColumn('guest','updated_at')) {
                    $payload['updated_at'] = $now;
                }
                DB::table('guest')->insert($payload);
            }
        }
        session()->put('name',$name);
        $message = 'Profil berhasil diperbarui.';
        if ($newEmail !== '' && $currentEmail && $newEmail !== $currentEmail) {
            $exists = DB::table('user')
                ->where('email',$newEmail)
                ->where('userid','!=',$userId)
                ->exists();
            if ($exists) {
                return redirect('/profil')->with('error','Email sudah digunakan oleh user lain');
            }
            $token = $this->generateEmailChangeToken($userId,$newEmail);
            $system = DB::table('system')->first();
            $appName = $system && isset($system->sitename) ? $system->sitename : config('app.name','Lapangan');
            $link = url('/profil/email/confirm').'?token='.urlencode($token);
            $displayName = $name !== '' ? $name : ($currentEmail ?: 'Pengguna');
            $body = "Halo ".$displayName.",\n\n".
                "Anda mengajukan permintaan untuk mengubah email akun menjadi ".$newEmail.".\n".
                "Silakan klik link berikut untuk mengonfirmasi perubahan email:\n\n".
                $link."\n\n".
                "Jika Anda tidak merasa mengajukan permintaan ini, abaikan email ini.\n\n".
                "Salam,\n".$appName;
            try {
                Mail::raw($body, function($mail) use ($newEmail, $appName) {
                    $mail->to($newEmail)
                        ->subject('Konfirmasi Perubahan Email - '.$appName);
                });
            } catch (\Throwable $e) {
            }
            $this->logActivity('email_change_request','Permintaan ubah email ke '.$newEmail);
            $message = 'Profil berhasil diperbarui. Link konfirmasi telah dikirim ke email baru.';
        } else {
            $this->logActivity('profile_update','Update profil user');
        }
        return redirect('/profil')->with('success',$message);
    }

    public function confirmEmailChange(Request $request){
        $token = $request->query('token');
        $parsed = $this->parseEmailChangeToken($token);
        if (!$parsed) {
            return redirect('/login')->with('error','Token konfirmasi email tidak valid atau sudah kedaluwarsa');
        }
        $userId = $parsed['uid'];
        $newEmail = strtolower(trim($parsed['email']));
        $user = DB::table('user')->where('userid',$userId)->first();
        if (!$user) {
            return redirect('/login')->with('error','User untuk token ini tidak ditemukan');
        }
        $exists = DB::table('user')
            ->where('email',$newEmail)
            ->where('userid','!=',$userId)
            ->exists();
        if ($exists) {
            return redirect('/login')->with('error','Email sudah digunakan oleh user lain');
        }
        DB::table('user')
            ->where('userid',$userId)
            ->update([
                'email' => $newEmail,
                'updated_at' => now(),
            ]);
        if (session('userid') && (int)session('userid') === (int)$userId) {
            session()->put('email',$newEmail);
        }
        $this->logActivity('email_change_confirm','Email diubah menjadi '.$newEmail);
        return redirect('/profil')->with('success','Email berhasil diperbarui');
    }

    public function profilePasswordUpdate(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|min:6',
        ]);
        $user = DB::table('user')->where('userid',$userId)->first();
        if (!$user) {
            return redirect('/login')->with('error','User tidak ditemukan');
        }
        $oldPassword = $request->input('old_password');
        $newPassword = $request->input('new_password');
        if (!Hash::check($oldPassword, $user->password)) {
            return redirect('/profil')->with('error','Password lama tidak sesuai');
        }
        DB::table('user')
            ->where('userid',$userId)
            ->update([
                'password' => Hash::make($newPassword),
                'updated_at' => now(),
            ]);
        $this->logActivity('password_change','User mengganti password');
        return redirect('/profil')->with('success','Password berhasil diperbarui');
    }

    public function trackLocation(Request $request){
        $lat = $request->input('lat');
        $lng = $request->input('lng');
        if ($lat !== null && $lat !== '') {
            session()->put('last_latitude', (float)$lat);
        }
        if ($lng !== null && $lng !== '') {
            session()->put('last_longitude', (float)$lng);
        }
        return response()->json(['status' => 'ok']);
    }

    public function setting(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk superadmin');
        }
        $system = DB::table('system')->first();
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('superadmin.setting',compact('system'));
        echo view('all.footer');
    }


    public function websiteupdate(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk superadmin');
        }
        $old = DB::table('system')
            ->where('systemid', $request->systemid)
            ->first();
        $request->validate([
            'name' => 'required',
            'address' => 'required',
            'manager' => 'required',
            'contact' => 'required',
            'bank' => 'required',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            if ($old && $old->systemlogo) {
                Storage::delete('public/' . $old->systemlogo);
            }
            $fotoPath = $request->file('logo')->store('uploads', 'public');
        } else {
            $fotoPath = $old->systemlogo; // pakai logo lama
        }

        $data = [
            'systemname'     => $request->name,
            'systemlogo'     => $fotoPath,
            'systemaddress'  => $request->address,
            'systemmanager'        => $request->manager,
            'systemcontact'  => $request->contact,
            'systembank'  => $request->bank,
        ];

        DB::table('system')
            ->where('systemid', $request->systemid)
            ->update($data);
        return redirect('/pengaturan')->with('success','Setting berhaasil diperbarui');
    }

    private function resolveFieldSchema() {
        $table = null;
        if (Schema::hasTable('field')) $table = 'field';
        if (!$table && Schema::hasTable('fields')) $table = 'fields';
        $table = $table ?: 'field';
        $cols = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        $pk = in_array('fieldid',$cols) ? 'fieldid' : (in_array('id',$cols) ? 'id' : 'fieldid');
        $categoryCol = in_array('categoryid',$cols) ? 'categoryid' : (in_array('category_id',$cols) ? 'category_id' : (in_array('category',$cols) ? 'category' : null));
        $pictureCol = in_array('picture',$cols) ? 'picture' : (in_array('image',$cols) ? 'image' : (in_array('photo',$cols) ? 'photo' : (in_array('thumbnail',$cols) ? 'thumbnail' : null)));
        $nameCol = in_array('fieldname',$cols) ? 'fieldname' : (in_array('name',$cols) ? 'name' : (in_array('title',$cols) ? 'title' : 'fieldname'));
        $descCol = in_array('description',$cols) ? 'description' : (in_array('desc',$cols) ? 'desc' : (in_array('details',$cols) ? 'details' : null));
        $priceCol = in_array('priceperhour',$cols) ? 'priceperhour' : (in_array('price_per_hour',$cols) ? 'price_per_hour' : (in_array('price',$cols) ? 'price' : null));
        $sizeCol = in_array('size',$cols) ? 'size' : (in_array('dimension',$cols) ? 'dimension' : null);
        $stockCol = in_array('stock',$cols) ? 'stock' : (in_array('qty',$cols) ? 'qty' : (in_array('quantity',$cols) ? 'quantity' : null));
        $locationCol = in_array('location',$cols) ? 'location' : (in_array('address',$cols) ? 'address' : null);
        return [
            'table' => $table,
            'pk' => $pk,
            'categoryCol' => $categoryCol,
            'pictureCol' => $pictureCol,
            'nameCol' => $nameCol,
            'descCol' => $descCol,
            'priceCol' => $priceCol,
            'sizeCol' => $sizeCol,
            'stockCol' => $stockCol,
            'locationCol' => $locationCol,
            'cols' => $cols,
        ];
    }

    private function resolveCategorySchema() {
        $table = null;
        if (Schema::hasTable('category')) $table = 'category';
        if (!$table && Schema::hasTable('categories')) $table = 'categories';
        if (!$table) return null;
        $cols = Schema::getColumnListing($table);
        $idCol = in_array('categoryid',$cols) ? 'categoryid' : (in_array('id',$cols) ? 'id' : null);
        $nameCol = in_array('categoryname',$cols) ? 'categoryname' : (in_array('name',$cols) ? 'name' : (in_array('title',$cols) ? 'title' : null));
        return [
            'table' => $table,
            'idCol' => $idCol,
            'nameCol' => $nameCol,
        ];
    }

    private function resolveScheduleSchema() {
        $table = null;
        if (Schema::hasTable('schedule')) $table = 'schedule';
        if (!$table && Schema::hasTable('schedules')) $table = 'schedules';
        if (!$table) return null;
        $fieldCol = Schema::hasColumn($table,'fieldid') ? 'fieldid' : (Schema::hasColumn($table,'field_id') ? 'field_id' : null);
        $priceCol = Schema::hasColumn($table,'priceperhour') ? 'priceperhour'
                   : (Schema::hasColumn($table,'price_per_hour') ? 'price_per_hour'
                   : (Schema::hasColumn($table,'price') ? 'price' : null));
        $openCol = Schema::hasColumn($table,'open_time') ? 'open_time'
                  : (Schema::hasColumn($table,'time_open') ? 'time_open'
                  : (Schema::hasColumn($table,'starttime') ? 'starttime'
                  : (Schema::hasColumn($table,'start_time') ? 'start_time'
                  : (Schema::hasColumn($table,'time_start') ? 'time_start'
                  : (Schema::hasColumn($table,'open') ? 'open' : null)))));
        $closeCol = Schema::hasColumn($table,'close_time') ? 'close_time'
                   : (Schema::hasColumn($table,'time_close') ? 'time_close'
                   : (Schema::hasColumn($table,'endtime') ? 'endtime'
                   : (Schema::hasColumn($table,'end_time') ? 'end_time'
                   : (Schema::hasColumn($table,'time_end') ? 'time_end'
                   : (Schema::hasColumn($table,'close') ? 'close' : null)))));
        $dayCol = null;
        foreach (['day','day_of_week','weekday','dayname','day_index','hari','hari_ke'] as $dc) {
            if (Schema::hasColumn($table,$dc)) { $dayCol = $dc; break; }
        }
        return [
            'table' => $table,
            'fieldCol' => $fieldCol,
            'priceCol' => $priceCol,
            'openCol' => $openCol,
            'closeCol' => $closeCol,
            'dayCol' => $dayCol,
        ];
    }

    private function resolveBookingSchema() {
        $table = null;
        if (Schema::hasTable('bookings')) $table = 'bookings';
        if (!$table && Schema::hasTable('booking')) $table = 'booking';
        if (!$table) $table = 'bookings';
        $cols = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        $pk = in_array('bookingid',$cols) ? 'bookingid' : (in_array('id',$cols) ? 'id' : (in_array('booking_id',$cols) ? 'booking_id' : 'id'));
        $userCol = in_array('userid',$cols) ? 'userid' : (in_array('user_id',$cols) ? 'user_id' : null);
        $fieldCol = in_array('fieldid',$cols) ? 'fieldid' : (in_array('field_id',$cols) ? 'field_id' : null);
        $dateCol = in_array('booking_date',$cols) ? 'booking_date' : (in_array('date',$cols) ? 'date' : null);
        $startCol = in_array('time_start',$cols) ? 'time_start'
                  : (in_array('start_time',$cols) ? 'start_time'
                  : (in_array('jam_mulai',$cols) ? 'jam_mulai' : null));
        $endCol = in_array('time_end',$cols) ? 'time_end'
                : (in_array('end_time',$cols) ? 'end_time'
                : (in_array('jam_selesai',$cols) ? 'jam_selesai' : null));
        $totalCol = in_array('total_price',$cols) ? 'total_price'
                  : (in_array('total',$cols) ? 'total'
                  : (in_array('amount',$cols) ? 'amount' : null));
        $statusCol = in_array('status',$cols) ? 'status'
                   : (in_array('booking_status',$cols) ? 'booking_status' : null);
        return [
            'table' => $table,
            'pk' => $pk,
            'userCol' => $userCol,
            'fieldCol' => $fieldCol,
            'dateCol' => $dateCol,
            'startCol' => $startCol,
            'endCol' => $endCol,
            'totalCol' => $totalCol,
            'statusCol' => $statusCol,
            'cols' => $cols,
        ];
    }

    private function resolvePaymentSchema() {
        $table = null;
        if (Schema::hasTable('payments')) $table = 'payments';
        if (!$table && Schema::hasTable('payment')) $table = 'payment';
        if (!$table) $table = 'payments';
        $cols = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        $pk = in_array('paymentid',$cols) ? 'paymentid' : (in_array('id',$cols) ? 'id' : null);
        $userCol = in_array('userid',$cols) ? 'userid' : (in_array('user_id',$cols) ? 'user_id' : null);
        $bookingCol = in_array('booking_id',$cols) ? 'booking_id' : (in_array('bookingid',$cols) ? 'bookingid' : null);
        $amountCol = in_array('amount',$cols) ? 'amount'
                    : (in_array('nominal',$cols) ? 'nominal'
                    : (in_array('total',$cols) ? 'total' : null));
        $statusCol = in_array('status',$cols) ? 'status'
                   : (in_array('payment_status',$cols) ? 'payment_status' : null);
        $methodCol = in_array('method',$cols) ? 'method'
                   : (in_array('metode',$cols) ? 'metode' : null);
        $paidAtCol = in_array('paid_at',$cols) ? 'paid_at'
                    : (in_array('paidtime',$cols) ? 'paidtime'
                    : (in_array('waktu_bayar',$cols) ? 'waktu_bayar' : null));
        $proofCol = in_array('proof',$cols) ? 'proof'
                   : (in_array('bukti',$cols) ? 'bukti'
                   : (in_array('bukti_bayar',$cols) ? 'bukti_bayar' : null));
        return [
            'table' => $table,
            'pk' => $pk,
            'userCol' => $userCol,
            'bookingCol' => $bookingCol,
            'amountCol' => $amountCol,
            'statusCol' => $statusCol,
            'methodCol' => $methodCol,
            'paidAtCol' => $paidAtCol,
            'proofCol' => $proofCol,
            'cols' => $cols,
        ];
    }

    private function resolveExpenseSchema() {
        $table = null;
        if (Schema::hasTable('expense')) $table = 'expense';
        if (!$table && Schema::hasTable('expenses')) $table = 'expenses';
        if (!$table) return null;
        $cols = Schema::getColumnListing($table);
        $pk = in_array('expenseid',$cols) ? 'expenseid' : (in_array('id',$cols) ? 'id' : null);
        $amountCol = in_array('amount',$cols) ? 'amount'
                    : (in_array('nominal',$cols) ? 'nominal'
                    : (in_array('total',$cols) ? 'total'
                    : (in_array('value',$cols) ? 'value'
                    : (in_array('expensecost',$cols) ? 'expensecost' : null))));
        $dateCol = null;
        foreach (['date','tanggal','expense_date','expensedate','created_at'] as $dc) {
            if (in_array($dc,$cols)) { $dateCol = $dc; break; }
        }
        $descCol = null;
        foreach (['description','keterangan','remark','notes','expensename'] as $dc) {
            if (in_array($dc,$cols)) { $descCol = $dc; break; }
        }
        return [
            'table' => $table,
            'pk' => $pk,
            'amountCol' => $amountCol,
            'dateCol' => $dateCol,
            'descCol' => $descCol,
            'cols' => $cols,
        ];
    }

    public function lapangan(){
        $system = DB::table('system')->first();
        $field = $this->resolveFieldSchema();
        $cat = $this->resolveCategorySchema();
        $query = DB::table($field['table']);
        if ($cat && $field['categoryCol'] && $cat['idCol']) {
            $query = $query->leftJoin($cat['table'], $cat['table'].'.'.$cat['idCol'], '=', $field['table'].'.'.$field['categoryCol']);
        }
        $select = [$field['table'].'.*'];
        if ($field['pk'] !== 'fieldid') {
            $select[] = DB::raw($field['table'].'.'.$field['pk'].' as fieldid');
        }
        if ($cat && $cat['nameCol']) {
            $select[] = DB::raw($cat['table'].'.'.$cat['nameCol'].' as categoryname');
        }
        if (!in_array('picture',$field['cols']) && $field['pictureCol']) {
            $select[] = DB::raw($field['table'].'.'.$field['pictureCol'].' as picture');
        }
        $data = $query->select($select)->get();
        $categories = $cat ? DB::table($cat['table'])->get() : collect([]);

        $scheduleTable = null;
        $sch = $this->resolveScheduleSchema();
        if ($sch) $scheduleTable = $sch['table'];
        if ($scheduleTable && count($data) > 0) {
            $fieldIds = collect($data)->pluck('fieldid')->filter()->unique()->values();
            if ($fieldIds->count() > 0) {
                $schedules = DB::table($scheduleTable)
                    ->whereIn(DB::raw(($sch['fieldCol'] ?: 'fieldid')), $fieldIds)
                    ->get();
                $priceCol = $sch['priceCol'];
                $openCol = $sch['openCol'];
                $closeCol = $sch['closeCol'];
                $fieldKeyCol = $sch['fieldCol'] ?: 'fieldid';
                $dayCol = $sch['dayCol'];
                $grouped = collect($schedules)->groupBy($fieldKeyCol);
                $todayW0 = (int) date('w');
                $todayW1 = $todayW0 === 0 ? 7 : $todayW0;
                $eng = ['sunday','monday','tuesday','wednesday','thursday','friday','saturday'];
                $ind = ['minggu','senin','selasa','rabu','kamis','jumat','sabtu'];
                $engShort = ['sun','mon','tue','wed','thu','fri','sat'];
                foreach ($data as $row) {
                    $sid = $row->fieldid ?? null;
                    $row->schedule_min_price = null;
                    $row->schedule_open = null;
                    $row->schedule_close = null;
                    $row->today_price = null;
                    $row->today_open = null;
                    $row->today_close = null;
                    $row->today_idx = $todayW0;
                    $row->schedule_lines = [];
                    if ($sid !== null && isset($grouped[$sid])) {
                        $items = $grouped[$sid];
                        if ($priceCol) {
                            $row->schedule_min_price = $items->filter(function($it) use ($priceCol){ return isset($it->$priceCol); })
                                                            ->min($priceCol);
                        }
                        if ($openCol) {
                            $row->schedule_open = $items->filter(function($it) use ($openCol){ return isset($it->$openCol); })
                                                        ->min($openCol);
                        }
                        if ($closeCol) {
                            $row->schedule_close = $items->filter(function($it) use ($closeCol){ return isset($it->$closeCol); })
                                                         ->max($closeCol);
                        }
                        if ($dayCol) {
                            $todayItems = $items->filter(function($it) use ($dayCol,$todayW0,$todayW1,$eng,$engShort,$ind){
                                if (!isset($it->$dayCol)) return false;
                                $v = $it->$dayCol;
                                if (is_numeric($v)) {
                                    $vn = (int) $v;
                                    return $vn === $todayW0 || $vn === $todayW1;
                                }
                                $vs = strtolower(trim((string)$v));
                                if ($vs === 'weekday') return $todayW0 >= 1 && $todayW0 <= 5;
                                if ($vs === 'weekend') return $todayW0 === 0 || $todayW0 === 6;
                                if (in_array($vs,$eng,true) || in_array($vs,$engShort,true) || in_array($vs,$ind,true)) {
                                    $idx = array_search($vs,$eng,true);
                                    if ($idx === false) $idx = array_search($vs,$engShort,true);
                                    if ($idx === false) $idx = array_search($vs,$ind,true);
                                    if ($idx === false) return false;
                                    return $idx === $todayW0;
                                }
                                return false;
                            });
                            if ($todayItems->count() > 0) {
                                if ($priceCol) $row->today_price = $todayItems->min($priceCol);
                                if ($openCol) $row->today_open = $todayItems->min($openCol);
                                if ($closeCol) $row->today_close = $todayItems->max($closeCol);
                            }
                            $indDaysLabel = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
                            for ($di = 0; $di < 7; $di++) {
                                $dayItems = $items->filter(function($it) use ($dayCol,$di,$eng,$engShort,$ind){
                                    if (!isset($it->$dayCol)) return false;
                                    $v = $it->$dayCol;
                                    if (is_numeric($v)) {
                                        $vn = (int) $v;
                                        $norm = $vn === 7 ? 0 : $vn;
                                        return $norm === $di;
                                    }
                                    $vs = strtolower(trim((string)$v));
                                    if ($vs === 'weekday') return $di >= 1 && $di <= 5;
                                    if ($vs === 'weekend') return $di === 0 || $di === 6;
                                    $idx = array_search($vs,$eng,true);
                                    if ($idx === false) $idx = array_search($vs,$engShort,true);
                                    if ($idx === false) $idx = array_search($vs,$ind,true);
                                    if ($idx === false) return false;
                                    return $idx === $di;
                                });
                                if ($dayItems->count() > 0) {
                                    $op = $openCol ? $dayItems->min($openCol) : null;
                                    $cl = $closeCol ? $dayItems->max($closeCol) : null;
                                    $pr = $priceCol ? $dayItems->min($priceCol) : null;
                                    $row->schedule_lines[] = [
                                        'idx' => $di,
                                        'label' => $indDaysLabel[$di],
                                        'open' => $op,
                                        'close' => $cl,
                                        'price' => $pr,
                                        'is_today' => ($di === $todayW0)
                                    ];
                                }
                            }
                            if (is_array($row->schedule_lines) && count($row->schedule_lines) > 0) {
                                $unique = [];
                                foreach ($row->schedule_lines as $ln) {
                                    $kOpen = isset($ln['open']) ? (string)$ln['open'] : '';
                                    $kClose = isset($ln['close']) ? (string)$ln['close'] : '';
                                    $kPrice = isset($ln['price']) ? (string)$ln['price'] : '';
                                    $keyCombo = $kOpen.'|'.$kClose.'|'.$kPrice;
                                    $unique[$keyCombo] = true;
                                }
                                if (count($unique) === 1 && count($row->schedule_lines) >= 7) {
                                    $row->schedule_lines = [];
                                }
                            }
                        }
                    }
                }
            }
        }

        $userId = session('userid');
        $levelId = session('levelid');
        $roleId = session('roleid');
        $levelName = null;
        $roleName = null;
        if ($levelId && Schema::hasTable('level')) {
            $lvl = DB::table('level')->where('levelid',$levelId)->first();
            if ($lvl && isset($lvl->levelname)) $levelName = strtolower($lvl->levelname);
        }
        if ($roleId && Schema::hasTable('role')) {
            $rl = DB::table('role')->where('roleid',$roleId)->first();
            if ($rl && isset($rl->rolename)) $roleName = strtolower($rl->rolename);
        }
        $canBooking = $userId && $levelName === 'guest';
        $canManageField = $userId && in_array($roleName,['superadmin','admin']);

        echo view ('all.header');
        echo view ('all.menu',compact('system'));
        echo view ('user.lapangan',compact('data','categories','canBooking','canManageField'));
        echo view ('all.footer');
    }

    public function laporanKeuangan(Request $request) {
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if (!in_array($roleName,['superadmin','admin','manager'])) {
            return redirect('/home')->with('error','Akses laporan keuangan hanya untuk admin, superadmin, dan manager');
        }
        $system = DB::table('system')->first();
        $pay = $this->resolvePaymentSchema();
        $exp = $this->resolveExpenseSchema();
        $type = $request->query('type','daily');
        $year = (int) $request->query('year', (int) date('Y'));
        $month = (int) $request->query('month', (int) date('n'));
        $date = $request->query('date');
        $anchorStartDate = '2026-02-14';
        $todayStr = date('Y-m-d');
        $dataDaily = [];
        $dataMonthly = [];
        $dataYearly = [];
        $summaryDaily = ['total_income' => 0,'total_expense' => 0];
        $summaryMonthly = ['total_income' => 0,'total_expense' => 0];
        $summaryYearly = ['total_income' => 0,'total_expense' => 0];
        $expTable = null;
        $expAmountCol = null;
        $expDateCol = null;
        $expDescCol = null;
        if ($exp && $exp['table'] && $exp['amountCol']) {
            $expTable = $exp['table'];
            $expAmountCol = $exp['amountCol'];
            $expDateCol = $exp['dateCol'];
            $expDescCol = $exp['descCol'];
        }
        if ($pay && $pay['table'] && $pay['amountCol']) {
            $paymentTable = $pay['table'];
            $amountColName = $pay['amountCol'];
            $statusColName = $pay['statusCol'] ?: 'status';
            $paidAtColName = $pay['paidAtCol'] ?: 'paid_at';
            $amountCol = $paymentTable.'.'.$amountColName;
            $statusCol = $statusColName ? $paymentTable.'.'.$statusColName : null;
            $paidAtCol = $paidAtColName ? $paymentTable.'.'.$paidAtColName : null;
            $statusPaidValues = ['paid','success','lunas','selesai'];
            $basePay = DB::table($paymentTable)->whereNotNull($amountCol);
            if ($statusCol) {
                $basePay = $basePay->whereIn($statusCol,$statusPaidValues);
            }
            if ($paidAtCol) {
                $daysInMonth = cal_days_in_month(CAL_GREGORIAN,$month,$year);
                $totalExpenseMonth = 0;
                if ($expTable && $expAmountCol) {
                    if ($expDateCol) {
                        $totalExpenseMonth = DB::table($expTable)
                            ->whereYear($expDateCol,$year)
                            ->whereMonth($expDateCol,$month)
                            ->sum($expAmountCol);
                    } else {
                        $totalExpenseMonth = DB::table($expTable)->sum($expAmountCol);
                    }
                }
                $expensePerDay = $daysInMonth > 0 ? $totalExpenseMonth / $daysInMonth : 0;
                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $dateStr = sprintf('%04d-%02d-%02d',$year,$month,$d);
                    if ($dateStr < $anchorStartDate || $dateStr > $todayStr) continue;
                    $income = (clone $basePay)
                        ->whereDate($paidAtCol,$dateStr)
                        ->sum($amountCol);
                    $dataDaily[] = [
                        'date' => $dateStr,
                        'income' => (float)$income,
                        'expense' => (float)$expensePerDay,
                    ];
                    $summaryDaily['total_income'] += (float)$income;
                    $summaryDaily['total_expense'] += (float)$expensePerDay;
                }
                $summaryMonthly['total_income'] = $summaryDaily['total_income'];
                $summaryMonthly['total_expense'] = $totalExpenseMonth;
                $incomeYear = (clone $basePay)
                    ->whereYear($paidAtCol,$year)
                    ->sum($amountCol);
                $expenseYearBase = 0;
                if ($expTable && $expAmountCol) {
                    if ($expDateCol) {
                        $expenseYearBase = DB::table($expTable)
                            ->whereYear($expDateCol,$year)
                            ->sum($expAmountCol);
                    } else {
                        $expenseYearBase = DB::table($expTable)->sum($expAmountCol);
                    }
                }
                $summaryYearly['total_income'] = (float)$incomeYear;
                $summaryYearly['total_expense'] = (float)($expenseYearBase * 12);
                for ($m = 1; $m <= 12; $m++) {
                    $monthIncome = (clone $basePay)
                        ->whereYear($paidAtCol,$year)
                        ->whereMonth($paidAtCol,$m)
                        ->sum($amountCol);
                    $monthExpense = 0;
                    if ($expTable && $expAmountCol) {
                        if ($expDateCol) {
                            $monthExpense = DB::table($expTable)
                                ->whereYear($expDateCol,$year)
                                ->whereMonth($expDateCol,$m)
                                ->sum($expAmountCol);
                        } else {
                            $monthExpense = DB::table($expTable)->sum($expAmountCol);
                        }
                    }
                    $dataMonthly[] = [
                        'year' => $year,
                        'month' => $m,
                        'income' => (float)$monthIncome,
                        'expense' => (float)$monthExpense,
                    ];
                }
                $dataYearly[] = [
                    'year' => $year,
                    'income' => $summaryYearly['total_income'],
                    'expense' => $summaryYearly['total_expense'],
                ];
            }
        }
        if (empty($dataDaily) && $expTable && $expAmountCol) {
            $daysInMonth = cal_days_in_month(CAL_GREGORIAN,$month,$year);
            if ($expDateCol) {
                $totalExpenseMonth = DB::table($expTable)
                    ->whereYear($expDateCol,$year)
                    ->whereMonth($expDateCol,$month)
                    ->sum($expAmountCol);
            } else {
                $totalExpenseMonth = DB::table($expTable)->sum($expAmountCol);
            }
            $expensePerDay = $daysInMonth > 0 ? $totalExpenseMonth / $daysInMonth : 0;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateStr = sprintf('%04d-%02d-%02d',$year,$month,$d);
                if ($dateStr < $anchorStartDate || $dateStr > $todayStr) continue;
                $dataDaily[] = [
                    'date' => $dateStr,
                    'income' => 0.0,
                    'expense' => (float)$expensePerDay,
                ];
                $summaryDaily['total_income'] += 0.0;
                $summaryDaily['total_expense'] += (float)$expensePerDay;
            }
            $summaryMonthly['total_income'] = 0.0;
            $summaryMonthly['total_expense'] = (float)$totalExpenseMonth;
            if ($expDateCol) {
                $expenseYearBase = DB::table($expTable)
                    ->whereYear($expDateCol,$year)
                    ->sum($expAmountCol);
            } else {
                $expenseYearBase = DB::table($expTable)->sum($expAmountCol);
            }
            $summaryYearly['total_income'] = 0.0;
            $summaryYearly['total_expense'] = (float)($expenseYearBase * 12);
            for ($m = 1; $m <= 12; $m++) {
                if ($expDateCol) {
                    $monthExpense = DB::table($expTable)
                        ->whereYear($expDateCol,$year)
                        ->whereMonth($expDateCol,$m)
                        ->sum($expAmountCol);
                } else {
                    $monthExpense = DB::table($expTable)->sum($expAmountCol);
                }
                $dataMonthly[] = [
                    'year' => $year,
                    'month' => $m,
                    'income' => 0.0,
                    'expense' => (float)$monthExpense,
                ];
            }
            $dataYearly[] = [
                'year' => $year,
                'income' => $summaryYearly['total_income'],
                'expense' => $summaryYearly['total_expense'],
            ];
        }
        $export = $request->query('export');
        if ($export === 'excel') {
            $suffix = $type === 'daily' && $date ? $date : ($type === 'yearly' ? $year : ($year.'-'.$month));
            $filename = 'laporan-keuangan-'.$type.'-'.$suffix.'.xls';
            $title = 'Laporan Keuangan';
            if ($type === 'daily') {
                $title = 'Laporan Keuangan Harian';
            } elseif ($type === 'monthly') {
                $title = 'Laporan Keuangan Bulanan';
            } elseif ($type === 'yearly') {
                $title = 'Laporan Keuangan Tahunan';
            }
            $systemName = $system && isset($system->systemname) ? $system->systemname : '';
            if ($type === 'daily') {
                $summaryIncome = $summaryDaily['total_income'];
                $summaryExpense = $summaryDaily['total_expense'];
                $periode = $title.' - '.($date ?: '');
            } elseif ($type === 'monthly') {
                $summaryIncome = $summaryMonthly['total_income'];
                $summaryExpense = $summaryMonthly['total_expense'];
                $periode = $title.' - '.$year.'-'.$month;
            } else {
                $summaryIncome = $summaryYearly['total_income'];
                $summaryExpense = $summaryYearly['total_expense'];
                $periode = $title.' - '.$year;
            }
            $expenseDetails = [];
            if ($type === 'yearly' && $expTable && $expAmountCol) {
                $queryExpExcel = DB::table($expTable);
                if ($expDateCol) {
                    $queryExpExcel = $queryExpExcel->whereYear($expDateCol,$year);
                }
                if ($expDescCol) {
                    $queryExpExcel = $queryExpExcel
                        ->select($expDescCol.' as desc_col', DB::raw('SUM('.$expAmountCol.') as total_base'))
                        ->groupBy($expDescCol);
                } else {
                    $queryExpExcel = $queryExpExcel
                        ->select(DB::raw('SUM('.$expAmountCol.') as total_base'));
                }
                $rowsYear = $queryExpExcel->get();
                foreach ($rowsYear as $erow) {
                    $baseTotal = isset($erow->total_base) ? (float)$erow->total_base : 0.0;
                    $yearAmount = $baseTotal * 12;
                    $expenseDetails[] = [
                        'date' => null,
                        'desc' => $expDescCol && isset($erow->desc_col) ? $erow->desc_col : '',
                        'amount' => $yearAmount,
                    ];
                }
            }
            $html = '<html><head><meta charset="UTF-8"></head><body>';
            $html .= '<table style="border-collapse:collapse;width:100%">';
            $html .= '<tr><td colspan="2" style="text-align:center;font-weight:bold;">'.$systemName.'</td></tr>';
            $html .= '<tr><td colspan="2" style="text-align:center;">'.$periode.'</td></tr>';
            $html .= '</table><br />';
            $html .= '<table style="border-collapse:collapse;width:100%">';
            $html .= '<tr><th colspan="3" style="border:1px solid #000;text-align:left;">Rincian Pendapatan</th></tr>';
            $html .= '<tr>';
            $html .= '<th style="border:1px solid #000;">Lapangan</th>';
            $html .= '<th style="border:1px solid #000;">Jumlah Jam</th>';
            $html .= '<th style="border:1px solid #000;">Pendapatan (Rp)</th>';
            $html .= '</tr>';
            if (!empty($dataDaily) || !empty($dataMonthly) || !empty($dataYearly)) {
                if (!empty($incomeDetails)) {
                    foreach ($incomeDetails as $row) {
                        $html .= '<tr>';
                        $html .= '<td style="border:1px solid #000;">'.$row['fieldname'].'</td>';
                        $html .= '<td style="border:1px solid #000;">'.$row['hours'].'</td>';
                        $html .= '<td style="border:1px solid #000;">'.$row['amount'].'</td>';
                        $html .= '</tr>';
                    }
                } else {
                    $html .= '<tr><td colspan="3" style="border:1px solid #000;text-align:center;">Tidak ada data pendapatan</td></tr>';
                }
            } else {
                $html .= '<tr><td colspan="3" style="border:1px solid #000;text-align:center;">Tidak ada data pendapatan</td></tr>';
            }
            $html .= '</table><br />';
            $html .= '<table style="border-collapse:collapse;width:100%">';
            $html .= '<tr><th colspan="3" style="border:1px solid #000;text-align:left;">Rincian Pengeluaran</th></tr>';
            $html .= '<tr>';
            $html .= '<th style="border:1px solid #000;">Tanggal</th>';
            $html .= '<th style="border:1px solid #000;">Keterangan</th>';
            $html .= '<th style="border:1px solid #000;">Jumlah (Rp)</th>';
            $html .= '</tr>';
            if (!empty($expenseDetails)) {
                foreach ($expenseDetails as $row) {
                    $html .= '<tr>';
                    $html .= '<td style="border:1px solid #000;">'.($row['date'] ?? '').'</td>';
                    $html .= '<td style="border:1px solid #000;">'.($row['desc'] ?? '').'</td>';
                    $html .= '<td style="border:1px solid #000;">'.$row['amount'].'</td>';
                    $html .= '</tr>';
                }
            } else {
                $html .= '<tr><td colspan="3" style="border:1px solid #000;text-align:center;">Tidak ada data pengeluaran</td></tr>';
            }
            $html .= '</table><br />';
            $html .= '<table style="border-collapse:collapse;width:100%">';
            $html .= '<tr><th colspan="2" style="border:1px solid #000;text-align:left;">Ringkasan</th></tr>';
            $html .= '<tr><th style="border:1px solid #000;">Total Pendapatan</th><td style="border:1px solid #000;">'.$summaryIncome.'</td></tr>';
            $html .= '<tr><th style="border:1px solid #000;">Total Pengeluaran</th><td style="border:1px solid #000;">'.$summaryExpense.'</td></tr>';
            $html .= '<tr><th style="border:1px solid #000;">Selisih</th><td style="border:1px solid #000;">'.($summaryIncome - $summaryExpense).'</td></tr>';
            $html .= '</table>';
            $html .= '</body></html>';
            return response($html)
                ->header('Content-Type','application/vnd.ms-excel')
                ->header('Content-Disposition','attachment; filename="'.$filename.'"');
        }
        $chartDailyLabels = [];
        $chartDailyIncome = [];
        $chartDailyExpense = [];
        foreach ($dataDaily as $row) {
            $chartDailyLabels[] = $row['date'];
            $chartDailyIncome[] = (float)$row['income'];
            $chartDailyExpense[] = (float)$row['expense'];
        }
        $chartMonthlyLabels = [];
        $chartMonthlyIncome = [];
        $chartMonthlyExpense = [];
        foreach ($dataMonthly as $row) {
            $chartMonthlyLabels[] = sprintf('%04d-%02d', $row['year'], $row['month']);
            $chartMonthlyIncome[] = (float)$row['income'];
            $chartMonthlyExpense[] = (float)$row['expense'];
        }
        $chartYearlyLabels = [];
        $chartYearlyIncome = [];
        $chartYearlyExpense = [];
        foreach ($dataYearly as $row) {
            $chartYearlyLabels[] = (string)$row['year'];
            $chartYearlyIncome[] = (float)$row['income'];
            $chartYearlyExpense[] = (float)$row['expense'];
        }
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('superadmin.laporan-keuangan',[
            'system' => $system,
            'type' => $type,
            'year' => $year,
            'month' => $month,
            'date' => $date,
            'dataDaily' => $dataDaily,
            'dataMonthly' => $dataMonthly,
            'dataYearly' => $dataYearly,
            'summaryDaily' => $summaryDaily,
            'summaryMonthly' => $summaryMonthly,
            'summaryYearly' => $summaryYearly,
            'chartDailyLabels' => $chartDailyLabels,
            'chartDailyIncome' => $chartDailyIncome,
            'chartDailyExpense' => $chartDailyExpense,
            'chartMonthlyLabels' => $chartMonthlyLabels,
            'chartMonthlyIncome' => $chartMonthlyIncome,
            'chartMonthlyExpense' => $chartMonthlyExpense,
            'chartYearlyLabels' => $chartYearlyLabels,
            'chartYearlyIncome' => $chartYearlyIncome,
            'chartYearlyExpense' => $chartYearlyExpense,
        ]);
        echo view('all.footer');
    }

    public function laporanKeuanganCetak(Request $request) {
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if (!in_array($roleName,['superadmin','admin','manager'])) {
            return redirect('/home')->with('error','Akses laporan keuangan hanya untuk admin, superadmin, dan manager');
        }
        $system = DB::table('system')->first();
        $pay = $this->resolvePaymentSchema();
        $exp = $this->resolveExpenseSchema();
        $book = $this->resolveBookingSchema();
        $field = $this->resolveFieldSchema();
        $type = $request->query('type','monthly');
        $year = (int) $request->query('year', (int) date('Y'));
        $month = (int) $request->query('month', (int) date('n'));
        $date = $request->query('date');
        if ($type === 'daily' && $date) {
            $ts = strtotime($date);
            if ($ts !== false) {
                $year = (int) date('Y',$ts);
                $month = (int) date('n',$ts);
            }
        }
        $summary = ['income' => 0,'expense' => 0];
        $incomeDetails = [];
        $expenseDetails = [];
        if ($pay && $pay['table'] && $pay['amountCol']) {
            $paymentTable = $pay['table'];
            $amountColName = $pay['amountCol'];
            $statusColName = $pay['statusCol'] ?: 'status';
            $paidAtColName = $pay['paidAtCol'] ?: 'paid_at';
            $bookingCol = $pay['bookingCol'];
            $amountCol = $paymentTable.'.'.$amountColName;
            $statusCol = $statusColName ? $paymentTable.'.'.$statusColName : null;
            $paidAtCol = $paidAtColName ? $paymentTable.'.'.$paidAtColName : null;
            $statusPaidValues = ['paid','success','lunas','selesai'];
            $basePay = DB::table($paymentTable)->whereNotNull($amountCol);
            if ($statusCol) {
                $basePay = $basePay->whereIn($statusCol,$statusPaidValues);
            }
            if ($paidAtCol) {
                $qIncome = clone $basePay;
                if ($type === 'daily' && $date) {
                    $qIncome = $qIncome->whereDate($paidAtCol,$date);
                } elseif ($type === 'yearly') {
                    $qIncome = $qIncome->whereYear($paidAtCol,$year);
                } else {
                    $qIncome = $qIncome->whereYear($paidAtCol,$year)->whereMonth($paidAtCol,$month);
                }
                $income = $qIncome->sum($amountCol);
                $summary['income'] = (float)$income;
            }
            if ($bookingCol && $book && $book['table'] && $book['fieldCol'] && $field && $field['table'] && $paidAtCol) {
                $bookingTable = $book['table'];
                $fieldTable = $field['table'];
                $bookPk = $book['pk'];
                $bookFieldCol = $book['fieldCol'];
                $bookStartCol = $book['startCol'];
                $bookEndCol = $book['endCol'];
                $fieldPk = $field['pk'];
                $fieldNameCol = $field['nameCol'];
                $qDetail = (clone $basePay)
                    ->join($bookingTable, $bookingTable.'.'.$bookPk, '=', $paymentTable.'.'.$bookingCol)
                    ->join($fieldTable, $fieldTable.'.'.$fieldPk, '=', $bookingTable.'.'.$bookFieldCol);
                if ($type === 'daily' && $date) {
                    $qDetail = $qDetail->whereDate($paidAtCol,$date);
                } elseif ($type === 'yearly') {
                    $qDetail = $qDetail->whereYear($paidAtCol,$year);
                } else {
                    $qDetail = $qDetail->whereYear($paidAtCol,$year)->whereMonth($paidAtCol,$month);
                }
                $paidRows = $qDetail
                    ->select(
                        $fieldTable.'.'.$fieldNameCol.' as fieldname',
                        $bookingTable.'.'.$bookStartCol.' as time_start',
                        $bookingTable.'.'.$bookEndCol.' as time_end',
                        $paymentTable.'.'.$amountColName.' as amount'
                    )
                    ->get();
                $group = [];
                $parseTime = function($t) {
                    if (!$t) return null;
                    $parts = explode(':',$t);
                    if (count($parts) < 2) return null;
                    return ((int)$parts[0]) * 60 + ((int)$parts[1]);
                };
                foreach ($paidRows as $row) {
                    $name = $row->fieldname ?: 'Tanpa Nama';
                    $mStart = $parseTime($row->time_start ?? '');
                    $mEnd = $parseTime($row->time_end ?? '');
                    $minutes = 0;
                    if ($mStart !== null && $mEnd !== null && $mEnd > $mStart) {
                        $minutes = $mEnd - $mStart;
                    }
                    $hours = $minutes / 60;
                    if (!isset($group[$name])) {
                        $group[$name] = [
                            'fieldname' => $name,
                            'hours' => 0.0,
                            'amount' => 0.0,
                        ];
                    }
                    $group[$name]['hours'] += $hours;
                    $group[$name]['amount'] += (float)$row->amount;
                }
                $incomeDetails = array_values($group);
            }
        }
        if ($exp && $exp['table'] && $exp['amountCol']) {
            $expTable = $exp['table'];
            $amountCol = $exp['amountCol'];
            $dateCol = $exp['dateCol'];
            $descCol = $exp['descCol'];
            $queryExp = DB::table($expTable);
            if ($dateCol) {
                if ($type === 'daily' && $date) {
                    $queryExp = $queryExp->whereDate($dateCol,$date);
                } elseif ($type === 'yearly') {
                    $queryExp = $queryExp->whereYear($dateCol,$year);
                } else {
                    $queryExp = $queryExp->whereYear($dateCol,$year)->whereMonth($dateCol,$month);
                }
                $queryExp = $queryExp->orderBy($dateCol,'asc');
            }
            $rowsExp = $queryExp->get();
            $totalExp = 0;
            $daysInMonth = cal_days_in_month(CAL_GREGORIAN,$month,$year);
            foreach ($rowsExp as $row) {
                $baseAmt = isset($row->$amountCol) ? (float)$row->$amountCol : 0;
                if ($type === 'daily' && $daysInMonth > 0) {
                    $amt = $baseAmt / $daysInMonth;
                } elseif ($type === 'yearly') {
                    $amt = $baseAmt * 12;
                } else {
                    $amt = $baseAmt;
                }
                $totalExp += $amt;
                $displayDate = null;
                if ($dateCol) {
                    $displayDate = $row->$dateCol ?? null;
                } else {
                    if ($type === 'daily' && $date) {
                        $displayDate = $date;
                    } elseif ($type === 'monthly') {
                        $displayDate = sprintf('%04d-%02d-01',$year,$month);
                    }
                }
                $expenseDetails[] = [
                    'date' => $displayDate,
                    'desc' => $descCol ? ($row->$descCol ?? '') : '',
                    'amount' => $amt,
                ];
            }
            $summary['expense'] = $totalExp;
        }
        $mode = $request->query('mode');
        if ($mode === 'pdf') {
            $html = view('superadmin.laporan-keuangan-cetak',[
                'system' => $system,
                'type' => $type,
                'year' => $year,
                'month' => $month,
                'date' => $date,
                'summary' => $summary,
                'incomeDetails' => $incomeDetails,
                'expenseDetails' => $expenseDetails,
                'forPdf' => true,
            ])->render();
            $suffix = $type === 'daily' && $date ? $date : ($type === 'yearly' ? $year : ($year.'-'.$month));
            $filename = 'laporan-keuangan-'.$type.'-'.$suffix.'.pdf';
            return Pdf::loadHTML($html)->download($filename);
        }
        echo view('all.header');
        echo view('superadmin.laporan-keuangan-cetak',[
            'system' => $system,
            'type' => $type,
            'year' => $year,
            'month' => $month,
            'date' => $date,
            'summary' => $summary,
            'incomeDetails' => $incomeDetails,
            'expenseDetails' => $expenseDetails,
            'forPdf' => false,
        ]);
        echo view('all.footer');
    }

    public function exportLapangan(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'admin' && $roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk admin dan superadmin');
        }
        $field = $this->resolveFieldSchema();
        $cat = $this->resolveCategorySchema();
        $query = DB::table($field['table']);
        if ($cat && $field['categoryCol'] && $cat['idCol']) {
            $query = $query->leftJoin($cat['table'], $cat['table'].'.'.$cat['idCol'], '=', $field['table'].'.'.$field['categoryCol']);
        }
        $select = [];
        $select[] = $field['table'].'.'.$field['pk'].' as fieldid';
        if ($field['nameCol']) $select[] = $field['table'].'.'.$field['nameCol'].' as fieldname';
        if ($field['descCol']) $select[] = $field['table'].'.'.$field['descCol'].' as description';
        if ($field['priceCol']) $select[] = $field['table'].'.'.$field['priceCol'].' as priceperhour';
        if ($field['sizeCol']) $select[] = $field['table'].'.'.$field['sizeCol'].' as size';
        if ($field['locationCol']) $select[] = $field['table'].'.'.$field['locationCol'].' as location';
        if ($field['stockCol']) $select[] = $field['table'].'.'.$field['stockCol'].' as stock';
        if ($field['pictureCol']) $select[] = $field['table'].'.'.$field['pictureCol'].' as picture';
        if ($cat && $cat['nameCol'] && $field['categoryCol']) {
            $select[] = $cat['table'].'.'.$cat['nameCol'].' as categoryname';
        } elseif ($field['categoryCol']) {
            $select[] = $field['table'].'.'.$field['categoryCol'].' as categoryid';
        }
        $rows = $query->select($select)->get();
        $scheduleInfo = [];
        $sch = $this->resolveScheduleSchema();
        if ($sch && $sch['table'] && $sch['fieldCol']) {
            $fieldIds = $rows->pluck('fieldid')->filter()->unique()->values();
            if ($fieldIds->count() > 0) {
                $scheduleTable = $sch['table'];
                $fieldCol = $sch['fieldCol'] ?: 'fieldid';
                $priceCol = $sch['priceCol'];
                $openCol = $sch['openCol'];
                $closeCol = $sch['closeCol'];
                $dayCol = $sch['dayCol'];
                $schedules = DB::table($scheduleTable)
                    ->whereIn(DB::raw($fieldCol), $fieldIds)
                    ->get();
                $grouped = collect($schedules)->groupBy($fieldCol);
                foreach ($grouped as $fid => $items) {
                    $info = [
                        'schedule_min_price' => null,
                        'schedule_open' => null,
                        'schedule_close' => null,
                        'days' => [],
                    ];
                    if ($priceCol) {
                        $info['schedule_min_price'] = $items->filter(function($it) use ($priceCol){ return isset($it->$priceCol); })
                                                            ->min($priceCol);
                    }
                    if ($openCol) {
                        $info['schedule_open'] = $items->filter(function($it) use ($openCol){ return isset($it->$openCol); })
                                                        ->min($openCol);
                    }
                    if ($closeCol) {
                        $info['schedule_close'] = $items->filter(function($it) use ($closeCol){ return isset($it->$closeCol); })
                                                         ->max($closeCol);
                    }
                    if ($dayCol) {
                        $eng = ['sunday','monday','tuesday','wednesday','thursday','friday','saturday'];
                        $ind = ['minggu','senin','selasa','rabu','kamis','jumat','sabtu'];
                        $engShort = ['sun','mon','tue','wed','thu','fri','sat'];
                        for ($di = 0; $di < 7; $di++) {
                            $dayItems = $items->filter(function($it) use ($dayCol,$di,$eng,$engShort,$ind){
                                if (!isset($it->$dayCol)) return false;
                                $v = $it->$dayCol;
                                if (is_numeric($v)) {
                                    $vn = (int) $v;
                                    $norm = $vn === 7 ? 0 : $vn;
                                    return $norm === $di;
                                }
                                $vs = strtolower(trim((string)$v));
                                if ($vs === 'weekday') return $di >= 1 && $di <= 5;
                                if ($vs === 'weekend') return $di === 0 || $di === 6;
                                $idx = array_search($vs,$eng,true);
                                if ($idx === false) $idx = array_search($vs,$engShort,true);
                                if ($idx === false) $idx = array_search($vs,$ind,true);
                                if ($idx === false) return false;
                                return $idx === $di;
                            });
                            if ($dayItems->count() > 0) {
                                $op = $openCol ? $dayItems->min($openCol) : null;
                                $cl = $closeCol ? $dayItems->max($closeCol) : null;
                                $pr = $priceCol ? $dayItems->min($priceCol) : null;
                                $info['days'][$di] = [
                                    'open' => $op,
                                    'close' => $cl,
                                    'price' => $pr,
                                ];
                            }
                        }
                    }
                    $scheduleInfo[$fid] = $info;
                }
            }
        }
        $exportData = [];
        $header = ['fieldid','fieldname','description','priceperhour','size','location','stock','category','picture','schedule_min_price','schedule_open','schedule_close'];
        for ($di = 0; $di < 7; $di++) {
            $header[] = 'schedule_open_'.$di;
            $header[] = 'schedule_close_'.$di;
            $header[] = 'schedule_price_'.$di;
        }
        $exportData[] = $header;
        foreach ($rows as $row) {
            $categoryValue = null;
            if (isset($row->categoryname)) {
                $categoryValue = $row->categoryname;
            } elseif (isset($row->categoryid)) {
                $categoryValue = $row->categoryid;
            }
            $pictureValue = isset($row->picture) ? $row->picture : null;
            $fid = isset($row->fieldid) ? $row->fieldid : null;
            $sInfo = [
                'schedule_min_price' => null,
                'schedule_open' => null,
                'schedule_close' => null,
                'days' => [],
            ];
            if ($fid !== null && isset($scheduleInfo[$fid])) {
                $sInfo = $scheduleInfo[$fid];
            }
            $baseRow = [
                isset($row->fieldid) ? $row->fieldid : null,
                isset($row->fieldname) ? $row->fieldname : null,
                isset($row->description) ? $row->description : null,
                isset($row->priceperhour) ? $row->priceperhour : null,
                isset($row->size) ? $row->size : null,
                isset($row->location) ? $row->location : null,
                isset($row->stock) ? $row->stock : null,
                $categoryValue,
                $pictureValue,
                $sInfo['schedule_min_price'],
                $sInfo['schedule_open'],
                $sInfo['schedule_close'],
            ];
            for ($di = 0; $di < 7; $di++) {
                $dayOpen = null;
                $dayClose = null;
                $dayPrice = null;
                if (isset($sInfo['days'][$di])) {
                    $dayOpen = $sInfo['days'][$di]['open'];
                    $dayClose = $sInfo['days'][$di]['close'];
                    $dayPrice = $sInfo['days'][$di]['price'];
                }
                $baseRow[] = $dayOpen;
                $baseRow[] = $dayClose;
                $baseRow[] = $dayPrice;
            }
            $exportData[] = $baseRow;
        }
        $export = new class($exportData) implements FromArray, WithStyles {
            private $data;
            public function __construct(array $data){
                $this->data = $data;
            }
            public function array(): array {
                return $this->data;
            }
            public function styles(Worksheet $sheet): array {
                return [
                    1 => ['font' => ['bold' => true]],
                ];
            }
        };
        $fileName = 'lapangan_'.date('Ymd_His').'.xlsx';
        $this->logActivity('field_export','Export data lapangan');
        return Excel::download($export,$fileName);
    }

    public function importLapangan(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'admin' && $roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk admin dan superadmin');
        }
        $request->validate([
            'lapangan_file' => 'required|file|mimes:csv,txt,xlsx,xls',
        ]);
        $file = $request->file('lapangan_file');
        if (!$file || !$file->isValid()) {
            return redirect('/lapangan')->with('error','File tidak valid');
        }
        $path = $file->getRealPath();
        try {
            $spreadsheet = IOFactory::load($path);
        } catch (\Throwable $e) {
            return redirect('/lapangan')->with('error','Gagal membaca file');
        }
        $sheet = $spreadsheet->getActiveSheet();
        $allRows = $sheet->toArray(null,true,true,false);
        if (!$allRows || count($allRows) === 0) {
            return redirect('/lapangan')->with('error','Header file kosong');
        }
        $header = array_shift($allRows);
        $normalized = [];
        foreach ($header as $idx => $col) {
            $normalized[$idx] = strtolower(trim($col));
        }
        $map = [
            'pk' => null,
            'fieldname' => null,
            'description' => null,
            'priceperhour' => null,
            'size' => null,
            'location' => null,
            'stock' => null,
            'categoryname' => null,
            'categoryid' => null,
            'picture' => null,
        ];
        $scheduleSummaryCols = [
            'price' => null,
            'open' => null,
            'close' => null,
        ];
        $scheduleOpenCols = [];
        $scheduleCloseCols = [];
        $schedulePriceCols = [];
        foreach ($normalized as $idx => $name) {
            if (in_array($name,['fieldid','id','field_id'],true)) {
                $map['pk'] = $idx;
            } elseif (in_array($name,['fieldname','nama_lapangan','nama','name'],true)) {
                $map['fieldname'] = $idx;
            } elseif (in_array($name,['description','deskripsi'],true)) {
                $map['description'] = $idx;
            } elseif (in_array($name,['priceperhour','harga','harga_per_jam','price'],true)) {
                $map['priceperhour'] = $idx;
            } elseif (in_array($name,['size','ukuran'],true)) {
                $map['size'] = $idx;
            } elseif (in_array($name,['location','lokasi','address','alamat'],true)) {
                $map['location'] = $idx;
            } elseif (in_array($name,['stock','stok','quantity','qty'],true)) {
                $map['stock'] = $idx;
            } elseif (in_array($name,['categoryname','kategori','category'],true)) {
                $map['categoryname'] = $idx;
            } elseif (in_array($name,['categoryid','category_id'],true)) {
                $map['categoryid'] = $idx;
            } elseif (in_array($name,['picture','image','photo','thumbnail'],true)) {
                $map['picture'] = $idx;
            } elseif ($name === 'schedule_min_price' || $name === 'schedule_price') {
                $scheduleSummaryCols['price'] = $idx;
            } elseif ($name === 'schedule_open') {
                $scheduleSummaryCols['open'] = $idx;
            } elseif ($name === 'schedule_close') {
                $scheduleSummaryCols['close'] = $idx;
            } elseif (preg_match('/^schedule_open_(\d+)$/',$name,$m)) {
                $d = (int)$m[1];
                $scheduleOpenCols[$d] = $idx;
            } elseif (preg_match('/^schedule_close_(\d+)$/',$name,$m)) {
                $d = (int)$m[1];
                $scheduleCloseCols[$d] = $idx;
            } elseif (preg_match('/^schedule_price_(\d+)$/',$name,$m)) {
                $d = (int)$m[1];
                $schedulePriceCols[$d] = $idx;
            }
        }
        if ($map['fieldname'] === null) {
            return redirect('/lapangan')->with('error','Kolom nama lapangan tidak ditemukan pada file');
        }
        $field = $this->resolveFieldSchema();
        $cat = $this->resolveCategorySchema();
        $categoryIdByName = [];
        if ($cat && $cat['nameCol'] && $cat['idCol']) {
            $catRows = DB::table($cat['table'])->get();
            foreach ($catRows as $c) {
                if (isset($c->{$cat['nameCol']})) {
                    $key = strtolower(trim((string)$c->{$cat['nameCol']}));
                    $categoryIdByName[$key] = $c->{$cat['idCol']};
                }
            }
        }
        $sch = $this->resolveScheduleSchema();
        $scheduleTable = null;
        $scheduleFieldCol = null;
        $schedulePriceCol = null;
        $scheduleOpenCol = null;
        $scheduleCloseCol = null;
        $scheduleDayCol = null;
        if ($sch && $sch['table'] && $sch['fieldCol']) {
            $scheduleTable = $sch['table'];
            $scheduleFieldCol = $sch['fieldCol'];
            $schedulePriceCol = $sch['priceCol'];
            $scheduleOpenCol = $sch['openCol'];
            $scheduleCloseCol = $sch['closeCol'];
            $scheduleDayCol = $sch['dayCol'];
        }
        $hasScheduleColumns = $scheduleSummaryCols['price'] !== null
                            || $scheduleSummaryCols['open'] !== null
                            || $scheduleSummaryCols['close'] !== null
                            || !empty($scheduleOpenCols)
                            || !empty($scheduleCloseCols)
                            || !empty($schedulePriceCols);
        $inserted = 0;
        foreach ($allRows as $row) {
            $row = array_values($row);
            $allEmpty = true;
            foreach ($row as $v) {
                if (trim((string)$v) !== '') {
                    $allEmpty = false;
                    break;
                }
            }
            if ($allEmpty) {
                continue;
            }
            $data = [];
            $pkValue = null;
            if ($map['pk'] !== null && isset($row[$map['pk']])) {
                $rawPk = trim((string)$row[$map['pk']]);
                if ($rawPk !== '' && is_numeric($rawPk)) {
                    $pkValue = (int)$rawPk;
                }
            }
            $schedulePerDay = [];
            $hasScheduleData = false;
            for ($di = 0; $di < 7; $di++) {
                $op = null;
                $cl = null;
                $pr = null;
                if (isset($scheduleOpenCols[$di]) && isset($row[$scheduleOpenCols[$di]])) {
                    $op = trim((string)$row[$scheduleOpenCols[$di]]);
                }
                if (isset($scheduleCloseCols[$di]) && isset($row[$scheduleCloseCols[$di]])) {
                    $cl = trim((string)$row[$scheduleCloseCols[$di]]);
                }
                if (isset($schedulePriceCols[$di]) && isset($row[$schedulePriceCols[$di]])) {
                    $prRaw = trim((string)$row[$schedulePriceCols[$di]]);
                    if ($prRaw !== '') {
                        $prVal = str_replace(['.',' '],'',$prRaw);
                        $prVal = str_replace(',','.',$prVal);
                        if (is_numeric($prVal)) {
                            $pr = $prVal;
                        }
                    }
                }
                if (($op !== null && $op !== '') || ($cl !== null && $cl !== '') || $pr !== null) {
                    $hasScheduleData = true;
                    $schedulePerDay[$di] = [
                        'open' => $op,
                        'close' => $cl,
                        'price' => $pr,
                    ];
                }
            }
            $scheduleSummary = [
                'open' => null,
                'close' => null,
                'price' => null,
            ];
            if ($scheduleSummaryCols['open'] !== null && isset($row[$scheduleSummaryCols['open']])) {
                $val = trim((string)$row[$scheduleSummaryCols['open']]);
                if ($val !== '') {
                    $scheduleSummary['open'] = $val;
                }
            }
            if ($scheduleSummaryCols['close'] !== null && isset($row[$scheduleSummaryCols['close']])) {
                $val = trim((string)$row[$scheduleSummaryCols['close']]);
                if ($val !== '') {
                    $scheduleSummary['close'] = $val;
                }
            }
            if ($scheduleSummaryCols['price'] !== null && isset($row[$scheduleSummaryCols['price']])) {
                $prRaw = trim((string)$row[$scheduleSummaryCols['price']]);
                if ($prRaw !== '') {
                    $prVal = str_replace(['.',' '],'',$prRaw);
                    $prVal = str_replace(',','.',$prVal);
                    if (is_numeric($prVal)) {
                        $scheduleSummary['price'] = $prVal;
                    }
                }
            }
            $name = null;
            if ($map['fieldname'] !== null && isset($row[$map['fieldname']])) {
                $name = trim((string)$row[$map['fieldname']]);
                if ($name !== '' && $field['nameCol']) {
                    $data[$field['nameCol']] = $name;
                }
            }
            if (!$name) {
                continue;
            }
            if ($map['description'] !== null && isset($row[$map['description']]) && $field['descCol']) {
                $data[$field['descCol']] = $row[$map['description']];
            }
            if ($map['priceperhour'] !== null && isset($row[$map['priceperhour']]) && $field['priceCol']) {
                $val = str_replace(['.',' '],'',(string)$row[$map['priceperhour']]);
                $val = str_replace(',','.',$val);
                if (is_numeric($val)) {
                    $data[$field['priceCol']] = $val;
                }
            }
            if ($map['size'] !== null && isset($row[$map['size']]) && $field['sizeCol']) {
                $data[$field['sizeCol']] = $row[$map['size']];
            }
            if ($map['location'] !== null && isset($row[$map['location']]) && $field['locationCol']) {
                $data[$field['locationCol']] = $row[$map['location']];
            }
            if ($map['stock'] !== null && isset($row[$map['stock']]) && $field['stockCol']) {
                $stokRaw = trim((string)$row[$map['stock']]);
                if ($stokRaw !== '' && is_numeric($stokRaw)) {
                    $data[$field['stockCol']] = (int)$stokRaw;
                }
            }
            $categoryId = null;
            if ($map['categoryid'] !== null && isset($row[$map['categoryid']])) {
                $raw = trim((string)$row[$map['categoryid']]);
                if ($raw !== '' && is_numeric($raw)) {
                    $categoryId = (int)$raw;
                }
            } elseif ($map['categoryname'] !== null && isset($row[$map['categoryname']])) {
                $rawName = strtolower(trim((string)$row[$map['categoryname']]));
                if ($rawName !== '' && isset($categoryIdByName[$rawName])) {
                    $categoryId = $categoryIdByName[$rawName];
                }
            }
            if ($categoryId !== null && $field['categoryCol']) {
                $data[$field['categoryCol']] = $categoryId;
            }
            if ($map['picture'] !== null && isset($row[$map['picture']]) && $field['pictureCol']) {
                $data[$field['pictureCol']] = trim((string)$row[$map['picture']]);
            }
            if ($field['pictureCol'] && in_array($field['pictureCol'],$field['cols'],true) && !array_key_exists($field['pictureCol'],$data)) {
                $data[$field['pictureCol']] = '';
            }
            if (empty($data)) {
                continue;
            }
            $now = now();
            $fieldIdVal = null;
            if ($pkValue !== null) {
                $exists = DB::table($field['table'])->where($field['pk'],$pkValue)->first();
                if ($exists) {
                    if (in_array('updated_at',$field['cols'],true)) {
                        $data['updated_at'] = $now;
                    }
                    DB::table($field['table'])
                        ->where($field['pk'],$pkValue)
                        ->update($data);
                    $fieldIdVal = $pkValue;
                } else {
                    $data[$field['pk']] = $pkValue;
                    if (in_array('created_at',$field['cols'],true)) {
                        $data['created_at'] = $now;
                    }
                    if (in_array('updated_at',$field['cols'],true)) {
                        $data['updated_at'] = $now;
                    }
                    DB::table($field['table'])->insert($data);
                    $fieldIdVal = $pkValue;
                }
            } else {
                if (in_array('created_at',$field['cols'],true)) {
                    $data['created_at'] = $now;
                }
                if (in_array('updated_at',$field['cols'],true)) {
                    $data['updated_at'] = $now;
                }
                $fieldIdVal = DB::table($field['table'])->insertGetId($data);
            }
            $inserted++;
            if ($scheduleTable && $scheduleFieldCol && $fieldIdVal !== null && $hasScheduleColumns && $hasScheduleData) {
                DB::table($scheduleTable)->where($scheduleFieldCol,$fieldIdVal)->delete();
                if ($scheduleDayCol) {
                    foreach ($schedulePerDay as $di => $info) {
                        $payload = [$scheduleFieldCol => $fieldIdVal];
                        $payload[$scheduleDayCol] = $di;
                        if ($scheduleOpenCol && $info['open'] !== null && $info['open'] !== '') {
                            $payload[$scheduleOpenCol] = $info['open'];
                        }
                        if ($scheduleCloseCol && $info['close'] !== null && $info['close'] !== '') {
                            $payload[$scheduleCloseCol] = $info['close'];
                        }
                        if ($schedulePriceCol && $info['price'] !== null) {
                            $payload[$schedulePriceCol] = $info['price'];
                        }
                        if (count($payload) > 1) {
                            DB::table($scheduleTable)->insert($payload);
                        }
                    }
                } else {
                    $payload = [$scheduleFieldCol => $fieldIdVal];
                    $openVal = $scheduleSummary['open'];
                    $closeVal = $scheduleSummary['close'];
                    $priceVal = $scheduleSummary['price'];
                    if ($openVal === null || $openVal === '') {
                        foreach ($schedulePerDay as $info) {
                            if ($info['open'] !== null && $info['open'] !== '') {
                                $openVal = $info['open'];
                                break;
                            }
                        }
                    }
                    if ($closeVal === null || $closeVal === '') {
                        foreach ($schedulePerDay as $info) {
                            if ($info['close'] !== null && $info['close'] !== '') {
                                $closeVal = $info['close'];
                                break;
                            }
                        }
                    }
                    if ($priceVal === null) {
                        foreach ($schedulePerDay as $info) {
                            if ($info['price'] !== null) {
                                $priceVal = $info['price'];
                                break;
                            }
                        }
                    }
                    if ($scheduleOpenCol && $openVal !== null && $openVal !== '') {
                        $payload[$scheduleOpenCol] = $openVal;
                    }
                    if ($scheduleCloseCol && $closeVal !== null && $closeVal !== '') {
                        $payload[$scheduleCloseCol] = $closeVal;
                    }
                    if ($schedulePriceCol && $priceVal !== null) {
                        $payload[$schedulePriceCol] = $priceVal;
                    }
                    if (count($payload) > 1) {
                        DB::table($scheduleTable)->insert($payload);
                    }
                }
            }
        }
        if ($inserted === 0) {
            return redirect('/lapangan')->with('error','Tidak ada data lapangan yang berhasil diimport');
        }
        $this->logActivity('field_import','Import data lapangan jumlah: '.$inserted);
        return redirect('/lapangan')->with('success','Berhasil import '.$inserted.' data lapangan');
    }

    public function createField(Request $request){
        $request->validate([
            'fieldname' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priceperhour' => 'nullable|numeric|min:0',
            'size' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'categoryid' => 'required|integer',
            'stock' => 'required|integer|min:0',
            'picture' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'schedule_open' => 'nullable|string',
            'schedule_close' => 'nullable|string',
            'schedule_price' => 'nullable|numeric|min:0',
        ]);
        $field = $this->resolveFieldSchema();
        $picturePath = null;
        if ($request->hasFile('picture')) {
            $picturePath = $request->file('picture')->store('uploads', 'public');
        }
        $data = [];
        if ($field['nameCol']) $data[$field['nameCol']] = $request->fieldname;
        if ($field['descCol']) $data[$field['descCol']] = $request->description;
        if ($field['priceCol'] && $request->filled('priceperhour')) $data[$field['priceCol']] = $request->priceperhour;
        if ($field['sizeCol']) $data[$field['sizeCol']] = $request->size;
        if ($field['categoryCol']) $data[$field['categoryCol']] = $request->categoryid;
        if ($field['stockCol']) $data[$field['stockCol']] = $request->stock;
        if ($field['pictureCol']) $data[$field['pictureCol']] = $picturePath;
        if ($field['locationCol']) $data[$field['locationCol']] = $request->location;
        $newId = DB::table($field['table'])->insertGetId($data);

        $sch = $this->resolveScheduleSchema();
        if ($sch) {
            $scheduleTable = $sch['table'];
            $fieldCol = $sch['fieldCol'];
            $priceCol = $sch['priceCol'];
            $openCol = $sch['openCol'];
            $closeCol = $sch['closeCol'];
            $dayCol = $sch['dayCol'];
            $hasWeekly = false;
            for ($di=0;$di<7;$di++){
                $op = $request->input('schedule_open_'.$di);
                $cl = $request->input('schedule_close_'.$di);
                $pr = $request->input('schedule_price_'.$di);
                if ($op || $cl || $pr) { $hasWeekly = true; break; }
            }
            if ($fieldCol) {
                if ($hasWeekly && $dayCol) {
                    for ($di=0;$di<7;$di++){
                        $op = $request->input('schedule_open_'.$di);
                        $cl = $request->input('schedule_close_'.$di);
                        $pr = $request->input('schedule_price_'.$di);
                        if (!($op && $cl)) continue;
                        $payload = [$fieldCol => $newId];
                        if ($dayCol) $payload[$dayCol] = $di;
                        if ($priceCol) $payload[$priceCol] = $pr;
                        if ($openCol) $payload[$openCol] = $op;
                        if ($closeCol) $payload[$closeCol] = $cl;
                        DB::table($scheduleTable)->insert($payload);
                    }
                } elseif ($request->filled('schedule_open') || $request->filled('schedule_close') || $request->filled('schedule_price')) {
                    if (!($request->filled('schedule_open') && $request->filled('schedule_close'))) {
                        return redirect('/lapangan')->with('error','Mohon isi jam buka dan tutup untuk jadwal');
                    }
                    if ($dayCol) {
                        for ($di=0;$di<7;$di++){
                            $payload = [$fieldCol => $newId];
                            $payload[$dayCol] = $di;
                            if ($priceCol) $payload[$priceCol] = $request->input('schedule_price');
                            if ($openCol) $payload[$openCol] = $request->input('schedule_open');
                            if ($closeCol) $payload[$closeCol] = $request->input('schedule_close');
                            DB::table($scheduleTable)->insert($payload);
                        }
                    } else {
                        $insert = [$fieldCol => $newId];
                        if ($priceCol) $insert[$priceCol] = $request->input('schedule_price');
                        if ($openCol) $insert[$openCol] = $request->input('schedule_open');
                        if ($closeCol) $insert[$closeCol] = $request->input('schedule_close');
                        DB::table($scheduleTable)->insert($insert);
                    }
                }
            }
        }
        $this->logActivity('field_create','Tambah lapangan ID: '.$newId);
        return redirect('/lapangan')->with('success','Data lapangan berhasil ditambahkan');
    }

    public function updateField(Request $request, $id){
        $field = $this->resolveFieldSchema();
        $old = DB::table($field['table'])->where($field['pk'],$id)->first();
        if(!$old){
            return redirect('/lapangan')->with('error','Data tidak ditemukan');
        }
        $request->validate([
            'fieldname' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priceperhour' => 'nullable|numeric|min:0',
            'size' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'categoryid' => 'required|integer',
            'stock' => 'required|integer|min:0',
            'picture' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'schedule_open' => 'nullable|string',
            'schedule_close' => 'nullable|string',
            'schedule_price' => 'nullable|numeric|min:0',
        ]);
        try {
            $this->ensureRecycleBinTable();
            $summary = '';
            $oldName = null;
            $newName = $request->fieldname;
            if ($field['nameCol'] && isset($old->{$field['nameCol']})) {
                $oldName = $old->{$field['nameCol']};
            } elseif (isset($old->fieldname)) {
                $oldName = $old->fieldname;
            }
            $changes = [];
            if ($oldName !== null && $newName !== null && $oldName !== $newName) {
                $changes[] = 'Nama lapangan diubah dari "'.$oldName.'" menjadi "'.$newName.'"';
            }
            $oldLoc = $field['locationCol'] && isset($old->{$field['locationCol']}) ? $old->{$field['locationCol']} : null;
            $newLoc = $request->location;
            if ($oldLoc !== null && $newLoc !== null && $oldLoc !== $newLoc) {
                $changes[] = 'Lokasi diubah dari "'.$oldLoc.'" menjadi "'.$newLoc.'"';
            }
            $oldSize = $field['sizeCol'] && isset($old->{$field['sizeCol']}) ? $old->{$field['sizeCol']} : null;
            $newSize = $request->size;
            if ($oldSize !== null && $newSize !== null && $oldSize !== $newSize) {
                $changes[] = 'Ukuran diubah dari "'.$oldSize.'" menjadi "'.$newSize.'"';
            }
            $oldPrice = $field['priceCol'] && isset($old->{$field['priceCol']}) ? $old->{$field['priceCol']} : null;
            $newPrice = $request->filled('priceperhour') ? $request->priceperhour : null;
            if ($oldPrice !== null && $newPrice !== null && (float)$oldPrice !== (float)$newPrice) {
                $changes[] = 'Harga/jam diubah dari '.$oldPrice.' menjadi '.$newPrice;
            }
            $oldStock = $field['stockCol'] && isset($old->{$field['stockCol']}) ? $old->{$field['stockCol']} : null;
            $newStock = $request->stock;
            if ($oldStock !== null && $newStock !== null && (int)$oldStock !== (int)$newStock) {
                $changes[] = 'Stok diubah dari '.$oldStock.' menjadi '.$newStock;
            }
            if (count($changes) > 0) {
                $summary = implode('; ', $changes);
            } elseif ($oldName !== null) {
                $summary = 'Perubahan data lapangan "'.$oldName.'"';
            } else {
                $summary = 'Perubahan data lapangan ID '.$id;
            }
            $snapshot = [
                'field' => (array)$old,
            ];
            $schSnap = $this->resolveScheduleSchema();
            if ($schSnap && $schSnap['fieldCol']) {
                $schedules = DB::table($schSnap['table'])->where($schSnap['fieldCol'],$id)->get();
                $snapshot['schedules'] = $schedules->map(function($r){ return (array)$r; })->toArray();
            }
            DB::table('recycle_bin')->insert([
                'type' => 'field',
                'action' => 'edit',
                'original_id' => $id,
                'deleted_by' => session('userid'),
                'deleted_ip' => $request->ip(),
                'deleted_at' => now(),
                'summary' => $summary,
                'payload' => json_encode($snapshot),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $picturePath = $field['pictureCol'] && isset($old->{$field['pictureCol']}) ? $old->{$field['pictureCol']} : null;
            if ($request->hasFile('picture')) {
                if ($picturePath) {
                    Storage::delete('public/' . $picturePath);
                }
                $picturePath = $request->file('picture')->store('uploads', 'public');
            }
            $data = [];
            if ($field['nameCol']) $data[$field['nameCol']] = $request->fieldname;
            if ($field['descCol']) $data[$field['descCol']] = $request->description;
            if ($field['priceCol'] && $request->filled('priceperhour')) $data[$field['priceCol']] = $request->priceperhour;
            if ($field['sizeCol']) $data[$field['sizeCol']] = $request->size;
            if ($field['categoryCol']) $data[$field['categoryCol']] = $request->categoryid;
            if ($field['stockCol']) $data[$field['stockCol']] = $request->stock;
            if ($field['pictureCol']) $data[$field['pictureCol']] = $picturePath;
            if ($field['locationCol']) $data[$field['locationCol']] = $request->location;
            DB::table($field['table'])
                ->where($field['pk'],$id)
                ->update($data);

            $sch = $this->resolveScheduleSchema();
            if ($sch) {
                $scheduleTable = $sch['table'];
                $fieldCol = $sch['fieldCol'];
                $priceCol = $sch['priceCol'];
                $openCol = $sch['openCol'];
                $closeCol = $sch['closeCol'];
                $dayCol = $sch['dayCol'];
                $hasWeekly = false;
                for ($di=0;$di<7;$di++){
                    $op = $request->input('schedule_open_'.$di);
                    $cl = $request->input('schedule_close_'.$di);
                    $pr = $request->input('schedule_price_'.$di);
                    if ($op || $cl || $pr) { $hasWeekly = true; break; }
                }
                if ($fieldCol) {
                    if ($hasWeekly && $dayCol) {
                        for ($di=0;$di<7;$di++){
                            $op = $request->input('schedule_open_'.$di);
                            $cl = $request->input('schedule_close_'.$di);
                            $pr = $request->input('schedule_price_'.$di);
                            if (!($op && $cl)) continue;
                            $payload = [];
                            if ($dayCol) $payload[$dayCol] = $di;
                            if ($priceCol) $payload[$priceCol] = $pr;
                            if ($openCol) $payload[$openCol] = $op;
                            if ($closeCol) $payload[$closeCol] = $cl;
                            $exists = DB::table($scheduleTable)->where($fieldCol,$id);
                            if ($dayCol) $exists = $exists->where($dayCol,$di);
                            $existsRow = $exists->first();
                            if ($existsRow) {
                                $upd = DB::table($scheduleTable)->where($fieldCol,$id);
                                if ($dayCol) $upd = $upd->where($dayCol,$di);
                                $upd->update($payload);
                            } else {
                                $payload[$fieldCol] = $id;
                                DB::table($scheduleTable)->insert($payload);
                            }
                        }
                    } elseif ($request->filled('schedule_open') || $request->filled('schedule_close') || $request->filled('schedule_price')) {
                        if (!($request->filled('schedule_open') && $request->filled('schedule_close'))) {
                            return redirect('/lapangan')->with('error','Mohon isi jam buka dan tutup untuk jadwal');
                        }
                        if ($dayCol) {
                            for ($di=0;$di<7;$di++){
                                $payload = [];
                                if ($dayCol) $payload[$dayCol] = $di;
                                if ($priceCol) $payload[$priceCol] = $request->input('schedule_price');
                                if ($openCol) $payload[$openCol] = $request->input('schedule_open');
                                if ($closeCol) $payload[$closeCol] = $request->input('schedule_close');
                                $exists = DB::table($scheduleTable)->where($fieldCol,$id);
                                if ($dayCol) $exists = $exists->where($dayCol,$di);
                                $existsRow = $exists->first();
                                if ($existsRow) {
                                    $upd = DB::table($scheduleTable)->where($fieldCol,$id);
                                    if ($dayCol) $upd = $upd->where($dayCol,$di);
                                    $upd->update($payload);
                                } else {
                                    $payload[$fieldCol] = $id;
                                    DB::table($scheduleTable)->insert($payload);
                                }
                            }
                        } else {
                            $payload = [];
                            if ($priceCol) $payload[$priceCol] = $request->input('schedule_price');
                            if ($openCol) $payload[$openCol] = $request->input('schedule_open');
                            if ($closeCol) $payload[$closeCol] = $request->input('schedule_close');
                            $exists = DB::table($scheduleTable)->where($fieldCol,$id)->first();
                            if ($exists) {
                                DB::table($scheduleTable)->where($fieldCol,$id)->update($payload);
                            } else {
                                $payload[$fieldCol] = $id;
                                DB::table($scheduleTable)->insert($payload);
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->notifyDiscord('Update lapangan gagal', [
                'status' => 'failed',
                'action' => 'field_update',
                'field_id' => $id,
                'user_id' => session('userid'),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);
            return redirect('/lapangan')->with('error','Terjadi kesalahan saat update lapangan');
        }
        $this->logActivity('field_update','Update lapangan ID: '.$id);
        $this->notifyDiscord('Update lapangan berhasil', [
            'status' => 'success',
            'action' => 'field_update',
            'field_id' => $id,
            'user_id' => session('userid'),
            'ip' => $request->ip(),
            'summary' => $summary,
        ]);
        return redirect('/lapangan')->with('success','Data lapangan berhasil diperbarui');
    }

    public function deleteField(Request $request, $id){
        $field = $this->resolveFieldSchema();
        $old = DB::table($field['table'])->where($field['pk'],$id)->first();
        if(!$old){
            return redirect('/lapangan')->with('error','Data tidak ditemukan');
        }
        try {
            $this->ensureRecycleBinTable();
            $summary = '';
            $name = null;
            if (isset($old->{$field['nameCol']})) {
                $name = $old->{$field['nameCol']};
            } elseif (isset($old->fieldname)) {
                $name = $old->fieldname;
            }
            if ($name !== null) {
                $summary = 'Lapangan "'.$name.'" sudah dihapus';
            } else {
                $summary = 'Lapangan ID '.$id.' sudah dihapus';
            }
            $payload = [
                'field' => (array)$old,
            ];
            if ($field['pictureCol'] && isset($old->{$field['pictureCol']}) && $old->{$field['pictureCol']}) {
                Storage::delete('public/' . $old->{$field['pictureCol']});
                $payload['picture_deleted'] = true;
            }
            $sch = $this->resolveScheduleSchema();
            if ($sch && $sch['fieldCol']) {
                $schedules = DB::table($sch['table'])->where($sch['fieldCol'],$id)->get();
                $payload['schedules'] = $schedules->map(function($r){ return (array)$r; })->toArray();
                DB::table($sch['table'])->where($sch['fieldCol'],$id)->delete();
            }
            DB::table('recycle_bin')->insert([
                'type' => 'field',
                'action' => 'delete',
                'original_id' => $id,
                'deleted_by' => session('userid'),
                'deleted_ip' => $request->ip(),
                'deleted_at' => now(),
                'summary' => $summary,
                'payload' => json_encode($payload),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table($field['table'])->where($field['pk'],$id)->delete();
        } catch (\Throwable $e) {
            $this->notifyDiscord('Hapus lapangan gagal', [
                'status' => 'failed',
                'action' => 'field_delete',
                'field_id' => $id,
                'user_id' => session('userid'),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);
            return redirect('/lapangan')->with('error','Terjadi kesalahan saat menghapus data lapangan');
        }
        $this->logActivity('field_delete','Hapus lapangan ID: '.$id);
        $this->notifyDiscord('Hapus lapangan berhasil', [
            'status' => 'success',
            'action' => 'field_delete',
            'field_id' => $id,
            'user_id' => session('userid'),
            'ip' => $request->ip(),
            'summary' => $summary,
        ]);
        return redirect('/lapangan')->with('success','Data lapangan berhasil dihapus');
    }

    public function createBooking(Request $request, $id){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu untuk booking');
        }
        $request->validate([
            'booking_date' => 'required|date',
            'time_start' => 'required',
            'time_end' => 'required',
        ]);
        $start = $request->input('time_start');
        $end = $request->input('time_end');
        $parseTime = function($t) {
            if (!$t) return null;
            $parts = explode(':',$t);
            if (count($parts) < 2) return null;
            return ((int)$parts[0]) * 60 + ((int)$parts[1]);
        };
        $mStart = $parseTime($start);
        $mEnd = $parseTime($end);
        if ($mStart === null || $mEnd === null || $mEnd <= $mStart) {
            return redirect('/lapangan')->with('error','Jam mulai dan jam selesai tidak valid');
        }
        $bookingDate = $request->input('booking_date');
        $todayStr = date('Y-m-d');
        if ($bookingDate < $todayStr) {
            return redirect('/lapangan')->with('error','Tanggal booking sudah lewat');
        }
        if ($bookingDate === $todayStr) {
            $nowMinutes = ((int)date('H')) * 60 + (int)date('i');
            if ($mStart < $nowMinutes) {
                return redirect('/lapangan')->with('error','Jam booking sudah lewat untuk hari ini');
            }
        }
        $fieldSchema = $this->resolveFieldSchema();
        $fieldRow = DB::table($fieldSchema['table'])->where($fieldSchema['pk'],$id)->first();
        if (!$fieldRow) {
            return redirect('/lapangan')->with('error','Lapangan tidak ditemukan');
        }
        $unitPrice = 0;
        $dayOpenMin = null;
        $dayCloseMax = null;
        $sch = $this->resolveScheduleSchema();
        if ($sch && $sch['table'] && $sch['priceCol']) {
            $scheduleTable = $sch['table'];
            $fieldCol = $sch['fieldCol'] ?: 'fieldid';
            $priceCol = $sch['priceCol'];
            $dayCol = $sch['dayCol'];
            $openCol = $sch['openCol'];
            $closeCol = $sch['closeCol'];
            $items = DB::table($scheduleTable)->where($fieldCol,$id)->get();
            if ($items->count() > 0 && $dayCol && $bookingDate) {
                $ts = strtotime($bookingDate);
                $targetW0 = (int) date('w',$ts);
                $targetW1 = $targetW0 === 0 ? 7 : $targetW0;
                $eng = ['sunday','monday','tuesday','wednesday','thursday','friday','saturday'];
                $ind = ['minggu','senin','selasa','rabu','kamis','jumat','sabtu'];
                $engShort = ['sun','mon','tue','wed','thu','fri','sat'];
                $todayItems = $items->filter(function($it) use ($dayCol,$targetW0,$targetW1,$eng,$engShort,$ind){
                    if (!isset($it->$dayCol)) return false;
                    $v = $it->$dayCol;
                    if (is_numeric($v)) {
                        $vn = (int) $v;
                        return $vn === $targetW0 || $vn === $targetW1;
                    }
                    $vs = strtolower(trim((string)$v));
                    if ($vs === 'weekday') return $targetW0 >= 1 && $targetW0 <= 5;
                    if ($vs === 'weekend') return $targetW0 === 0 || $targetW0 === 6;
                    if (in_array($vs,$eng,true) || in_array($vs,$engShort,true) || in_array($vs,$ind,true)) {
                        $idx = array_search($vs,$eng,true);
                        if ($idx === false) $idx = array_search($vs,$engShort,true);
                        if ($idx === false) $idx = array_search($vs,$ind,true);
                        if ($idx === false) return false;
                        return $idx === $targetW0;
                    }
                    return false;
                });
                if ($todayItems->count() > 0) {
                    $unitPrice = (float)$todayItems->min($priceCol);
                    foreach ($todayItems as $it) {
                        if ($openCol && isset($it->$openCol) && $it->$openCol) {
                            $mOpen = $parseTime(substr($it->$openCol,0,5));
                            if ($mOpen !== null) {
                                if ($dayOpenMin === null || $mOpen < $dayOpenMin) {
                                    $dayOpenMin = $mOpen;
                                }
                            }
                        }
                        if ($closeCol && isset($it->$closeCol) && $it->$closeCol) {
                            $mClose = $parseTime(substr($it->$closeCol,0,5));
                            if ($mClose !== null) {
                                if ($dayCloseMax === null || $mClose > $dayCloseMax) {
                                    $dayCloseMax = $mClose;
                                }
                            }
                        }
                    }
                }
            }
        }
        if ($dayOpenMin !== null && $mStart < $dayOpenMin) {
            return redirect('/lapangan')->with('error','Jam booking di luar jam buka lapangan');
        }
        if ($dayCloseMax !== null && $mEnd > $dayCloseMax) {
            return redirect('/lapangan')->with('error','Jam booking di luar jam buka lapangan');
        }
        if ($unitPrice <= 0 && $fieldSchema['priceCol'] && isset($fieldRow->{$fieldSchema['priceCol']})) {
            $unitPrice = (float)$fieldRow->{$fieldSchema['priceCol']};
        }
        $hours = ($mEnd - $mStart) / 60.0;
        if ($hours <= 0) {
            return redirect('/lapangan')->with('error','Durasi booking tidak valid');
        }
        $total = $unitPrice * $hours;
        $book = $this->resolveBookingSchema();
        $bookingDateCol = $book['dateCol'];
        $bookingUserCol = $book['userCol'];
        if ($bookingDateCol && $bookingUserCol) {
            $existingCount = DB::table($book['table'])
                ->where($bookingUserCol,$userId)
                ->where($bookingDateCol,$bookingDate)
                ->count();
            if ($existingCount >= 3) {
                return redirect('/lapangan')->with('error','Maksimal 3 booking lapangan pada tanggal ini, silakan pilih tanggal lain');
            }
        }
        $fieldSchema = $this->resolveFieldSchema();
        $bookingData = [];
        if ($book['userCol']) $bookingData[$book['userCol']] = $userId;
        if ($book['fieldCol']) $bookingData[$book['fieldCol']] = $id;
        if ($book['dateCol']) $bookingData[$book['dateCol']] = $request->input('booking_date');
        if ($book['startCol']) $bookingData[$book['startCol']] = $start;
        if ($book['endCol']) $bookingData[$book['endCol']] = $end;
        if ($book['totalCol']) $bookingData[$book['totalCol']] = $total;
        if ($book['statusCol']) $bookingData[$book['statusCol']] = 'pending_payment';
        $bookingData['created_at'] = now();
        $bookingData['updated_at'] = now();
        $bookingId = DB::table($book['table'])->insertGetId($bookingData);
        if (isset($fieldSchema['stockCol']) && $fieldSchema['stockCol']) {
            DB::table($fieldSchema['table'])
                ->where($fieldSchema['pk'],$id)
                ->decrement($fieldSchema['stockCol'],1);
        }
        $this->logActivity('booking_create','Booking ID: '.$bookingId.' untuk lapangan ID: '.$id);
        return redirect('/pembayaran/'.$bookingId)->with('success','Booking berhasil dibuat, silakan lakukan pembayaran');
    }

    public function paymentList(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $system = DB::table('system')->first();
        $fieldSchema = $this->resolveFieldSchema();
        $fieldTable = $fieldSchema['table'];
        $fieldPk = $fieldSchema['pk'];
        $fieldNameCol = $fieldSchema['nameCol'] ?: 'fieldname';
        $book = $this->resolveBookingSchema();
        $pay = $this->resolvePaymentSchema();
        $bookingTable = $book['table'];
        $bookingPk = $book['pk'];
        $bookingUserCol = $book['userCol'] ?: 'userid';
        $bookingFieldCol = $book['fieldCol'] ?: 'fieldid';
        $paymentTable = $pay ? $pay['table'] : null;
        $paymentBookingCol = $pay ? ($pay['bookingCol'] ?: 'booking_id') : null;
        $paymentStatusCol = $pay ? ($pay['statusCol'] ?: 'status') : null;
        $paymentAmountCol = $pay ? ($pay['amountCol'] ?: 'amount') : null;
        $query = DB::table($bookingTable)
            ->leftJoin($fieldTable, $fieldTable.'.'.$fieldPk, '=', $bookingTable.'.'.$bookingFieldCol);
        if ($paymentTable && $paymentBookingCol) {
            $query = $query->leftJoin($paymentTable, $paymentTable.'.'.$paymentBookingCol, '=', $bookingTable.'.'.$bookingPk);
        }
        $rows = $query
            ->where($bookingTable.'.'.$bookingUserCol,$userId)
            ->select(
                $bookingTable.'.*',
                DB::raw($bookingTable.'.'.$bookingPk.' as booking_route_id'),
                $paymentTable ? DB::raw($paymentTable.'.'.($pay['pk'] ?: 'id').' as payment_id') : DB::raw('null as payment_id'),
                $paymentTable ? DB::raw($paymentTable.'.'.$paymentStatusCol.' as payment_status') : DB::raw("'unpaid' as payment_status"),
                $paymentTable ? DB::raw($paymentTable.'.'.$paymentAmountCol.' as payment_amount') : DB::raw($bookingTable.'.'.($book['totalCol'] ?: 'total_price').' as payment_amount'),
                DB::raw($fieldTable.'.'.$fieldNameCol.' as fieldname')
            )
            ->orderBy($bookingTable.'.created_at','desc')
            ->get();
        $unpaid = [];
        $paid = [];
        foreach ($rows as $row) {
            $status = $row->payment_status ?: 'unpaid';
            if ($status === 'paid') {
                $paid[] = $row;
            } else {
                $unpaid[] = $row;
            }
        }
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('user.pembayaran',[
            'unpaid' => $unpaid,
            'paid' => $paid,
        ]);
        echo view('all.footer');
    }

    public function paymentDetail(Request $request, $bookingId){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $system = DB::table('system')->first();
        $fieldSchema = $this->resolveFieldSchema();
        $fieldTable = $fieldSchema['table'];
        $fieldPk = $fieldSchema['pk'];
        $fieldNameCol = $fieldSchema['nameCol'] ?: 'fieldname';
        $book = $this->resolveBookingSchema();
        $pay = $this->resolvePaymentSchema();
        $bookingTable = $book['table'];
        $bookingPk = $book['pk'];
        $bookingUserCol = $book['userCol'] ?: 'userid';
        $bookingFieldCol = $book['fieldCol'] ?: 'fieldid';
        $paymentTable = $pay ? $pay['table'] : null;
        $paymentBookingCol = $pay ? ($pay['bookingCol'] ?: 'booking_id') : null;
        $paymentStatusCol = $pay ? ($pay['statusCol'] ?: 'status') : null;
        $paymentAmountCol = $pay ? ($pay['amountCol'] ?: 'amount') : null;
        $paymentMethodCol = $pay ? ($pay['methodCol'] ?: 'method') : null;
        $paymentPaidAtCol = $pay ? ($pay['paidAtCol'] ?: 'paid_at') : null;
        $query = DB::table($bookingTable)
            ->leftJoin($fieldTable, $fieldTable.'.'.$fieldPk, '=', $bookingTable.'.'.$bookingFieldCol);
        if ($paymentTable && $paymentBookingCol) {
            $query = $query->leftJoin($paymentTable, $paymentTable.'.'.$paymentBookingCol, '=', $bookingTable.'.'.$bookingPk);
        }
        $row = $query
            ->where($bookingTable.'.'.$bookingPk,$bookingId)
            ->where($bookingTable.'.'.$bookingUserCol,$userId)
            ->select(
                $bookingTable.'.*',
                DB::raw($bookingTable.'.'.$bookingPk.' as booking_route_id'),
                $paymentTable ? DB::raw($paymentTable.'.'.($pay['pk'] ?: 'id').' as payment_id') : DB::raw('null as payment_id'),
                $paymentTable ? DB::raw($paymentTable.'.'.$paymentStatusCol.' as payment_status') : DB::raw("'unpaid' as payment_status"),
                $paymentTable ? DB::raw($paymentTable.'.'.$paymentAmountCol.' as payment_amount') : DB::raw($bookingTable.'.'.($book['totalCol'] ?: 'total_price').' as payment_amount'),
                $paymentTable && $paymentMethodCol ? DB::raw($paymentTable.'.'.$paymentMethodCol.' as method') : DB::raw('null as method'),
                $paymentTable && $paymentPaidAtCol ? DB::raw($paymentTable.'.'.$paymentPaidAtCol.' as paid_at') : DB::raw('null as paid_at'),
                DB::raw($fieldTable.'.'.$fieldNameCol.' as fieldname')
            )
            ->first();
        if (!$row) {
            return redirect('/pembayaran')->with('error','Data pembayaran tidak ditemukan');
        }
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('user.pembayaran_detail',compact('row','system'));
        echo view('all.footer');
    }

    public function paymentSubmit(Request $request, $bookingId){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $request->validate([
            'method' => 'required|in:transfer',
            'proof' => 'required_if:method,transfer|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);
        $methodInput = $request->input('method');
        $book = $this->resolveBookingSchema();
        $pay = $this->resolvePaymentSchema();
        $bookingTable = $book['table'];
        $bookingPk = $book['pk'];
        $bookingUserCol = $book['userCol'] ?: 'userid';
        $bookingTotalCol = $book['totalCol'] ?: 'total_price';
        $paymentTable = $pay ? $pay['table'] : null;
        $paymentPk = $pay ? ($pay['pk'] ?: 'id') : null;
        $paymentBookingCol = $pay ? ($pay['bookingCol'] ?: 'booking_id') : null;
        $paymentUserCol = $pay ? $pay['userCol'] : null;
        $paymentAmountCol = $pay ? ($pay['amountCol'] ?: 'amount') : null;
        $paymentStatusCol = $pay ? ($pay['statusCol'] ?: 'status') : null;
        $paymentPaidAtCol = $pay ? ($pay['paidAtCol'] ?: 'paid_at') : null;
        $paymentMethodCol = $pay ? ($pay['methodCol'] ?: 'method') : null;
        $paymentProofCol = $pay ? ($pay['proofCol'] ?: 'proof') : null;
        $booking = DB::table($bookingTable)
            ->where($bookingPk,$bookingId)
            ->where($bookingUserCol,$userId)
            ->first();
        if (!$booking) {
            return redirect('/pembayaran')->with('error','Data booking tidak ditemukan');
        }
        $payment = null;
        if ($paymentTable && $paymentBookingCol) {
            $paymentQuery = DB::table($paymentTable)
                ->where($paymentBookingCol,$bookingId);
            if ($paymentUserCol) {
                $paymentQuery = $paymentQuery->where($paymentUserCol,$userId);
            }
            $payment = $paymentQuery->first();
        }
        $amount = $payment && isset($payment->{$paymentAmountCol}) ? (float)$payment->{$paymentAmountCol} : (float)$booking->{$bookingTotalCol};
        if ($paymentTable) {
            if ($payment) {
                $updatePay = [
                    $paymentAmountCol => $amount,
                    'updated_at' => now(),
                ];
                if ($paymentStatusCol) {
                    $updatePay[$paymentStatusCol] = 'paid';
                }
                if ($paymentPaidAtCol && $methodInput === 'transfer') {
                    $updatePay[$paymentPaidAtCol] = now();
                }
                if ($paymentMethodCol) {
                    $updatePay[$paymentMethodCol] = $methodInput;
                }
                if ($paymentProofCol && $methodInput === 'transfer' && $request->hasFile('proof')) {
                    $proofPath = $request->file('proof')->store('payment_proof','public');
                    $updatePay[$paymentProofCol] = $proofPath;
                }
                DB::table($paymentTable)
                    ->where($paymentPk,$payment->{$paymentPk})
                    ->update($updatePay);
            } else {
                $insertPay = [
                    $paymentBookingCol => $bookingId,
                    $paymentAmountCol => $amount,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if ($paymentUserCol) {
                    $insertPay[$paymentUserCol] = $userId;
                }
                if ($paymentStatusCol) {
                    $insertPay[$paymentStatusCol] = 'paid';
                }
                if ($paymentPaidAtCol && $methodInput === 'transfer') {
                    $insertPay[$paymentPaidAtCol] = now();
                }
                if ($paymentMethodCol) {
                    $insertPay[$paymentMethodCol] = $methodInput;
                }
                if ($paymentProofCol) {
                    if ($methodInput === 'transfer' && $request->hasFile('proof')) {
                        $proofPath = $request->file('proof')->store('payment_proof','public');
                        $insertPay[$paymentProofCol] = $proofPath;
                    } else {
                        $insertPay[$paymentProofCol] = '';
                    }
                }
                DB::table($paymentTable)->insert($insertPay);
            }
        }
        DB::table($bookingTable)
            ->where($bookingPk,$bookingId)
            ->update([
                $book['statusCol'] ?: 'status' => 'paid',
                'updated_at' => now(),
            ]);
        $this->logActivity('payment_submit','Pembayaran booking ID: '.$bookingId.' metode: '.$methodInput);
        return redirect('/pembayaran')->with('success','Pembayaran berhasil');
    }

    public function bookingHistory(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $system = DB::table('system')->first();
        $fieldSchema = $this->resolveFieldSchema();
        $fieldTable = $fieldSchema['table'];
        $fieldPk = $fieldSchema['pk'];
        $fieldNameCol = $fieldSchema['nameCol'] ?: 'fieldname';
        $book = $this->resolveBookingSchema();
        $pay = $this->resolvePaymentSchema();
        $bookingTable = $book['table'];
        $bookingPk = $book['pk'];
        $bookingUserCol = $book['userCol'] ?: 'userid';
        $bookingFieldCol = $book['fieldCol'] ?: 'fieldid';
        $bookingTotalCol = $book['totalCol'] ?: 'total_price';
        $paymentTable = $pay ? $pay['table'] : null;
        $paymentBookingCol = $pay ? ($pay['bookingCol'] ?: 'booking_id') : null;
        $paymentStatusCol = $pay ? ($pay['statusCol'] ?: 'status') : null;
        $paymentAmountCol = $pay ? ($pay['amountCol'] ?: 'amount') : null;
        $paymentPaidAtCol = $pay ? ($pay['paidAtCol'] ?: 'paid_at') : null;
        $query = DB::table($bookingTable)
            ->leftJoin($fieldTable, $fieldTable.'.'.$fieldPk, '=', $bookingTable.'.'.$bookingFieldCol);
        if ($paymentTable && $paymentBookingCol) {
            $query = $query->leftJoin($paymentTable, $paymentTable.'.'.$paymentBookingCol, '=', $bookingTable.'.'.$bookingPk);
        }
        $rows = $query
            ->where($bookingTable.'.'.$bookingUserCol,$userId)
            ->select(
                $bookingTable.'.*',
                $paymentTable ? DB::raw($paymentTable.'.'.$paymentStatusCol.' as payment_status') : DB::raw("'unpaid' as payment_status"),
                $paymentTable ? DB::raw($paymentTable.'.'.$paymentAmountCol.' as payment_amount') : DB::raw($bookingTable.'.'.$bookingTotalCol.' as payment_amount'),
                $paymentTable ? DB::raw($paymentTable.'.'.$paymentPaidAtCol.' as paid_at') : DB::raw('null as paid_at'),
                DB::raw($fieldTable.'.'.$fieldNameCol.' as fieldname')
            )
            ->orderBy($bookingTable.'.created_at','desc')
            ->get();
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('user.riwayat',compact('rows'));
        echo view('all.footer');
    }

    public function cancelBooking(Request $request, $bookingId){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $book = $this->resolveBookingSchema();
        $pay = $this->resolvePaymentSchema();
        $bookingTable = $book['table'];
        $bookingPk = $book['pk'];
        $bookingUserCol = $book['userCol'] ?: 'userid';
        $bookingFieldCol = $book['fieldCol'] ?: 'fieldid';
        $bookingStatusCol = $book['statusCol'] ?: 'status';
        $paymentTable = $pay ? $pay['table'] : null;
        $paymentBookingCol = $pay ? ($pay['bookingCol'] ?: 'booking_id') : null;
        $paymentStatusCol = $pay ? ($pay['statusCol'] ?: 'status') : null;
        $booking = DB::table($bookingTable)
            ->where($bookingPk,$bookingId)
            ->where($bookingUserCol,$userId)
            ->first();
        if (!$booking) {
            return redirect('/pembayaran')->with('error','Data booking tidak ditemukan');
        }
        if ($bookingStatusCol && isset($booking->{$bookingStatusCol}) && $booking->{$bookingStatusCol} === 'paid') {
            return redirect('/pembayaran')->with('error','Booking yang sudah dibayar tidak bisa dibatalkan');
        }
        if ($paymentTable && $paymentBookingCol && $paymentStatusCol) {
            $payRow = DB::table($paymentTable)
                ->where($paymentBookingCol,$bookingId)
                ->first();
            if ($payRow && isset($payRow->{$paymentStatusCol}) && $payRow->{$paymentStatusCol} === 'paid') {
                return redirect('/pembayaran')->with('error','Booking yang sudah dibayar tidak bisa dibatalkan');
            }
        }
        DB::table($bookingTable)
            ->where($bookingPk, $bookingId)
            ->delete();
        $fieldSchema = $this->resolveFieldSchema();
        if (isset($fieldSchema['stockCol']) && $fieldSchema['stockCol'] && $bookingFieldCol && isset($booking->{$bookingFieldCol})) {
            DB::table($fieldSchema['table'])
                ->where($fieldSchema['pk'],$booking->{$bookingFieldCol})
                ->increment($fieldSchema['stockCol'],1);
        }
        $this->logActivity('booking_cancel','Cancel booking ID: '.$bookingId);
        return redirect('/pembayaran')->with('success','Booking berhasil dibatalkan');
    }

    public function userdata(){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'admin' && $roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk admin');
        }
        $system = DB::table('system')->first();
        $data = DB::table('user')
                ->leftjoin('guest','guest.userid','user.userid')
                ->leftjoin('employer','employer.userid','user.userid')
                ->leftjoin('level','level.levelid','user.levelid')
                ->leftjoin('role','role.roleid','employer.roleid')
                ->select(
                    'user.userid',
                    'user.email',
                    'user.password',
                    'user.levelid',
                    'employer.roleid',
                    'level.*',
                    'role.*',
                    DB::raw('COALESCE(guest.phonenumber, employer.phonenumber) as phonenumber'),
                    DB::raw('COALESCE(guest.name, employer.name) as name')
                )
                ->get();
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('admin.userdata',compact('data'));
        echo view('all.footer');
    }

    public function exportUser(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'admin' && $roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk admin dan superadmin');
        }
        $rows = DB::table('user')
                ->leftJoin('guest','guest.userid','user.userid')
                ->leftJoin('employer','employer.userid','user.userid')
                ->leftJoin('level','level.levelid','user.levelid')
                ->leftJoin('role','role.roleid','employer.roleid')
                ->select(
                    'user.userid',
                    'user.email',
                    DB::raw('COALESCE(guest.phonenumber, employer.phonenumber) as phonenumber'),
                    DB::raw('COALESCE(guest.name, employer.name) as name'),
                    'level.levelname',
                    'role.rolename'
                )
                ->get();
        $exportData = [];
        $exportData[] = ['userid','email','name','phonenumber','levelname','rolename'];
        foreach ($rows as $row) {
            $exportData[] = [
                isset($row->userid) ? $row->userid : null,
                isset($row->email) ? $row->email : null,
                isset($row->name) ? $row->name : null,
                isset($row->phonenumber) ? $row->phonenumber : null,
                isset($row->levelname) ? $row->levelname : null,
                isset($row->rolename) ? $row->rolename : null,
            ];
        }
        $export = new class($exportData) implements FromArray, WithStyles {
            private $data;
            public function __construct(array $data){
                $this->data = $data;
            }
            public function array(): array {
                return $this->data;
            }
            public function styles(Worksheet $sheet): array {
                return [
                    1 => ['font' => ['bold' => true]],
                ];
            }
        };
        $fileName = 'user_'.date('Ymd_His').'.xlsx';
        $this->logActivity('user_export','Export data user');
        return Excel::download($export,$fileName);
    }

    public function importUser(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'admin' && $roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk admin dan superadmin');
        }
        $request->validate([
            'user_file' => 'required|file|mimes:csv,txt,xlsx,xls',
        ]);
        $file = $request->file('user_file');
        if (!$file || !$file->isValid()) {
            return redirect('/datauser')->with('error','File tidak valid');
        }
        $path = $file->getRealPath();
        try {
            $spreadsheet = IOFactory::load($path);
        } catch (\Throwable $e) {
            return redirect('/datauser')->with('error','Gagal membaca file');
        }
        $sheet = $spreadsheet->getActiveSheet();
        $allRows = $sheet->toArray(null,true,true,false);
        if (!$allRows || count($allRows) === 0) {
            return redirect('/datauser')->with('error','Header file kosong');
        }
        $header = array_shift($allRows);
        $normalized = [];
        foreach ($header as $idx => $col) {
            $normalized[$idx] = strtolower(trim($col));
        }
        $idxEmail = null;
        $idxName = null;
        $idxPhone = null;
        $idxLevel = null;
        $idxRole = null;
        foreach ($normalized as $idx => $name) {
            if (in_array($name,['email'],true)) {
                $idxEmail = $idx;
            } elseif (in_array($name,['name','nama'],true)) {
                $idxName = $idx;
            } elseif (in_array($name,['phonenumber','phone','telepon','no_hp','no_telp'],true)) {
                $idxPhone = $idx;
            } elseif (in_array($name,['levelname','level'],true)) {
                $idxLevel = $idx;
            } elseif (in_array($name,['rolename','role'],true)) {
                $idxRole = $idx;
            }
        }
        if ($idxEmail === null) {
            return redirect('/datauser')->with('error','Kolom email wajib ada pada file');
        }
        $levelMap = [];
        $defaultLevelId = null;
        if (Schema::hasTable('level')) {
            $levels = DB::table('level')->get();
            foreach ($levels as $lvl) {
                if (isset($lvl->levelname)) {
                    $key = strtolower(trim((string)$lvl->levelname));
                    $levelMap[$key] = $lvl->levelid;
                    if ($defaultLevelId === null) {
                        $defaultLevelId = $lvl->levelid;
                    }
                }
            }
        }
        $roleMap = [];
        if (Schema::hasTable('role')) {
            $roles = DB::table('role')->get();
            foreach ($roles as $rl) {
                if (isset($rl->rolename)) {
                    $key = strtolower(trim((string)$rl->rolename));
                    $roleMap[$key] = $rl->roleid;
                }
            }
        }
        $hasGuest = Schema::hasTable('guest');
        $hasEmployer = Schema::hasTable('employer');
        $inserted = 0;
        foreach ($allRows as $row) {
            $row = array_values($row);
            $allEmpty = true;
            foreach ($row as $v) {
                if (trim((string)$v) !== '') {
                    $allEmpty = false;
                    break;
                }
            }
            if ($allEmpty) {
                continue;
            }
            $email = trim((string)($row[$idxEmail] ?? ''));
            if ($email === '') {
                continue;
            }
            $existing = DB::table('user')->where('email',$email)->first();
            if ($existing) {
                continue;
            }
            $name = $idxName !== null && isset($row[$idxName]) ? trim((string)$row[$idxName]) : null;
            $phone = $idxPhone !== null && isset($row[$idxPhone]) ? trim((string)$row[$idxPhone]) : null;
            $levelNameCsv = $idxLevel !== null && isset($row[$idxLevel]) ? strtolower(trim((string)$row[$idxLevel])) : '';
            $roleNameCsv = $idxRole !== null && isset($row[$idxRole]) ? strtolower(trim((string)$row[$idxRole])) : '';
            $levelId = $defaultLevelId;
            if ($levelNameCsv !== '' && isset($levelMap[$levelNameCsv])) {
                $levelId = $levelMap[$levelNameCsv];
            }
            $roleId = null;
            if ($roleNameCsv !== '' && isset($roleMap[$roleNameCsv])) {
                $roleId = $roleMap[$roleNameCsv];
            }
            $insertUser = [
                'email' => $email,
                'password' => Hash::make('12345'),
            ];
            if ($levelId !== null) {
                $insertUser['levelid'] = $levelId;
            }
            if (Schema::hasColumn('user','created_at')) {
                $insertUser['created_at'] = now();
            }
            if (Schema::hasColumn('user','updated_at')) {
                $insertUser['updated_at'] = now();
            }
            $newUserId = DB::table('user')->insertGetId($insertUser);
            if ($name || $phone) {
                if ($roleId !== null && $hasEmployer) {
                    $payload = ['userid' => $newUserId];
                    if ($name) {
                        $payload['name'] = $name;
                    }
                    if ($phone) {
                        $payload['phonenumber'] = $phone;
                    }
                    $payload['roleid'] = $roleId;
                    if (Schema::hasColumn('employer','created_at')) {
                        $payload['created_at'] = now();
                    }
                    if (Schema::hasColumn('employer','updated_at')) {
                        $payload['updated_at'] = now();
                    }
                    DB::table('employer')->insert($payload);
                } elseif ($hasGuest) {
                    $payload = ['userid' => $newUserId];
                    if ($name) {
                        $payload['name'] = $name;
                    }
                    if ($phone) {
                        $payload['phonenumber'] = $phone;
                    }
                    if (Schema::hasColumn('guest','created_at')) {
                        $payload['created_at'] = now();
                    }
                    if (Schema::hasColumn('guest','updated_at')) {
                        $payload['updated_at'] = now();
                    }
                    DB::table('guest')->insert($payload);
                }
            }
            $inserted++;
        }
        if ($inserted === 0) {
            return redirect('/datauser')->with('error','Tidak ada user baru yang berhasil diimport');
        }
        $this->logActivity('user_import','Import data user jumlah: '.$inserted);
        return redirect('/datauser')->with('success','Berhasil import '.$inserted.' user');
    }

    public function resetUserPassword(Request $request, $userid){
        $system = DB::table('system')->first();
        $user = DB::table('user')->where('userid',$userid)->first();
        if (!$user) {
            return redirect('/datauser')->with('error','User tidak ditemukan');
        }
        DB::table('user')
            ->where('userid',$userid)
            ->update([
                'password' => Hash::make('12345'),
                'updated_at' => now(),
            ]);
        $this->logActivity('user_reset_password','Reset password user ID: '.$userid);
        return redirect('/datauser')->with('success','Password berhasil direset ke 12345');
    }

    public function deleteUser(Request $request, $userid){
        $user = DB::table('user')->where('userid',$userid)->first();
        if (!$user) {
            return redirect('/datauser')->with('error','User tidak ditemukan');
        }
        try {
            $this->ensureRecycleBinTable();
            $guest = DB::table('guest')->where('userid',$userid)->first();
            $employer = DB::table('employer')->where('userid',$userid)->first();
            $level = DB::table('level')->where('levelid',$user->levelid ?? null)->first();
            $role = $employer ? DB::table('role')->where('roleid',$employer->roleid ?? null)->first() : null;
            $summary = '';
            $name = null;
            if (isset($guest->name)) $name = $guest->name;
            if (!$name && isset($employer->name)) $name = $employer->name;
            if (!$name && isset($user->email)) $name = $user->email;
            if ($name) {
                $summary = 'User "'.$name.'" sudah dihapus';
            } else {
                $summary = 'User ID '.$userid.' sudah dihapus';
            }
            $payload = [
                'user' => (array)$user,
                'guest' => $guest ? (array)$guest : null,
                'employer' => $employer ? (array)$employer : null,
                'level' => $level ? (array)$level : null,
                'role' => $role ? (array)$role : null,
            ];
            DB::table('recycle_bin')->insert([
                'type' => 'user',
                'action' => 'delete',
                'original_id' => $userid,
                'deleted_by' => session('userid'),
                'deleted_ip' => $request->ip(),
                'deleted_at' => now(),
                'summary' => $summary,
                'payload' => json_encode($payload),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('guest')->where('userid',$userid)->delete();
            DB::table('employer')->where('userid',$userid)->delete();
            DB::table('user')->where('userid',$userid)->delete();
        } catch (\Throwable $e) {
            $this->notifyDiscord('Hapus user gagal', [
                'status' => 'failed',
                'action' => 'user_delete',
                'target_user_id' => $userid,
                'actor_user_id' => session('userid'),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);
            return redirect('/datauser')->with('error','Terjadi kesalahan saat menghapus user');
        }
        $this->logActivity('user_delete','Hapus user ID: '.$userid);
        $this->notifyDiscord('Hapus user berhasil', [
            'status' => 'success',
            'action' => 'user_delete',
            'target_user_id' => $userid,
            'actor_user_id' => session('userid'),
            'ip' => $request->ip(),
        ]);
        return redirect('/datauser')->with('success','User berhasil dihapus');
    }

    public function aksesIndex(){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $this->ensureMenuAccessTable();
        $system = DB::table('system')->first();
        $roles = [];
        // 1) Guest: gunakan roleid khusus (0) agar tidak bentrok dengan tabel role
        $guestRoleId = 0;
        $roles[] = (object)[
            'roleid'   => $guestRoleId,
            'rolename' => 'Guest',
        ];
        // 2) Manager/Admin/Superadmin: ambil dari tabel role, dengan mapping nama yang lebih fleksibel
        if (Schema::hasTable('role')) {
            $roleRows = DB::table('role')->orderBy('roleid')->get();
            $added = [];
            foreach ($roleRows as $r) {
                $rawName = isset($r->rolename) ? $r->rolename : '';
                $name = strtolower(trim($rawName));
                $label = null;
                if (strpos($name,'superadmin') !== false) {
                    $label = 'Superadmin';
                } elseif (strpos($name,'admin') !== false) {
                    $label = 'Admin';
                } elseif (strpos($name,'manager') !== false) {
                    $label = 'Manager';
                }
                if ($label && !isset($added[$label])) {
                    $r->rolename = $label;
                    $roles[] = $r;
                    $added[$label] = true;
                }
            }
        }
        $accessRows = DB::table('menu_access')->get();
        $access = [];
        foreach ($accessRows as $row) {
            if (!isset($access[$row->roleid])) {
                $access[$row->roleid] = [];
            }
            $access[$row->roleid][$row->menu_key] = (bool)$row->allowed;
        }
        $menuKeys = [
            'dashboard' => 'Dashboard',
            'lapangan' => 'Lapangan',
            'pembayaran' => 'Pembayaran',
            'riwayat' => 'Riwayat Booking',
            'datauser' => 'Data User',
            'laporan' => 'Laporan',
            'activity' => 'Activity Logs',
            'restore' => 'Restore Data',
            'backup' => 'Backup Data',
            'hakakses' => 'Hak Akses',
            'pengaturan' => 'Pengaturan',
        ];
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('admin.hakakses',compact('roles','access','menuKeys'));
        echo view('all.footer');
    }

    public function aksesUpdate(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk superadmin');
        }
        $this->ensureMenuAccessTable();
        $data = $request->input('access',[]);
        DB::table('menu_access')->truncate();
        foreach ($data as $roleid => $menus) {
            foreach ($menus as $menuKey => $val) {
                DB::table('menu_access')->insert([
                    'roleid' => (int)$roleid,
                    'menu_key' => $menuKey,
                    'allowed' => $val ? 1 : 0,
                ]);
            }
        }
        $this->logActivity('access_update','Update hak akses menu');
        return redirect('/hakakses')->with('success','Hak akses berhasil diperbarui');
    }

    public function activityLogs(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'superadmin' && $roleName !== 'admin') {
            return redirect('/home')->with('error','Akses hanya untuk admin dan superadmin');
        }
        $this->ensureActivityLogsTable();
        $system = DB::table('system')->first();
        $roleFilter = $request->input('role');
        $actionFilter = $request->input('action');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $query = DB::table('activity_logs')
            ->leftJoin('user','user.userid','=','activity_logs.userid')
            ->leftJoin('employer','employer.userid','=','user.userid')
            ->leftJoin('role','role.roleid','=','employer.roleid')
            ->leftJoin('level','level.levelid','=','user.levelid')
            ->select(
                'activity_logs.*',
                DB::raw('user.email as user_email'),
                DB::raw('COALESCE(role.rolename, level.levelname) as user_role')
            );
        if ($roleFilter) {
            $rf = strtolower($roleFilter);
            $query->whereRaw('LOWER(COALESCE(role.rolename, level.levelname)) = ?', [$rf]);
        }
        if ($actionFilter) {
            $query->where('activity_logs.action',$actionFilter);
        }
        if ($dateFrom) {
            $query->whereDate('activity_logs.created_at','>=',$dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('activity_logs.created_at','<=',$dateTo);
        }
        if ($roleName === 'admin') {
            $query->whereRaw('LOWER(COALESCE(role.rolename, level.levelname)) <> ?', ['superadmin']);
        }
        $logs = $query
            ->orderBy('activity_logs.created_at','desc')
            ->limit(200)
            ->get();
        $roleOptionsQuery = DB::table('activity_logs')
            ->leftJoin('user','user.userid','=','activity_logs.userid')
            ->leftJoin('employer','employer.userid','=','user.userid')
            ->leftJoin('role','role.roleid','=','employer.roleid')
            ->leftJoin('level','level.levelid','=','user.levelid');
        if ($roleName === 'admin') {
            $roleOptionsQuery->whereRaw('LOWER(COALESCE(role.rolename, level.levelname)) <> ?', ['superadmin']);
        }
        $roleOptions = $roleOptionsQuery
            ->select(DB::raw('DISTINCT COALESCE(role.rolename, level.levelname) as user_role'))
            ->pluck('user_role')
            ->filter()
            ->values();
        $actionOptions = DB::table('activity_logs')
            ->select(DB::raw('DISTINCT action'))
            ->pluck('action')
            ->filter()
            ->values();
        $filters = [
            'role' => $roleFilter,
            'action' => $actionFilter,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('admin.activity_logs',compact('logs','roleOptions','actionOptions','filters'));
        echo view('all.footer');
    }

    public function backupData(){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk superadmin');
        }
        $system = DB::table('system')->first();
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('superadmin.backup');
        echo view('all.footer');
    }

    public function backupDataDownload(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk superadmin');
        }
        $tables = [];
        $rows = DB::select('SHOW TABLES');
        foreach ($rows as $row) {
            $arr = (array)$row;
            $tableName = reset($arr);
            if ($tableName) {
                $tables[] = $tableName;
            }
        }
        $pdo = DB::getPdo();
        $lines = [];
        $lines[] = '-- Backup database generated at '.date('Y-m-d H:i:s');
        $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
        foreach ($tables as $table) {
            $createRows = DB::select('SHOW CREATE TABLE `'.$table.'`');
            if ($createRows && isset($createRows[0])) {
                $createArr = (array)$createRows[0];
                $createSql = '';
                foreach ($createArr as $key => $val) {
                    if (stripos((string)$key,'create') !== false) {
                        $createSql = (string)$val;
                        break;
                    }
                }
                if ($createSql) {
                    $lines[] = '';
                    $lines[] = 'DROP TABLE IF EXISTS `'.$table.'`;';
                    $lines[] = $createSql.';';
                }
            }
            $rows = DB::table($table)->get();
            if ($rows->count() === 0) {
                continue;
            }
            $first = (array)$rows->first();
            $columns = array_keys($first);
            if (empty($columns)) {
                continue;
            }
            $colList = '`'.implode('`,`',$columns).'`';
            foreach ($rows as $r) {
                $rowArr = (array)$r;
                $vals = [];
                foreach ($columns as $col) {
                    if (!array_key_exists($col,$rowArr) || $rowArr[$col] === null) {
                        $vals[] = 'NULL';
                    } else {
                        $vals[] = $pdo->quote((string)$rowArr[$col]);
                    }
                }
                $lines[] = 'INSERT INTO `'.$table.'` ('.$colList.') VALUES ('.implode(',',$vals).');';
            }
        }
        $lines[] = '';
        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        $sql = implode("\n",$lines)."\n";
        $fileName = 'backup_'.date('Ymd_His').'.sql';
        return response($sql)
            ->header('Content-Type','application/sql')
            ->header('Content-Disposition','attachment; filename="'.$fileName.'"');
    }

    public function restoreData(Request $request){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk superadmin');
        }
        $this->ensureRecycleBinTable();
        $system = DB::table('system')->first();
        $type = $request->input('type','field');
        $actionFilter = $request->input('action');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $query = DB::table('recycle_bin')
            ->leftJoin('user','user.userid','=','recycle_bin.deleted_by')
            ->whereIn('recycle_bin.type',['field','user']);
        if ($type === 'user') {
            $query->where('recycle_bin.type','user');
        } else {
            $query->where('recycle_bin.type','field');
        }
        if ($actionFilter === 'delete') {
            $query->where('recycle_bin.action','delete');
        } elseif ($actionFilter === 'edit') {
            $query->where('recycle_bin.action','edit');
        }
        if ($dateFrom) {
            $query->whereDate('recycle_bin.deleted_at','>=',$dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('recycle_bin.deleted_at','<=',$dateTo);
        }
        $items = $query
            ->select(
                'recycle_bin.*',
                DB::raw('user.userid as deleter_userid'),
                DB::raw('user.email as deleter_email')
            )
            ->orderBy('recycle_bin.deleted_at','desc')
            ->limit(200)
            ->get();
        $filters = [
            'type' => $type,
            'action' => $actionFilter,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('superadmin.restore',compact('items','filters'));
        echo view('all.footer');
    }

    public function restoreDataAction(Request $request, $id){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk superadmin');
        }
        $this->ensureRecycleBinTable();
        $item = DB::table('recycle_bin')->where('id',$id)->first();
        if (!$item) {
            return redirect('/restore-data')->with('error','Data restore tidak ditemukan');
        }
        $payload = $item->payload ? json_decode($item->payload,true) : null;
        if ($item->type === 'field' && is_array($payload) && isset($payload['field'])) {
            $fieldSchema = $this->resolveFieldSchema();
            $fieldTable = $fieldSchema['table'];
            $pk = $fieldSchema['pk'];
            $fieldData = $payload['field'];
            $fieldIdVal = null;
            if (is_array($fieldData) && isset($fieldData[$pk])) {
                $fieldIdVal = $fieldData[$pk];
            } elseif (is_object($fieldData) && isset($fieldData->{$pk})) {
                $fieldIdVal = $fieldData->{$pk};
            }
            if ($fieldIdVal !== null) {
                $exists = DB::table($fieldTable)->where($pk,$fieldIdVal)->first();
                if ($exists) {
                    DB::table($fieldTable)->where($pk,$fieldIdVal)->update($fieldData);
                } else {
                    DB::table($fieldTable)->insert($fieldData);
                }
            } else {
                DB::table($fieldTable)->insert($fieldData);
            }
            if (isset($payload['schedules'])) {
                $sch = $this->resolveScheduleSchema();
                if ($sch && isset($sch['table']) && $sch['fieldCol'] && $fieldIdVal !== null) {
                    DB::table($sch['table'])->where($sch['fieldCol'],$fieldIdVal)->delete();
                    foreach ($payload['schedules'] as $row) {
                        DB::table($sch['table'])->insert($row);
                    }
                } elseif ($sch && isset($sch['table'])) {
                    foreach ($payload['schedules'] as $row) {
                        DB::table($sch['table'])->insert($row);
                    }
                }
            }
            DB::table('recycle_bin')->where('id',$id)->delete();
            $this->logActivity('field_restore','Restore lapangan ID: '.$item->original_id);
            return redirect('/restore-data')->with('success','Data lapangan berhasil direstore');
        }
        if ($item->type === 'user' && is_array($payload) && isset($payload['user'])) {
            $userData = $payload['user'];
            DB::table('user')->insert($userData);
            if (isset($payload['guest']) && is_array($payload['guest'])) {
                DB::table('guest')->insert($payload['guest']);
            }
            if (isset($payload['employer']) && is_array($payload['employer'])) {
                DB::table('employer')->insert($payload['employer']);
            }
            DB::table('recycle_bin')->where('id',$id)->delete();
            $this->logActivity('user_restore','Restore user ID: '.$item->original_id);
            return redirect('/restore-data')->with('success','Data user berhasil direstore');
        }
        return redirect('/restore-data')->with('error','Payload restore tidak valid');
    }

    public function restoreDataDelete(Request $request, $id){
        $userId = session('userid');
        if (!$userId) {
            return redirect('/login')->with('error','Silakan login terlebih dahulu');
        }
        $roleName = $this->currentRoleName();
        if ($roleName !== 'superadmin') {
            return redirect('/home')->with('error','Akses hanya untuk superadmin');
        }
        $this->ensureRecycleBinTable();
        $item = DB::table('recycle_bin')->where('id',$id)->first();
        if (!$item) {
            return redirect('/restore-data')->with('error','Data restore tidak ditemukan');
        }
        DB::table('recycle_bin')->where('id',$id)->delete();
        $this->logActivity('recycle_delete','Hapus permanen recycle ID: '.$id);
        return redirect('/restore-data')->with('success','Data recycle berhasil dihapus permanen');
    }
}
