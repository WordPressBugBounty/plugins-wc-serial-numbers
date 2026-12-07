<?php

namespace WooCommerceSerialNumbers\Models;

use WooCommerceSerialNumbers\B8\Models\Utilities\DateUtil;

defined( 'ABSPATH' ) || exit;

/**
 * Class Model.
 *
 * Base model built on the b8 models package.
 *
 * @since   1.0.0
 * @package WooCommerceSerialNumbers\Models
 */
abstract class Model extends \WooCommerceSerialNumbers\B8\Models\Model {

	/**
	 * Hook prefix for the model.
	 *
	 * Hooks are fired as "{hook_prefix}_{object_type}_{hook}", which resolves
	 * to the "wc_serial_numbers_key_*" and "wc_serial_numbers_activation_*" names.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	protected $hook_prefix = 'wc_serial_numbers';

	/*
	|--------------------------------------------------------------------------
	| Static Methods
	|--------------------------------------------------------------------------
	*/

	/**
	 * Query the database for items or a count.
	 *
	 * Accepts the query arguments of the old framework model, which released
	 * integrations (e.g. Pro) still pass: `limit`, `offset`, `fields`, `count`
	 * and `where_query`, with results ordered by id ascending by default.
	 *
	 * @param array|string|null $args Query arguments. Null returns the query builder.
	 *
	 * @since 1.0.0
	 * @return \WooCommerceSerialNumbers\B8\Models\Query|array|int Query builder, items or count.
	 */
	public static function query( $args = null ) {
		if ( null === $args ) {
			return parent::query();
		}

		$args  = wp_parse_args( $args );
		$query = static::legacy_query( $args );

		return empty( $args['count'] ) ? $query->get() : $query->count();
	}

	/**
	 * Get the total number of items matching the query arguments.
	 *
	 * @param array|string|null $args Query arguments.
	 *
	 * @since 1.0.0
	 * @return int
	 */
	public static function count( $args = null ) {
		return static::legacy_query( wp_parse_args( null === $args ? array() : $args ) )->count();
	}

