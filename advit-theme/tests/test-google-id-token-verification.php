<?php
/**
 * Focused tests for Google ID-token signature and claim verification.
 *
 * Run standalone: php advit-theme/tests/test-google-id-token-verification.php
 *
 * @package Advit_Theme
 */

declare(strict_types=1);

if ( ! extension_loaded( 'openssl' ) || ! function_exists( 'mb_strlen' ) ) {
	echo "SKIP: Google ID-token tests require OpenSSL and mbstring." . PHP_EOL;
	exit( 0 );
}

define( 'ABSPATH', __DIR__ . DIRECTORY_SEPARATOR );

function add_action( ...$args ): void {}
function add_filter( ...$args ): void {}
function is_wp_error( $thing ): bool {
	return false;
}
function get_transient( string $key ) {
	return $GLOBALS['advit_test_transients'][ $key ] ?? false;
}
function set_transient( string $key, $value, int $expiration = 0 ): bool {
	$GLOBALS['advit_test_transients'][ $key ] = $value;
	return true;
}
function wp_remote_get( string $url, array $args = array() ): array {
	$GLOBALS['advit_test_google_requests'][] = array(
		'url'  => $url,
		'args' => $args,
	);
	return array(
		'response' => array( 'code' => (int) ( $GLOBALS['advit_test_google_response_code'] ?? 200 ) ),
		'headers'  => array( 'cache-control' => 'public, max-age=3600' ),
		'body'     => wp_json_encode( $GLOBALS['advit_test_google_jwks'] ),
	);
}
function wp_remote_retrieve_response_code( array $response ): int {
	return (int) ( $response['response']['code'] ?? 0 );
}
function wp_remote_retrieve_body( array $response ): string {
	return (string) ( $response['body'] ?? '' );
}
function wp_remote_retrieve_header( array $response, string $header ): string {
	return (string) ( $response['headers'][ strtolower( $header ) ] ?? '' );
}
function wp_json_encode( $value ): string {
	return (string) json_encode( $value );
}

require_once __DIR__ . '/../inc/forms.php';
require_once __DIR__ . '/../../advit-education-management/vendor/autoload.php';

$failures = array();
$expect = static function ( bool $condition, string $label ) use ( &$failures ): void {
	if ( ! $condition ) {
		$failures[] = $label;
	}
};

$openssl_config = tempnam( sys_get_temp_dir(), 'advit-google-token-' );
if ( false === $openssl_config ) {
	fwrite( STDERR, 'Unable to create a temporary OpenSSL config.' . PHP_EOL );
	exit( 1 );
}
file_put_contents( $openssl_config, '' );
register_shutdown_function(
	static function () use ( $openssl_config ): void {
		if ( is_file( $openssl_config ) ) {
			unlink( $openssl_config );
		}
	}
);

$signing_key = openssl_pkey_new(
	array(
		'config'            => $openssl_config,
		'private_key_type'  => OPENSSL_KEYTYPE_RSA,
		'private_key_bits'  => 2048,
	)
);
$other_key = openssl_pkey_new(
	array(
		'config'            => $openssl_config,
		'private_key_type'  => OPENSSL_KEYTYPE_RSA,
		'private_key_bits'  => 2048,
	)
);
if ( ! $signing_key || ! $other_key ) {
	fwrite( STDERR, 'Unable to generate RSA keys for the Google ID-token tests.' . PHP_EOL );
	exit( 1 );
}

$base64url_encode = static function ( string $value ): string {
	return rtrim( strtr( base64_encode( $value ), '+/', '-_' ), '=' );
};
$make_token = static function ( array $claims, $key, string $key_id = 'advit-test-key', string $algorithm = 'RS256' ) use ( $base64url_encode ): string {
	$header = $base64url_encode( (string) json_encode( array( 'alg' => $algorithm, 'kid' => $key_id ) ) );
	$payload = $base64url_encode( (string) json_encode( $claims ) );
	$input = $header . '.' . $payload;
	openssl_sign( $input, $signature, $key, OPENSSL_ALGO_SHA256 );
	return $input . '.' . $base64url_encode( $signature );
};
$signing_details = openssl_pkey_get_details( $signing_key );
$GLOBALS['advit_test_google_jwks'] = array(
	'keys' => array(
		array(
			'kty' => 'RSA',
			'kid' => 'advit-test-key',
			'use' => 'sig',
			'alg' => 'RS256',
			'n'   => $base64url_encode( $signing_details['rsa']['n'] ),
			'e'   => $base64url_encode( $signing_details['rsa']['e'] ),
		),
	),
);
$GLOBALS['advit_test_transients'] = array();
$GLOBALS['advit_test_google_requests'] = array();
$GLOBALS['advit_test_google_response_code'] = 200;

