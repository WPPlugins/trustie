<?php
/**
 * Designer Preview: Buttons & Links
 *
 * @package Tracksies_HQ
 * @since 1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div style="max-width: 400px;">
	<h4 style="margin: 0 0 15px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--tracksies-color-text-light, #6b7280);">Buttons</h4>

	<div style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 25px;">
		<button type="button" style="padding: 10px 20px; background: var(--tracksies-color-primary, #3b82f6); color: #fff; border: none; border-radius: var(--tracksies-radius-medium, 8px); font-weight: 500; cursor: pointer;">
			Primary Button
		</button>
		<button type="button" style="padding: 10px 20px; background: var(--tracksies-color-secondary, #135e96); color: #fff; border: none; border-radius: var(--tracksies-radius-medium, 8px); font-weight: 500; cursor: pointer;">
			Secondary
		</button>
		<button type="button" style="padding: 10px 20px; background: transparent; color: var(--tracksies-color-primary, #3b82f6); border: 2px solid var(--tracksies-color-primary, #3b82f6); border-radius: var(--tracksies-radius-medium, 8px); font-weight: 500; cursor: pointer;">
			Outline
		</button>
	</div>

	<h4 style="margin: 0 0 15px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--tracksies-color-text-light, #6b7280);">Links</h4>

	<p style="margin: 0 0 10px;">
		<a href="#" style="color: var(--tracksies-color-primary, #3b82f6); text-decoration: underline;">Standard link</a>
	</p>
	<p style="margin: 0 0 10px;">
		<a href="#" style="color: var(--tracksies-color-accent, #d63638); text-decoration: none; font-weight: 500;">Accent link</a>
	</p>

	<h4 style="margin: 20px 0 15px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--tracksies-color-text-light, #6b7280);">Status Colors</h4>

	<div style="display: flex; gap: 10px;">
		<span style="padding: 4px 12px; background: var(--tracksies-color-success, #10b981); color: #fff; border-radius: 20px; font-size: 12px;">Success</span>
		<span style="padding: 4px 12px; background: var(--tracksies-color-error, #ef4444); color: #fff; border-radius: 20px; font-size: 12px;">Error</span>
		<span style="padding: 4px 12px; background: var(--tracksies-color-warning, #dba617); color: #fff; border-radius: 20px; font-size: 12px;">Warning</span>
	</div>
</div>
