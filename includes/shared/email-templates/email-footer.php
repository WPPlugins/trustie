<?php
/**
 * Email Footer — Brand Hub override for WooCommerce.
 *
 * Replaces WC's emails/email-footer.php with Brand Hub-styled footer.
 * Closes the body content area, renders Brand Hub footer, and closes all wrappers.
 *
 * @version 9.6.0
 * @package Tracksies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$brand_hub = Tracksies_Brand_Hub::get_instance();
?>
						</td>
					</tr>
					<!-- Brand Hub Footer -->
					<tr>
						<td>
							<?php echo $brand_hub->render_footer( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Footer HTML from render_footer(). ?>
						</td>
					</tr>
				</table>
				<!-- End inner container -->
			</td>
		</tr>
	</table>
	<!-- End outer wrapper -->
</body>
</html>
