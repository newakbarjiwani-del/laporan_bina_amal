<?php

date_default_timezone_set("Asia/Bangkok");

class JWT
{

    /**
     * Decodes a JWT string into a PHP object.
     *
     * @param string      $jwt    The JWT
     * @param string|null $key    The secret key
     * @param bool        $verify Don't skip verification process 
     *
     * @return object      The JWT's payload as a PHP object
     * @throws UnexpectedValueException Provided JWT was invalid
     * @throws DomainException          Algorithm was not provided
     * 
     * @uses jsonDecode
     * @uses urlsafeB64Decode
     */
    public static function decode($jwt, $key = null, $verify = true)
    {
        $tks = explode('.', $jwt);
        if (count($tks) != 3) {
            throw new UnexpectedValueException('Wrong number of segments');
        }
        list($headb64, $bodyb64, $cryptob64) = $tks;
        if (null === ($header = JWT::jsonDecode(JWT::urlsafeB64Decode($headb64)))) {
            throw new UnexpectedValueException('Invalid segment encoding');
        }
        if (null === $payload = JWT::jsonDecode(JWT::urlsafeB64Decode($bodyb64))) {
            throw new UnexpectedValueException('Invalid segment encoding');
        }
        $sig = JWT::urlsafeB64Decode($cryptob64);
        if ($verify) {
            if (empty($header->alg)) {
                throw new DomainException('Empty algorithm');
            }
            if ($sig != JWT::sign("$headb64.$bodyb64", $key, $header->alg)) {
                throw new UnexpectedValueException('Signature verification failed');
            }
        }
        return $payload;
    }

    /**
     * Converts and signs a PHP object or array into a JWT string.
     *
     * @param object|array $payload PHP object or array
     * @param string       $key     The secret key
     * @param string       $algo    The signing algorithm. Supported
     *                              algorithms are 'HS256', 'HS384' and 'HS512'
     *
     * @return string      A signed JWT
     * @uses jsonEncode
     * @uses urlsafeB64Encode
     */
    public static function encode($payload, $key, $algo = 'HS256')
    {
        $header = array('typ' => 'JWT', 'alg' => $algo);
        $segments = array();
        $segments[] = JWT::urlsafeB64Encode(JWT::jsonEncode($header));
        $segments[] = JWT::urlsafeB64Encode(JWT::jsonEncode($payload));
        $signing_input = implode('.', $segments);
        $signature = JWT::sign($signing_input, $key, $algo);
        $segments[] = JWT::urlsafeB64Encode($signature);
        return implode('.', $segments);
    }

    /**
     * Sign a string with a given key and algorithm.
     *
     * @param string $msg    The message to sign
     * @param string $key    The secret key
     * @param string $method The signing algorithm. Supported
     *                       algorithms are 'HS256', 'HS384' and 'HS512'
     *
     * @return string          An encrypted message
     * @throws DomainException Unsupported algorithm was specified
     */
    public static function sign($msg, $key, $method = 'HS256')
    {
        $methods = array(
            'HS256' => 'sha256',
            'HS384' => 'sha384',
            'HS512' => 'sha512',
        );
        if (empty($methods[$method])) {
            throw new DomainException('Algorithm not supported');
        }
        return hash_hmac($methods[$method], $msg, $key, true);
    }

    /**
     * Decode a JSON string into a PHP object.
     *
     * @param string $input JSON string
     *
     * @return object          Object representation of JSON string
     * @throws DomainException Provided string was invalid JSON
     */
    public static function jsonDecode($input)
    {
        $obj = json_decode($input);
        if (function_exists('json_last_error') && $errno = json_last_error()) {
            JWT::_handleJsonError($errno);
        } else if ($obj === null && $input !== 'null') {
            throw new DomainException('Null result with non-null input');
        }
        return $obj;
    }

