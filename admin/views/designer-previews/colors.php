<?php
/**
 * Designer Preview: Colour Swatches
 *
 * @package Tracksies_HQ
 * @since 1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div style="max-width: 400px;">
	<h4 style="margin: 0 0 15px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--tracksies-color-text-light);">Brand Colours</h4>

	<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 25px;">
		<div style="text-align: center;">
			<div style="width: 100%; aspect-ratio: 1; background: var(--tracksies-color-primary); border-radius: 8px; margin-bottom: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></div>
			<div style="font-size: 12px; font-weight: 500;">Primary</div>
		</div>
		<div style="text-align: center;">
			<div style="width: 100%; aspect-ratio: 1; background: var(--tracksies-color-secondary); border-radius: 8px; margin-bottom: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></div>
			<div style="font-size: 12px; font-weight: 500;">Secondary</div>
		</div>
		<div style="text-align: center;">
			<div style="width: 100%; aspect-ratio: 1; background: var(--tracksies-color-accent); border-radius: 8px; margin-bottom: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></div>
			<div style="font-size: 12px; font-weight: 500;">Accent</div>
		</div>
	</div>

	<h4 style="margin: 0 0 15px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--tracksies-color-text-light);">Rating Stars</h4>

	<div style="display: flex; gap: 20px; margin-bottom: 25px; align-items: flex-end;">
		<div style="text-align: center;">
			<div style="width: 50px; height: 50px; background: var(--tracksies-color-surface); border-radius: 8px; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--tracksies-color-border);">
				<i class="fa-solid fa-star" style="color: var(--tracksies-rating-star-color); font-size: 24px;"></i>
			</div>
			<div style="font-size: 12px; font-weight: 500;">Filled</div>
		</div>
		<div style="text-align: center;">
			<div style="width: 50px; height: 50px; background: var(--tracksies-color-surface); border-radius: 8px; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--tracksies-color-border);">
				<i class="fa-solid fa-star" style="color: var(--tracksies-rating-star-empty); font-size: 24px;"></i>
			</div>
			<div style="font-size: 12px; font-weight: 500;">Empty</div>
		</div>
		<div style="text-align: center;">
			<div style="display: flex; gap: 2px; margin-bottom: 8px;">
				<i class="fa-solid fa-star" style="color: var(--tracksies-rating-star-color); font-size: 20px;"></i>
				<i class="fa-solid fa-star" style="color: var(--tracksies-rating-star-color); font-size: 20px;"></i>
				<i class="fa-solid fa-star" style="color: var(--tracksies-rating-star-color); font-size: 20px;"></i>
				<i class="fa-solid fa-star" style="color: var(--tracksies-rating-star-color); font-size: 20px;"></i>
				<i class="fa-solid fa-star" style="color: var(--tracksies-rating-star-empty); font-size: 20px;"></i>
			</div>
			<div style="font-size: 12px; font-weight: 500;">4 of 5</div>
		</div>
	</div>

	<h4 style="margin: 0 0 15px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--tracksies-color-text-light);">Neutrals</h4>

	<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px;">
		<div style="text-align: center;">
			<div style="width: 100%; aspect-ratio: 1.5; background: var(--tracksies-color-text); border-radius: 6px; margin-bottom: 6px;"></div>
			<div style="font-size: 11px;">Text</div>
		</div>
		<div style="text-align: center;">
			<div style="width: 100%; aspect-ratio: 1.5; background: var(--tracksies-color-text-light); border-radius: 6px; margin-bottom: 6px;"></div>
			<div style="font-size: 11px;">Light</div>
		</div>
		<div style="text-align: center;">
			<div style="width: 100%; aspect-ratio: 1.5; background: var(--tracksies-color-surface); border-radius: 6px; margin-bottom: 6px; border: 1px solid var(--tracksies-color-border);"></div>
			<div style="font-size: 11px;">Surface</div>
		</div>
		<div style="text-align: center;">
			<div style="width: 100%; aspect-ratio: 1.5; background: var(--tracksies-color-border); border-radius: 6px; margin-bottom: 6px;"></div>
			<div style="font-size: 11px;">Border</div>
		</div>
	</div>
</div>