$valid_claims = array(
	'iss'            => 'https://accounts.google.com',
	'aud'            => 'advit-test-client',
	'exp'            => time() + 3600,
	'iat'            => time(),
	'sub'            => 'google-test-subject',
	'email'          => 'learner@example.test',
	'email_verified' => true,
);
$valid_token = $make_token( $valid_claims, $signing_key );
$verified = advit_theme_verify_google_id_token( $valid_token, 'advit-test-client' );
$expect( is_array( $verified ) && 'learner@example.test' === ( $verified['email'] ?? '' ), 'valid signed token should verify' );
$expect( 1 === count( $GLOBALS['advit_test_google_requests'] ), 'Google signing keys should be fetched once on first verification' );
$expect( is_array( advit_theme_verify_google_id_token( $valid_token, 'advit-test-client' ) ), 'cached Google signing keys should verify a second token' );
$expect( 1 === count( $GLOBALS['advit_test_google_requests'] ), 'cached keys should avoid a second request' );
$expect( 'https://www.googleapis.com/oauth2/v3/certs' === $GLOBALS['advit_test_google_requests'][0]['url'], 'the signing-key request should use Google’s fixed HTTPS endpoint' );
$expect( ! isset( $GLOBALS['advit_test_google_requests'][0]['args']['body'] ), 'ID tokens should not be sent to Google in a request body or URL' );

$wrong_audience = $valid_claims;
$wrong_audience['aud'] = 'another-client';
$expect( null === advit_theme_verify_google_id_token( $make_token( $wrong_audience, $signing_key ), 'advit-test-client' ), 'wrong audience should be rejected' );

$expired_claims = $valid_claims;
$expired_claims['exp'] = time() - 10;
$expect( null === advit_theme_verify_google_id_token( $make_token( $expired_claims, $signing_key ), 'advit-test-client' ), 'expired token should be rejected' );

$wrong_issuer = $valid_claims;
$wrong_issuer['iss'] = 'https://attacker.example';
$expect( null === advit_theme_verify_google_id_token( $make_token( $wrong_issuer, $signing_key ), 'advit-test-client' ), 'untrusted issuer should be rejected' );

$unverified_email = $valid_claims;
$unverified_email['email_verified'] = false;
$expect( null === advit_theme_verify_google_id_token( $make_token( $unverified_email, $signing_key ), 'advit-test-client' ), 'unverified email should be rejected' );

$expect( null === advit_theme_verify_google_id_token( $make_token( $valid_claims, $signing_key, 'advit-test-key', 'HS256' ), 'advit-test-client' ), 'unsupported signing algorithm should be rejected' );
$expect( null === advit_theme_verify_google_id_token( $make_token( $valid_claims, $other_key ), 'advit-test-client' ), 'invalid signature should be rejected' );
$expect( null === advit_theme_verify_google_id_token( $make_token( $valid_claims, $signing_key, 'rotated-test-key' ), 'advit-test-client' ), 'unknown key id should be rejected after a key refresh' );
$expect( 2 === count( $GLOBALS['advit_test_google_requests'] ), 'unknown key ids should trigger at most one throttled refresh' );
$expect( null === advit_theme_verify_google_id_token( 'not-a-token', 'advit-test-client' ), 'malformed token should be rejected before requesting keys' );

$multi_audience = $valid_claims;
$multi_audience['aud'] = array( 'advit-test-client', 'another-client' );
$multi_audience['azp'] = 'advit-test-client';
$expect( is_array( advit_theme_verify_google_id_token( $make_token( $multi_audience, $signing_key ), 'advit-test-client' ) ), 'multiple audiences should require and accept the matching authorized party' );
$multi_audience['azp'] = 'another-client';
$expect( null === advit_theme_verify_google_id_token( $make_token( $multi_audience, $signing_key ), 'advit-test-client' ), 'a mismatched authorized party should be rejected' );

$GLOBALS['advit_test_transients'] = array();
$GLOBALS['advit_test_google_requests'] = array();
$GLOBALS['advit_test_google_response_code'] = 503;
$expect( null === advit_theme_verify_google_id_token( $valid_token, 'advit-test-client' ), 'sign-in should fail closed when Google signing keys are unavailable' );
$expect( 1 === count( $GLOBALS['advit_test_google_requests'] ), 'a failed initial signing-key request should not be retried immediately' );

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo 'Google ID-token signature and claim checks passed.' . PHP_EOL;