    /**
     * Encode a PHP object into a JSON string.
     *
     * @param object|array $input A PHP object or array
     *
     * @return string          JSON representation of the PHP object or array
     * @throws DomainException Provided object could not be encoded to valid JSON
     */
    public static function jsonEncode($input)
    {
        $json = json_encode($input);
        if (function_exists('json_last_error') && $errno = json_last_error()) {
            JWT::_handleJsonError($errno);
        } else if ($json === 'null' && $input !== null) {
            throw new DomainException('Null result with non-null input');
        }
        return $json;
    }

    /**
     * Decode a string with URL-safe Base64.
     *
     * @param string $input A Base64 encoded string
     *
     * @return string A decoded string
     */
    public static function urlsafeB64Decode($input)
    {
        $remainder = strlen($input) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $input .= str_repeat('=', $padlen);
        }
        return base64_decode(strtr($input, '-_', '+/'));
    }

    /**
     * Encode a string with URL-safe Base64.
     *
     * @param string $input The string you want encoded
     *
     * @return string The base64 encode of what you passed in
     */
    public static function urlsafeB64Encode($input)
    {
        return str_replace('=', '', strtr(base64_encode($input), '+/', '-_'));
    }

    /**
     * Helper method to create a JSON error.
     *
     * @param int $errno An error number from json_last_error()
     *
     * @return void
     */
    private static function _handleJsonError($errno)
    {
        $messages = array(
            JSON_ERROR_DEPTH => 'Maximum stack depth exceeded',
            JSON_ERROR_CTRL_CHAR => 'Unexpected control character found',
            JSON_ERROR_SYNTAX => 'Syntax error, malformed JSON'
        );
        throw new DomainException(
            isset($messages[$errno]) ? $messages[$errno] : 'Unknown JSON error: ' . $errno
        );
    }

}

//=========================================
//class JWT
$transaksi = new JWT();
$key = "eeee7b7074838a10906c4a3b872debf1";

// include db connect class
require_once "include/config_Nasabah.php";

$tagihans = array();
$token = $_GET['token'];
$decoded = $transaksi->decode($token, $key, array('HS256'));

// $decoded_array = (array) $decoded;

$decoded_array = json_decode($decoded, true);

$METHOD = $decoded_array['action'];



