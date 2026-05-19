<?php
/**
 * Title: Footer
 * Slug: twentytwentyfive/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Description: Footer columns with logo, title, tagline and links.
 *
 * @package WordPress
 * @subpackage Twenty_Twenty_Five
 * @since Twenty Twenty-Five 1.0
 */

?>
<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|40"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--40)">
	<!-- wp:group {"align":"wide","style":{"border":{"top":{"color":"#d9dfd2","width":"1px"}},"spacing":{"padding":{"top":"var:preset|spacing|40"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"top"}} -->
	<div class="wp-block-group alignwide" style="border-top-color:#d9dfd2;border-top-width:1px;padding-top:var(--wp--preset--spacing--40)">
		<!-- wp:group {"layout":{"type":"constrained"}} -->
		<div class="wp-block-group">
			<!-- wp:site-title {"level":2} /-->
			<!-- wp:site-tagline /-->
			<!-- wp:paragraph {"fontSize":"small"} -->
			<p class="has-small-font-size">كل يوم 9 ص - 6 م</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:navigation {"overlayMenu":"never","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} -->
			<!-- wp:navigation-link {"label":"الرئيسية","url":"<?php echo esc_url( home_url( '/' ) ); ?>"} /-->
			<!-- wp:navigation-link {"label":"الحيوانات","url":"<?php echo esc_url( home_url( '/animals/' ) ); ?>"} /-->
			<!-- wp:navigation-link {"label":"الزيارة","url":"<?php echo esc_url( home_url( '/visit/' ) ); ?>"} /-->
			<!-- wp:navigation-link {"label":"التذاكر","url":"<?php echo esc_url( home_url( '/tickets/' ) ); ?>"} /-->
			<!-- wp:navigation-link {"label":"من نحن","url":"<?php echo esc_url( home_url( '/about/' ) ); ?>"} /-->
			<!-- wp:navigation-link {"label":"تواصل معنا","url":"<?php echo esc_url( home_url( '/contact/' ) ); ?>"} /-->
		<!-- /wp:navigation -->
	</div>
	<!-- /wp:group -->

	<!-- wp:paragraph {"align":"wide","fontSize":"small"} -->
	<p class="has-text-align-wide has-small-font-size">القاهرة | info@cityzoo.local | +20 100 000 0000</p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
