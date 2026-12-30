<?php
/**
 * The template for displaying the footer
 *
 * Contains footer content and the closing of the #main and #page div elements.
 *
 * @package WordPress
 * @subpackage Twenty_Twelve
 * @since Twenty Twelve 1.0
 */
?>
	</div><!-- #main .wrapper -->
	<footer id="colophon" role="contentinfo">
		<div class="site-info">
			<?php
			/**
			 * Fires before the Twenty Twelve footer text for footer customization.
			 *
			 * @since Twenty Twelve 1.0
			 */
			do_action( 'twentytwelve_credits' );
			?>
			<?php
			if ( function_exists( 'the_privacy_policy_link' ) ) {
				the_privacy_policy_link( '', '<span role="separator" aria-hidden="true"></span>' );
			}
			?>
			<a href="<?php echo esc_url( __( 'https://wordpress.org/', 'twentytwelve' ) ); ?>" class="imprint" title="<?php esc_attr_e( 'Semantic Personal Publishing Platform', 'twentytwelve' ); ?>">
				<?php
				/* translators: %s: WordPress */
				/*printf( __( 'Proudly powered by %s', 'twentytwelve' ), 'WordPress' );*/
				?>
			</a>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="home-link" rel="home">
				<?php bloginfo( 'name' ); ?>
			</a>
 			<span role="separator" aria-hidden="true"></span>
 			<a href="http://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer" class="beian-link">
				粤ICP备19144283号-4
			</a>
			<span role="separator" aria-hidden="true"></span>
			<a href="https://www.foreverblog.cn/go.html" target="_blank"> <img src="https://i-cdn.frytea.com/images/wp/2026/09/wormhole_3_tp.gif" alt="farverblog wormhole logo" style="width:auto;height:16px;vertical-align:-3px;" title="穿梭虫洞-随机访问十年之约友链博客"></a>
			<span role="separator" aria-hidden="true"></span>
			<a href="https://www.travellings.cn/go.html" target="_blank" rel="noopener" title="开往-友链接力">
				<img src="https://i-cdn.frytea.com/images/wp/2026/09/travellings.gif" alt="开往-友链接力" width="66" style="vertical-align:-3px;">
			</a>
			
		</div><!-- .site-info -->
	</footer><!-- #colophon -->
</div><!-- #page -->

<?php wp_footer(); ?>
</body>
</html>
