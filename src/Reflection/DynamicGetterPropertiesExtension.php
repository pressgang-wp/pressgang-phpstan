<?php
/**
 * DynamicGetterPropertiesExtension for PressGang static analysis.
 */

namespace PressGang\PHPStan\Reflection;

use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertiesClassReflectionExtension;
use PHPStan\Reflection\PropertyReflection;
use PHPStan\ShouldNotHappenException;
use PHPStan\Type\Type;

/**
 * Publishes the read side of get_field() and #[Property] methods without
 * inventing writable model fields.
 */
final class DynamicGetterPropertiesExtension implements PropertiesClassReflectionExtension {
	/**
	 * Connects the source-reflection dependencies.
	 *
	 * @param DynamicGetterResolver     $resolver Shared contract resolver.
	 * @param PropertyAttributeResolver $properties Resolver for #[Property] methods.
	 */
	public function __construct( private DynamicGetterResolver $resolver, private PropertyAttributeResolver $properties ) {}

	/** {@inheritDoc} */
	public function hasProperty( ClassReflection $classReflection, string $propertyName ): bool {
		return ! $classReflection->hasNativeProperty( $propertyName )
			&& null !== $this->type( $classReflection, $propertyName );
	}

	/**
	 * Prefers the trait's dispatch, which answers before Timber is reached.
	 *
	 * @param ClassReflection $class_reflection Class being analysed.
	 * @param string          $property Requested property.
	 * @return Type|null
	 */
	private function type( ClassReflection $class_reflection, string $property ): ?Type {
		if ( $this->resolver->dispatches( $class_reflection, '__get' ) ) {
			$type = $this->resolver->return_type( $class_reflection, $property );
			if ( null !== $type ) {
				return $type;
			}
		}
		return $this->properties->property_type( $class_reflection, $property );
	}

	/**
	 * Reflects the getter as a readable property after hasProperty() succeeds.
	 *
	 * @param ClassReflection $classReflection Class being analysed.
	 * @param string          $propertyName Requested property.
	 * @return PropertyReflection
	 * @throws ShouldNotHappenException If the caller skipped the existence check.
	 */
	public function getProperty( ClassReflection $classReflection, string $propertyName ): PropertyReflection {
		$type = $this->type( $classReflection, $propertyName );
		if ( null === $type ) {
			throw new ShouldNotHappenException();
		}
		return new GetterPropertyReflection( $classReflection, $type );
	}
}
