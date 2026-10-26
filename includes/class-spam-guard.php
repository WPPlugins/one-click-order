<?php
/**
 * Stops bots, repeat clicks and order floods.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Honeypot field, form token, minimum fill time and a per-visitor limit.
 */
class Spam_Guard {

	/**
	 * Real people need at least this many seconds to fill the form.
	 */
	const MIN_SECONDS = 2;

	/**
	 * Tokens older than this are refreshed by the browser.
	 */
	const MAX_AGE = DAY_IN_SECONDS;

	/**
	 * A new signed form token: "time.id.signature".
	 *
	 * @return string
	 */
	public static function make_token() {
		$time = time();
		$id   = str_replace( '-', '', wp_generate_uuid4() );
		return $time . '.' . $id . '.' . self::sign( $time . '.' . $id );
	}

	/**
	 * Checks a submission before it becomes an order.
	 *
	 * @param array $input Unslashed `oco` input.
	 * @return true|\WP_Error Error code 'refresh' asks the browser to get a fresh token and try again.
	 */
	public static function check( array $input ) {
		if ( ! empty( $input['website'] ) ) {
			return new \WP_Error( 'general', __( 'Sorry, your order could not be placed.', 'one-click-order' ) );
		}

		$token = self::parse( isset( $input['token'] ) ? (string) $input['token'] : '' );
		if ( ! $token || time() - $token['time'] > self::MAX_AGE ) {
			return new \WP_Error( 'refresh', __( 'This form has expired. Please try again.', 'one-click-order' ) );
		}
		if ( time() - $token['time'] < self::MIN_SECONDS ) {
			return new \WP_Error( 'general', __( 'Please wait a moment and try again.', 'one-click-order' ) );
		}

		$limit = (int) Settings::value( 'rate_limit', 5 );
		if ( $limit > 0 && self::recent_orders() >= $limit && ! current_user_can( 'manage_woocommerce' ) ) {
			return new \WP_Error( 'general', __( 'You have placed many orders in a short time. Please try again later or contact us.', 'one-click-order' ) );
		}

		return true;
	}

	/**
	 * Order already placed with this token (double click or retry), if any.
	 *
	 * @param array $input Unslashed `oco` input.
	 * @return array|null Previous result.
	 */
	public static function previous_result( array $input ) {
		$token = self::parse( isset( $input['token'] ) ? (string) $input['token'] : '' );
		if ( ! $token ) {
			return null;
		}
		$result = get_transient( 'oneclickorder_done_' . $token['id'] );
		return is_array( $result ) ? $result : null;
	}

	/**
	 * Remembers a placed order for this token and counts it for the visitor limit.
	 *
	 * @param array $input  Unslashed `oco` input.
	 * @param array $result Place result.
	 */
	public static function remember( array $input, array $result ) {
		$token = self::parse( isset( $input['token'] ) ? (string) $input['token'] : '' );
		if ( $token ) {
			set_transient( 'oneclickorder_done_' . $token['id'], $result, 30 * MINUTE_IN_SECONDS );
		}

		$key    = self::visitor_key();
		$data   = get_transient( $key );
		$data   = is_array( $data ) ? $data : array();
		$now    = time();
		$data   = array_values(
			array_filter(
				$data,
				static function ( $time ) use ( $now ) {
					return $now - (int) $time < HOUR_IN_SECONDS;
				}
			)
		);
		$data[] = $now;
		set_transient( $key, $data, HOUR_IN_SECONDS );
	}

	/**
	 * Orders from this visitor in the last hour.
	 *
	 * @return int
	 */
	private static function recent_orders() {
		$data = get_transient( self::visitor_key() );
		if ( ! is_array( $data ) ) {
			return 0;
		}
		$now = time();
		return count(
			array_filter(
				$data,
				static function ( $time ) use ( $now ) {
					return $now - (int) $time < HOUR_IN_SECONDS;
				}
			)
		);
	}

	/**
	 * Transient key for this visitor (hashed IP address).
	 *
	 * @return string
	 */
	private static function visitor_key() {
		$ip = class_exists( 'WC_Geolocation' ) ? \WC_Geolocation::get_ip_address() : '';
		return 'oneclickorder_rl_' . substr( self::sign( 'ip|' . $ip ), 0, 20 );
	}

	/**
	 * Reads a token.
	 *
	 * @param string $token Token.
	 * @return array{time: int, id: string}|null
	 */
	private static function parse( $token ) {
		$parts = explode( '.', $token );
		if ( 3 !== count( $parts ) || ! ctype_digit( $parts[0] ) || ! ctype_alnum( $parts[1] ) ) {
			return null;
		}
		if ( ! hash_equals( self::sign( $parts[0] . '.' . $parts[1] ), $parts[2] ) ) {
			return null;
		}
		return array(
			'time' => (int) $parts[0],
			'id'   => $parts[1],
		);
	}

	/**
	 * Signs a value with the site's secret keys.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function sign( $value ) {
		return hash_hmac( 'sha256', $value, wp_salt( 'nonce' ) );
	}
}
