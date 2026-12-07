/**
 * Registers the Multisite Featured Image block.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 */
import { registerBlockType } from '@wordpress/blocks'

import './style.scss'

import Edit from './edit'
import metadata from './block.json'

// Rendered dynamically by blocks/render.php, so there is no save().
registerBlockType(metadata.name, {
  edit: Edit,
})
