<?php
/**
 * PHPStan method reflection for a model scope.
 *
 * @package B8\Models
 */

namespace WooCommerceSerialNumbers\B8\Models\PHPStan;

use PHPStan\Reflection\ClassMemberReflection;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\FunctionVariant;
use PHPStan\Reflection\MethodReflection;
use PHPStan\TrinaryLogic;
use PHPStan\Type\Generic\TemplateTypeMap;
use PHPStan\Type\Type;

/**
 * A scope_{name}() method seen as {name}(): the scope's parameters after the query, returning the query.
 *
 * @since 1.0.0
 */
class ScopeMethodReflection implements MethodReflection {

	/**
	 * The class the scope is called on.
	 *
	 * @since 1.0.0
	 * @var ClassReflection
	 */
	private $declaring_class;

	/**
	 * The called method name.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private $name;

	/**
	 * The model's scope_{name}() method.
	 *
	 * @since 1.0.0
	 * @var ExtendedMethodReflection
	 */
	private $scope;

	/**
	 * The query type the call returns.
	 *
	 * @since 1.0.0
	 * @var Type
	 */
	private $return_type;

	/**
	 * Scope method reflection constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param ClassReflection          $declaring_class The class the scope is called on.
	 * @param string                   $name            The called method name.
	 * @param ExtendedMethodReflection $scope           The model's scope_{name}() method.
	 * @param Type                     $return_type     The query type the call returns.
	 */
	public function __construct( ClassReflection $declaring_class, string $name, ExtendedMethodReflection $scope, Type $return_type ) {
		$this->declaring_class = $declaring_class;
		$this->name            = $name;
		$this->scope           = $scope;
		$this->return_type     = $return_type;
	}

	/**
	 * Get the class the scope is called on.
	 *
	 * @since 1.0.0
	 * @return ClassReflection
	 */
	public function getDeclaringClass(): ClassReflection {
		return $this->declaring_class;
	}

	/**
	 * Whether the method is static.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public function isStatic(): bool {
		return false;
	}

	/**
	 * Whether the method is private.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public function isPrivate(): bool {
		return false;
	}

	/**
	 * Whether the method is public.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public function isPublic(): bool {
		return true;
	}

	/**
	 * Get the scope's doc comment.
	 *
	 * @since 1.0.0
	 * @return string|null
	 */
	public function getDocComment(): ?string {
		return $this->scope->getDocComment();
	}

	/**
	 * Get the called method name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public function getName(): string {
		return $this->name;
	}

	/**
	 * Get the prototype.
	 *
	 * @since 1.0.0
	 * @return ClassMemberReflection
	 */
	public function getPrototype(): ClassMemberReflection {
		return $this;
	}

	/**
	 * Get the variants: the scope's parameters after the query, returning the query.
	 *
	 * @since 1.0.0
	 * @return list<FunctionVariant>
	 */
	public function getVariants(): array {
		$parameters = $this->scope->getOnlyVariant()->getParameters();

		return array( new FunctionVariant( TemplateTypeMap::createEmpty(), null, array_values( array_slice( $parameters, 1 ) ), $this->scope->getOnlyVariant()->isVariadic(), $this->return_type ) );
	}

	/**
	 * Whether the method is deprecated.
	 *
	 * @since 1.0.0
	 * @return TrinaryLogic
	 */
	public function isDeprecated(): TrinaryLogic {
		return $this->scope->isDeprecated();
	}

	/**
	 * Get the deprecation description.
	 *
	 * @since 1.0.0
	 * @return string|null
	 */
	public function getDeprecatedDescription(): ?string {
		return $this->scope->getDeprecatedDescription();
	}

	/**
	 * Whether the method is final.
	 *
	 * @since 1.0.0
	 * @return TrinaryLogic
	 */
	public function isFinal(): TrinaryLogic {
		return TrinaryLogic::createNo();
	}

	/**
	 * Whether the method is internal.
	 *
	 * @since 1.0.0
	 * @return TrinaryLogic
	 */
	public function isInternal(): TrinaryLogic {
		return $this->scope->isInternal();
	}

	/**
	 * Get the thrown type.
	 *
	 * @since 1.0.0
	 * @return Type|null
	 */
	public function getThrowType(): ?Type {
		return $this->scope->getThrowType();
	}

	/**
	 * Whether the method has side effects.
	 *
	 * @since 1.0.0
	 * @return TrinaryLogic
	 */
	public function hasSideEffects(): TrinaryLogic {
		return TrinaryLogic::createYes();
	}
}
