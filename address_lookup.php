<?php
// GET ?pin=533001 -> { pin, country, province (state code), state (name), city? }
// Asks India Post first (state and district); if that service is unreachable,
// the state is worked out from the PIN code's first digits. Only the PIN is sent out.
header('Content-Type: application/json');
$pin = is_string($_GET['pin'] ?? null) ? $_GET['pin'] : '';
if (!preg_match('/^[1-9][0-9]{5}$/D', $pin)) { http_response_code(400); echo json_encode(['error'=>'Enter a valid six-digit Indian PIN code.']); exit; }

$provinces = [];
foreach (json_decode(file_get_contents(__DIR__ . '/assets/customer-countries.json'), true)['data']['countries'] as $country) {
    if ($country['code'] === 'IN') {
        foreach ($country['provinces'] as $province) $provinces[strtolower($province['name'])] = $province;
    }
}

/** State name for a PIN code from its postal-circle prefix, or null if unknown. */
function pin_prefix_state(string $pin): ?string
{
    // Most specific prefixes first: 4 digits, then 3, then 2.
    $map = [
        '2476' => 'Uttarakhand', '2477' => 'Uttarakhand', '2625' => 'Uttarakhand', '2626' => 'Uttarakhand',
        '2627' => 'Uttarakhand', '2628' => 'Uttarakhand', '2629' => 'Uttarakhand',
        '6050' => 'Puducherry', '6096' => 'Puducherry', '6825' => 'Lakshadweep',
        '110' => 'Delhi', '160' => 'Chandigarh', '194' => 'Jammu and Kashmir',
        '246' => 'Uttarakhand', '248' => 'Uttarakhand', '249' => 'Uttarakhand', '263' => 'Uttarakhand',
        '403' => 'Goa', '737' => 'Sikkim', '744' => 'Andaman and Nicobar Islands',
        '790' => 'Arunachal Pradesh', '791' => 'Arunachal Pradesh', '792' => 'Arunachal Pradesh',
        '793' => 'Meghalaya', '794' => 'Meghalaya', '795' => 'Manipur', '796' => 'Mizoram',
        '797' => 'Nagaland', '798' => 'Nagaland', '799' => 'Tripura',
        '814' => 'Jharkhand', '815' => 'Jharkhand', '816' => 'Jharkhand', '822' => 'Jharkhand',
        '825' => 'Jharkhand', '826' => 'Jharkhand', '827' => 'Jharkhand', '828' => 'Jharkhand',
        '829' => 'Jharkhand', '831' => 'Jharkhand', '832' => 'Jharkhand', '833' => 'Jharkhand',
        '834' => 'Jharkhand', '835' => 'Jharkhand',
        '12' => 'Haryana', '13' => 'Haryana', '14' => 'Punjab', '15' => 'Punjab', '16' => 'Punjab',
        '17' => 'Himachal Pradesh', '18' => 'Jammu and Kashmir', '19' => 'Jammu and Kashmir',
        '20' => 'Uttar Pradesh', '21' => 'Uttar Pradesh', '22' => 'Uttar Pradesh', '23' => 'Uttar Pradesh',
        '24' => 'Uttar Pradesh', '25' => 'Uttar Pradesh', '26' => 'Uttar Pradesh', '27' => 'Uttar Pradesh',
        '28' => 'Uttar Pradesh', '30' => 'Rajasthan', '31' => 'Rajasthan', '32' => 'Rajasthan',
        '33' => 'Rajasthan', '34' => 'Rajasthan', '36' => 'Gujarat', '37' => 'Gujarat', '38' => 'Gujarat',
        '39' => 'Gujarat', '40' => 'Maharashtra', '41' => 'Maharashtra', '42' => 'Maharashtra',
        '43' => 'Maharashtra', '44' => 'Maharashtra', '45' => 'Madhya Pradesh', '46' => 'Madhya Pradesh',
        '47' => 'Madhya Pradesh', '48' => 'Madhya Pradesh', '49' => 'Chhattisgarh', '50' => 'Telangana',
        '51' => 'Andhra Pradesh', '52' => 'Andhra Pradesh', '53' => 'Andhra Pradesh', '56' => 'Karnataka',
        '57' => 'Karnataka', '58' => 'Karnataka', '59' => 'Karnataka', '60' => 'Tamil Nadu',
        '61' => 'Tamil Nadu', '62' => 'Tamil Nadu', '63' => 'Tamil Nadu', '64' => 'Tamil Nadu',
        '67' => 'Kerala', '68' => 'Kerala', '69' => 'Kerala', '70' => 'West Bengal', '71' => 'West Bengal',
        '72' => 'West Bengal', '73' => 'West Bengal', '74' => 'West Bengal', '75' => 'Odisha',
        '76' => 'Odisha', '77' => 'Odisha', '78' => 'Assam', '80' => 'Bihar', '81' => 'Bihar',
        '82' => 'Bihar', '83' => 'Bihar', '84' => 'Bihar', '85' => 'Bihar',
    ];
    foreach ([4, 3, 2] as $length) {
        if (isset($map[substr($pin, 0, $length)])) return $map[substr($pin, 0, $length)];
    }
    return null;
}

// India Post: exact state and district.
$ch = curl_init('https://api.postalpincode.in/pincode/' . $pin);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_TIMEOUT=>6]);
$raw = curl_exec($ch); $status = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
$data = json_decode((string)$raw, true);
$offices = $status === 200 && ($data[0]['Status'] ?? '') === 'Success' ? ($data[0]['PostOffice'] ?? []) : [];
$states = array_values(array_unique(array_column($offices, 'State')));
$districts = array_values(array_unique(array_column($offices, 'District')));

$stateName = count($states) === 1 ? $states[0] : pin_prefix_state($pin);
$province = $stateName !== null ? ($provinces[strtolower($stateName)] ?? null) : null;
if ($province === null) {
    http_response_code(404); echo json_encode(['error'=>'Please select the state for this PIN code.']); exit;
}

$result = ['pin'=>$pin, 'country'=>'IN', 'province'=>$province['code'], 'state'=>$province['name']];
if (count($states) === 1 && count($districts) === 1) $result['city'] = $districts[0];
header('Cache-Control: public, max-age=86400');
echo json_encode($result);
