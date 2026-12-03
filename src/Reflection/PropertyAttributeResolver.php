<?php
/**
 * PropertyAttributeResolver for PressGang static analysis.
 */

namespace PressGang\PHPStan\Reflection;

use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\Constant\ConstantBooleanType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Resolves Timber model methods exposed with #[Property], which PressGang
 * answers through Timber's own meta lookup with no trait on the model.
 */
final class PropertyAttributeResolver {
	public const ATTRIBUTE = 'PressGang\\Attributes\\Property';
	public const ENTITY    = 'Timber\\CoreEntity';

	/**
	 * Exposed field => method name, by class name.
	 *
	 * @var array<string, array<string, string>>
	 */
	private array $methods = array();

	/**
	 * Names the method that answers a field, or null when none is marked.
	 *
	 * @param ClassReflection $class_reflection Class being analysed.
	 * @param string          $field Requested field name.
	 * @return string|null
	 */
	public function method( ClassReflection $class_reflection, string $field ): ?string {
		$name = $class_reflection->getName();
		if ( ! isset( $this->methods[ $name ] ) ) {
			$this->methods[ $name ] = $this->discover( $class_reflection );
		}
		return $this->methods[ $name ][ $field ] ?? null;
	}

	/**
	 * Types `$model->meta( 'field' )`: the marked method's own return type.
	 *
	 * @param ClassReflection $class_reflection Class being analysed.
	 * @param string          $field Requested field name.
	 * @return Type|null
	 */
	public function meta_type( ClassReflection $class_reflection, string $field ): ?Type {
		$method = $this->method( $class_reflection, $field );
		if ( null === $method || ! $this->timber_owns( $class_reflection, 'meta' ) ) {
			return null;
		}
		$types = array();
		foreach ( $class_reflection->getNativeMethod( $method )->getVariants() as $variant ) {
			$types[] = $variant->getReturnType();
		}
		return TypeCombinator::union( ...$types );
	}

	/**
	 * Types `$model->field`: Timber's __get() keeps a truthy meta value and
	 * returns false for anything else.
	 *
	 * @param ClassReflection $class_reflection Class being analysed.
	 * @param string          $field Requested field name.
	 * @return Type|null
	 */
	public function property_type( ClassReflection $class_reflection, string $field ): ?Type {
		$type = $this->meta_type( $class_reflection, $field );
		if ( null === $type || ! $this->timber_owns( $class_reflection, '__get' ) ) {
			return null;
		}
		if ( $type->toBoolean()->isTrue()->yes() ) {
			return $type;
		}
		return TypeCombinator::union( TypeCombinator::removeFalsey( $type ), new ConstantBooleanType( false ) );
	}

	/**
	 * Leaves a model that overrides Timber's dispatch to its declared behaviour.
	 *
	 * @param ClassReflection $class_reflection Class being analysed.
	 * @param string          $method Dispatch method name.
	 * @return bool
	 */
	private function timber_owns( ClassReflection $class_reflection, string $method ): bool {
		return $class_reflection->hasNativeMethod( $method )
			&& str_starts_with( $class_reflection->getNativeMethod( $method )->getDeclaringClass()->getName(), 'Timber\\' );
	}

	/**
	 * Maps exposed field names to their methods for one class.
	 *
	 * @param ClassReflection $class_reflection Class being analysed.
	 * @return array<string, string>
	 */
	private function discover( ClassReflection $class_reflection ): array {
		if ( ! $class_reflection->isSubclassOf( self::ENTITY ) ) {
			return array();
		}
		$methods = array();
		foreach ( $class_reflection->getNativeReflection()->getMethods() as $method ) {
			$attribute = $this->attribute( $method );
			if ( null === $attribute ) {
				continue;
			}
			$arguments = $attribute->getArguments();
			$field     = $arguments[0] ?? $arguments['name'] ?? null;
			$name      = $method->getName();
			if ( ! is_string( $field ) ) {
				$field = str_starts_with( $name, 'get_' ) ? substr( $name, 4 ) : $name;
			}
			$methods[ $field ] = $name;
		}
		return $methods;
	}

	/**
	 * Mirrors the runtime walk: an override without #[Property] inherits the parent's.
	 *
	 * @param \ReflectionMethod $method Method to inspect.
	 * @return \ReflectionAttribute<object>|null
	 */
	private function attribute( \ReflectionMethod $method ): ?\ReflectionAttribute {
		while ( true ) {
			$attributes = $method->getAttributes( self::ATTRIBUTE );
			if ( array() !== $attributes ) {
				return $attributes[0];
			}
			$parent = $method->getDeclaringClass()->getParentClass();
			if ( false === $parent || ! $parent->hasMethod( $method->getName() ) ) {
				return null;
			}
			$method = $parent->getMethod( $method->getName() );
		}
	}
}
