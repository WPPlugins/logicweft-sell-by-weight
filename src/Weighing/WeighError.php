<?php
/**
 * Why a weighing was refused.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Weighing;

use RuntimeException;

/**
 * Thrown when weights cannot be recorded. The code is a stable string the REST layer maps to a status and message;
 * $data carries details (for example the lines outside their range). The exception message is never shown.
 */
final class WeighError extends RuntimeException {

	public const BUSY          = 'lwwp_busy';
	public const NOT_FOUND     = 'lwwp_not_found';
	public const ALREADY       = 'lwwp_already_weighed';
	public const MISSING       = 'lwwp_missing_weight';
	public const INVALID       = 'lwwp_invalid_weight';
	public const OUT_OF_RANGE  = 'lwwp_out_of_range';
	public const NOT_WEIGHABLE = 'lwwp_not_weighable';
	public const NOT_TAKEN     = 'lwwp_payment_not_taken';

	/**
	 * An error.
	 *
	 * @param string               $error_code One of the constants.
	 * @param array<string, mixed> $data       Details.
	 */
	public function __construct( public readonly string $error_code, public readonly array $data = array() ) {
		parent::__construct( $error_code );
	}
}