if (isset($METHOD) && $METHOD == 'inquiry' && isset($token)) {
    $VANO = '5012' . $decoded_array['nomorPembayaran'];
    $nomorPembayaran = $decoded_array['nomorPembayaran'];
    $TRXDATE = $decoded_array['tanggalTransaksi'];
    $REFNO = $decoded_array['idTransaksi'];
    $CHANNELID = $decoded_array['kodeChannel'];

    $TRXDATE = date_create($TRXDATE);
    //$TRXDATE = date("Y-m-d h:i:s",strtotime($TRXDATE)); //server publik 39 atau lokal 20
    $TRXDATE = date_format($TRXDATE, "Y-m-d h:i:s"); //server publik 35 atau lokal 22
	$GetUNIT = substr($VANO, 4, 2);
	$GetNIS = substr($VANO, 6, 12);

    //cek NIM
    //$ceknim = "Select NoInduk from mst_personal WHERE concat('751000', LPAD(NoInduk, 10, 0))='".$VANO."' or concat('751000', LPAD(NoLain, 10, 0))='".$VANO."'";
    // $ceknim = "Select NOCUST, NMCUST from scctcust WHERE (LPAD(NOCUST,$length,0)='" . $VANO10 . "' or LPAD(NUM2ND,$length,0)='" . $VANO10 . "') and STCUST=1";
    $ceknim = "Select NOCUST, NMCUST from scctcust WHERE 
		NOCUST ='" . $GetNIS . "'  AND CODE01 = '$GetUNIT' and STCUST=1";
 
    $quceknim = mysql_query($ceknim) or die('Wups...');
    $adanim = mysql_num_rows($quceknim);
    $datanya = mysql_fetch_array($quceknim);
    $Nama = $datanya['NMCUST'];

    if (!$quceknim) { // jika query error
        $ERR = '30';
        $response = array(
            'rc' => 'ERR-DB',
            'action' => 'INQUIRY',
            'msg' => 'Salah format message - RC30',
            'nama' => '',
            'nomorPembayaran' => $nomorPembayaran,
            'idPelanggan' => $nomorPembayaran,
            'totalNominal' => 0, //+ 2000
            'CCY' => '360'
        );
        // echoing JSON response
    } else {

        if ($adanim == 1) {
            $cektagihan = "SELECT
            sum(SCCTBILL.BILLAM)-BILLPAID as nominal, 
            SCCTCUST.NMCUST as Nama,
            SCCTCUST.NUM2ND as NoPend,
            SCCTCUST.NOCUST as NIM,
            SCCTBILL.BILLNM as NamaTagihan
            FROM SCCTBILL
            LEFT JOIN SCCTCUST on SCCTCUST.CUSTID = SCCTBILL.CUSTID 
            where 
            /*( LPAD(NOCUST,10,0)='" . $VANO10 . "' or LPAD(NUM2ND,10,0)='" . $VANO10 . "')*/
            NOCUST ='" . $GetNIS . "'  AND CODE01 = '$GetUNIT'
            AND SCCTBILL.FSTSBolehBayar = 1 
            AND SCCTBILL.PAIDST=0 
            AND SCCTCUST.STCUST = 1
            
            group by SCCTCUST.NMCUST,
            SCCTCUST.NUM2ND,
            SCCTCUST.NOCUST,
            SCCTBILL.BILLNM,
            SCCTBILL.FUrutan
            order by SCCTBILL.FUrutan DESC";
            $listtagihan = mysql_query($cektagihan) or die('witszz...query tagihan opo ki');

            if (!$listtagihan) { // jika query error
                $ERR = '30';
                $response = array(
                    'rc' => 'ERR-DB',
                    'ERR' => $ERR,
                    'action' => 'INQUIRY',
                    'msg' => 'Salah format message - RC30',
                    'nama' => '',
                    'nomorPembayaran' => $VANO,
                    'idPelanggan' => $VANO,
                    'totalNominal' => 0, //+ 2000
                    'CCY' => '360'
                );
            } else {

                $kosong = mysql_num_rows($listtagihan);
                if ($kosong <> 0) { //jika ada data 
                    $total = 0;
                    while ($row = mysql_fetch_array($listtagihan)) {
                        $custname = str_replace("'", "", $row['Nama']);
                        $CUSTNAME = RTRIM(strtoupper($custname));
                        $description1 = 'DEMO SMARTPAYMENT';
                        $description2 = RTRIM($row['NamaTagihan']);
                        $BILL = ($row['nominal'] + 3500) ;
                        // $BILL = $row['nominal'] * 100;
                        // $BILL = $row['nominal'] ;
                    }//while
                    $ERR = '00';
                    $response = array(
                        'rc' => 'OK',
                        'ERR' => $ERR,
                        'action' => 'INQUIRY',
                        'msg' => 'Inquiry Succeeded',
                        'nama' => $Nama,
                        'nomorPembayaran' => $nomorPembayaran,
                        'idPelanggan' => $nomorPembayaran,
                        'totalNominal' => $BILL, //+ 2000
                        'CCY' => '360'
                    );
                } else { // jika VA tidak ada
                    $ERR = '00';
                    $response = array(
                        'rc' => 'OK',
                        'ERR' => $ERR,
                        'action' => 'INQUIRY',
                        'msg' => 'Inquiry Succeeded',
                        'nama' => $Nama,
                        'nomorPembayaran' => $nomorPembayaran,
                        'idPelanggan' => $nomorPembayaran,
                        'totalNominal' => 0, //+ 2000
                        'CCY' => '360'
                    );

                }
            }//if gagal select query
        } elseif ($adanim > 1) {
            $ERR = '12';
            $response = array(
                'rc' => 'ERR-NOT-FOUND',
                'ERR' => $ERR,
                'action' => 'INQUIRY',
                'msg' => 'multiple nomorPembayaran - RC12',
                'nama' => null,
                'nomorPembayaran' => $nomorPembayaran,
                'idPelanggan' => $nomorPembayaran,
                'totalNominal' => 0, //+ 2000
                'CCY' => '360'
            );
        } elseif ($adanim == 0) {//if tidak ada NIM
            $ERR = '15';
            $response = array(
                'rc' => 'ERR-NOT-FOUND',
                'ERR' => $ERR,
                'action' => 'INQUIRY',
                'msg' => 'nomorPembayaran NotFound - RC15',
                'nama' => null,
                'nomorPembayaran' => $nomorPembayaran,
                'idPelanggan' => $nomorPembayaran,
                'totalNominal' => 0, //+ 2000
                'CCY' => '360'
            );
        }
    }
    $jwt = JWT::encode($response, $key);
    //echo $cektagihan ;
    echo $jwt;
    //echo json_encode($response);
} elseif (isset($METHOD) && $METHOD == 'payment' && isset($token)) {


    $VANO = '5012' . $decoded_array['nomorPembayaran'];
    $nomorPembayaran = $decoded_array['nomorPembayaran'];
    $TRXDATE = $decoded_array['tanggalTransaksi'];
    $REFNO = $decoded_array['idTransaksi'];
    $CHANNELID = $decoded_array['kodeChannel'];


    $length = strlen($VANO) - 6;
    $VANO10 = substr($VANO, 6, $length);

    $BILL = $decoded_array['totalNominal'];
    // $PAYMENT = $decoded_array['totalNominal'];
    $PAYMENT = $decoded_array['totalNominal']-3500;

    $TRXDATE = date_create($TRXDATE);
    $TRXDATE = date_format($TRXDATE, "Y-m-d h:i:s");

    if ($VANO == '' || $TRXDATE == '' || $REFNO == '' || $CHANNELID == '' || $PAYMENT == 0) {
        $ERR = '30';
        $response = array(
            'rc' => 'ERR-PARSING-MESSAGE',
            'ERR' => $ERR,
            'action' => 'INQUIRY',
            'msg' => 'Salah format message - RC30',
            'nama' => '',
            'nomorPembayaran' => $VANO,
            'idPelanggan' => $VANO,
            'totalNominal' => 0, //+ 2000
            'CCY' => '360'
        );
    } else {
        $query = "CALL BankBayar ('" . $VANO . "','" . $REFNO . "','" . $TRXDATE . "','" . $CHANNELID . "'," . $PAYMENT . "," . $BILL . ") ";

        $repayment = mysql_query($query);

        if (!$repayment) {
            $ERR = '12';
            $response = array(
                'rc' => 'ERR-DB',
                'ERR' => $ERR,
                'action' => 'INQUIRY',
                'msg' => 'DB ERRROR - RC12',
                'nama' => null,
                'nomorPembayaran' => $nomorPembayaran,
                'idPelanggan' => $nomorPembayaran,
                'totalNominal' => 0, //+ 2000
                'CCY' => '360'
            );
        } else {
            $ERR = '00';
            $response = array(
                'rc' => 'OK',
                'ERR' => $ERR,
                'action' => 'INQUIRY',
                'msg' => 'Payment Succeeded',
                'nama' => $Nama,
                'nomorPembayaran' => $nomorPembayaran,
                'idPelanggan' => $nomorPembayaran,
                'totalNominal' => $PAYMENT, //+ 2000
                'CCY' => '360'
            );
        }
    }

    $jwt = JWT::encode($response, $key);
    echo $jwt;


} elseif (isset($METHOD) && $METHOD == 'REVERSAL' && isset($token)) {

    $ERR = '12';
    $response = array(
        'rc' => 'ERR-INVALID-ACTION',
        'msg' => 'Action is invalid'
    );
    $jwt = JWT::encode($response, $key);
    echo $jwt;
    //echo json_encode($response);

} else {//if tidak ada NIM
    $ERR = '12';
    $response = array(
        'rc' => 'ERR-INVALID-ACTION',
        'msg' => 'Action is invalid'
    );
    $jwt = JWT::encode($response, $key);
    echo $jwt;
    //echo json_encode($response);
}
