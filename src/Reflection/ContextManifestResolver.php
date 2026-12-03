<?php
/**
 * ContextManifestResolver for PressGang static analysis.
 */

namespace PressGang\PHPStan\Reflection;

use PHPStan\Reflection\ClassReflection;

/**
 * Reads source-reflected defaults, never loading or constructing a controller.
 */
final class ContextManifestResolver {
	public const CONTROLLER = 'PressGang\\Controllers\\AbstractController';
	public const ATTRIBUTE  = 'PressGang\\Attributes\\Context';

	/**
	 * Published methods by class name.
	 *
	 * @var array<string, list<string>|null>
	 */
	private array $published = array();

	/**
	 * Reads the effective manifest default, or returns null when it cannot be resolved.
	 *
	 * @param ClassReflection $class_reflection Class being analysed.
	 * @return array<int|string, string>|null
	 */
	public function resolve( ClassReflection $class_reflection ): ?array {
		if ( ! $class_reflection->isSubclassOf( self::CONTROLLER ) || ! $class_reflection->hasNativeProperty( 'context_getters' ) ) {
			return null;
		}
		try {
			$value = $class_reflection->getNativeReflection()->getProperty( 'context_getters' )->getDefaultValue();
		} catch ( \Throwable ) {
			return null;
		}
		if ( ! is_array( $value ) ) {
			return null;
		}
		foreach ( $value as $entry ) {
			if ( ! is_string( $entry ) ) {
				return null;
			}
		}
		return $value;
	}

	/**
	 * Normalises manifest entries to case-insensitive PHP method names.
	 *
	 * @param array<int|string, string> $manifest Effective context manifest.
	 * @return list<string>
	 */
	public function methods( array $manifest ): array {
		$methods = array();
		foreach ( $manifest as $key => $getter ) {
			$methods[] = strtolower( is_int( $key ) ? 'get_' . $getter : $getter );
		}
		return $methods;
	}

	/**
	 * Lists every lower-cased method a controller publishes, by manifest entry or
	 * #[Context], or null when the manifest cannot be resolved. Memoised per class.
	 *
	 * @param ClassReflection $class_reflection Class being analysed.
	 * @return list<string>|null
	 */
	public function published_methods( ClassReflection $class_reflection ): ?array {
		$name = $class_reflection->getName();
		if ( ! array_key_exists( $name, $this->published ) ) {
			$manifest                 = $this->resolve( $class_reflection );
			$this->published[ $name ] = null === $manifest
				? null
				: array_merge( $this->methods( $manifest ), $this->attributed_methods( $class_reflection ) );
		}
		return $this->published[ $name ];
	}

	/**
	 * Lists the lower-cased methods a controller publishes through #[Context].
	 *
	 * @param ClassReflection $class_reflection Controller being analysed.
	 * @return list<string>
	 */
	private function attributed_methods( ClassReflection $class_reflection ): array {
		$methods = array();
		foreach ( $class_reflection->getNativeReflection()->getMethods() as $method ) {
			if ( $this->is_attributed( $method ) ) {
				$methods[] = strtolower( $method->getName() );
			}
		}
		return $methods;
	}

	/**
	 * Mirrors the runtime walk: an override without #[Context] inherits the parent's.
	 *
	 * @param \ReflectionMethod $method Method to inspect.
	 * @return bool
	 */
	public function is_attributed( \ReflectionMethod $method ): bool {
		while ( true ) {
			if ( array() !== $method->getAttributes( self::ATTRIBUTE ) ) {
				return true;
			}
			$parent = $method->getDeclaringClass()->getParentClass();
			if ( false === $parent || ! $parent->hasMethod( $method->getName() ) ) {
				return false;
			}
			$method = $parent->getMethod( $method->getName() );
		}
	}
}
