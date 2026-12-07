<?php
/**
 * PHPStan extension for model scopes.
 *
 * @package B8\Models
 */

namespace WooCommerceSerialNumbers\B8\Models\PHPStan;

use WooCommerceSerialNumbers\B8\Models\Model;
use WooCommerceSerialNumbers\B8\Models\Query;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\MethodsClassReflectionExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\ObjectType;

/**
 * Tells PHPStan that a query, and its model, have a method for each scope_{name}() of the model.
 *
 * @since 1.0.0
 */
class ScopeMethodsExtension implements MethodsClassReflectionExtension {

	/**
	 * Whether the class has the scope as a method.
	 *
	 * @since 1.0.0
	 *
	 * @param ClassReflection $class_reflection The query or model class.
	 * @param string          $method_name      The called method name.
	 *
	 * @return bool
	 */
	public function hasMethod( ClassReflection $class_reflection, string $method_name ): bool {
		return null !== $this->find_scope( $class_reflection, $method_name );
	}

	/**
	 * Get the scope as a method returning the model's query.
	 *
	 * @since 1.0.0
	 *
	 * @param ClassReflection $class_reflection The query or model class.
	 * @param string          $method_name      The called method name.
	 *
	 * @return MethodReflection
	 */
	public function getMethod( ClassReflection $class_reflection, string $method_name ): MethodReflection {
		list( $model, $scope ) = $this->find_scope( $class_reflection, $method_name );

		return new ScopeMethodReflection( $class_reflection, $method_name, $scope, new GenericObjectType( Query::class, array( new ObjectType( $model->getName() ) ) ) );
	}

	/**
	 * Find the model and its scope_{name}() method behind a call on a query or a model.
	 *
	 * @since 1.0.0
	 *
	 * @param ClassReflection $class_reflection The query or model class.
	 * @param string          $method_name      The called method name.
	 *
	 * @return array{0: ClassReflection, 1: ExtendedMethodReflection}|null
	 */
	private function find_scope( ClassReflection $class_reflection, string $method_name ): ?array {
		$models = array();
		if ( $class_reflection->is( Query::class ) ) {
			$model_type = $class_reflection->getActiveTemplateTypeMap()->getType( 'TModel' );
			$models     = null === $model_type ? array() : $model_type->getObjectClassReflections();
		} elseif ( $class_reflection->is( Model::class ) ) {
			$models = array( $class_reflection );
		}

		foreach ( $models as $model ) {
			if ( $model->hasNativeMethod( 'scope_' . $method_name ) ) {
				return array( $model, $model->getNativeMethod( 'scope_' . $method_name ) );
			}
		}

		return null;
	}
}
