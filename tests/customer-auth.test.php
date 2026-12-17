<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Requires fixture backend :8097 and application server :8098 with local-only SMTP.
$cookie = tempnam(sys_get_temp_dir(),'nivis-backend-');
function account_request($path,$payload=null,$json=false) {
    global $cookie;
    $ch=curl_init('http://127.0.0.1:8098/'.$path);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_TIMEOUT=>10]);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json ? json_encode($payload) : http_build_query($payload));
        if ($json) curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    }
    $raw=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
    if($raw===false) throw new Exception('Test server unavailable');
    return [$status,substr($raw,strpos($raw,"\r\n\r\n")+4),$raw];
}
function expect_account($condition,$description) { if(!$condition) throw new Exception($description); echo "PASS: $description\n"; }
function request_account_otp($csrf, $phone, $purpose) {
    $payload = ['action'=>'request','csrf'=>$csrf,'phone'=>$phone,'purpose'=>$purpose];
    if ($purpose === 'registration') $payload['registration'] = ['fullName'=>'Backend Customer','email'=>'backend-test@example.invalid'];
    [$status,$json] = account_request('whatsapp_otp.php', $payload, true);
    $challengeId = json_decode($json, true)['data']['challengeId'] ?? '';
    expect_account($status === 200 && $challengeId !== '', "Requests a WhatsApp code for $purpose");
    return $challengeId;
}
try {
    [$status,$html]=account_request('login.php?mode=signup');
    expect_account($status===200 && strpos($html,'Andhra Pradesh')!==false,'Signup renders backend country/state choices');
    preg_match('/name="csrf" value="([a-f0-9]+)"/',$html,$match); $csrf=$match[1];
    account_request('check_login.php',['csrf'=>'bad','mode'=>'login']);
    [, $html]=account_request('login.php?mode=login'); expect_account(strpos($html,'session expired')!==false,'CSRF protected');
    $phone = '+919876543210';
    $registrationChallenge = request_account_otp($csrf, $phone, 'registration');
    [$status, , $response] = account_request('check_login.php', [
        'csrf'=>$csrf,'mode'=>'signup','phone'=>$phone,'otp_code'=>'012345','challenge_id'=>$registrationChallenge,
        'name'=>'Backend Customer','email'=>'backend-test@example.invalid','address'=>'Backend address',
        'country'=>'IN','province'=>'IN-AP','postcode'=>'533101'
    ]);
    expect_account($status === 303 && str_contains($response, 'Location: index.php#accountDrawer'), 'Signup redirects directly to the dashboard');
    [, $json] = account_request('account_dashboard.php?view=summary');
    $summary = json_decode($json, true);
    expect_account(($summary['customer']['name'] ?? '') === 'Backend Customer'
        && ($summary['customer']['phone'] ?? '') === $phone
        && str_contains($summary['notice'] ?? '', 'Your account is ready.'), 'Signup dashboard immediately has the verified customer details');
    account_request('logout.php');

    [, $html] = account_request('login.php?mode=login');
    preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $match);
    $csrf = $match[1];
    $loginChallenge = request_account_otp($csrf, $phone, 'signin');
    $login = ['csrf'=>$csrf,'mode'=>'login','phone'=>$phone,'challenge_id'=>$loginChallenge];
    account_request('check_login.php', $login + ['otp_code'=>'012345']);
    [, $html] = account_request('login.php?mode=login');
    expect_account(strpos($html, 'The verification code is invalid or expired.') !== false, 'Signup code is rejected for login');
    expect_account(strpos($html, 'name="challenge_id" value="' . $loginChallenge . '"') !== false, 'Users can retry a mistyped code');

    $latestChallenge = request_account_otp($csrf, $phone, 'signin');
    account_request('check_login.php', $login + ['otp_code'=>'654321']);
    [, $html] = account_request('login.php?mode=login');
    expect_account(strpos($html, 'Use the latest WhatsApp code') !== false
        && strpos($html, 'name="challenge_id" value="' . $latestChallenge . '"') !== false, 'Resending keeps the latest challenge after a stale submission');
    $login['challenge_id'] = $latestChallenge;
    [$status, , $response] = account_request('check_login.php', $login + ['otp_code'=>'654322']);
    expect_account($status === 303 && str_contains($response, 'Location: index.php#accountDrawer'), 'Login redirects directly to the dashboard');
    [, $json] = account_request('account_dashboard.php?view=summary');
    $summary = json_decode($json, true);
    expect_account(($summary['customer']['email'] ?? '') === 'backend-test@example.invalid'
        && ($summary['customer']['phone'] ?? '') === $phone, 'Login dashboard immediately has the verified customer details');
    [, $json]=account_request('account_dashboard.php'); $data=json_decode($json,true);
    expect_account(($data['customer']['name']??'')==='Backend Customer','Dashboard uses backend profile');
    expect_account(($data['orders'][0]['order_id']??'')==='BACKEND-001' && $data['orders'][0]['items'][0]['quantity']===2,'Dashboard uses backend orders and quantities');
    expect_account(count($data['orders'] ?? []) === 6, 'My orders includes all customer orders');
    expect_account(($data['paid_orders_count'] ?? null) === 3
        && array_column($data['paid_orders'] ?? [], 'order_id') === ['BACKEND-001', 'BACKEND-002', 'BACKEND-003'],
        'Dashboard counts confirmed gateway codes and legacy paid labels only');
    expect_account(($data['products_purchased'] ?? null) === 6, 'Products purchased uses quantities from paid orders only');
    expect_account(($data['orders'][3]['payment_status'] ?? '') === 'cod_pending'
        && ($data['orders'][3]['payment_status_label'] ?? '') !== 'Paid'
        && ($data['orders'][5]['payment_status'] ?? '') === 'unknown', 'Dashboard preserves pending and missing payment states');
    expect_account(strpos($json,'fixture-access')===false,'Access token not exposed');
    account_request('logout.php');
    [, $json]=account_request('account_dashboard.php'); expect_account(json_decode($json,true)['authenticated']===false,'Logout removes backend session');
    [, $html]=account_request('forgot_password.php'); preg_match('/name="csrf" value="([a-f0-9]+)"/',$html,$match);$csrf=$match[1];
    [, $html]=account_request('forgot_password.php',['csrf'=>$csrf,'email'=>'backend-test@example.invalid']); expect_account(strpos($html,'account server will send')!==false,'Forgot password delegates to backend');
    [, $html]=account_request('reset_password.php',['csrf'=>$csrf,'token'=>str_repeat('a',128),'password'=>'NewPassword123','confirm_password'=>'NewPassword123']); expect_account(strpos($html,'Your password has been changed')!==false,'Password reset delegates to backend');
} finally { unlink($cookie); }