	/**
	 * Build a native query from the old framework model's query arguments.
	 *
	 * @param array $args Query arguments.
	 *
	 * @since 2.4.0
	 * @return \WooCommerceSerialNumbers\B8\Models\Query
	 */
	protected static function legacy_query( $args ) {
		$query = parent::query();

		// Verbose operators the old model accepted but b8 names differently.
		$operator_map = array(
			'GREATER THAN' => '>',
			'LESS THAN'    => '<',
			'FIND_IN_SET'  => 'FIND IN SET',
			'NOT_IN_SET'   => 'NOT FIND IN SET',
		);

		foreach ( (array) ( $args['where_query'] ?? array() ) as $key => $clause ) {
			// Support the `'column' => 'value'` shorthand the old model also allowed.
			if ( ! is_array( $clause ) && ! is_numeric( $key ) ) {
				$clause = array(
					'column'  => $key,
					'value'   => $clause,
					'compare' => '=',
				);
			}

			if ( empty( $clause['column'] ) ) {
				continue;
			}

			$operator = strtoupper( $clause['operator'] ?? ( $clause['compare'] ?? '=' ) );
			$query->where( $clause['column'], $operator_map[ $operator ] ?? $operator, $clause['value'] ?? null );
		}

		if ( 'ids' === ( $args['fields'] ?? '' ) ) {
			$query->select( 'ids' );
		}

		// A limit of -1 returns every row; the native per_page var stops at 100.
		$per_page = (int) ( $args['per_page'] ?? 0 );
		$query->limit( $per_page > 0 ? $per_page : ( $args['limit'] ?? 20 ), $args['offset'] ?? 0 );

		foreach ( array( 'include', 'exclude' ) as $name ) {
			if ( isset( $args[ $name ] ) ) {
				$args[ $name ] = array_filter( wp_parse_id_list( $args[ $name ] ) );
			}
		}

		$args += array(
			'orderby' => 'id',
			'order'   => 'ASC',
		);

		return $query->set( array_diff_key( $args, array_flip( array( 'where_query', 'fields', 'limit', 'per_page', 'offset', 'count', 'no_count', 'output' ) ) ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Deprecated Methods
	|--------------------------------------------------------------------------
	|
	| Backward-compatibility shims for the old framework model public API. New
	| code should use the b8 equivalents. They carry an @deprecated tag (no
	| runtime notice, to avoid flooding logs from hot call paths) and are grouped
	| here so the whole block can be removed in a future release.
	|
	| Note: the old static `get( $id )` is not shimmable. The b8 base defines
	| `get()` as an instance attribute getter, so use `find()` instead.
	|
	*/

	/**
	 * Get the object data as an array.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use get_attributes().
	 * @return array
	 */
	public function get_data() {
		return $this->get_attributes();
	}

	/**
	 * Set a collection of props from an array.
	 *
	 * @param array $props Key value pairs to set.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use fill().
	 * @return static
	 */
	public function set_data( $props ) {
		return $this->fill( $props );
	}

	/**
	 * Get a prop value.
	 *
	 * @param string $prop    Name of prop to get.
	 * @param string $context Unused. Kept for backward compatibility.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use property access, e.g. $model->prop.
	 * @return mixed
	 */
	public function get_prop( $prop, $context = 'edit' ) {
		return $this->get( $prop );
	}

	/**
	 * Set a prop value.
	 *
	 * @param string $prop  Name of prop to set.
	 * @param mixed  $value Value to set.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use property access, e.g. $model->prop = $value.
	 * @return void
	 */
	public function set_prop( $prop, $value ) {
		$this->set( $prop, $value );
	}

	/**
	 * Get a date prop formatted as a string.
	 *
	 * @param string $prop    Name of prop to get.
	 * @param string $context Unused. Kept for backward compatibility.
	 * @param string $format  Date format.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use property access; date columns are cast to DateTime.
	 * @return string|null
	 */
	public function get_date_prop( $prop, $context = 'edit', $format = 'Y-m-d H:i:s' ) {
		$value = $this->get( $prop );
		if ( $value instanceof \DateTime ) {
			return $value->format( $format );
		}

		$timestamp = DateUtil::strtotime( $value );

		return $timestamp ? wp_date( $format, $timestamp ) : null;
	}

	/**
	 * Set a date prop.
	 *
	 * @param string         $prop   Name of prop to set.
	 * @param string|integer $value  Value of the prop.
	 * @param string         $format Unused. Kept for backward compatibility.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use property access; date columns are cast on write.
	 * @return void
	 */
	public function set_date_prop( $prop, $value, $format = 'Y-m-d H:i:s' ) {
		$this->set( $prop, $value );
	}

	/**
	 * Get the core (column-backed) data.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use get_attributes().
	 * @return array
	 */
	public function get_core_data() {
		return wp_array_slice_assoc( $this->get_attributes(), $this->get_columns() );
	}

	/**
	 * Get the core data keys (column names).
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use get_columns().
	 * @return array
	 */
	public function get_core_data_keys() {
		return $this->get_columns();
	}

	/**
	 * Whether the object has been read from the database.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use exists().
	 * @return bool
	 */
	public function get_object_read() {
		return $this->exists();
	}

	/**
	 * Whether the object has been read from the database.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 Use exists().
	 * @return bool
	 */
	public function is_object_read() {
		return $this->exists();
	}

	/**
	 * Mark the object as read from (existing in) the database.
	 *
	 * @param bool $read Whether the object exists in the database.
	 *
	 * @since      1.0.0
	 * @deprecated 2.3.5 The b8 model manages existence automatically.
	 * @return void
	 */
	public function set_object_read( $read = true ) {
		$this->exists = (bool) $read;
	}
}
