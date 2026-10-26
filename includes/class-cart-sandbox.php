<?php
/**
 * A throw-away WooCommerce cart.
 *
 * WooCommerce works out shipping, free-shipping limits, taxes, coupons and fees from the cart. To get
 * exactly the same numbers as the normal checkout, we put a temporary cart in place for a moment and
 * then give the shopper back their own cart, customer and session untouched.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Runs code against a temporary cart.
 */
class Cart_Sandbox {

	/**
	 * Calls $callback( WC_Cart $cart, WC_Customer $customer ) with a temporary cart in place.
	 *
	 * @param callable $callback Work to do.
	 * @return mixed What the callback returns.
	 */
	public static function run( callable $callback ) {
		if ( function_exists( 'wc_load_cart' ) && ( null === WC()->cart || null === WC()->session || null === WC()->customer ) ) {
			wc_load_cart();
		}

		$wc            = WC();
		$real_cart     = $wc->cart;
		$real_customer = $wc->customer;
		$snapshot      = $wc->session ? self::session_state( $wc->session ) : null;

		// Pause the real cart's own hooks: when our cart recalculates, the real cart would otherwise save itself
		// to the session and, being empty, wipe the chosen shipping method.
		$paused = $real_cart ? self::detach_object_hooks( self::cart_objects( $real_cart ) ) : array();

		// Stop the temporary cart from writing itself into the shopper's session or cookies.
		add_filter( 'woocommerce_cart_session_initialize', '__return_false', PHP_INT_MAX );
		$cart = new \WC_Cart();
		remove_filter( 'woocommerce_cart_session_initialize', '__return_false', PHP_INT_MAX );

		// A copy of the customer, so a typed address is not saved into their session.
		$customer = $real_customer ? clone $real_customer : new \WC_Customer( get_current_user_id(), true );

		$wc->cart     = $cart;
		$wc->customer = $customer;

		if ( $wc->session ) {
			// Start with no notices and no resumable order, so nothing from the real cart leaks in.
			$wc->session->set( 'wc_notices', null );
			$wc->session->set( 'order_awaiting_payment', null );
		}

		try {
			return $callback( $cart, $customer );
		} finally {
			self::detach_object_hooks( self::cart_objects( $cart ) );
			foreach ( $paused as $hook ) {
				add_filter( $hook[0], $hook[1], $hook[2], $hook[3] );
			}

			$wc->cart     = $real_cart;
			$wc->customer = $real_customer;

			if ( $wc->session && null !== $snapshot ) {
				self::session_state( $wc->session, $snapshot );
			}
		}
	}

	/**
	 * Reads, or puts back, the in-memory session data.
	 *
	 * WC_Session keeps it in protected properties and has no public way to copy it, so we read it
	 * from inside the object's own scope.
	 *
	 * @param \WC_Session $session Session object.
	 * @param array|null  $state   State to restore; null to read.
	 * @return array|null State when reading.
	 */
	private static function session_state( $session, $state = null ) {
		$access = \Closure::bind(
			function ( $restore ) {
				if ( null === $restore ) {
					return array(
						'data'  => $this->_data,
						'dirty' => $this->_dirty,
					);
				}
				$this->_data  = $restore['data'];
				$this->_dirty = $restore['dirty'];
				return null;
			},
			$session,
			\WC_Session::class
		);
		return $access( $state );
	}

	/**
	 * A cart and the helper objects that hook into WordPress on its behalf.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return object[]
	 */
	private static function cart_objects( $cart ) {
		// The cart keeps its session handler in a protected property.
		$session = \Closure::bind(
			function () {
				return $this->session;
			},
			$cart,
			\WC_Cart::class
		);
		return array( $cart, $session(), $cart->fees_api() );
	}

	/**
	 * Removes every hook callback that belongs to one of the given objects.
	 *
	 * @param object[] $objects Objects.
	 * @return array[] Removed callbacks as [hook, callback, priority, accepted args], to add back later.
	 */
	private static function detach_object_hooks( array $objects ) {
		global $wp_filter;

		$removed = array();
		$objects = array_filter( $objects, 'is_object' );
		if ( ! $objects || empty( $wp_filter ) ) {
			return $removed;
		}

		foreach ( $wp_filter as $hook_name => $hook ) {
			if ( ! $hook instanceof \WP_Hook ) {
				continue;
			}
			foreach ( $hook->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if ( is_array( $function ) && isset( $function[0] ) && is_object( $function[0] ) && in_array( $function[0], $objects, true ) ) {
						remove_filter( $hook_name, $function, $priority );
						$removed[] = array( $hook_name, $function, $priority, (int) $callback['accepted_args'] );
					}
				}
			}
		}
		return $removed;
	}
}
