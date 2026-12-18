<?php
/**
 * Plugin Name:     EXIF Remover
 * Description:     Removes EXIF data from image uploads
 * Author:          Bob Matyas
 * Author URI:      https://www.bobmatyas.com
 * Text Domain:     exif-remover
<<<<<<< HEAD
 * Version:         1.0.4
 * Requires at least: 7.1
 * Tested up to:      7.2
=======
 * Version:         1.0.5
 * Requires at least: 6.9
 * Tested up to:      7.0
>>>>>>> 1b2b4da (bump version)
 * License:         GPL-2.0-or-later
 * License URI:     https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package         EXIF_Remover
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_filter(
	'wp_handle_upload',
	function ( $upload ) {
		if ( 'image/jpeg' === $upload['type'] || 'image/jpg' === $upload['type'] ) {
			$filename = $upload['file'];
			// Check for Imagick.
			if ( class_exists( 'Imagick' ) ) {

				$image = new Imagick( $filename );

				if ( ! $image->valid() ) {
					return $upload;
				}

				try {
					// Preserve image orientation.
					$orientation = $image->getImageOrientation();
					switch ( $orientation ) {
						case Imagick::ORIENTATION_BOTTOMRIGHT:
							$image->rotateImage( new ImagickPixel(), 180 );
							break;
						case Imagick::ORIENTATION_RIGHTTOP:
							$image->rotateImage( new ImagickPixel(), 90 );
							break;
						case Imagick::ORIENTATION_LEFTBOTTOM:
							$image->rotateImage( new ImagickPixel(), -90 );
							break;
					}

					$image->stripImage();
					$image->writeImage( $filename );
					$image->clear();
					$image->destroy();
				} catch ( Exception $e ) {
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
						error_log( 'Unable to strip EXIF data with Imagick: ' . $filename );
					}
				}
			} elseif ( function_exists( 'imagecreatefromjpeg' ) ) {
				// Fallback to GD.
				$image = imagecreatefromjpeg( $filename );

				if ( $image ) {
					try {
						// Preserve image orientation.
						$exif = exif_read_data( $filename );
						if ( ! empty( $exif['Orientation'] ) ) {
							switch ( $exif['Orientation'] ) {
								case 3:
									$image = imagerotate( $image, 180, 0 );
									break;
								case 6:
									$image = imagerotate( $image, -90, 0 );
									break;
								case 8:
									$image = imagerotate( $image, 90, 0 );
									break;
							}
						}
						imagejpeg( $image, $filename, 100 );
						imagedestroy( $image );
					} catch ( Exception $e ) {
						if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
							// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
							error_log( 'Unable to read EXIF data via GD for: ' . $filename . ' - ' . $e->getMessage() );
						}
					}
				}
			}
		}

		return $upload;
	}
);
